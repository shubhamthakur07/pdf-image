<script setup>
import { ref, computed, nextTick, onBeforeUnmount } from 'vue';
import { Type, Highlighter, Square, Circle, Minus, ImagePlus, Trash2, ChevronLeft, ChevronRight } from 'lucide-vue-next';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import {
    readFileAsUint8Array,
    loadPdfJsDocument,
    renderPdfPageToCanvas,
    applyAnnotationsToPdf,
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

const annotations = ref([]);
const selectedId = ref(null);
let nextId = 1;

const activeColor = ref('#ef4444');
const processing = ref(false);
const progress = ref(0);
const completed = ref(false);
const resultBytes = ref(null);
const resultFilename = ref('');
const errorMessage = ref('');

const currentAnnotations = computed(() => annotations.value.filter((a) => a.pageIndex === currentPage.value - 1));
const selectedItem = computed(() => annotations.value.find((a) => a.id === selectedId.value) || null);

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
        annotations.value = [];
        await nextTick();
        await renderPdfPageToCanvas(pdfJsDoc, 1, pageCanvasRef.value, 1.25);
    } catch {
        errorMessage.value = 'Could not load PDF.';
    }
}

async function changePage(delta) {
    const target = currentPage.value + delta;
    if (target < 1 || target > totalPages.value) return;
    currentPage.value = target;
    selectedId.value = null;
    await nextTick();
    await renderPdfPageToCanvas(pdfJsDoc, target, pageCanvasRef.value, 1.25);
}

function addAnnotation(type, extra = {}) {
    if (!pdfBytes.value) return;
    const defaults = {
        text: { w: 0.28, h: 0.06, text: 'Annotation text', fontSize: 16, color: activeColor.value },
        highlight: { w: 0.32, h: 0.045, color: '#fde047', opacity: 0.38 },
        rect: { w: 0.25, h: 0.14, color: activeColor.value, strokeWidth: 2, filled: false },
        circle: { w: 0.18, h: 0.14, color: activeColor.value, strokeWidth: 2, filled: false },
        line: { w: 0.28, h: 0.03, color: activeColor.value, strokeWidth: 3 },
        image: { w: 0.25, h: 0.18, dataUrl: '' },
    };

    const item = {
        id: nextId++,
        type,
        pageIndex: currentPage.value - 1,
        xRatio: 0.25,
        yRatio: 0.3,
        widthRatio: defaults[type].w,
        heightRatio: defaults[type].h,
        rotation: 0,
        ...defaults[type],
        ...extra,
    };
    annotations.value.push(item);
    selectedId.value = item.id;
}

function onImagePick(e) {
    const f = e.target.files?.[0];
    if (!f) return;
    const reader = new FileReader();
    reader.onload = () => addAnnotation('image', { dataUrl: reader.result });
    reader.readAsDataURL(f);
    e.target.value = '';
}

function deleteItem(id) {
    annotations.value = annotations.value.filter((a) => a.id !== id);
    if (selectedId.value === id) selectedId.value = null;
}

let dragState = null;
function startDrag(event, item, mode) {
    event.preventDefault();
    event.stopPropagation();
    selectedId.value = item.id;
    const rect = stageRef.value.getBoundingClientRect();
    dragState = {
        mode,
        item,
        startX: event.clientX,
        startY: event.clientY,
        origX: item.xRatio,
        origY: item.yRatio,
        origW: item.widthRatio,
        origH: item.heightRatio,
        sw: rect.width,
        sh: rect.height,
    };
    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', onUp);
}

function onMove(e) {
    if (!dragState) return;
    const { mode, item, startX, startY, origX, origY, origW, origH, sw, sh } = dragState;
    const dx = (e.clientX - startX) / sw;
    const dy = (e.clientY - startY) / sh;
    if (mode === 'move') {
        item.xRatio = Math.max(0, Math.min(1 - item.widthRatio, origX + dx));
        item.yRatio = Math.max(0, Math.min(1 - item.heightRatio, origY + dy));
    } else {
        item.widthRatio = Math.max(0.04, Math.min(0.9, origW + dx));
        item.heightRatio = Math.max(0.025, Math.min(0.7, origH + dy));
    }
}

function onUp() {
    dragState = null;
    window.removeEventListener('pointermove', onMove);
    window.removeEventListener('pointerup', onUp);
}

onBeforeUnmount(async () => {
    onUp();
    if (pdfJsDoc) await pdfJsDoc.destroy();
});

