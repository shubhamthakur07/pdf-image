import {
    PDFDocument,
    StandardFonts,
    rgb,
    degrees,
    LineCapStyle,
} from 'pdf-lib';
import { PDFDocument as CantooPDFDocument } from '@cantoo/pdf-lib';
import * as pdfjsLib from 'pdfjs-dist';
import pdfWorkerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';
import JSZip from 'jszip';
import { saveAs } from 'file-saver';
import { jsPDF } from 'jspdf';

pdfjsLib.GlobalWorkerOptions.workerSrc = pdfWorkerUrl;

// ---------------------------------------------------------------------------
// General File & Formatting Helpers
// ---------------------------------------------------------------------------

export async function readFileAsUint8Array(file) {
    const buffer = await file.arrayBuffer();
    return new Uint8Array(buffer);
}

export function saveBytesAsDownload(bytes, filename, mimeType = 'application/pdf') {
    const blob = bytes instanceof Blob ? bytes : new Blob([bytes], { type: mimeType });
    saveAs(blob, filename);
    return blob;
}

export function formatBytes(bytes) {
    if (!Number.isFinite(bytes) || bytes <= 0) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB'];
    const i = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1);
    const value = bytes / Math.pow(1024, i);
    return `${value.toFixed(i === 0 ? 0 : 2)} ${units[i]}`;
}

export function hexToRgbColor(hex) {
    const clean = (hex || '#0f172a').replace('#', '');
    const full = clean.length === 3
        ? clean.split('').map((c) => c + c).join('')
        : clean.padEnd(6, '0');
    const num = parseInt(full, 16);
    const r = ((num >> 16) & 255) / 255;
    const g = ((num >> 8) & 255) / 255;
    const b = (num & 255) / 255;
    return rgb(r, g, b);
}

/**
 * Parse comma-separated page ranges (1-indexed) into an array of 0-based page indices.
 * Example: "1-3, 5, 8-9" -> [0, 1, 2, 4, 7, 8]
 */
export function parsePageSelection(input, totalPages) {
    if (!input || !input.trim()) return [];
    const result = new Set();
    const parts = input.split(',').map((p) => p.trim()).filter(Boolean);

    for (const part of parts) {
        if (part.includes('-')) {
            const [startRaw, endRaw] = part.split('-').map((n) => parseInt(n.trim(), 10));
            if (Number.isInteger(startRaw) && Number.isInteger(endRaw)) {
                const start = Math.max(1, Math.min(startRaw, endRaw));
                const end = Math.min(totalPages, Math.max(startRaw, endRaw));
                for (let p = start; p <= end; p++) {
                    result.add(p - 1);
                }
            }
        } else {
            const page = parseInt(part, 10);
            if (Number.isInteger(page) && page >= 1 && page <= totalPages) {
                result.add(page - 1);
            }
        }
    }

    return Array.from(result).sort((a, b) => a - b);
}

/**
 * Parse semicolon or newline-separated range groups for splitting into multiple PDFs.
 * Example: "1-3, 4-6" -> [[0,1,2], [3,4,5]]
 */
export function parseSplitGroups(input, totalPages) {
    const tokens = (input || '')
        .split(/[\n,]+/)
        .map((t) => t.trim())
        .filter(Boolean);

    const groups = [];
    for (const token of tokens) {
        const indices = parsePageSelection(token, totalPages);
        if (indices.length > 0) {
            groups.push({ label: token, indices });
        }
    }
    return groups;
}

// ---------------------------------------------------------------------------
// PDF.js Loading & Canvas Rendering Helpers
// ---------------------------------------------------------------------------

export async function loadPdfJsDocument(uint8Array, password = undefined) {
    const loadingTask = pdfjsLib.getDocument({
        data: uint8Array.slice(),
        password,
    });
    return await loadingTask.promise;
}

export async function getPdfPageCount(uint8Array) {
    const doc = await loadPdfJsDocument(uint8Array);
    const count = doc.numPages;
    await doc.destroy();
    return count;
}

export async function renderPdfPageToCanvas(pdfJsDoc, pageNumber, canvas, scale = 1.5, rotationOverride = null) {
    const page = await pdfJsDoc.getPage(pageNumber);
    const viewportOptions = { scale };
    if (rotationOverride !== null && rotationOverride !== undefined) {
        viewportOptions.rotation = (page.rotate + rotationOverride) % 360;
    }
    const viewport = page.getViewport(viewportOptions);
    const dpr = Math.min(window.devicePixelRatio || 1, 2);

    canvas.width = Math.floor(viewport.width * dpr);
    canvas.height = Math.floor(viewport.height * dpr);
    canvas.style.width = `${Math.floor(viewport.width)}px`;
    canvas.style.height = `${Math.floor(viewport.height)}px`;

    const ctx = canvas.getContext('2d');
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, viewport.width, viewport.height);

    await page.render({
        canvasContext: ctx,
        viewport,
    }).promise;

    return {
        width: viewport.width,
        height: viewport.height,
        rotation: page.rotate,
    };
}

export async function renderPdfThumbnails(uint8Array, { scale = 0.4, maxPages = null, onProgress = null } = {}) {
    const pdfJsDoc = await loadPdfJsDocument(uint8Array);
    const total = maxPages ? Math.min(pdfJsDoc.numPages, maxPages) : pdfJsDoc.numPages;
    const thumbnails = [];

    const offscreen = document.createElement('canvas');
    const ctx = offscreen.getContext('2d');

    for (let i = 1; i <= total; i++) {
        const page = await pdfJsDoc.getPage(i);
        const viewport = page.getViewport({ scale });
        offscreen.width = Math.floor(viewport.width);
        offscreen.height = Math.floor(viewport.height);
        ctx.clearRect(0, 0, offscreen.width, offscreen.height);

        await page.render({
            canvasContext: ctx,
            viewport,
        }).promise;

        thumbnails.push({
            pageNumber: i,
            pageIndex: i - 1,
            width: viewport.width,
            height: viewport.height,
            dataUrl: offscreen.toDataURL('image/jpeg', 0.82),
        });

        if (onProgress) {
            onProgress(Math.round((i / total) * 100), i, total);
        }
    }

    await pdfJsDoc.destroy();
    return thumbnails;
}

