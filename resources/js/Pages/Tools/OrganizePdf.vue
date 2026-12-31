<script setup>
import { ref } from 'vue';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import PdfThumbnailGrid from '@/Components/PdfThumbnailGrid.vue';
import {
    readFileAsUint8Array,
    renderPdfThumbnails,
    organizePdfPages,
    saveBytesAsDownload,
} from '@/utils/pdfTools';

defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const file = ref(null);
const pdfBytes = ref(null);
const pages = ref([]);

const processing = ref(false);
const progress = ref(0);
const completed = ref(false);
const resultBytes = ref(null);
const resultFilename = ref('');
const errorMessage = ref('');

async function onFilesSelected(files) {
    const picked = files[0];
    if (!picked) return;
    errorMessage.value = '';
    file.value = picked;
    try {
        pdfBytes.value = await readFileAsUint8Array(picked);
        const thumbs = await renderPdfThumbnails(pdfBytes.value, { scale: 0.35 });
        pages.value = thumbs.map((t) => ({ ...t, id: `p-${t.pageNumber}`, rotation: 0 }));
    } catch {
        errorMessage.value = 'Unable to read PDF.';
        pdfBytes.value = null;
    }
}

function onReorder(updated) {
    pages.value = updated;
}

function onRotatePage(idx, delta) {
    pages.value[idx].rotation = (pages.value[idx].rotation + delta + 360) % 360;
}

function onDeletePage(idx) {
    if (pages.value.length <= 1) {
        errorMessage.value = 'A PDF must keep at least 1 page.';
        return;
    }
    pages.value.splice(idx, 1);
}

async function handleProcess() {
    processing.value = true;
    progress.value = 50;
    errorMessage.value = '';
    try {
        const specs = pages.value.map((p) => ({ pageIndex: p.pageIndex, rotationDelta: p.rotation }));
        const outBytes = await organizePdfPages(pdfBytes.value, specs);
        progress.value = 100;
        const base = (file.value?.name || 'document').replace(/\.pdf$/i, '');
        resultBytes.value = outBytes;
        resultFilename.value = `${base}-organized.pdf`;
        saveBytesAsDownload(outBytes, resultFilename.value);
        completed.value = true;
    } catch (err) {
        errorMessage.value = err?.message || 'Failed to save organized PDF.';
    } finally {
        processing.value = false;
    }
}

function resetTool() {
    completed.value = false;
    file.value = null;
    pdfBytes.value = null;
    pages.value = [];
    resultBytes.value = null;
}
</script>

<template>
    <ToolWorkspace
        :tool="tool"
        :next-actions="nextActions"
        :processing="processing"
        :progress="progress"
        progress-label="Building organized PDF..."
        :can-process="Boolean(pdfBytes) && pages.length > 0"
        process-label="Save & Download PDF"
        :completed="completed"
        :result-summary="`Saved reorganized PDF with ${pages.length} page(s).`"
        :error-message="errorMessage"
        @process="handleProcess"
        @download-again="saveBytesAsDownload(resultBytes, resultFilename)"
        @reset="resetTool"
    >
        <template #main>
            <FileUploader
                v-if="!pdfBytes"
                title="Drop a PDF to reorder or rotate pages"
                subtitle="Drag thumbnails into any order, rotate individual pages, or delete"
                @files-selected="onFilesSelected"
            />
            <div v-else class="space-y-4">
                <div class="flex items-center justify-between rounded-lg border border-[#E5E7EB] bg-white px-4 py-2.5 text-xs">
                    <span class="font-semibold text-[#1A1D21]">Drag &amp; drop cards to reorder</span>
                    <button type="button" @click="resetTool" class="font-semibold text-[#0F6E56] hover:underline">Change File</button>
                </div>
                <PdfThumbnailGrid
                    :pages="pages"
                    draggable
                    allow-rotate
                    allow-delete
                    @reorder="onReorder"
                    @rotate-page="onRotatePage"
                    @delete-page="onDeletePage"
                />
            </div>
        </template>

        <template #sidebar>
            <div>
                <h2 class="font-sans text-sm font-bold text-[#1A1D21]">Page Organizer</h2>
                <p class="mt-1 text-xs leading-relaxed text-[#5B6470]">
                    Drag any thumbnail card to rearrange pages. Use the rotate or trash buttons on each card to adjust individual pages.
                </p>
            </div>
            <div class="flex justify-between border-t border-[#E5E7EB] pt-3 text-xs text-[#5B6470]">
                <span>Pages in output:</span>
                <span class="font-bold text-[#1A1D21]">{{ pages.length }}</span>
            </div>
        </template>
    </ToolWorkspace>
</template>
