<script setup>
import { ref } from 'vue';
import { RotateCw, RotateCcw } from 'lucide-vue-next';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import PdfThumbnailGrid from '@/Components/PdfThumbnailGrid.vue';
import { readFileAsUint8Array, renderPdfThumbnails, rotatePdfPages, saveBytesAsDownload } from '@/utils/pdfTools';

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
    file.value = picked;
    errorMessage.value = '';
    try {
        pdfBytes.value = await readFileAsUint8Array(picked);
        const thumbs = await renderPdfThumbnails(pdfBytes.value, { scale: 0.35 });
        pages.value = thumbs.map((t) => ({ ...t, id: t.pageNumber, rotation: 0 }));
    } catch {
        errorMessage.value = 'Unable to read PDF.';
    }
}

function rotateAll(deg) {
    pages.value.forEach((p) => {
        p.rotation = (p.rotation + deg + 360) % 360;
    });
}

function onRotatePage(idx, deg) {
    pages.value[idx].rotation = (pages.value[idx].rotation + deg + 360) % 360;
}

async function handleProcess() {
    processing.value = true;
    progress.value = 50;
    try {
        const rotationMap = {};
        pages.value.forEach((p) => {
            rotationMap[p.pageIndex] = p.rotation;
        });
        const outBytes = await rotatePdfPages(pdfBytes.value, rotationMap);
        progress.value = 100;
        const base = (file.value?.name || 'document').replace(/\.pdf$/i, '');
        resultBytes.value = outBytes;
        resultFilename.value = `${base}-rotated.pdf`;
        saveBytesAsDownload(outBytes, resultFilename.value);
        completed.value = true;
    } catch (err) {
        errorMessage.value = err?.message || 'Failed to rotate PDF.';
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
        progress-label="Applying page rotations..."
        :can-process="Boolean(pdfBytes)"
        process-label="Apply Rotation & Download"
        :completed="completed"
        result-summary="Permanently saved updated page orientation."
        :error-message="errorMessage"
        @process="handleProcess"
        @download-again="saveBytesAsDownload(resultBytes, resultFilename)"
        @reset="resetTool"
    >
        <template #main>
            <FileUploader
                v-if="!pdfBytes"
                title="Drop a PDF to rotate pages"
                subtitle="Rotate all pages together or adjust individual pages"
                @files-selected="onFilesSelected"
            />
            <div v-else class="space-y-4">
                <div class="flex items-center justify-between rounded-lg border border-[#E5E7EB] bg-white px-4 py-2.5 text-xs">
                    <span class="font-semibold text-[#1A1D21]">{{ file?.name }}</span>
                    <button type="button" @click="resetTool" class="font-semibold text-[#0F6E56] hover:underline">Change File</button>
                </div>
                <PdfThumbnailGrid :pages="pages" allow-rotate @rotate-page="onRotatePage" />
            </div>
        </template>

        <template #sidebar>
            <div>
                <h2 class="font-sans text-sm font-bold text-[#1A1D21]">Rotate All Pages</h2>
                <div class="mt-3 grid grid-cols-3 gap-2">
                    <button
                        type="button"
                        :disabled="!pdfBytes"
                        @click="rotateAll(-90)"
                        class="flex min-h-[54px] flex-col items-center justify-center gap-1 rounded-md border border-[#E5E7EB] p-2 text-xs font-semibold text-[#1A1D21] hover:border-[#0F6E56] hover:text-[#0F6E56] disabled:opacity-40"
                    >
                        <RotateCcw class="h-4 w-4" />
                        270° (-90°)
                    </button>
                    <button
                        type="button"
                        :disabled="!pdfBytes"
                        @click="rotateAll(90)"
                        class="flex min-h-[54px] flex-col items-center justify-center gap-1 rounded-md border border-[#E5E7EB] p-2 text-xs font-semibold text-[#1A1D21] hover:border-[#0F6E56] hover:text-[#0F6E56] disabled:opacity-40"
                    >
                        <RotateCw class="h-4 w-4" />
                        90° CW
                    </button>
                    <button
                        type="button"
                        :disabled="!pdfBytes"
                        @click="rotateAll(180)"
                        class="flex min-h-[54px] flex-col items-center justify-center gap-1 rounded-md border border-[#E5E7EB] p-2 text-xs font-semibold text-[#1A1D21] hover:border-[#0F6E56] hover:text-[#0F6E56] disabled:opacity-40"
                    >
                        <RotateCw class="h-4 w-4" />
                        180°
                    </button>
                </div>
            </div>
        </template>
    </ToolWorkspace>
</template>
