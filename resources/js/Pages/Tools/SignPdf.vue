<script setup>
import { ref, computed, nextTick, onBeforeUnmount } from 'vue';
import {
    PenTool,
    Type,
    Calendar,
    Check,
    Plus,
    Trash2,
    ZoomIn,
    ZoomOut,
    ChevronLeft,
    ChevronRight,
    RotateCw,
    Copy,
} from 'lucide-vue-next';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import SignatureCreatorModal from '@/Components/SignatureCreatorModal.vue';
import {
    readFileAsUint8Array,
    imageFileToPdfBytes,
    loadPdfJsDocument,
    renderPdfPageToCanvas,
    signPdfDocument,
    saveBytesAsDownload,
} from '@/utils/pdfTools';

const props = defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const file = ref(null);
const pdfBytes = ref(null);
let pdfJsDoc = null;

const totalPages = ref(0);
const currentPage = ref(1);
const zoomScale = ref(1.25);
const pageCanvasRef = ref(null);

// Saved reusable signature & initials
const savedSignatureUrl = ref('');
const savedInitialsUrl = ref('');
const creatorOpen = ref(false);
const creatorMode = ref('Signature'); // 'Signature' | 'Initials'

// Placed overlays across all pages
const overlays = ref([]);
const selectedId = ref(null);
const nextOverlayId = ref(1);

// Workspace state
const processing = ref(false);
const progress = ref(0);
const completed = ref(false);
const resultBytes = ref(null);
const resultFilename = ref('');
const errorMessage = ref('');

const selectedOverlay = computed(() => overlays.value.find((o) => o.id === selectedId.value) || null);
const currentPageOverlays = computed(() => overlays.value.filter((o) => o.pageIndex === currentPage.value - 1));

async function onFilesSelected(files) {
    const picked = files[0];
    if (!picked) return;
    errorMessage.value = '';
    file.value = picked;

    try {
        if ((picked.type || '').startsWith('image/')) {
            pdfBytes.value = await imageFileToPdfBytes(picked);
        } else {
            pdfBytes.value = await readFileAsUint8Array(picked);
        }

        if (pdfJsDoc) {
            await pdfJsDoc.destroy();
        }
        pdfJsDoc = await loadPdfJsDocument(pdfBytes.value);
        totalPages.value = pdfJsDoc.numPages;
        currentPage.value = 1;
        overlays.value = [];
        selectedId.value = null;

        await nextTick();
        await renderCurrentPage();
    } catch (err) {
        errorMessage.value = err?.message || 'Could not load document. Ensure it is an unencrypted PDF or valid image.';
        file.value = null;
        pdfBytes.value = null;
    }
}

async function renderCurrentPage() {
    if (!pdfJsDoc || !pageCanvasRef.value) return;
    await renderPdfPageToCanvas(pdfJsDoc, currentPage.value, pageCanvasRef.value, zoomScale.value);
}

async function changePage(delta) {
    const target = currentPage.value + delta;
    if (target < 1 || target > totalPages.value) return;
    currentPage.value = target;
    selectedId.value = null;
    await nextTick();
    await renderCurrentPage();
}

async function adjustZoom(delta) {
    zoomScale.value = Math.max(0.6, Math.min(2.4, Number((zoomScale.value + delta).toFixed(2))));
    await renderCurrentPage();
}

function openCreator(mode) {
    creatorMode.value = mode;
    creatorOpen.value = true;
}

function onCreatorSave(dataUrl) {
    if (creatorMode.value === 'Initials') {
        savedInitialsUrl.value = dataUrl;
        placeOverlay('initials', dataUrl);
    } else {
        savedSignatureUrl.value = dataUrl;
        placeOverlay('signature', dataUrl);
    }
}

