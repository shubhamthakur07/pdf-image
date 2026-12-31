<script setup>
import { ref, nextTick, onBeforeUnmount } from 'vue';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import {
    readFileAsUint8Array,
    loadPdfJsDocument,
    renderPdfPageToCanvas,
    cropPdfPages,
    saveBytesAsDownload,
} from '@/utils/pdfTools';

defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const file = ref(null);
const pdfBytes = ref(null);
let pdfJsDoc = null;
const totalPages = ref(0);
const currentPage = ref(1);
const pageCanvasRef = ref(null);
const stageRef = ref(null);

// Normalized trim margins (0 to 0.45)
const topTrim = ref(0.06);
const rightTrim = ref(0.06);
const bottomTrim = ref(0.06);
const leftTrim = ref(0.06);
const applyToAll = ref(true);

const processing = ref(false);
const progress = ref(0);
const completed = ref(false);
const resultBytes = ref(null);
const resultFilename = ref('');
const errorMessage = ref('');

async function onFilesSelected(files) {
    const picked = files[0];
    if (!picked) return;
    file.value = picked;
    errorMessage.value = '';
    try {
        pdfBytes.value = await readFileAsUint8Array(picked);
        if (pdfJsDoc) await pdfJsDoc.destroy();
        pdfJsDoc = await loadPdfJsDocument(pdfBytes.value);
        totalPages.value = pdfJsDoc.numPages;
        currentPage.value = 1;
        await nextTick();
        await renderPdfPageToCanvas(pdfJsDoc, 1, pageCanvasRef.value, 1.2);
    } catch {
        errorMessage.value = 'Could not load PDF.';
    }
}

async function changePage(delta) {
    const target = currentPage.value + delta;
    if (target < 1 || target > totalPages.value) return;
    currentPage.value = target;
    await nextTick();
    await renderPdfPageToCanvas(pdfJsDoc, target, pageCanvasRef.value, 1.2);
}

// Dragging crop handles on canvas
let activeHandle = null;
function startHandleDrag(e, handle) {
    e.preventDefault();
    activeHandle = handle;
    window.addEventListener('pointermove', onHandleMove);
    window.addEventListener('pointerup', onHandleUp);
}

function onHandleMove(e) {
    if (!activeHandle || !stageRef.value) return;
    const rect = stageRef.value.getBoundingClientRect();
    const rx = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
    const ry = Math.max(0, Math.min(1, (e.clientY - rect.top) / rect.height));

    if (activeHandle === 'tl' || activeHandle === 'left') {
        leftTrim.value = Number(Math.min(0.85 - rightTrim.value, rx).toFixed(3));
    }
    if (activeHandle === 'tl' || activeHandle === 'top') {
        topTrim.value = Number(Math.min(0.85 - bottomTrim.value, ry).toFixed(3));
    }
    if (activeHandle === 'br' || activeHandle === 'right') {
        rightTrim.value = Number(Math.min(0.85 - leftTrim.value, 1 - rx).toFixed(3));
    }
    if (activeHandle === 'br' || activeHandle === 'bottom') {
        bottomTrim.value = Number(Math.min(0.85 - topTrim.value, 1 - ry).toFixed(3));
    }
}

function onHandleUp() {
    activeHandle = null;
    window.removeEventListener('pointermove', onHandleMove);
    window.removeEventListener('pointerup', onHandleUp);
}

onBeforeUnmount(async () => {
    onHandleUp();
    if (pdfJsDoc) await pdfJsDoc.destroy();
});

async function handleProcess() {
    processing.value = true;
    progress.value = 50;
    try {
        const out = await cropPdfPages(pdfBytes.value, {
            topRatio: topTrim.value,
            rightRatio: rightTrim.value,
            bottomRatio: bottomTrim.value,
            leftRatio: leftTrim.value,
            applyToAll: applyToAll.value,
            pageIndex: currentPage.value - 1,
        });
        progress.value = 100;
        const base = (file.value?.name || 'document').replace(/\.pdf$/i, '');
        resultBytes.value = out;
        resultFilename.value = `${base}-cropped.pdf`;
        saveBytesAsDownload(out, resultFilename.value);
        completed.value = true;
    } catch (err) {
        errorMessage.value = err?.message || 'Failed to crop PDF.';
    } finally {
        processing.value = false;
    }
}

