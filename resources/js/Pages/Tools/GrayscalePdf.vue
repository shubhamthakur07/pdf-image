<script setup>
import { ref } from 'vue';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import { readFileAsUint8Array, grayscalePdf, saveBytesAsDownload } from '@/utils/pdfTools';

defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const file = ref(null);
const pdfBytes = ref(null);
const scale = ref(1.6);
const contrast = ref(1.08);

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
    pdfBytes.value = await readFileAsUint8Array(picked);
}

async function handleProcess() {
    if (!pdfBytes.value) return;
    processing.value = true;
    progress.value = 10;
    errorMessage.value = '';
    try {
        const outBytes = await grayscalePdf(pdfBytes.value, {
            scale: scale.value,
            contrast: contrast.value,
            onProgress: (pct) => (progress.value = pct),
        });
        const base = (file.value?.name || 'document').replace(/\.pdf$/i, '');
        resultBytes.value = outBytes;
        resultFilename.value = `${base}-grayscale.pdf`;
        saveBytesAsDownload(outBytes, resultFilename.value);
        completed.value = true;
    } catch (err) {
        errorMessage.value = err?.message || 'Failed to convert to grayscale.';
    } finally {
        processing.value = false;
    }
}

function resetTool() {
    completed.value = false;
    file.value = null;
    pdfBytes.value = null;
    resultBytes.value = null;
}
</script>

<template>
    <ToolWorkspace
        :tool="tool"
        :next-actions="nextActions"
        :processing="processing"
        :progress="progress"
        progress-label="Converting pages to grayscale..."
        :can-process="Boolean(pdfBytes)"
        process-label="Convert to Grayscale & Download"
        :completed="completed"
        result-summary="Converted all pages to crisp black-and-white grayscale."
        :error-message="errorMessage"
        @process="handleProcess"
        @download-again="saveBytesAsDownload(resultBytes, resultFilename)"
        @reset="resetTool"
    >
        <template #main>
            <FileUploader
                :files="file ? [file] : []"
                title="Drop a color PDF to make it black & white"
                subtitle="Ideal for laser printing and saving color ink"
                @files-selected="onFilesSelected"
                @remove-file="resetTool"
            />
        </template>

        <template #sidebar>
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Output Crispness ({{ scale }}x)</label>
                    <select v-model.number="scale" class="mt-1.5 w-full rounded-md border border-[#D1D5DB] px-3 py-2 text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none">
                        <option :value="1.2">Standard (1.2x · Smaller file)</option>
                        <option :value="1.6">High Print Quality (1.6x)</option>
                        <option :value="2.2">Ultra Sharp (2.2x)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Contrast Boost ({{ contrast.toFixed(2) }})</label>
                    <input v-model.number="contrast" type="range" min="0.9" max="1.4" step="0.05" class="mt-1.5 w-full accent-[#0F6E56]" />
                </div>
            </div>
        </template>
    </ToolWorkspace>
</template>