function placeOverlay(type, dataUrl = '') {
    if (!pdfBytes.value) return;

    const id = nextOverlayId.value++;
    const todayStr = new Date().toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: '2-digit',
    });

    const defaults = {
        signature: { w: 0.28, h: 0.09, text: '', fontSize: 14, color: '#0f172a' },
        initials: { w: 0.14, h: 0.07, text: '', fontSize: 14, color: '#0f172a' },
        date: { w: 0.18, h: 0.045, text: todayStr, fontSize: 13, color: '#0f172a' },
        text: { w: 0.24, h: 0.05, text: 'Type text here', fontSize: 14, color: '#0f172a' },
        checkmark: { w: 0.055, h: 0.045, text: '✓', fontSize: 18, color: '#059669' },
    };

    const cfg = defaults[type] || defaults.text;

    const item = {
        id,
        type,
        pageIndex: currentPage.value - 1,
        xRatio: 0.36,
        yRatio: 0.42,
        widthRatio: cfg.w,
        heightRatio: cfg.h,
        rotation: 0,
        dataUrl,
        text: cfg.text,
        fontSize: cfg.fontSize,
        color: cfg.color,
        bold: type === 'date',
    };

    overlays.value.push(item);
    selectedId.value = id;
}

function duplicateToAllPages(item) {
    for (let p = 0; p < totalPages.value; p++) {
        if (p === item.pageIndex) continue;
        overlays.value.push({
            ...item,
            id: nextOverlayId.value++,
            pageIndex: p,
        });
    }
}

function deleteOverlay(id) {
    overlays.value = overlays.value.filter((o) => o.id !== id);
    if (selectedId.value === id) selectedId.value = null;
}

// Unified Mouse + Touch Drag / Resize / Rotate Handlers
const stageRef = ref(null);
let interaction = null;

function startInteraction(event, item, mode) {
    event.preventDefault();
    event.stopPropagation();
    selectedId.value = item.id;

    const rect = stageRef.value.getBoundingClientRect();
    const clientX = event.clientX;
    const clientY = event.clientY;

    interaction = {
        mode, // 'move' | 'resize' | 'rotate'
        item,
        startX: clientX,
        startY: clientY,
        origXRatio: item.xRatio,
        origYRatio: item.yRatio,
        origWRatio: item.widthRatio,
        origHRatio: item.heightRatio,
        stageWidth: rect.width,
        stageHeight: rect.height,
        centerX: rect.left + (item.xRatio + item.widthRatio / 2) * rect.width,
        centerY: rect.top + (item.yRatio + item.heightRatio / 2) * rect.height,
    };

    window.addEventListener('pointermove', onPointerMove);
    window.addEventListener('pointerup', onPointerUp);
}

function onPointerMove(event) {
    if (!interaction) return;
    const { mode, item, startX, startY, origXRatio, origYRatio, origWRatio, origHRatio, stageWidth, stageHeight, centerX, centerY } = interaction;

    if (mode === 'move') {
        const dx = (event.clientX - startX) / stageWidth;
        const dy = (event.clientY - startY) / stageHeight;
        item.xRatio = Math.max(0, Math.min(1 - item.widthRatio, origXRatio + dx));
        item.yRatio = Math.max(0, Math.min(1 - item.heightRatio, origYRatio + dy));
    } else if (mode === 'resize') {
        const dx = (event.clientX - startX) / stageWidth;
        const dy = (event.clientY - startY) / stageHeight;
        item.widthRatio = Math.max(0.04, Math.min(0.85, origWRatio + dx));
        item.heightRatio = Math.max(0.03, Math.min(0.5, origHRatio + dy));
    } else if (mode === 'rotate') {
        const angleRad = Math.atan2(event.clientY - centerY, event.clientX - centerX);
        item.rotation = Math.round((angleRad * 180) / Math.PI + 90);
    }
}

function onPointerUp() {
    interaction = null;
    window.removeEventListener('pointermove', onPointerMove);
    window.removeEventListener('pointerup', onPointerUp);
}

onBeforeUnmount(async () => {
    onPointerUp();
    if (pdfJsDoc) await pdfJsDoc.destroy();
});