async function resetTool() {
    completed.value = false;
    file.value = null;
    pdfBytes.value = null;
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
        progress-label="Cropping PDF margins..."
        :can-process="Boolean(pdfBytes)"
        process-label="Crop & Download PDF"
        :completed="completed"
        :result-summary="applyToAll ? 'Cropped margins uniformly across all pages.' : `Cropped margins on page ${currentPage}.`"
        :error-message="errorMessage"
        wide-workspace
        @process="handleProcess"
        @download-again="saveBytesAsDownload(resultBytes, resultFilename)"
        @reset="resetTool"
    >
        <template #main>
            <FileUploader
                v-if="!pdfBytes"
                title="Drop a PDF to crop page margins"
                subtitle="Drag the visual crop box to trim unwanted borders"
                @files-selected="onFilesSelected"
            />
            <div v-else class="space-y-3">
                <div class="flex items-center justify-between rounded-lg border border-[#E5E7EB] bg-white px-4 py-2 text-xs">
                    <div class="flex items-center gap-2">
                        <button type="button" :disabled="currentPage <= 1" @click="changePage(-1)" class="inline-flex min-h-[34px] min-w-[34px] items-center justify-center rounded-md border border-[#E5E7EB] disabled:opacity-40">
                            <ChevronLeft class="h-4 w-4" />
                        </button>
                        <span class="font-semibold text-[#1A1D21]">Page {{ currentPage }} / {{ totalPages }}</span>
                        <button type="button" :disabled="currentPage >= totalPages" @click="changePage(1)" class="inline-flex min-h-[34px] min-w-[34px] items-center justify-center rounded-md border border-[#E5E7EB] disabled:opacity-40">
                            <ChevronRight class="h-4 w-4" />
                        </button>
                    </div>
                    <button type="button" @click="resetTool" class="font-semibold text-[#0F6E56] hover:underline">Change File</button>
                </div>

                <div class="flex justify-center overflow-auto rounded-lg border border-[#E5E7EB] bg-[#F3F4F6] p-4">
                    <div ref="stageRef" class="relative inline-block select-none border border-[#D1D5DB] bg-white shadow-sm">
                        <canvas ref="pageCanvasRef" class="block"></canvas>

                        <!-- Dimmed outer areas + active crop window -->
                        <div
                            class="absolute border-2 border-[#0F6E56] bg-[#0F6E56]/5 shadow-[0_0_0_9999px_rgba(26,29,33,0.35)]"
                            :style="{
                                top: `${topTrim * 100}%`,
                                right: `${rightTrim * 100}%`,
                                bottom: `${bottomTrim * 100}%`,
                                left: `${leftTrim * 100}%`,
                            }"
                        >
                            <div
                                @pointerdown="startHandleDrag($event, 'tl')"
                                class="absolute -left-2 -top-2 h-4 w-4 cursor-nwse-resize rounded-sm border-2 border-white bg-[#0F6E56] shadow touch-none"
                            ></div>
                            <div
                                @pointerdown="startHandleDrag($event, 'br')"
                                class="absolute -bottom-2 -right-2 h-4 w-4 cursor-nwse-resize rounded-sm border-2 border-white bg-[#0F6E56] shadow touch-none"
                            ></div>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <template #sidebar>
            <div class="space-y-4">
                <h2 class="font-sans text-sm font-bold text-[#1A1D21]">Trim Margins (%)</h2>
                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div>
                        <label class="font-semibold text-[#5B6470]">Top ({{ Math.round(topTrim * 100) }}%)</label>
                        <input v-model.number="topTrim" type="range" min="0" max="0.45" step="0.01" class="mt-1 w-full accent-[#0F6E56]" />
                    </div>
                    <div>
                        <label class="font-semibold text-[#5B6470]">Bottom ({{ Math.round(bottomTrim * 100) }}%)</label>
                        <input v-model.number="bottomTrim" type="range" min="0" max="0.45" step="0.01" class="mt-1 w-full accent-[#0F6E56]" />
                    </div>
                    <div>
                        <label class="font-semibold text-[#5B6470]">Left ({{ Math.round(leftTrim * 100) }}%)</label>
                        <input v-model.number="leftTrim" type="range" min="0" max="0.45" step="0.01" class="mt-1 w-full accent-[#0F6E56]" />
                    </div>
                    <div>
                        <label class="font-semibold text-[#5B6470]">Right ({{ Math.round(rightTrim * 100) }}%)</label>
                        <input v-model.number="rightTrim" type="range" min="0" max="0.45" step="0.01" class="mt-1 w-full accent-[#0F6E56]" />
                    </div>
                </div>

                <label class="flex cursor-pointer items-center gap-2 rounded-md border border-[#E5E7EB] p-3 text-xs font-semibold text-[#1A1D21]">
                    <input v-model="applyToAll" type="checkbox" class="rounded border-[#D1D5DB] accent-[#0F6E56]" />
                    <span>Apply crop to all {{ totalPages || '' }} pages</span>
                </label>
            </div>
        </template>
    </ToolWorkspace>
</template>