// ---------------------------------------------------------------------------
// Image Helpers (WebP normalization, White Background Removal, Typed Signatures)
// ---------------------------------------------------------------------------

export async function fileToImageElement(fileOrDataUrl) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.onload = () => resolve(img);
        img.onerror = (err) => reject(err);
        if (typeof fileOrDataUrl === 'string') {
            img.src = fileOrDataUrl;
        } else {
            img.src = URL.createObjectURL(fileOrDataUrl);
        }
    });
}

export async function imageDataUrlToPngBytes(dataUrl) {
    const res = await fetch(dataUrl);
    return new Uint8Array(await res.arrayBuffer());
}

export async function normalizeImageFileForPdf(file) {
    const type = (file.type || '').toLowerCase();
    if (type === 'image/jpeg' || type === 'image/jpg') {
        return { kind: 'jpg', bytes: await readFileAsUint8Array(file) };
    }
    if (type === 'image/png') {
        return { kind: 'png', bytes: await readFileAsUint8Array(file) };
    }

    // Convert WebP / BMP / SVG etc. via HTML5 Canvas to PNG
    const url = URL.createObjectURL(file);
    try {
        const img = await fileToImageElement(url);
        const canvas = document.createElement('canvas');
        canvas.width = img.naturalWidth || img.width;
        canvas.height = img.naturalHeight || img.height;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(img, 0, 0);
        const pngDataUrl = canvas.toDataURL('image/png');
        return { kind: 'png', bytes: await imageDataUrlToPngBytes(pngDataUrl) };
    } finally {
        URL.revokeObjectURL(url);
    }
}

/**
 * Wrap an image (JPG, PNG, WebP) as a 1-page PDF so E-Sign supports image uploads natively.
 */
export async function imageFileToPdfBytes(file) {
    const pdfDoc = await PDFDocument.create();
    const { kind, bytes } = await normalizeImageFileForPdf(file);
    const embedded = kind === 'jpg'
        ? await pdfDoc.embedJpg(bytes)
        : await pdfDoc.embedPng(bytes);

    // Normalize oversized photos to reasonable PDF points while preserving aspect ratio
    const maxDim = 1200;
    const scale = Math.min(1, maxDim / Math.max(embedded.width, embedded.height));
    const width = embedded.width * scale;
    const height = embedded.height * scale;

    const page = pdfDoc.addPage([width, height]);
    page.drawImage(embedded, { x: 0, y: 0, width, height });
    return await pdfDoc.save();
}

/**
 * Remove white / light-gray background from an uploaded handwritten signature image.
 */
export async function removeWhiteBackgroundFromDataUrl(dataUrl, threshold = 225) {
    const img = await fileToImageElement(dataUrl);
    const canvas = document.createElement('canvas');
    canvas.width = img.naturalWidth || img.width;
    canvas.height = img.naturalHeight || img.height;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(img, 0, 0);

    const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
    const data = imageData.data;

    for (let i = 0; i < data.length; i += 4) {
        const r = data[i];
        const g = data[i + 1];
        const b = data[i + 2];
        const luminance = 0.299 * r + 0.587 * g + 0.114 * b;
        if (luminance >= threshold) {
            data[i + 3] = 0;
        } else if (luminance >= threshold - 35) {
            // Smooth edge anti-aliasing
            const factor = (threshold - luminance) / 35;
            data[i + 3] = Math.round(data[i + 3] * factor);
        }
    }

    ctx.putImageData(imageData, 0, 0);
    return canvas.toDataURL('image/png');
}

/**
 * Render typed signature text in a cursive Google Font onto a transparent PNG data URL.
 */
export async function renderTypedSignatureToDataUrl(text, fontFamily, color = '#0f172a') {
    const safeText = (text || 'Signature').trim() || 'Signature';
    if (document.fonts && document.fonts.ready) {
        await document.fonts.ready;
    }

    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    const fontSize = 96;
    const fontSpec = `600 ${fontSize}px "${fontFamily}", cursive`;

    ctx.font = fontSpec;
    const metrics = ctx.measureText(safeText);
    const padX = 36;
    const padY = 28;
    canvas.width = Math.max(240, Math.ceil(metrics.width + padX * 2));
    canvas.height = Math.ceil(fontSize * 1.45 + padY * 2);

    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.font = fontSpec;
    ctx.fillStyle = color;
    ctx.textBaseline = 'middle';
    ctx.textAlign = 'center';
    ctx.fillText(safeText, canvas.width / 2, canvas.height / 2);

    return canvas.toDataURL('image/png');
}

// ---------------------------------------------------------------------------
// 1. Flagship E-Sign Embedding
// ---------------------------------------------------------------------------

/**
 * Map normalized top-left UI box ratios onto unrotated PDF page coordinates,
 * compensating for intrinsic PDF page rotation (0, 90, 180, 270).
 */
