<script setup>
import { ref, computed } from 'vue';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import PdfThumbnailGrid from '@/Components/PdfThumbnailGrid.vue';
import {
    readFileAsUint8Array,
    renderPdfThumbnails,
    parseSplitGroups,
    splitPdfByGroups,
    burstPdfToZip,
    saveBytesAsDownload,
} from '@/utils/pdfTools';

defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const file = ref(null);
const pdfBytes = ref(null);
const pages = ref([]);
const splitMode = ref('ranges'); // 'ranges' | 'extract' | 'burst'
const rangeInput = ref('1-2, 3-4');

const processing = ref(false);
const progress = ref(0);
const completed = ref(false);
const resultPayload = ref(null);
const resultFilename = ref('');
const resultSummary = ref('');
const errorMessage = ref('');

const selectedIndices = computed(() =>
    pages.value.filter((p) => p.selected).map((p) => p.pageIndex)
);

const canProcess = computed(() => {
    if (!pdfBytes.value) return false;
    if (splitMode.value === 'burst') return true;
    if (splitMode.value === 'extract') return selectedIndices.value.length > 0;
    return parseSplitGroups(rangeInput.value, pages.value.length).length > 0;
});

async function onFilesSelected(files) {
    const picked = files[0];
    if (!picked) return;
    errorMessage.value = '';
    file.value = picked;
    try {
        pdfBytes.value = await readFileAsUint8Array(picked);
        const thumbs = await renderPdfThumbnails(pdfBytes.value, { scale: 0.35 });
        pages.value = thumbs.map((t) => ({ ...t, id: t.pageNumber, selected: false }));
        if (thumbs.length >= 2) {
            const mid = Math.ceil(thumbs.length / 2);
            rangeInput.value = `1-${mid}, ${mid + 1}-${thumbs.length}`;
        } else {
            rangeInput.value = '1';
        }
    } catch {
        errorMessage.value = 'Unable to load PDF. Make sure it is not password-protected.';
        file.value = null;
        pdfBytes.value = null;
    }
}

function toggleSelect(idx) {
    pages.value[idx].selected = !pages.value[idx].selected;
}

async function handleProcess() {
    if (!pdfBytes.value) return;
    processing.value = true;
    progress.value = 20;
    errorMessage.value = '';
    const baseName = (file.value?.name || 'document').replace(/\.pdf$/i, '');

    try {
        if (splitMode.value === 'burst') {
            const zipBlob = await burstPdfToZip(pdfBytes.value, baseName, (pct) => (progress.value = pct));
            resultPayload.value = zipBlob;
            resultFilename.value = `${baseName}-all-pages.zip`;
            resultSummary.value = `Burst all ${pages.value.length} pages into individual PDFs inside a ZIP archive.`;
            saveBytesAsDownload(zipBlob, resultFilename.value, 'application/zip');
        } else if (splitMode.value === 'extract') {
            const groups = [{ label: 'extracted', indices: selectedIndices.value }];
            const res = await splitPdfByGroups(pdfBytes.value, groups, baseName);
            progress.value = 100;
            resultPayload.value = res.bytes;
            resultFilename.value = res.filename;
            resultSummary.value = `Extracted ${selectedIndices.value.length} page(s) into a new PDF.`;
            saveBytesAsDownload(res.bytes, res.filename);
        } else {
            const groups = parseSplitGroups(rangeInput.value, pages.value.length);
            if (groups.length === 0) throw new Error('Enter at least one valid page range.');
            const res = await splitPdfByGroups(pdfBytes.value, groups, baseName);
            progress.value = 100;
            resultPayload.value = res.bytes;
            resultFilename.value = res.filename;
            resultSummary.value = res.isZip
                ? `Split into ${groups.length} PDFs packed inside a ZIP archive.`
                : 'Extracted the selected range into a PDF.';
            saveBytesAsDownload(res.bytes, res.filename, res.isZip ? 'application/zip' : 'application/pdf');
        }
        completed.value = true;
    } catch (err) {
        errorMessage.value = err?.message || 'Failed to split PDF.';
    } finally {
        processing.value = false;
    }
}

function downloadAgain() {
    if (!resultPayload.value) return;
    const isZip = resultFilename.value.endsWith('.zip');
    saveBytesAsDownload(resultPayload.value, resultFilename.value, isZip ? 'application/zip' : 'application/pdf');
}

