<script setup>
import { ref, computed } from 'vue';
import { Download } from 'lucide-vue-next';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import PdfThumbnailGrid from '@/Components/PdfThumbnailGrid.vue';
import {
    readFileAsUint8Array,
    renderPdfThumbnails,
    pdfToImages,
    packBlobsAsZip,
    saveBytesAsDownload,
} from '@/utils/pdfTools';

defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const file = ref(null);
const pdfBytes = ref(null);
const pages = ref([]);
const format = ref('jpeg'); // 'jpeg' | 'png'
const scale = ref(2);
const quality = ref(0.92);
const renderedImages = ref([]);

const processing = ref(false);
const progress = ref(0);
const completed = ref(false);
const resultPayload = ref(null);
const resultFilename = ref('');
const resultSummary = ref('');
const errorMessage = ref('');

const selectedPageNums = computed(() =>
    pages.value.filter((p) => p.selected).map((p) => p.pageNumber)
);

async function onFilesSelected(files) {
    const picked = files[0];
    if (!picked) return;
    file.value = picked;
    errorMessage.value = '';
    try {
        pdfBytes.value = await readFileAsUint8Array(picked);
        const thumbs = await renderPdfThumbnails(pdfBytes.value, { scale: 0.35 });
        pages.value = thumbs.map((t) => ({ ...t, id: t.pageNumber, selected: true }));
    } catch {
        errorMessage.value = 'Could not read PDF.';
    }
}

function toggleSelect(idx) {
    pages.value[idx].selected = !pages.value[idx].selected;
}

async function handleProcess() {
    if (!pdfBytes.value) return;
    processing.value = true;
    progress.value = 10;
    errorMessage.value = '';
    const baseName = (file.value?.name || 'document').replace(/\.pdf$/i, '');

    try {
        const imgs = await pdfToImages(pdfBytes.value, {
            format: format.value,
            scale: scale.value,
            quality: quality.value,
            pageNumbers: selectedPageNums.value,
            baseName,
            onProgress: (pct) => (progress.value = pct),
        });
        renderedImages.value = imgs;

        if (imgs.length === 1) {
            resultPayload.value = imgs[0].blob;
            resultFilename.value = imgs[0].filename;
            resultSummary.value = `Converted 1 PDF page to ${format.value.toUpperCase()}.`;
            saveBytesAsDownload(imgs[0].blob, imgs[0].filename, imgs[0].blob.type);
        } else {
            const zip = await packBlobsAsZip(imgs, `${baseName}-images.zip`);
            resultPayload.value = zip.blob;
            resultFilename.value = zip.filename;
            resultSummary.value = `Converted ${imgs.length} pages to ${format.value.toUpperCase()} packed in a ZIP archive.`;
            saveBytesAsDownload(zip.blob, zip.filename, 'application/zip');
        }
        completed.value = true;
    } catch (err) {
        errorMessage.value = err?.message || 'Conversion failed.';
    } finally {
        processing.value = false;
    }
}

function downloadSingle(img) {
    saveBytesAsDownload(img.blob, img.filename, img.blob.type);
}

function downloadAgain() {
    if (!resultPayload.value) return;
    saveBytesAsDownload(resultPayload.value, resultFilename.value, resultPayload.value.type);
}

function resetTool() {
    completed.value = false;
    file.value = null;
    pdfBytes.value = null;
    pages.value = [];
    renderedImages.value = [];
    resultPayload.value = null;
}
</script>

<template>
    <ToolWorkspace
        :tool="tool"
        :next-actions="nextActions"
        :processing="processing"
        :progress="progress"
        progress-label="Rendering high-res images..."
        :can-process="Boolean(pdfBytes) && selectedPageNums.length > 0"
        :process-label="selectedPageNums.length > 1 ? 'Convert & Download ZIP' : 'Convert & Download Image'"
        :completed="completed"
        :result-summary="resultSummary"
        :error-message="errorMessage"
        @process="handleProcess"
        @download-again="downloadAgain"
        @reset="resetTool"
    >
        <template #main>
            <FileUploader
                v-if="!pdfBytes"
                title="Drop a PDF to convert pages to JPG or PNG"
                subtitle="Select specific pages or export all pages as a ZIP"
                @files-selected="onFilesSelected"
            />

            <div v-else class="space-y-5">
                <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs">
                    <span class="font-semibold text-slate-800">Click pages to toggle selection ({{ selectedPageNums.length }} selected)</span>
                    <button type="button" @click="resetTool" class="font-semibold text-rose-600 hover:underline">Change File</button>
                </div>

                <PdfThumbnailGrid :pages="pages" selectable select-tone="indigo" @toggle-select="toggleSelect" />

                <!-- Individual Quick Downloads if rendered -->
                <div v-if="renderedImages.length > 0" class="rounded-2xl border border-slate-200 bg-white p-4">
                    <p class="mb-3 text-xs font-bold text-slate-700 uppercase">Individual Page Downloads</p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="img in renderedImages"
                            :key="img.pageNumber"
                            type="button"
                            @click="downloadSingle(img)"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-indigo-50 hover:text-indigo-700"
                        >
                            <Download class="h-3.5 w-3.5" />
                            {{ img.filename }}
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <template #sidebar>
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700">Image Format</label>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            @click="format = 'jpeg'"
                            class="rounded-xl border py-2 text-xs font-bold"
                            :class="format === 'jpeg' ? 'border-indigo-600 bg-indigo-50 text-indigo-700' : 'border-slate-200 text-slate-600'"
                        >
                            JPG
                        </button>
                        <button
                            type="button"
                            @click="format = 'png'"
                            class="rounded-xl border py-2 text-xs font-bold"
                            :class="format === 'png' ? 'border-indigo-600 bg-indigo-50 text-indigo-700' : 'border-slate-200 text-slate-600'"
                        >
                            PNG
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700">Resolution Scale</label>
                    <select v-model.number="scale" class="mt-1.5 w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <option :value="1">Standard (72 DPI · 1x)</option>
                        <option :value="2">High Quality (144 DPI · 2x)</option>
                        <option :value="3">Print Sharp (216 DPI · 3x)</option>
                    </select>
                </div>

                <div v-if="format === 'jpeg'">
                    <label class="block text-xs font-bold text-slate-700">JPG Quality ({{ Math.round(quality * 100) }}%)</label>
                    <input v-model.number="quality" type="range" min="0.5" max="1" step="0.02" class="mt-1 w-full" />
                </div>
            </div>
        </template>
    </ToolWorkspace>
</template>