function mapOverlayToPdfCoordinates(page, overlay) {
    const { width: rawW, height: rawH } = page.getSize();
    const angle = ((page.getRotation()?.angle || 0) % 360 + 360) % 360;

    // Effective visual width & height as rendered by PDF.js
    const isSwapped = angle === 90 || angle === 270;
    const viewW = isSwapped ? rawH : rawW;
    const viewH = isSwapped ? rawW : rawH;

    const boxW = overlay.widthRatio * viewW;
    const boxH = overlay.heightRatio * viewH;
    const vx = overlay.xRatio * viewW;
    const vy = overlay.yRatio * viewH; // from top in visual space

    if (angle === 0) {
        return {
            x: vx,
            y: viewH - vy - boxH,
            width: boxW,
            height: boxH,
            extraRotate: -(overlay.rotation || 0),
        };
    }

    if (angle === 90) {
        return {
            x: vy,
            y: vx,
            width: boxH,
            height: boxW,
            extraRotate: 90 - (overlay.rotation || 0),
        };
    }

    if (angle === 180) {
        return {
            x: viewW - vx - boxW,
            y: vy,
            width: boxW,
            height: boxH,
            extraRotate: 180 - (overlay.rotation || 0),
        };
    }

    // 270 degrees
    return {
        x: viewH - vy - boxH,
        y: viewW - vx - boxW,
        width: boxH,
        height: boxW,
        extraRotate: 270 - (overlay.rotation || 0),
    };
}

export async function signPdfDocument(pdfBytes, overlays) {
    const pdfDoc = await PDFDocument.load(pdfBytes);
    const pages = pdfDoc.getPages();
    const fontHelvetica = await pdfDoc.embedFont(StandardFonts.HelveticaBold);
    const fontRegular = await pdfDoc.embedFont(StandardFonts.Helvetica);

    const imageCache = new Map();

    for (const item of overlays) {
        const page = pages[item.pageIndex];
        if (!page) continue;

        const { x, y, width, height, extraRotate } = mapOverlayToPdfCoordinates(page, item);

        if ((item.type === 'signature' || item.type === 'initials' || item.type === 'image') && item.dataUrl) {
            let embedded = imageCache.get(item.dataUrl);
            if (!embedded) {
                const imgBytes = await imageDataUrlToPngBytes(item.dataUrl);
                embedded = item.dataUrl.startsWith('data:image/jpeg')
                    ? await pdfDoc.embedJpg(imgBytes)
                    : await pdfDoc.embedPng(imgBytes);
                imageCache.set(item.dataUrl, embedded);
            }

            page.drawImage(embedded, {
                x,
                y,
                width,
                height,
                rotate: degrees(extraRotate),
            });
        } else if (item.type === 'checkmark') {
            const color = hexToRgbColor(item.color || '#059669');
            const thickness = Math.max(2, Math.min(width, height) * 0.14);
            // Draw crisp vector checkmark inside the bounding box
            const p1 = { x: x + width * 0.16, y: y + height * 0.48 };
            const p2 = { x: x + width * 0.42, y: y + height * 0.22 };
            const p3 = { x: x + width * 0.85, y: y + height * 0.78 };
            page.drawLine({
                start: p1,
                end: p2,
                thickness,
                color,
                lineCap: LineCapStyle.Round,
            });
            page.drawLine({
                start: p2,
                end: p3,
                thickness,
                color,
                lineCap: LineCapStyle.Round,
            });
        } else if (item.type === 'date' || item.type === 'text') {
            const textValue = (item.text || '').toString();
            if (!textValue.trim()) continue;
            const fontSize = Math.max(9, Math.min(48, item.fontSize || height * 0.52));
            const font = item.bold ? fontHelvetica : fontRegular;
            const color = hexToRgbColor(item.color || '#0f172a');

            page.drawText(textValue, {
                x: x + 4,
                y: y + Math.max(2, (height - fontSize) / 2),
                size: fontSize,
                font,
                color,
                rotate: degrees(extraRotate),
            });
        }
    }

    return await pdfDoc.save();
}

// ---------------------------------------------------------------------------
// 2. Organize PDF (Merge, Split, Remove Pages, Reorder/Organize)
// ---------------------------------------------------------------------------

export async function mergePdfDocuments(fileItems, onProgress = null) {
    const outPdf = await PDFDocument.create();
    const total = fileItems.length;

    for (let i = 0; i < total; i++) {
        const item = fileItems[i];
        const srcPdf = await PDFDocument.load(item.bytes);
        const indices = item.pageIndices || srcPdf.getPageIndices();
        const copied = await outPdf.copyPages(srcPdf, indices);

        copied.forEach((page, idx) => {
            if (item.rotations && item.rotations[idx]) {
                const current = page.getRotation().angle;
                page.setRotation(degrees((current + item.rotations[idx]) % 360));
            }
            outPdf.addPage(page);
        });

        if (onProgress) onProgress(Math.round(((i + 1) / total) * 100));
    }

    return await outPdf.save();
}

export async function mergeIndividualPageSpecs(pageSpecs, onProgress = null) {
    const outPdf = await PDFDocument.create();
    const docCache = new Map();
    const total = pageSpecs.length;

    for (let i = 0; i < total; i++) {
        const spec = pageSpecs[i];
        let srcPdf = docCache.get(spec.sourceId);
        if (!srcPdf) {
            srcPdf = await PDFDocument.load(spec.bytes);
            docCache.set(spec.sourceId, srcPdf);
        }
        const [copied] = await outPdf.copyPages(srcPdf, [spec.pageIndex]);
        if (spec.rotationDelta) {
            const current = copied.getRotation().angle;
            copied.setRotation(degrees((current + spec.rotationDelta) % 360));
        }
        outPdf.addPage(copied);
        if (onProgress) onProgress(Math.round(((i + 1) / total) * 100));
    }

    return await outPdf.save();
}

