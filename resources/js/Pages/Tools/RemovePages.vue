<script setup>
import { ref, computed } from 'vue';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import PdfThumbnailGrid from '@/Components/PdfThumbnailGrid.vue';
import {
    readFileAsUint8Array,
    renderPdfThumbnails,
    parsePageSelection,
    removePagesFromPdf,
    saveBytesAsDownload,
} from '@/utils/pdfTools';

defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const file = ref(null);
const pdfBytes = ref(null);
const pages = ref([]);
const rangeText = ref('');

const processing = ref(false);
const progress = ref(0);
const completed = ref(false);
const resultBytes = ref(null);
const resultFilename = ref('');
const errorMessage = ref('');

const selectedCount = computed(() => pages.value.filter((p) => p.selected).length);
const canProcess = computed(() => Boolean(pdfBytes.value) && selectedCount.value > 0 && selectedCount.value < pages.value.length);

async function onFilesSelected(files) {
    const picked = files[0];
    if (!picked) return;
    errorMessage.value = '';
    file.value = picked;
    try {
        pdfBytes.value = await readFileAsUint8Array(picked);
        const thumbs = await renderPdfThumbnails(pdfBytes.value, { scale: 0.35 });
        pages.value = thumbs.map((t) => ({ ...t, id: t.pageNumber, selected: false }));
    } catch {
        errorMessage.value = 'Unable to load PDF.';
        pdfBytes.value = null;
    }
}

function toggleSelect(idx) {
    pages.value[idx].selected = !pages.value[idx].selected;
    syncTextFromSelection();
}

function syncTextFromSelection() {
    rangeText.value = pages.value
        .filter((p) => p.selected)
        .map((p) => p.pageNumber)
        .join(', ');
}

function applyRangeText() {
    const indices = new Set(parsePageSelection(rangeText.value, pages.value.length));
    pages.value.forEach((p) => {
        p.selected = indices.has(p.pageIndex);
    });
}

async function handleProcess() {
    processing.value = true;
    progress.value = 45;
    errorMessage.value = '';
    try {
        const removeIndices = pages.value.filter((p) => p.selected).map((p) => p.pageIndex);
        const outBytes = await removePagesFromPdf(pdfBytes.value, removeIndices);
        progress.value = 100;
        const base = (file.value?.name || 'document').replace(/\.pdf$/i, '');
        resultBytes.value = outBytes;
        resultFilename.value = `${base}-cleaned.pdf`;
        saveBytesAsDownload(outBytes, resultFilename.value);
        completed.value = true;
    } catch (err) {
        errorMessage.value = err?.message || 'Failed to remove pages.';
    } finally {
        processing.value = false;
    }
}

function resetTool() {
    completed.value = false;
    file.value = null;
    pdfBytes.value = null;
    pages.value = [];
    rangeText.value = '';
    resultBytes.value = null;
}
</script>

<template>
    <ToolWorkspace
        :tool="tool"
        :next-actions="nextActions"
        :processing="processing"
        :progress="progress"
        progress-label="Removing selected pages..."
        :can-process="canProcess"
        process-label="Remove Pages & Download"
        :completed="completed"
        :result-summary="`Removed ${selectedCount} page(s) and kept ${pages.length - selectedCount} page(s).`"
        :error-message="errorMessage"
        @process="handleProcess"
        @download-again="saveBytesAsDownload(resultBytes, resultFilename)"
        @reset="resetTool"
    >
        <template #main>
            <FileUploader
                v-if="!pdfBytes"
                title="Drop a PDF to remove pages"
                subtitle="Click any page thumbnail to mark it for deletion"
                @files-selected="onFilesSelected"
            />
            <div v-else class="space-y-4">
                <div class="flex items-center justify-between rounded-lg border border-[#E5E7EB] bg-white px-4 py-2.5 text-xs">
                    <span class="font-semibold text-[#1A1D21]">Click thumbnails to mark for removal</span>
                    <button type="button" @click="resetTool" class="font-semibold text-[#0F6E56] hover:underline">Change File</button>
                </div>
                <PdfThumbnailGrid
                    :pages="pages"
                    selectable
                    select-tone="red"
                    @toggle-select="toggleSelect"
                />
            </div>
        </template>

        <template #sidebar>
            <div>
                <h2 class="font-sans text-sm font-bold text-[#1A1D21]">Pages to Remove</h2>
                <p class="mt-1 text-xs text-[#5B6470]">Click thumbnails or enter page numbers (e.g. 1, 3-5).</p>
                <input
                    v-model="rangeText"
                    type="text"
                    placeholder="e.g. 2, 4-6"
                    @input="applyRangeText"
                    class="mt-3 w-full rounded-md border border-[#D1D5DB] px-3 py-2 text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none"
                />
            </div>
            <div class="space-y-1 border-t border-[#E5E7EB] pt-3 text-xs text-[#5B6470]">
                <div class="flex justify-between">
                    <span>Total pages:</span>
                    <span class="font-bold text-[#1A1D21]">{{ pages.length }}</span>
                </div>
                <div class="flex justify-between text-red-700">
                    <span>Marked for deletion:</span>
                    <span class="font-bold">{{ selectedCount }}</span>
                </div>
                <div class="flex justify-between text-[#0F6E56]">
                    <span>Pages remaining:</span>
                    <span class="font-bold">{{ Math.max(0, pages.length - selectedCount) }}</span>
                </div>
            </div>
        </template>
    </ToolWorkspace>
</template>
