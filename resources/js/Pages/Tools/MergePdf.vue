<script setup>
import { ref, computed } from 'vue';
import { GripVertical, ArrowUp, ArrowDown, Trash2, Layers, Files } from 'lucide-vue-next';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import PdfThumbnailGrid from '@/Components/PdfThumbnailGrid.vue';
import {
    readFileAsUint8Array,
    getPdfPageCount,
    renderPdfThumbnails,
    mergePdfDocuments,
    mergeIndividualPageSpecs,
    saveBytesAsDownload,
    formatBytes,
} from '@/utils/pdfTools';

defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const fileItems = ref([]); // [{ id, file, bytes, pageCount }]
const mode = ref('files'); // 'files' | 'pages'
const pageSpecs = ref([]); // [{ id, sourceId, pageNumber, pageIndex, dataUrl, rotation: 0, bytes }]
const dragFileIdx = ref(null);
const loadingPages = ref(false);

const processing = ref(false);
const progress = ref(0);
const completed = ref(false);
const resultBytes = ref(null);
const errorMessage = ref('');
let nextId = 1;

const canProcess = computed(() => {
    if (mode.value === 'pages') return pageSpecs.value.length >= 1;
    return fileItems.value.length >= 2;
});

async function onFilesSelected(files) {
    errorMessage.value = '';
    for (const f of files) {
        try {
            const bytes = await readFileAsUint8Array(f);
            const pageCount = await getPdfPageCount(bytes);
            fileItems.value.push({ id: nextId++, file: f, bytes, pageCount });
        } catch {
            errorMessage.value = `Could not read "${f.name}". Ensure it is an unencrypted PDF.`;
        }
    }
    if (mode.value === 'pages') {
        await buildPageView();
    }
}

function removeFile(idx) {
    fileItems.value.splice(idx, 1);
    if (mode.value === 'pages') {
        buildPageView();
    }
}

function moveFile(idx, dir) {
    const target = idx + dir;
    if (target < 0 || target >= fileItems.value.length) return;
    const copy = [...fileItems.value];
    const [moved] = copy.splice(idx, 1);
    copy.splice(target, 0, moved);
    fileItems.value = copy;
}

function onFileDrop(targetIdx) {
    if (dragFileIdx.value === null || dragFileIdx.value === targetIdx) {
        dragFileIdx.value = null;
        return;
    }
    const copy = [...fileItems.value];
    const [moved] = copy.splice(dragFileIdx.value, 1);
    copy.splice(targetIdx, 0, moved);
    dragFileIdx.value = null;
    fileItems.value = copy;
}

async function switchMode(newMode) {
    mode.value = newMode;
    if (newMode === 'pages' && fileItems.value.length > 0) {
        await buildPageView();
    }
}

async function buildPageView() {
    loadingPages.value = true;
    const collected = [];
    for (const item of fileItems.value) {
        const thumbs = await renderPdfThumbnails(item.bytes, { scale: 0.3 });
        thumbs.forEach((t) => {
            collected.push({
                id: `${item.id}-${t.pageNumber}-${Math.random()}`,
                sourceId: item.id,
                pageNumber: t.pageNumber,
                pageIndex: t.pageIndex,
                dataUrl: t.dataUrl,
                rotation: 0,
                bytes: item.bytes,
            });
        });
    }
    pageSpecs.value = collected;
    loadingPages.value = false;
}

function onPagesReorder(updated) {
    pageSpecs.value = updated;
}

function onPageRotate(idx, delta) {
    pageSpecs.value[idx].rotation = (pageSpecs.value[idx].rotation + delta + 360) % 360;
}

function onPageDelete(idx) {
    pageSpecs.value.splice(idx, 1);
}

async function handleMerge() {
    processing.value = true;
    progress.value = 10;
    errorMessage.value = '';
    try {
        let merged;
        if (mode.value === 'pages') {
            merged = await mergeIndividualPageSpecs(
                pageSpecs.value.map((p) => ({ ...p, rotationDelta: p.rotation })),
                (pct) => (progress.value = pct)
            );
        } else {
            merged = await mergePdfDocuments(fileItems.value, (pct) => (progress.value = pct));
        }
        resultBytes.value = merged;
        saveBytesAsDownload(merged, 'merged-document.pdf');
        completed.value = true;
    } catch (err) {
        errorMessage.value = err?.message || 'Failed to merge PDFs.';
    } finally {
        processing.value = false;
    }
}

function resetTool() {
    completed.value = false;
    fileItems.value = [];
    pageSpecs.value = [];
    resultBytes.value = null;
    mode.value = 'files';
}
</script>