export async function splitPdfByGroups(pdfBytes, groups, baseName = 'document') {
    const srcPdf = await PDFDocument.load(pdfBytes);

    if (groups.length === 1) {
        const outPdf = await PDFDocument.create();
        const copied = await outPdf.copyPages(srcPdf, groups[0].indices);
        copied.forEach((p) => outPdf.addPage(p));
        const bytes = await outPdf.save();
        return {
            isZip: false,
            bytes,
            filename: `${baseName}-${groups[0].label.replace(/[^a-zA-Z0-9-_]/g, '_')}.pdf`,
        };
    }

    const zip = new JSZip();
    for (let i = 0; i < groups.length; i++) {
        const group = groups[i];
        const outPdf = await PDFDocument.create();
        const copied = await outPdf.copyPages(srcPdf, group.indices);
        copied.forEach((p) => outPdf.addPage(p));
        const partBytes = await outPdf.save();
        const safeLabel = group.label.replace(/[^a-zA-Z0-9-_]/g, '_');
        zip.file(`${baseName}-part-${i + 1}-${safeLabel}.pdf`, partBytes);
    }

    const zipBlob = await zip.generateAsync({ type: 'blob' });
    return {
        isZip: true,
        bytes: zipBlob,
        filename: `${baseName}-split.zip`,
    };
}

export async function burstPdfToZip(pdfBytes, baseName = 'document', onProgress = null) {
    const srcPdf = await PDFDocument.load(pdfBytes);
    const total = srcPdf.getPageCount();
    const zip = new JSZip();

    for (let i = 0; i < total; i++) {
        const outPdf = await PDFDocument.create();
        const [copied] = await outPdf.copyPages(srcPdf, [i]);
        outPdf.addPage(copied);
        const pageBytes = await outPdf.save();
        zip.file(`${baseName}-page-${String(i + 1).padStart(3, '0')}.pdf`, pageBytes);
        if (onProgress) onProgress(Math.round(((i + 1) / total) * 100));
    }

    return await zip.generateAsync({ type: 'blob' });
}

export async function removePagesFromPdf(pdfBytes, removeIndices) {
    const removeSet = new Set(removeIndices);
    const srcPdf = await PDFDocument.load(pdfBytes);
    const keepIndices = srcPdf.getPageIndices().filter((idx) => !removeSet.has(idx));

    if (keepIndices.length === 0) {
        throw new Error('Cannot remove all pages from the PDF.');
    }

    const outPdf = await PDFDocument.create();
    const copied = await outPdf.copyPages(srcPdf, keepIndices);
    copied.forEach((p) => outPdf.addPage(p));
    return await outPdf.save();
}

export async function organizePdfPages(pdfBytes, pageSpecs) {
    const srcPdf = await PDFDocument.load(pdfBytes);
    const outPdf = await PDFDocument.create();

    for (const spec of pageSpecs) {
        const [copied] = await outPdf.copyPages(srcPdf, [spec.pageIndex]);
        if (spec.rotationDelta) {
            const current = copied.getRotation().angle;
            copied.setRotation(degrees((current + spec.rotationDelta + 360) % 360));
        }
        outPdf.addPage(copied);
    }

    return await outPdf.save();
}

// ---------------------------------------------------------------------------
// 3. Optimize & Repair (Compress, Rotate, Grayscale)
// ---------------------------------------------------------------------------

export async function compressPdf(pdfBytes, preset = 'recommended', onProgress = null) {
    const originalSize = pdfBytes.byteLength;

    if (preset === 'low') {
        const pdfDoc = await PDFDocument.load(pdfBytes);
        pdfDoc.setProducer('SignVault PDF');
        pdfDoc.setCreator('SignVault PDF');
        const outBytes = await pdfDoc.save({ useObjectStreams: true });
        return {
            bytes: outBytes,
            originalSize,
            compressedSize: outBytes.byteLength,
            mode: 'lossless',
        };
    }

    const settings = preset === 'extreme'
        ? { scale: 1.0, quality: 0.48 }
        : { scale: 1.35, quality: 0.72 };

    const pdfJsDoc = await loadPdfJsDocument(pdfBytes);
    const total = pdfJsDoc.numPages;
    const outPdf = await PDFDocument.create();

    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');

    for (let i = 1; i <= total; i++) {
        const page = await pdfJsDoc.getPage(i);
        const baseViewport = page.getViewport({ scale: 1 });
        const renderViewport = page.getViewport({ scale: settings.scale });

        canvas.width = Math.floor(renderViewport.width);
        canvas.height = Math.floor(renderViewport.height);
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        await page.render({ canvasContext: ctx, viewport: renderViewport }).promise;

        const jpgDataUrl = canvas.toDataURL('image/jpeg', settings.quality);
        const jpgBytes = await imageDataUrlToPngBytes(jpgDataUrl);
        const embedded = await outPdf.embedJpg(jpgBytes);

        const outPage = outPdf.addPage([baseViewport.width, baseViewport.height]);
        outPage.drawImage(embedded, {
            x: 0,
            y: 0,
            width: baseViewport.width,
            height: baseViewport.height,
        });

        if (onProgress) onProgress(Math.round((i / total) * 100));
    }

    await pdfJsDoc.destroy();
    const rasterizedBytes = await outPdf.save({ useObjectStreams: true });

    // If original PDF was tiny vector-only text and rasterization grew it, return lossless save instead
    if (rasterizedBytes.byteLength >= originalSize) {
        const losslessDoc = await PDFDocument.load(pdfBytes);
        const losslessBytes = await losslessDoc.save({ useObjectStreams: true });
        return {
            bytes: losslessBytes.byteLength <= originalSize ? losslessBytes : pdfBytes,
            originalSize,
            compressedSize: Math.min(losslessBytes.byteLength, originalSize),
            mode: 'lossless-fallback',
        };
    }

    return {
        bytes: rasterizedBytes,
        originalSize,
        compressedSize: rasterizedBytes.byteLength,
        mode: preset,
    };
}

