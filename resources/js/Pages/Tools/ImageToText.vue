<script setup>
import { ref, computed } from 'vue';
import Tesseract from 'tesseract.js';
import { Copy, Check, Download } from 'lucide-vue-next';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import { saveBytesAsDownload } from '@/utils/pdfTools';

defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const file = ref(null);
const previewUrl = ref('');
const language = ref('eng');
const extractedText = ref('');
const copied = ref(false);

const processing = ref(false);
const progress = ref(0);
const progressLabel = ref('Initializing Tesseract OCR...');
const errorMessage = ref('');

const languages = [
    { code: 'eng', name: 'English' },
    { code: 'spa', name: 'Spanish' },
    { code: 'fra', name: 'French' },
    { code: 'deu', name: 'German' },
    { code: 'ita', name: 'Italian' },
    { code: 'por', name: 'Portuguese' },
    { code: 'hin', name: 'Hindi' },
    { code: 'ara', name: 'Arabic' },
    { code: 'chi_sim', name: 'Chinese (Simplified)' },
    { code: 'jpn', name: 'Japanese' },
];

const wordCount = computed(() => {
    const trimmed = extractedText.value.trim();
    return trimmed ? trimmed.split(/\s+/).length : 0;
});

function onFilesSelected(files) {
    const picked = files[0];
    if (!picked) return;
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
    file.value = picked;
    previewUrl.value = URL.createObjectURL(picked);
    extractedText.value = '';
    errorMessage.value = '';
}

async function runOcr() {
    if (!file.value) return;
    processing.value = true;
    progress.value = 5;
    progressLabel.value = 'Loading OCR language model...';
    errorMessage.value = '';

    try {
        const result = await Tesseract.recognize(file.value, language.value, {
            logger: (m) => {
                if (m.status) {
                    progressLabel.value = m.status.charAt(0).toUpperCase() + m.status.slice(1);
                }
                if (typeof m.progress === 'number') {
                    progress.value = Math.max(5, Math.round(m.progress * 100));
                }
            },
        });
        extractedText.value = result.data.text || '';
        progress.value = 100;
    } catch (err) {
        errorMessage.value = err?.message || 'OCR failed. Make sure your browser can fetch Tesseract language data.';
    } finally {
        processing.value = false;
    }
}

async function copyText() {
    if (!extractedText.value) return;
    await navigator.clipboard.writeText(extractedText.value);
    copied.value = true;
    setTimeout(() => (copied.value = false), 2000);
}

function downloadTxt() {
    const base = (file.value?.name || 'ocr-text').replace(/\.[^.]+$/, '');
    const blob = new Blob([extractedText.value], { type: 'text/plain;charset=utf-8' });
    saveBytesAsDownload(blob, `${base}-ocr.txt`, 'text/plain');
}

function resetTool() {
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
    file.value = null;
    previewUrl.value = '';
    extractedText.value = '';
    progress.value = 0;
    errorMessage.value = '';
}
</script>

<template>
    <ToolWorkspace
        :tool="tool"
        :next-actions="nextActions"
        :processing="processing"
        :progress="progress"
        :progress-label="progressLabel"
        :can-process="Boolean(file)"
        process-label="Extract Text (OCR)"
        :completed="false"
        :error-message="errorMessage"
        @process="runOcr"
        @reset="resetTool"
    >
        <template #main>
            <div class="space-y-5">
                <FileUploader
                    :files="file ? [file] : []"
                    accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                    title="Drop a JPG, PNG, or WebP image for OCR"
                    subtitle="Extracts printed or handwritten text directly in your browser using Tesseract.js"
                    @files-selected="onFilesSelected"
                    @remove-file="resetTool"
                />

                <div v-if="previewUrl || extractedText" class="grid gap-5 lg:grid-cols-2">
                    <div v-if="previewUrl" class="rounded-lg border border-[#E5E7EB] bg-white p-4">
                        <p class="mb-2 text-xs font-semibold text-[#5B6470] uppercase">Source Image</p>
                        <img :src="previewUrl" alt="OCR source" class="max-h-80 w-full rounded-md bg-[#F8F9FA] object-contain" />
                    </div>

                    <div class="flex flex-col rounded-lg border border-[#E5E7EB] bg-white p-4">
                        <div class="mb-2 flex items-center justify-between">
                            <p class="text-xs font-semibold text-[#5B6470] uppercase">Extracted Text ({{ wordCount }} words)</p>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    :disabled="!extractedText"
                                    @click="copyText"
                                    class="inline-flex min-h-[34px] items-center gap-1 rounded-md border border-[#E5E7EB] px-2.5 py-1 text-xs font-semibold text-[#1A1D21] hover:bg-[#F8F9FA] disabled:opacity-40"
                                >
                                    <Check v-if="copied" class="h-3.5 w-3.5 text-[#0F6E56]" />
                                    <Copy v-else class="h-3.5 w-3.5" />
                                    {{ copied ? 'Copied' : 'Copy Text' }}
                                </button>
                                <button
                                    type="button"
                                    :disabled="!extractedText"
                                    @click="downloadTxt"
                                    class="inline-flex min-h-[34px] items-center gap-1 rounded-md bg-[#0F6E56] px-2.5 py-1 text-xs font-semibold text-white hover:bg-[#0B5542] disabled:opacity-40"
                                >
                                    <Download class="h-3.5 w-3.5" />
                                    Download .txt
                                </button>
                            </div>
                        </div>

                        <textarea
                            v-model="extractedText"
                            rows="12"
                            placeholder="Click 'Extract Text (OCR)' on the right to recognize text from your image..."
                            class="w-full flex-1 rounded-md border border-[#D1D5DB] bg-[#F8F9FA] p-3 text-sm text-[#1A1D21] focus:border-[#0F6E56] focus:bg-white focus:outline-none"
                        ></textarea>
                    </div>
                </div>
            </div>
        </template>

        <template #sidebar>
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Document Language</label>
                    <select v-model="language" class="mt-1.5 w-full rounded-md border border-[#D1D5DB] px-3 py-2 text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none">
                        <option v-for="lang in languages" :key="lang.code" :value="lang.code">
                            {{ lang.name }}
                        </option>
                    </select>
                </div>

                <div class="rounded-md border border-[#E5E7EB] bg-[#F8F9FA] p-3 text-xs leading-relaxed text-[#5B6470]">
                    <p class="font-semibold text-[#1A1D21]">Zero Server Upload</p>
                    <p class="mt-0.5">OCR executes locally inside a WebAssembly worker in your browser.</p>
                </div>
            </div>
        </template>
    </ToolWorkspace>
</template>