async function handleProcess() {
    processing.value = true;
    progress.value = 50;
    try {
        const out = await applyAnnotationsToPdf(pdfBytes.value, annotations.value);
        progress.value = 100;
        const base = (file.value?.name || 'document').replace(/\.pdf$/i, '');
        resultBytes.value = out;
        resultFilename.value = `${base}-edited.pdf`;
        saveBytesAsDownload(out, resultFilename.value);
        completed.value = true;
    } catch (err) {
        errorMessage.value = err?.message || 'Failed to save edited PDF.';
    } finally {
        processing.value = false;
    }
}

async function resetTool() {
    completed.value = false;
    file.value = null;
    pdfBytes.value = null;
    annotations.value = [];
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
        progress-label="Embedding annotations..."
        :can-process="Boolean(pdfBytes) && annotations.length > 0"
        process-label="Export Edited PDF"
        :completed="completed"
        :result-summary="`Applied ${annotations.length} annotation(s) cleanly into your PDF.`"
        :error-message="errorMessage"
        wide-workspace
        @process="handleProcess"
        @download-again="saveBytesAsDownload(resultBytes, resultFilename)"
        @reset="resetTool"
    >
        <template #main>
            <FileUploader
                v-if="!pdfBytes"
                title="Drop a PDF to edit & annotate"
                subtitle="Add text, highlights, shapes, lines, or images onto pages"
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
                    <div ref="stageRef" class="relative inline-block select-none border border-[#D1D5DB] bg-white shadow-sm" @click="selectedId = null">
                        <canvas ref="pageCanvasRef" class="block"></canvas>

                        <div
                            v-for="item in currentAnnotations"
                            :key="item.id"
                            @pointerdown="startDrag($event, item, 'move')"
                            class="absolute touch-none cursor-move"
                            :class="selectedId === item.id ? 'ring-2 ring-[#0F6E56]' : 'hover:ring-1 hover:ring-[#0F6E56]/60'"
                            :style="{
                                left: `${item.xRatio * 100}%`,
                                top: `${item.yRatio * 100}%`,
                                width: `${item.widthRatio * 100}%`,
                                height: `${item.heightRatio * 100}%`,
                            }"
                        >
                            <div
                                v-if="item.type === 'text'"
                                class="h-full w-full px-1 leading-tight pointer-events-none"
                                :style="{ color: item.color, fontSize: `${item.fontSize}px`, fontWeight: item.bold ? 700 : 500 }"
                            >
                                {{ item.text }}
                            </div>
                            <div
                                v-else-if="item.type === 'highlight'"
                                class="h-full w-full pointer-events-none"
                                :style="{ backgroundColor: item.color, opacity: item.opacity }"
                            ></div>
                            <div
                                v-else-if="item.type === 'rect'"
                                class="h-full w-full pointer-events-none"
                                :style="{ border: `${item.strokeWidth}px solid ${item.color}`, backgroundColor: item.filled ? `${item.color}33` : 'transparent' }"
                            ></div>
                            <div
                                v-else-if="item.type === 'circle'"
                                class="h-full w-full rounded-full pointer-events-none"
                                :style="{ border: `${item.strokeWidth}px solid ${item.color}`, backgroundColor: item.filled ? `${item.color}33` : 'transparent' }"
                            ></div>
                            <div
                                v-else-if="item.type === 'line'"
                                class="flex h-full w-full items-center pointer-events-none"
                            >
                                <span class="block w-full rounded-full" :style="{ height: `${item.strokeWidth}px`, backgroundColor: item.color }"></span>
                            </div>
                            <img
                                v-else-if="item.type === 'image'"
                                :src="item.dataUrl"
                                class="h-full w-full object-contain pointer-events-none"
                                alt="Inserted graphic"
                            />

                            <template v-if="selectedId === item.id">
                                <button
                                    type="button"
                                    @pointerdown.stop="deleteItem(item.id)"
                                    class="absolute -right-2.5 -top-2.5 flex h-5 w-5 items-center justify-center rounded-full bg-red-600 text-white shadow"
                                >
                                    <Trash2 class="h-3 w-3" />
                                </button>
                                <div
                                    @pointerdown.stop="startDrag($event, item, 'resize')"
                                    class="absolute -bottom-2 -right-2 h-4 w-4 cursor-nwse-resize rounded-sm border-2 border-white bg-[#0F6E56] shadow"
                                ></div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <template #sidebar>
            <div>
                <h2 class="font-sans text-sm font-bold text-[#1A1D21]">Annotation Tools</h2>
                <div class="mt-3 grid grid-cols-3 gap-2">
                    <button type="button" :disabled="!pdfBytes" @click="addAnnotation('text')" class="flex min-h-[54px] flex-col items-center justify-center gap-1 rounded-md border border-[#E5E7EB] p-2 text-[11px] font-semibold text-[#1A1D21] hover:border-[#0F6E56] hover:text-[#0F6E56] disabled:opacity-40">
                        <Type class="h-4 w-4 text-[#0F6E56]" />
                        Text
                    </button>
                    <button type="button" :disabled="!pdfBytes" @click="addAnnotation('highlight')" class="flex min-h-[54px] flex-col items-center justify-center gap-1 rounded-md border border-[#E5E7EB] p-2 text-[11px] font-semibold text-[#1A1D21] hover:border-[#0F6E56] hover:text-[#0F6E56] disabled:opacity-40">
                        <Highlighter class="h-4 w-4 text-[#0F6E56]" />
                        Highlight
                    </button>
                    <button type="button" :disabled="!pdfBytes" @click="addAnnotation('rect')" class="flex min-h-[54px] flex-col items-center justify-center gap-1 rounded-md border border-[#E5E7EB] p-2 text-[11px] font-semibold text-[#1A1D21] hover:border-[#0F6E56] hover:text-[#0F6E56] disabled:opacity-40">
                        <Square class="h-4 w-4 text-[#0F6E56]" />
                        Rectangle
                    </button>
                    <button type="button" :disabled="!pdfBytes" @click="addAnnotation('circle')" class="flex min-h-[54px] flex-col items-center justify-center gap-1 rounded-md border border-[#E5E7EB] p-2 text-[11px] font-semibold text-[#1A1D21] hover:border-[#0F6E56] hover:text-[#0F6E56] disabled:opacity-40">
                        <Circle class="h-4 w-4 text-[#0F6E56]" />
                        Circle
                    </button>
                    <button type="button" :disabled="!pdfBytes" @click="addAnnotation('line')" class="flex min-h-[54px] flex-col items-center justify-center gap-1 rounded-md border border-[#E5E7EB] p-2 text-[11px] font-semibold text-[#1A1D21] hover:border-[#0F6E56] hover:text-[#0F6E56] disabled:opacity-40">
                        <Minus class="h-4 w-4 text-[#0F6E56]" />
                        Line
                    </button>
                    <label class="flex min-h-[54px] cursor-pointer flex-col items-center justify-center gap-1 rounded-md border border-[#E5E7EB] p-2 text-[11px] font-semibold text-[#1A1D21] hover:border-[#0F6E56] hover:text-[#0F6E56]" :class="!pdfBytes ? 'pointer-events-none opacity-40' : ''">
                        <ImagePlus class="h-4 w-4 text-[#0F6E56]" />
                        Image
                        <input type="file" accept="image/png,image/jpeg" class="hidden" @change="onImagePick" />
                    </label>
                </div>
            </div>

            <div class="border-t border-[#E5E7EB] pt-3">
                <label class="block text-xs font-semibold text-[#5B6470]">Default Color</label>
                <div class="mt-2 flex items-center gap-2">
                    <input v-model="activeColor" type="color" class="h-8 w-10 cursor-pointer rounded-md border border-[#D1D5DB]" />
                    <span class="font-mono text-xs text-[#5B6470]">{{ activeColor }}</span>
                </div>
            </div>

            <div v-if="selectedItem" class="space-y-3 border-t border-[#E5E7EB] pt-3">
                <p class="text-xs font-semibold text-[#5B6470] uppercase">Selected Item</p>
                <div v-if="selectedItem.type === 'text'" class="space-y-2">
                    <input v-model="selectedItem.text" type="text" class="w-full rounded-md border border-[#D1D5DB] px-3 py-2 text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none" />
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-[#5B6470]">Size</span>
                        <input v-model.number="selectedItem.fontSize" type="range" min="10" max="48" class="flex-1 accent-[#0F6E56]" />
                        <span class="text-xs font-bold">{{ selectedItem.fontSize }}</span>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs text-[#5B6470]">Color</span>
                    <input v-model="selectedItem.color" type="color" class="h-7 w-9 rounded-md border border-[#D1D5DB]" />
                </div>
            </div>
        </template>
    </ToolWorkspace>
</template>