export async function rotatePdfPages(pdfBytes, rotationMap) {
    const pdfDoc = await PDFDocument.load(pdfBytes);
    const pages = pdfDoc.getPages();

    pages.forEach((page, idx) => {
        const delta = rotationMap[idx] || 0;
        if (delta !== 0) {
            const current = page.getRotation().angle;
            page.setRotation(degrees((current + delta + 360) % 360));
        }
    });

    return await pdfDoc.save();
}

export async function grayscalePdf(pdfBytes, { scale = 1.5, contrast = 1.05, onProgress = null } = {}) {
    const pdfJsDoc = await loadPdfJsDocument(pdfBytes);
    const total = pdfJsDoc.numPages;
    const outPdf = await PDFDocument.create();

    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');

    for (let i = 1; i <= total; i++) {
        const page = await pdfJsDoc.getPage(i);
        const baseViewport = page.getViewport({ scale: 1 });
        const renderViewport = page.getViewport({ scale });

        canvas.width = Math.floor(renderViewport.width);
        canvas.height = Math.floor(renderViewport.height);
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        await page.render({ canvasContext: ctx, viewport: renderViewport }).promise;

        const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
        const pixels = imgData.data;

        for (let p = 0; p < pixels.length; p += 4) {
            let gray = 0.299 * pixels[p] + 0.587 * pixels[p + 1] + 0.114 * pixels[p + 2];
            if (contrast !== 1) {
                gray = (gray - 128) * contrast + 128;
                gray = Math.max(0, Math.min(255, gray));
            }
            pixels[p] = gray;
            pixels[p + 1] = gray;
            pixels[p + 2] = gray;
        }
        ctx.putImageData(imgData, 0, 0);

        const jpgDataUrl = canvas.toDataURL('image/jpeg', 0.86);
        const jpgBytes = await imageDataUrlToPngBytes(jpgDataUrl);
        const embedded = await outPdf.embedJpg(jpgBytes);

        const outPage = outPdf.addPage([baseViewport.width, baseViewport.height]);
        outPage.drawImage(embedded, {
            x: 0,
            y: 0,
            width: baseViewport.width,
            height: baseViewport.height,
        });

        if (onProgress) onProgress(Math.round((i / total) * 100));
    }

    await pdfJsDoc.destroy();
    return await outPdf.save({ useObjectStreams: true });
}

// ---------------------------------------------------------------------------
// 4. Edit & Annotate (Add Text/Shapes/Images, Page Numbers, Watermark, Crop)
// ---------------------------------------------------------------------------

export async function applyAnnotationsToPdf(pdfBytes, annotations) {
    const pdfDoc = await PDFDocument.load(pdfBytes);
    const pages = pdfDoc.getPages();
    const fontRegular = await pdfDoc.embedFont(StandardFonts.Helvetica);
    const fontBold = await pdfDoc.embedFont(StandardFonts.HelveticaBold);
    const imageCache = new Map();

    for (const item of annotations) {
        const page = pages[item.pageIndex];
        if (!page) continue;

        const { x, y, width, height } = mapOverlayToPdfCoordinates(page, item);
        const color = hexToRgbColor(item.color || '#ef4444');

        if (item.type === 'text') {
            const textVal = (item.text || '').trim();
            if (!textVal) continue;
            const fontSize = Math.max(8, Math.min(64, item.fontSize || 16));
            page.drawText(textVal, {
                x: x + 4,
                y: y + Math.max(2, height - fontSize - 4),
                size: fontSize,
                font: item.bold ? fontBold : fontRegular,
                color,
            });
        } else if (item.type === 'highlight') {
            page.drawRectangle({
                x,
                y,
                width,
                height,
                color: hexToRgbColor(item.color || '#fde047'),
                opacity: item.opacity ?? 0.35,
            });
        } else if (item.type === 'rect') {
            page.drawRectangle({
                x,
                y,
                width,
                height,
                borderColor: color,
                borderWidth: item.strokeWidth || 2,
                color: item.filled ? color : undefined,
                opacity: item.filled ? 0.2 : 1,
            });
        } else if (item.type === 'circle') {
            page.drawEllipse({
                x: x + width / 2,
                y: y + height / 2,
                xScale: width / 2,
                yScale: height / 2,
                borderColor: color,
                borderWidth: item.strokeWidth || 2,
                color: item.filled ? color : undefined,
                opacity: item.filled ? 0.2 : 1,
            });
        } else if (item.type === 'line') {
            page.drawLine({
                start: { x, y: y + height / 2 },
                end: { x: x + width, y: y + height / 2 },
                thickness: item.strokeWidth || 2.5,
                color,
                lineCap: LineCapStyle.Round,
            });
        } else if (item.type === 'image' && item.dataUrl) {
            let embedded = imageCache.get(item.dataUrl);
            if (!embedded) {
                const imgBytes = await imageDataUrlToPngBytes(item.dataUrl);
                embedded = item.dataUrl.startsWith('data:image/jpeg')
                    ? await pdfDoc.embedJpg(imgBytes)
                    : await pdfDoc.embedPng(imgBytes);
                imageCache.set(item.dataUrl, embedded);
            }
            page.drawImage(embedded, { x, y, width, height });
        }
    }

    return await pdfDoc.save();
}