function resetTool() {
    completed.value = false;
    file.value = null;
    pdfBytes.value = null;
    pages.value = [];
    resultPayload.value = null;
}
</script>

<template>
    <ToolWorkspace
        :tool="tool"
        :next-actions="nextActions"
        :processing="processing"
        :progress="progress"
        progress-label="Splitting PDF..."
        :can-process="canProcess"
        process-label="Split & Download"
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
                title="Drop a PDF to split or extract pages"
                subtitle="Split by page ranges, pick pages visually, or burst into ZIP"
                @files-selected="onFilesSelected"
            />

            <div v-else class="space-y-4">
                <div class="flex items-center justify-between rounded-lg border border-[#E5E7EB] bg-white px-4 py-2.5 text-xs">
                    <span class="font-semibold text-[#1A1D21]">{{ file?.name }} ({{ pages.length }} pages)</span>
                    <button type="button" @click="resetTool" class="font-semibold text-[#0F6E56] hover:underline">Change File</button>
                </div>

                <PdfThumbnailGrid
                    :pages="pages"
                    :selectable="splitMode === 'extract'"
                    select-tone="accent"
                    @toggle-select="toggleSelect"
                />
            </div>
        </template>

        <template #sidebar>
            <div>
                <h2 class="font-sans text-sm font-bold text-[#1A1D21]">Split Options</h2>
                <div class="mt-3 space-y-2">
                    <label class="flex cursor-pointer items-start gap-2.5 rounded-md border p-3 text-xs transition-colors" :class="splitMode === 'ranges' ? 'border-[#0F6E56] bg-[#0F6E56]/5' : 'border-[#E5E7EB]'">
                        <input v-model="splitMode" type="radio" value="ranges" class="mt-0.5 accent-[#0F6E56]" />
                        <div>
                            <p class="font-semibold text-[#1A1D21]">Split by Page Ranges</p>
                            <p class="text-[#5B6470]">Each range becomes its own PDF in a ZIP.</p>
                        </div>
                    </label>
                    <label class="flex cursor-pointer items-start gap-2.5 rounded-md border p-3 text-xs transition-colors" :class="splitMode === 'extract' ? 'border-[#0F6E56] bg-[#0F6E56]/5' : 'border-[#E5E7EB]'">
                        <input v-model="splitMode" type="radio" value="extract" class="mt-0.5 accent-[#0F6E56]" />
                        <div>
                            <p class="font-semibold text-[#1A1D21]">Extract Selected Pages</p>
                            <p class="text-[#5B6470]">Click page thumbnails to combine into one PDF.</p>
                        </div>
                    </label>
                    <label class="flex cursor-pointer items-start gap-2.5 rounded-md border p-3 text-xs transition-colors" :class="splitMode === 'burst' ? 'border-[#0F6E56] bg-[#0F6E56]/5' : 'border-[#E5E7EB]'">
                        <input v-model="splitMode" type="radio" value="burst" class="mt-0.5 accent-[#0F6E56]" />
                        <div>
                            <p class="font-semibold text-[#1A1D21]">Burst Every Page (ZIP)</p>
                            <p class="text-[#5B6470]">Export every page as an individual PDF file.</p>
                        </div>
                    </label>
                </div>
            </div>

            <div v-if="splitMode === 'ranges'" class="space-y-1.5 border-t border-[#E5E7EB] pt-3">
                <label class="block text-xs font-semibold text-[#1A1D21]">Ranges (comma separated)</label>
                <input
                    v-model="rangeInput"
                    type="text"
                    placeholder="e.g. 1-3, 4-6, 7"
                    class="w-full rounded-md border border-[#D1D5DB] px-3 py-2 text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none"
                />
                <p class="text-[11px] text-[#5B6470]">Example: <code class="rounded bg-[#F3F4F6] px-1 text-[#1A1D21]">1-3, 4-6</code> creates 2 PDFs inside a ZIP.</p>
            </div>

            <div v-else-if="splitMode === 'extract'" class="border-t border-[#E5E7EB] pt-3 text-xs text-[#5B6470]">
                Selected pages: <span class="font-bold text-[#0F6E56]">{{ selectedIndices.length }}</span>
            </div>
        </template>
    </ToolWorkspace>
</template>
