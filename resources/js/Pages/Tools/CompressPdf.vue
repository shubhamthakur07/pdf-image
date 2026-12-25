<script setup>
import { ref, computed } from 'vue';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import { readFileAsUint8Array, compressPdf, saveBytesAsDownload, formatBytes } from '@/utils/pdfTools';

defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const file = ref(null);
const pdfBytes = ref(null);
const preset = ref('recommended'); // 'low' | 'recommended' | 'extreme'

const processing = ref(false);
const progress = ref(0);
const completed = ref(false);
const resultStats = ref(null);
const resultFilename = ref('');
const errorMessage = ref('');

const presets = [
    { id: 'low', name: 'Low (Lossless)', desc: 'Preserves vector text & exact quality using object streams.' },
    { id: 'recommended', name: 'Recommended', desc: 'Balanced 1.35x clarity & JPEG optimization for web/email.' },
    { id: 'extreme', name: 'Extreme Compression', desc: 'Maximum size reduction for large scanned documents.' },
];

const summaryText = computed(() => {
    if (!resultStats.value) return '';
    const { originalSize, compressedSize } = resultStats.value;
    const saved = Math.max(0, originalSize - compressedSize);
    const pct = originalSize > 0 ? Math.round((saved / originalSize) * 100) : 0;
    return `Reduced from ${formatBytes(originalSize)} to ${formatBytes(compressedSize)} (${pct}% smaller).`;
});

async function onFilesSelected(files) {
    const picked = files[0];
    if (!picked) return;
    file.value = picked;
    errorMessage.value = '';
    try {
        pdfBytes.value = await readFileAsUint8Array(picked);
    } catch {
        errorMessage.value = 'Could not read PDF.';
    }
}

async function handleProcess() {
    if (!pdfBytes.value) return;
    processing.value = true;
    progress.value = 10;
    errorMessage.value = '';
    try {
        const res = await compressPdf(pdfBytes.value, preset.value, (pct) => (progress.value = pct));
        progress.value = 100;
        resultStats.value = res;
        const base = (file.value?.name || 'document').replace(/\.pdf$/i, '');
        resultFilename.value = `${base}-compressed.pdf`;
        saveBytesAsDownload(res.bytes, resultFilename.value);
        completed.value = true;
    } catch (err) {
        errorMessage.value = err?.message || 'Compression failed.';
    } finally {
        processing.value = false;
    }
}

function resetTool() {
    completed.value = false;
    file.value = null;
    pdfBytes.value = null;
    resultStats.value = null;
}
</script>

<template>
    <ToolWorkspace
        :tool="tool"
        :next-actions="nextActions"
        :processing="processing"
        :progress="progress"
        progress-label="Optimizing PDF size..."
        :can-process="Boolean(pdfBytes)"
        process-label="Compress & Download PDF"
        :completed="completed"
        :result-summary="summaryText"
        :error-message="errorMessage"
        @process="handleProcess"
        @download-again="saveBytesAsDownload(resultStats.bytes, resultFilename)"
        @reset="resetTool"
    >
        <template #main>
            <FileUploader
                :files="file ? [file] : []"
                title="Drop a PDF to compress"
                subtitle="Shrink PDF file size locally without uploading"
                @files-selected="onFilesSelected"
                @remove-file="resetTool"
            />
        </template>

        <template #sidebar>
            <div>
                <h2 class="text-sm font-bold text-slate-900">Compression Level</h2>
                <div class="mt-3 space-y-2">
                    <label
                        v-for="p in presets"
                        :key="p.id"
                        class="flex cursor-pointer items-start gap-2.5 rounded-xl border p-3 text-xs transition"
                        :class="preset === p.id ? 'border-emerald-600 bg-emerald-50/70' : 'border-slate-200 hover:border-slate-300'"
                    >
                        <input v-model="preset" type="radio" :value="p.id" class="mt-0.5 text-emerald-600" />
                        <div>
                            <p class="font-bold text-slate-900">{{ p.name }}</p>
                            <p class="mt-0.5 text-slate-500">{{ p.desc }}</p>
                        </div>
                    </label>
                </div>
            </div>
        </template>
    </ToolWorkspace>
</template>