export async function addPageNumbersToPdf(pdfBytes, options) {
    const {
        position = 'bottom-center',
        startNumber = 1,
        startPage = 1,
        format = 'page-of-total',
        fontSize = 11,
        margin = 24,
        color = '#334155',
    } = options;

    const pdfDoc = await PDFDocument.load(pdfBytes);
    const pages = pdfDoc.getPages();
    const totalPages = pages.length;
    const font = await pdfDoc.embedFont(StandardFonts.Helvetica);
    const rgbColor = hexToRgbColor(color);

    pages.forEach((page, idx) => {
        const oneBased = idx + 1;
        if (oneBased < startPage) return;

        const displayNum = startNumber + (oneBased - startPage);
        const totalDisplay = startNumber + (totalPages - startPage);

        let label = `${displayNum}`;
        if (format === 'page-n') label = `Page ${displayNum}`;
        else if (format === 'n-slash-total') label = `${displayNum} / ${totalDisplay}`;
        else if (format === 'page-of-total') label = `Page ${displayNum} of ${totalDisplay}`;

        const { width, height } = page.getSize();
        const textWidth = font.widthOfTextAtSize(label, fontSize);

        const isTop = position.startsWith('top-');
        const y = isTop ? height - margin - fontSize : margin;

        let x = (width - textWidth) / 2;
        if (position.endsWith('-left')) x = margin;
        else if (position.endsWith('-right')) x = width - textWidth - margin;

        page.drawText(label, {
            x,
            y,
            size: fontSize,
            font,
            color: rgbColor,
        });
    });

    return await pdfDoc.save();
}

export async function addWatermarkToPdf(pdfBytes, options) {
    const {
        mode = 'text',
        text = 'CONFIDENTIAL',
        imageDataUrl = null,
        opacity = 0.25,
        rotation = -35,
        fontSize = 48,
        imageScale = 0.35,
        color = '#dc2626',
        layout = 'center',
    } = options;

    const pdfDoc = await PDFDocument.load(pdfBytes);
    const pages = pdfDoc.getPages();
    const font = await pdfDoc.embedFont(StandardFonts.HelveticaBold);
    const rgbColor = hexToRgbColor(color);

    let embeddedImg = null;
    if (mode === 'image' && imageDataUrl) {
        const imgBytes = await imageDataUrlToPngBytes(imageDataUrl);
        embeddedImg = imageDataUrl.startsWith('data:image/jpeg')
            ? await pdfDoc.embedJpg(imgBytes)
            : await pdfDoc.embedPng(imgBytes);
    }

    for (const page of pages) {
        const { width, height } = page.getSize();

        if (mode === 'text') {
            const label = (text || 'WATERMARK').trim();
            const textWidth = font.widthOfTextAtSize(label, fontSize);

            if (layout === 'tiled') {
                const stepX = Math.max(180, textWidth + 90);
                const stepY = Math.max(140, fontSize * 3);
                for (let py = 40; py < height; py += stepY) {
                    for (let px = 20; px < width; px += stepX) {
                        page.drawText(label, {
                            x: px,
                            y: py,
                            size: fontSize * 0.65,
                            font,
                            color: rgbColor,
                            opacity,
                            rotate: degrees(rotation),
                        });
                    }
                }
            } else {
                let x = (width - textWidth) / 2;
                let y = height / 2 - fontSize / 2;
                if (layout === 'top-left') {
                    x = 40;
                    y = height - fontSize - 40;
                } else if (layout === 'bottom-right') {
                    x = Math.max(20, width - textWidth - 40);
                    y = 40;
                }
                page.drawText(label, {
                    x,
                    y,
                    size: fontSize,
                    font,
                    color: rgbColor,
                    opacity,
                    rotate: degrees(layout === 'center' || layout === 'diagonal' ? rotation : 0),
                });
            }
        } else if (embeddedImg) {
            const drawW = width * imageScale;
            const drawH = (embeddedImg.height / embeddedImg.width) * drawW;

            if (layout === 'tiled') {
                const stepX = drawW + 60;
                const stepY = drawH + 60;
                for (let py = 30; py < height; py += stepY) {
                    for (let px = 30; px < width; px += stepX) {
                        page.drawImage(embeddedImg, {
                            x: px,
                            y: py,
                            width: drawW * 0.6,
                            height: drawH * 0.6,
                            opacity,
                            rotate: degrees(rotation),
                        });
                    }
                }
            } else {
                let x = (width - drawW) / 2;
                let y = (height - drawH) / 2;
                if (layout === 'top-left') {
                    x = 32;
                    y = height - drawH - 32;
                } else if (layout === 'bottom-right') {
                    x = width - drawW - 32;
                    y = 32;
                }
                page.drawImage(embeddedImg, {
                    x,
                    y,
                    width: drawW,
                    height: drawH,
                    opacity,
                    rotate: degrees(layout === 'center' || layout === 'diagonal' ? rotation : 0),
                });
            }
        }
    }

    return await pdfDoc.save();
}

export async function cropPdfPages(pdfBytes, { topRatio, rightRatio, bottomRatio, leftRatio, applyToAll, pageIndex }) {
    const pdfDoc = await PDFDocument.load(pdfBytes);
    const pages = pdfDoc.getPages();

    pages.forEach((page, idx) => {
        if (!applyToAll && idx !== pageIndex) return;
        const { width, height } = page.getSize();
        const x = leftRatio * width;
        const y = bottomRatio * height;
        const w = Math.max(20, width * (1 - leftRatio - rightRatio));
        const h = Math.max(20, height * (1 - topRatio - bottomRatio));
        page.setCropBox(x, y, w, h);
        page.setMediaBox(x, y, w, h);
    });

    return await pdfDoc.save();
}

// ---------------------------------------------------------------------------
// 5. Convert To / From PDF
// ---------------------------------------------------------------------------

const PAGE_DIMENSIONS = {
    a4: [595.28, 841.89],
    letter: [612, 792],
};