<template>
    <ToolWorkspace
        :tool="tool"
        :next-actions="nextActions"
        :processing="processing"
        :progress="progress"
        progress-label="Merging PDFs..."
        :can-process="canProcess"
        process-label="Merge & Download PDF"
        :completed="completed"
        :result-summary="`Merged ${fileItems.length} PDF files (${formatBytes(resultBytes?.byteLength || 0)}).`"
        :error-message="errorMessage"
        @process="handleMerge"
        @download-again="saveBytesAsDownload(resultBytes, 'merged-document.pdf')"
        @reset="resetTool"
    >
        <template #main>
            <div class="space-y-5">
                <FileUploader
                    multiple
                    :compact="fileItems.length > 0"
                    title="Drop multiple PDF files to merge"
                    subtitle="Add 2 or more PDFs, then drag to reorder files or pages"
                    @files-selected="onFilesSelected"
                />

                <!-- File Order List -->
                <div v-if="fileItems.length > 0 && mode === 'files'" class="space-y-2.5">
                    <div
                        v-for="(item, idx) in fileItems"
                        :key="item.id"
                        draggable="true"
                        @dragstart="dragFileIdx = idx"
                        @dragover.prevent
                        @drop.prevent="onFileDrop(idx)"
                        class="flex items-center justify-between gap-3 rounded-lg border border-[#E5E7EB] bg-white p-3.5 cursor-grab active:cursor-grabbing hover:border-[#0F6E56]"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <GripVertical class="h-4 w-4 shrink-0 text-[#9CA3AF]" />
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md border border-[#E5E7EB] bg-[#F8F9FA] text-xs font-bold text-[#0F6E56]">
                                {{ idx + 1 }}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-[#1A1D21]">{{ item.file.name }}</p>
                                <p class="text-xs text-[#5B6470]">{{ item.pageCount }} pages · {{ formatBytes(item.file.size) }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="moveFile(idx, -1)" class="inline-flex min-h-[34px] min-w-[34px] items-center justify-center rounded-md text-[#5B6470] hover:bg-[#F3F4F6]" title="Move Up">
                                <ArrowUp class="h-4 w-4" />
                            </button>
                            <button type="button" @click="moveFile(idx, 1)" class="inline-flex min-h-[34px] min-w-[34px] items-center justify-center rounded-md text-[#5B6470] hover:bg-[#F3F4F6]" title="Move Down">
                                <ArrowDown class="h-4 w-4" />
                            </button>
                            <button type="button" @click="removeFile(idx)" class="inline-flex min-h-[34px] min-w-[34px] items-center justify-center rounded-md text-[#5B6470] hover:bg-red-50 hover:text-red-700" title="Remove">
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Individual Page Reorder Grid -->
                <div v-if="fileItems.length > 0 && mode === 'pages'">
                    <p v-if="loadingPages" class="rounded-lg border border-[#E5E7EB] bg-white p-8 text-center text-sm text-[#5B6470]">
                        Rendering page thumbnails...
                    </p>
                    <PdfThumbnailGrid
                        v-else
                        :pages="pageSpecs"
                        draggable
                        allow-rotate
                        allow-delete
                        @reorder="onPagesReorder"
                        @rotate-page="onPageRotate"
                        @delete-page="onPageDelete"
                    />
                </div>
            </div>
        </template>

        <template #sidebar>
            <div>
                <h2 class="font-sans text-sm font-bold text-[#1A1D21]">Merge Mode</h2>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        @click="switchMode('files')"
                        class="flex min-h-[56px] flex-col items-center justify-center gap-1.5 rounded-md border p-3 text-xs font-semibold transition-colors"
                        :class="mode === 'files' ? 'border-[#0F6E56] bg-[#0F6E56]/5 text-[#0F6E56]' : 'border-[#E5E7EB] text-[#5B6470] hover:bg-[#F8F9FA]'"
                    >
                        <Files class="h-4 w-4" />
                        File Order
                    </button>
                    <button
                        type="button"
                        @click="switchMode('pages')"
                        class="flex min-h-[56px] flex-col items-center justify-center gap-1.5 rounded-md border p-3 text-xs font-semibold transition-colors"
                        :class="mode === 'pages' ? 'border-[#0F6E56] bg-[#0F6E56]/5 text-[#0F6E56]' : 'border-[#E5E7EB] text-[#5B6470] hover:bg-[#F8F9FA]'"
                    >
                        <Layers class="h-4 w-4" />
                        Page Order
                    </button>
                </div>
                <p class="mt-3 text-xs leading-relaxed text-[#5B6470]">
                    {{ mode === 'files' ? 'Drag and drop files to combine them cleanly in sequence.' : 'Drag individual pages across files, rotate, or delete unwanted pages before merging.' }}
                </p>
            </div>

            <div class="space-y-1 border-t border-[#E5E7EB] pt-3 text-xs text-[#5B6470]">
                <div class="flex justify-between">
                    <span>Files loaded:</span>
                    <span class="font-bold text-[#1A1D21]">{{ fileItems.length }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Total pages:</span>
                    <span class="font-bold text-[#1A1D21]">
                        {{ mode === 'pages' ? pageSpecs.length : fileItems.reduce((acc, f) => acc + f.pageCount, 0) }}
                    </span>
                </div>
            </div>
        </template>
    </ToolWorkspace>
</template>
