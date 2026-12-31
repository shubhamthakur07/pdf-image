<script setup>
import { ref } from 'vue';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import { readFileAsUint8Array, getPdfPageCount, addPageNumbersToPdf, saveBytesAsDownload } from '@/utils/pdfTools';

defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const file = ref(null);
const pdfBytes = ref(null);
const pageCount = ref(0);

const position = ref('bottom-center');
const format = ref('page-of-total');
const startNumber = ref(1);
const startPage = ref(1);
const fontSize = ref(11);
const margin = ref(24);
const color = ref('#334155');

const processing = ref(false);
const progress = ref(0);
const completed = ref(false);
const resultBytes = ref(null);
const resultFilename = ref('');
const errorMessage = ref('');

const positions = [
    { id: 'top-left', label: 'Top Left' },
    { id: 'top-center', label: 'Top Center' },
    { id: 'top-right', label: 'Top Right' },
    { id: 'bottom-left', label: 'Bottom Left' },
    { id: 'bottom-center', label: 'Bottom Center' },
    { id: 'bottom-right', label: 'Bottom Right' },
];

async function onFilesSelected(files) {
    const picked = files[0];
    if (!picked) return;
    file.value = picked;
    errorMessage.value = '';
    try {
        pdfBytes.value = await readFileAsUint8Array(picked);
        pageCount.value = await getPdfPageCount(pdfBytes.value);
    } catch {
        errorMessage.value = 'Unable to read PDF.';
    }
}

async function handleProcess() {
    processing.value = true;
    progress.value = 55;
    try {
        const out = await addPageNumbersToPdf(pdfBytes.value, {
            position: position.value,
            format: format.value,
            startNumber: startNumber.value,
            startPage: startPage.value,
            fontSize: fontSize.value,
            margin: margin.value,
            color: color.value,
        });
        progress.value = 100;
        const base = (file.value?.name || 'document').replace(/\.pdf$/i, '');
        resultBytes.value = out;
        resultFilename.value = `${base}-numbered.pdf`;
        saveBytesAsDownload(out, resultFilename.value);
        completed.value = true;
    } catch (err) {
        errorMessage.value = err?.message || 'Failed to add page numbers.';
    } finally {
        processing.value = false;
    }
}

function resetTool() {
    completed.value = false;
    file.value = null;
    pdfBytes.value = null;
    pageCount.value = 0;
}
</script>

<template>
    <ToolWorkspace
        :tool="tool"
        :next-actions="nextActions"
        :processing="processing"
        :progress="progress"
        progress-label="Adding page numbers..."
        :can-process="Boolean(pdfBytes)"
        process-label="Add Page Numbers & Download"
        :completed="completed"
        :result-summary="`Added page numbers across ${pageCount} page(s).`"
        :error-message="errorMessage"
        @process="handleProcess"
        @download-again="saveBytesAsDownload(resultBytes, resultFilename)"
        @reset="resetTool"
    >
        <template #main>
            <div class="space-y-6">
                <FileUploader
                    :files="file ? [file] : []"
                    title="Drop a PDF to number its pages"
                    subtitle="Customize header/footer alignment, starting number, and style"
                    @files-selected="onFilesSelected"
                    @remove-file="resetTool"
                />

                <!-- Visual Placement Preview -->
                <div class="rounded-lg border border-[#E5E7EB] bg-white p-6">
                    <p class="text-xs font-semibold tracking-wide text-[#5B6470] uppercase">Page Placement Preview</p>
                    <div class="relative mx-auto mt-4 flex h-64 w-48 flex-col justify-between rounded-md border border-[#D1D5DB] bg-[#F8F9FA] p-4">
                        <div class="flex justify-between text-[11px] font-semibold" :style="{ color }">
                            <span>{{ position === 'top-left' ? 'Page 1 of N' : '' }}</span>
                            <span>{{ position === 'top-center' ? 'Page 1 of N' : '' }}</span>
                            <span>{{ position === 'top-right' ? 'Page 1 of N' : '' }}</span>
                        </div>
                        <div class="space-y-2 opacity-30">
                            <div class="h-2 w-3/4 rounded bg-slate-400"></div>
                            <div class="h-2 w-full rounded bg-slate-400"></div>
                            <div class="h-2 w-5/6 rounded bg-slate-400"></div>
                            <div class="h-2 w-2/3 rounded bg-slate-400"></div>
                        </div>
                        <div class="flex justify-between text-[11px] font-semibold" :style="{ color }">
                            <span>{{ position === 'bottom-left' ? 'Page 1 of N' : '' }}</span>
                            <span>{{ position === 'bottom-center' ? 'Page 1 of N' : '' }}</span>
                            <span>{{ position === 'bottom-right' ? 'Page 1 of N' : '' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <template #sidebar>
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Position</label>
                    <div class="mt-2 grid grid-cols-3 gap-1.5">
                        <button
                            v-for="pos in positions"
                            :key="pos.id"
                            type="button"
                            @click="position = pos.id"
                            class="min-h-[36px] rounded-md border px-2 py-1.5 text-[11px] font-semibold transition-colors"
                            :class="position === pos.id ? 'border-[#0F6E56] bg-[#0F6E56]/5 text-[#0F6E56]' : 'border-[#E5E7EB] text-[#5B6470] hover:bg-[#F8F9FA]'"
                        >
                            {{ pos.label }}
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Format</label>
                    <select v-model="format" class="mt-1.5 w-full rounded-md border border-[#D1D5DB] px-3 py-2 text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none">
                        <option value="n">1, 2, 3...</option>
                        <option value="page-n">Page 1, Page 2...</option>
                        <option value="n-slash-total">1 / 10, 2 / 10...</option>
                        <option value="page-of-total">Page 1 of 10</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-[#1A1D21]">Start Number</label>
                        <input v-model.number="startNumber" type="number" min="1" class="mt-1 w-full rounded-md border border-[#D1D5DB] px-3 py-2 text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#1A1D21]">From Page</label>
                        <input v-model.number="startPage" type="number" min="1" :max="pageCount || 999" class="mt-1 w-full rounded-md border border-[#D1D5DB] px-3 py-2 text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none" />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-[#1A1D21]">Font Size ({{ fontSize }}pt)</label>
                        <input v-model.number="fontSize" type="range" min="8" max="24" class="mt-2 w-full accent-[#0F6E56]" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#1A1D21]">Text Color</label>
                        <input v-model="color" type="color" class="mt-1 h-8 w-full rounded-md border border-[#D1D5DB]" />
                    </div>
                </div>
            </div>
        </template>
    </ToolWorkspace>
</template>