export async function imagesToPdf(files, { pageSize = 'a4', orientation = 'portrait', margin = 24, onProgress = null } = {}) {
    const pdfDoc = await PDFDocument.create();
    const total = files.length;

    for (let i = 0; i < total; i++) {
        const { kind, bytes } = await normalizeImageFileForPdf(files[i]);
        const embedded = kind === 'jpg'
            ? await pdfDoc.embedJpg(bytes)
            : await pdfDoc.embedPng(bytes);

        let pageW;
        let pageH;

        if (pageSize === 'fit') {
            pageW = embedded.width + margin * 2;
            pageH = embedded.height + margin * 2;
        } else {
            const [baseW, baseH] = PAGE_DIMENSIONS[pageSize] || PAGE_DIMENSIONS.a4;
            const useLandscape = orientation === 'landscape'
                || (orientation === 'auto' && embedded.width > embedded.height);
            pageW = useLandscape ? baseH : baseW;
            pageH = useLandscape ? baseW : baseH;
        }

        const page = pdfDoc.addPage([pageW, pageH]);
        const availW = Math.max(20, pageW - margin * 2);
        const availH = Math.max(20, pageH - margin * 2);
        const scale = Math.min(availW / embedded.width, availH / embedded.height);
        const drawW = embedded.width * scale;
        const drawH = embedded.height * scale;

        page.drawImage(embedded, {
            x: (pageW - drawW) / 2,
            y: (pageH - drawH) / 2,
            width: drawW,
            height: drawH,
        });

        if (onProgress) onProgress(Math.round(((i + 1) / total) * 100));
    }

    return await pdfDoc.save();
}

export async function pdfToImages(pdfBytes, { format = 'jpeg', scale = 2, quality = 0.92, pageNumbers = null, baseName = 'page', onProgress = null } = {}) {
    const pdfJsDoc = await loadPdfJsDocument(pdfBytes);
    const allPages = Array.from({ length: pdfJsDoc.numPages }, (_, i) => i + 1);
    const targets = pageNumbers && pageNumbers.length > 0 ? pageNumbers : allPages;
    const mime = format === 'png' ? 'image/png' : 'image/jpeg';
    const ext = format === 'png' ? 'png' : 'jpg';

    const results = [];
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');

    for (let idx = 0; idx < targets.length; idx++) {
        const pNum = targets[idx];
        const page = await pdfJsDoc.getPage(pNum);
        const viewport = page.getViewport({ scale });

        canvas.width = Math.floor(viewport.width);
        canvas.height = Math.floor(viewport.height);
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        await page.render({ canvasContext: ctx, viewport }).promise;

        const dataUrl = canvas.toDataURL(mime, quality);
        const blob = await (await fetch(dataUrl)).blob();

        results.push({
            pageNumber: pNum,
            dataUrl,
            blob,
            filename: `${baseName}-page-${String(pNum).padStart(2, '0')}.${ext}`,
        });

        if (onProgress) onProgress(Math.round(((idx + 1) / targets.length) * 100));
    }

    await pdfJsDoc.destroy();
    return results;
}

export async function packBlobsAsZip(items, zipName = 'images.zip') {
    const zip = new JSZip();
    items.forEach((item) => {
        zip.file(item.filename, item.blob);
    });
    const blob = await zip.generateAsync({ type: 'blob' });
    return { blob, filename: zipName };
}

export function textToCleanPdfBytes(text, { title = 'Document', pageSize = 'a4', margin = 48, fontSize = 11 } = {}) {
    const doc = new jsPDF({
        orientation: 'portrait',
        unit: 'pt',
        format: pageSize === 'letter' ? 'letter' : 'a4',
    });

    const pageW = doc.internal.pageSize.getWidth();
    const pageH = doc.internal.pageSize.getHeight();
    const maxW = pageW - margin * 2;
    const lineHeight = fontSize * 1.45;

    let cursorY = margin;

    if (title && title.trim()) {
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(fontSize + 5);
        doc.text(title.trim(), margin, cursorY);
        cursorY += lineHeight * 1.6;
    }

    doc.setFont('helvetica', 'normal');
    doc.setFontSize(fontSize);

    const paragraphs = (text || '').split(/\r?\n/);
    for (const para of paragraphs) {
        if (!para.trim()) {
            cursorY += lineHeight * 0.7;
            if (cursorY > pageH - margin) {
                doc.addPage();
                cursorY = margin;
            }
            continue;
        }
        const wrapped = doc.splitTextToSize(para, maxW);
        for (const line of wrapped) {
            if (cursorY > pageH - margin) {
                doc.addPage();
                cursorY = margin;
            }
            doc.text(line, margin, cursorY);
            cursorY += lineHeight;
        }
    }

    return new Uint8Array(doc.output('arraybuffer'));
}