async function handleSignAndDownload() {
    if (!pdfBytes.value || overlays.value.length === 0) return;
    processing.value = true;
    progress.value = 35;
    errorMessage.value = '';

    try {
        const signed = await signPdfDocument(pdfBytes.value, overlays.value);
        progress.value = 100;
        const base = (file.value?.name || 'document').replace(/\.[^.]+$/, '');
        resultBytes.value = signed;
        resultFilename.value = `${base}-signed.pdf`;
        saveBytesAsDownload(signed, resultFilename.value);
        completed.value = true;
    } catch (err) {
        errorMessage.value = err?.message || 'Failed to embed signatures into PDF.';
    } finally {
        processing.value = false;
    }
}

function downloadAgain() {
    if (resultBytes.value) {
        saveBytesAsDownload(resultBytes.value, resultFilename.value);
    }
}

async function resetTool() {
    completed.value = false;
    file.value = null;
    pdfBytes.value = null;
    overlays.value = [];
    selectedId.value = null;
    resultBytes.value = null;
    if (pdfJsDoc) {
        await pdfJsDoc.destroy();
        pdfJsDoc = null;
    }
}
</script>

<template>
    <ToolWorkspace
        :tool="tool"
        :next-actions="nextActions"
        :processing="processing"
        :progress="progress"
        progress-label="Embedding signatures..."
        :can-process="Boolean(pdfBytes) && overlays.length > 0"
        process-label="Sign & Download PDF"
        :completed="completed"
        :result-summary="`Embedded ${overlays.length} element(s) across ${totalPages} page(s) locally in your browser.`"
        :error-message="errorMessage"
        wide-workspace
        @process="handleSignAndDownload"
        @download-again="downloadAgain"
        @reset="resetTool"
    >
        <template #main>
            <FileUploader
                v-if="!pdfBytes"
                accept=".pdf,application/pdf,image/png,image/jpeg,image/webp"
                title="Drop a PDF or image document to sign"
                subtitle="Supports PDF contracts, forms, PNG, JPG, and WebP scans"
                @files-selected="onFilesSelected"
            />

            <div v-else class="space-y-4">
                <!-- Canvas Top Toolbar -->
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-2.5 shadow-2xs">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            :disabled="currentPage <= 1"
                            @click="changePage(-1)"
                            class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-100 disabled:opacity-40"
                        >
                            <ChevronLeft class="h-4 w-4" />
                        </button>
                        <span class="text-xs font-semibold text-slate-700">
                            Page {{ currentPage }} / {{ totalPages }}
                        </span>
                        <button
                            type="button"
                            :disabled="currentPage >= totalPages"
                            @click="changePage(1)"
                            class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-100 disabled:opacity-40"
                        >
                            <ChevronRight class="h-4 w-4" />
                        </button>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            @click="adjustZoom(-0.2)"
                            class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-100"
                            title="Zoom Out"
                        >
                            <ZoomOut class="h-4 w-4" />
                        </button>
                        <span class="w-12 text-center text-xs font-semibold text-slate-600">{{ Math.round(zoomScale * 100) }}%</span>
                        <button
                            type="button"
                            @click="adjustZoom(0.2)"
                            class="rounded-lg border border-slate-200 p-1.5 text-slate-600 hover:bg-slate-100"
                            title="Zoom In"
                        >
                            <ZoomIn class="h-4 w-4" />
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="resetTool"
                        class="text-xs font-semibold text-rose-600 hover:underline"
                    >
                        Change File
                    </button>
                </div>

                <!-- Interactive Page Stage -->
                <div class="flex justify-center overflow-auto rounded-2xl border border-slate-200 bg-slate-200/70 p-4 sm:p-6">
                    <div
                        ref="stageRef"
                        class="relative inline-block select-none bg-white shadow-xl"
                        @click="selectedId = null"
                    >
                        <canvas ref="pageCanvasRef" class="block"></canvas>

                        <!-- Draggable / Resizable / Rotatable Overlays -->
                        <div
                            v-for="item in currentPageOverlays"
                            :key="item.id"
                            @pointerdown="startInteraction($event, item, 'move')"
                            @click.stop="selectedId = item.id"
                            class="absolute touch-none cursor-move transition-shadow"
                            :class="
                                selectedId === item.id
                                    ? 'ring-2 ring-indigo-600 bg-indigo-50/15'
                                    : 'hover:ring-1 hover:ring-indigo-400'
                            "
                            :style="{
                                left: `${item.xRatio * 100}%`,
                                top: `${item.yRatio * 100}%`,
                                width: `${item.widthRatio * 100}%`,
                                height: `${item.heightRatio * 100}%`,
                                transform: `rotate(${item.rotation}deg)`,
                            }"
                        >
                            <!-- Signature / Initials Image -->
                            <img
                                v-if="item.type === 'signature' || item.type === 'initials'"
                                :src="item.dataUrl"
                                class="h-full w-full object-contain pointer-events-none"
                                alt="Signature overlay"
                            />

                            <!-- Checkmark -->
                            <div
                                v-else-if="item.type === 'checkmark'"
                                class="flex h-full w-full items-center justify-center font-bold pointer-events-none"
                                :style="{ color: item.color, fontSize: '1.5rem' }"
                            >
                                ✓
                            </div>

                            <!-- Date Stamp / Text Field -->
                            <div
                                v-else
                                class="flex h-full w-full items-center px-1.5 leading-tight pointer-events-none overflow-hidden whitespace-nowrap"
                                :style="{
                                    color: item.color,
                                    fontSize: `${item.fontSize * (zoomScale / 1.25)}px`,
                                    fontWeight: item.bold ? 700 : 500,
                                }"
                            >
                                {{ item.text }}
                            </div>

                            <!-- Selection Handles (Rotate, Resize, Delete) -->
                            <template v-if="selectedId === item.id">
                                <button
                                    type="button"
                                    @pointerdown.stop="startInteraction($event, item, 'rotate')"
                                    class="absolute -top-7 left-1/2 flex h-6 w-6 -translate-x-1/2 items-center justify-center rounded-full bg-indigo-600 text-white shadow cursor-grab"
                                    title="Drag to Rotate"
                                >
                                    <RotateCw class="h-3 w-3" />
                                </button>

                                <button
                                    type="button"
                                    @pointerdown.stop="deleteOverlay(item.id)"
                                    class="absolute -right-2.5 -top-2.5 flex h-5 w-5 items-center justify-center rounded-full bg-red-600 text-white shadow hover:bg-red-700"
                                    title="Delete"
                                >
                                    <Trash2 class="h-3 w-3" />
                                </button>

                                <div
                                    @pointerdown.stop="startInteraction($event, item, 'resize')"
                                    class="absolute -bottom-2 -right-2 h-4 w-4 cursor-nwse-resize rounded-sm border-2 border-white bg-indigo-600 shadow"
                                    title="Drag to Resize"
                                ></div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <template #sidebar>
            <div>
                <h2 class="text-sm font-bold text-slate-900">Signature &amp; Field Palette</h2>
                <p class="mt-0.5 text-xs text-slate-500">Click an element to place it on page {{ currentPage || 1 }}.</p>

                <div class="mt-3 grid grid-cols-1 gap-2">
                    <button
                        type="button"
                        :disabled="!pdfBytes"
                        @click="savedSignatureUrl ? placeOverlay('signature', savedSignatureUrl) : openCreator('Signature')"
                        class="flex items-center justify-between rounded-xl border border-rose-200 bg-rose-50/80 px-3.5 py-2.5 text-left text-xs font-bold text-rose-700 transition hover:bg-rose-100 disabled:opacity-40"
                    >
                        <span class="inline-flex items-center gap-2">
                            <PenTool class="h-4 w-4" />
                            {{ savedSignatureUrl ? 'Place My Signature' : 'Create Signature' }}
                        </span>
                        <Plus class="h-4 w-4" />
                    </button>

                    <button
                        v-if="savedSignatureUrl"
                        type="button"
                        @click="openCreator('Signature')"
                        class="text-left text-[11px] font-semibold text-indigo-600 hover:underline px-1"
                    >
                        Redraw / change signature
                    </button>

                    <button
                        type="button"
                        :disabled="!pdfBytes"
                        @click="savedInitialsUrl ? placeOverlay('initials', savedInitialsUrl) : openCreator('Initials')"
                        class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-left text-xs font-semibold text-slate-700 transition hover:bg-slate-100 disabled:opacity-40"
                    >
                        <span class="inline-flex items-center gap-2">
                            <PenTool class="h-4 w-4 text-indigo-600" />
                            {{ savedInitialsUrl ? 'Place Initials' : 'Create Initials' }}
                        </span>
                        <Plus class="h-4 w-4" />
                    </button>

                    <div class="grid grid-cols-3 gap-2 pt-1">
                        <button
                            type="button"
                            :disabled="!pdfBytes"
                            @click="placeOverlay('date')"
                            class="flex flex-col items-center gap-1 rounded-xl border border-slate-200 bg-white px-2 py-2.5 text-[11px] font-semibold text-slate-700 hover:border-indigo-300 hover:bg-indigo-50/40 disabled:opacity-40"
                        >
                            <Calendar class="h-4 w-4 text-indigo-600" />
                            Date
                        </button>
                        <button
                            type="button"
                            :disabled="!pdfBytes"
                            @click="placeOverlay('text')"
                            class="flex flex-col items-center gap-1 rounded-xl border border-slate-200 bg-white px-2 py-2.5 text-[11px] font-semibold text-slate-700 hover:border-indigo-300 hover:bg-indigo-50/40 disabled:opacity-40"
                        >
                            <Type class="h-4 w-4 text-indigo-600" />
                            Text
                        </button>
                        <button
                            type="button"
                            :disabled="!pdfBytes"
                            @click="placeOverlay('checkmark')"
                            class="flex flex-col items-center gap-1 rounded-xl border border-slate-200 bg-white px-2 py-2.5 text-[11px] font-semibold text-slate-700 hover:border-indigo-300 hover:bg-indigo-50/40 disabled:opacity-40"
                        >
                            <Check class="h-4 w-4 text-emerald-600" />
                            Check
                        </button>
                    </div>
                </div>
            </div>

            <!-- Selected Element Inspector -->
            <div v-if="selectedOverlay" class="space-y-3 border-t border-slate-100 pt-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold tracking-wide text-slate-500 uppercase">Selected Field</span>
                    <button
                        type="button"
                        @click="deleteOverlay(selectedOverlay.id)"
                        class="text-xs font-semibold text-red-600 hover:underline"
                    >
                        Remove
                    </button>
                </div>

                <div v-if="selectedOverlay.type === 'text' || selectedOverlay.type === 'date'" class="space-y-2">
                    <label class="block text-xs font-medium text-slate-600">Text Content</label>
                    <input
                        v-model="selectedOverlay.text"
                        type="text"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-900 focus:border-indigo-500 focus:outline-none"
                    />
                    <div class="flex items-center gap-2">
                        <label class="text-xs text-slate-600">Size</label>
                        <input
                            v-model.number="selectedOverlay.fontSize"
                            type="range"
                            min="10"
                            max="32"
                            class="flex-1"
                        />
                        <span class="w-8 text-right text-xs font-semibold">{{ selectedOverlay.fontSize }}</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600">Rotation ({{ selectedOverlay.rotation }}°)</label>
                    <input
                        v-model.number="selectedOverlay.rotation"
                        type="range"
                        min="-180"
                        max="180"
                        class="mt-1 w-full"
                    />
                </div>

                <button
                    v-if="totalPages > 1"
                    type="button"
                    @click="duplicateToAllPages(selectedOverlay)"
                    class="flex w-full items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                >
                    <Copy class="h-3.5 w-3.5" />
                    Duplicate to All {{ totalPages }} Pages
                </button>
            </div>

            <div class="border-t border-slate-100 pt-3 text-xs text-slate-500">
                Placed elements: <span class="font-bold text-slate-800">{{ overlays.length }}</span>
            </div>
        </template>
    </ToolWorkspace>

    <SignatureCreatorModal
        :open="creatorOpen"
        :mode-label="creatorMode"
        @close="creatorOpen = false"
        @save="onCreatorSave"
    />
</template>