export async function htmlToPdfBytes(htmlContent, { pageSize = 'a4', margin = 36 } = {}) {
    // Strip unsafe tags while preserving readable structure for clean PDF rendering
    const container = document.createElement('div');
    container.innerHTML = htmlContent;
    container.querySelectorAll('script, style, iframe, object').forEach((el) => el.remove());

    const plainBlocks = [];
    const walk = (node) => {
        if (node.nodeType === Node.TEXT_NODE) {
            const val = node.textContent.replace(/\s+/g, ' ');
            if (val.trim()) plainBlocks.push(val.trim());
            return;
        }
        if (node.nodeType !== Node.ELEMENT_NODE) return;
        const tag = node.tagName.toLowerCase();
        if (['h1', 'h2', 'h3', 'h4', 'p', 'li', 'tr', 'div', 'blockquote'].includes(tag)) {
            const text = (node.innerText || node.textContent || '').trim();
            if (text) {
                plainBlocks.push({ tag, text });
                return;
            }
        }
        node.childNodes.forEach(walk);
    };
    walk(container);

    const doc = new jsPDF({
        orientation: 'portrait',
        unit: 'pt',
        format: pageSize === 'letter' ? 'letter' : 'a4',
    });

    const pageW = doc.internal.pageSize.getWidth();
    const pageH = doc.internal.pageSize.getHeight();
    const maxW = pageW - margin * 2;
    let cursorY = margin;

    for (const block of plainBlocks) {
        const isObj = typeof block === 'object';
        const tag = isObj ? block.tag : 'p';
        const text = isObj ? block.text : block;

        let fontSize = 11;
        let bold = false;
        let extraGap = 6;

        if (tag === 'h1') {
            fontSize = 20;
            bold = true;
            extraGap = 12;
        } else if (tag === 'h2') {
            fontSize = 16;
            bold = true;
            extraGap = 10;
        } else if (tag === 'h3' || tag === 'h4') {
            fontSize = 13;
            bold = true;
            extraGap = 8;
        }

        const prefix = tag === 'li' ? '• ' : '';
        doc.setFont('helvetica', bold ? 'bold' : 'normal');
        doc.setFontSize(fontSize);

        const lineHeight = fontSize * 1.45;
        const lines = doc.splitTextToSize(prefix + text, maxW);
        for (const line of lines) {
            if (cursorY > pageH - margin) {
                doc.addPage();
                cursorY = margin;
            }
            doc.text(line, margin, cursorY);
            cursorY += lineHeight;
        }
        cursorY += extraGap;
    }

    return new Uint8Array(doc.output('arraybuffer'));
}

export async function extractPdfTextByPage(pdfBytes, onProgress = null) {
    const pdfJsDoc = await loadPdfJsDocument(pdfBytes);
    const total = pdfJsDoc.numPages;
    const pages = [];

    for (let i = 1; i <= total; i++) {
        const page = await pdfJsDoc.getPage(i);
        const content = await page.getTextContent();
        let lastY = null;
        const lines = [];
        let currentLine = [];

        for (const item of content.items) {
            if (!('str' in item)) continue;
            const y = item.transform ? Math.round(item.transform[5]) : null;
            if (lastY !== null && y !== null && Math.abs(y - lastY) > 4) {
                lines.push(currentLine.join(' ').trim());
                currentLine = [];
            }
            if (item.str.trim()) {
                currentLine.push(item.str);
            }
            lastY = y;
        }
        if (currentLine.length > 0) {
            lines.push(currentLine.join(' ').trim());
        }

        pages.push({
            pageNumber: i,
            text: lines.filter(Boolean).join('\n'),
        });

        if (onProgress) onProgress(Math.round((i / total) * 100));
    }

    await pdfJsDoc.destroy();
    return pages;
}

function escapeXml(str) {
    return (str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&apos;');
}

/**
 * Generate a real OpenXML .docx Blob in the browser from extracted PDF pages.
 */
export async function buildDocxFromPages(pagesText) {
    const zip = new JSZip();

    zip.file(
        '[Content_Types].xml',
        `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
</Types>`
    );

    zip.file(
        '_rels/.rels',
        `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>`
    );

    const bodyParts = [];
    pagesText.forEach((p, idx) => {
        const lines = (p.text || '').split(/\r?\n/);
        lines.forEach((line) => {
            bodyParts.push(`<w:p><w:r><w:t xml:space="preserve">${escapeXml(line)}</w:t></w:r></w:p>`);
        });
        if (idx < pagesText.length - 1) {
            bodyParts.push('<w:p><w:r><w:br w:type="page"/></w:r></w:p>');
        }
    });

    zip.file(
        'word/document.xml',
        `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:body>
    ${bodyParts.join('\n    ')}
    <w:sectPr/>
  </w:body>
</w:document>`
    );

    return await zip.generateAsync({
        type: 'blob',
        mimeType: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    });
}

/**
 * Browser-side extraction of readable paragraphs from a .docx archive via JSZip.
 */
export async function extractDocxToText(file) {
    const zip = await JSZip.loadAsync(file);
    const docXml = zip.file('word/document.xml');
    if (!docXml) {
        throw new Error('Could not find word/document.xml inside this .docx file.');
    }
    const xmlStr = await docXml.async('string');
    const parser = new DOMParser();
    const xmlDoc = parser.parseFromString(xmlStr, 'application/xml');
    const paragraphs = Array.from(xmlDoc.getElementsByTagName('w:p'));

    return paragraphs
        .map((p) => {
            const texts = Array.from(p.getElementsByTagName('w:t'));
            return texts.map((t) => t.textContent).join('');
        })
        .join('\n');
}

// ---------------------------------------------------------------------------
// 6. Security Tools (Protect PDF & Unlock PDF via @cantoo/pdf-lib)
// ---------------------------------------------------------------------------

export async function protectPdf(pdfBytes, { userPassword, ownerPassword = '', allowPrinting = true, allowCopying = false, allowModifying = false }) {
    const pdfDoc = await CantooPDFDocument.load(pdfBytes);
    await pdfDoc.encrypt({
        userPassword,
        ownerPassword: ownerPassword || userPassword,
        permissions: {
            printing: allowPrinting ? 'highResolution' : 'none',
            modifying: Boolean(allowModifying),
            copying: Boolean(allowCopying),
            annotating: Boolean(allowModifying),
            fillingForms: true,
            contentAccessibility: true,
            documentAssembly: Boolean(allowModifying),
        },
    });
    return await pdfDoc.save();
}

export async function unlockPdf(pdfBytes, password) {
    const decrypted = await CantooPDFDocument.load(pdfBytes, { password });
    const cleanOut = await CantooPDFDocument.create();
    const copied = await cleanOut.copyPages(decrypted, decrypted.getPageIndices());
    copied.forEach((p) => cleanOut.addPage(p));
    return await cleanOut.save();
}
