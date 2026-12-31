<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import { extractDocxToText, textToCleanPdfBytes, saveBytesAsDownload } from '@/utils/pdfTools';

defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const file = ref(null);
const engineMode = ref('browser'); // 'browser' | 'server'
const libreOfficeReady = ref(false);
const extractedPreview = ref('');

const processing = ref(false);
const progress = ref(0);
const completed = ref(false);
const resultPayload = ref(null);
const resultFilename = ref('');
const errorMessage = ref('');

onMounted(async () => {
    try {
        const { data } = await axios.get('/api/convert/capabilities');
        libreOfficeReady.value = Boolean(data?.libreoffice_available);
    } catch {
        libreOfficeReady.value = false;
    }
});

async function onFilesSelected(files) {
    const picked = files[0];
    if (!picked) return;
    file.value = picked;
    errorMessage.value = '';
    extractedPreview.value = '';

    const ext = (picked.name.split('.').pop() || '').toLowerCase();
    if (ext === 'txt' || ext === 'csv') {
        extractedPreview.value = await picked.text();
    } else if (ext === 'docx') {
        try {
            extractedPreview.value = await extractDocxToText(picked);
        } catch {
            // Optional fallback
        }
    }
}

async function handleProcess() {
    if (!file.value) return;
    processing.value = true;
    progress.value = 25;
    errorMessage.value = '';
    const baseName = file.value.name.replace(/\.[^.]+$/, '');

    try {
        if (engineMode.value === 'server') {
            const form = new FormData();
            form.append('file', file.value);
            const resp = await axios.post('/api/convert/office-to-pdf', form, { responseType: 'blob' });
            progress.value = 100;
            resultPayload.value = resp.data;
            resultFilename.value = `${baseName}.pdf`;
            saveBytesAsDownload(resp.data, resultFilename.value);
            completed.value = true;
        } else {
            const ext = (file.value.name.split('.').pop() || '').toLowerCase();
            let text = extractedPreview.value;
            if (!text && ext === 'docx') {
                text = await extractDocxToText(file.value);
            } else if (!text && (ext === 'txt' || ext === 'csv')) {
                text = await file.value.text();
            }
            if (!text) {
                throw new Error(
                    `Browser Mode natively supports .docx, .txt, and .csv. For .${ext} layouts, switch to Server Adapter (requires LibreOffice installed on server).`
                );
            }
            const pdfBytes = textToCleanPdfBytes(text, { title: baseName });
            progress.value = 100;
            resultPayload.value = pdfBytes;
            resultFilename.value = `${baseName}.pdf`;
            saveBytesAsDownload(pdfBytes, resultFilename.value);
            completed.value = true;
        }
    } catch (err) {
        if (err?.response?.data instanceof Blob) {
            try {
                const json = JSON.parse(await err.response.data.text());
                errorMessage.value = json.message || 'Server conversion failed.';
            } catch {
                errorMessage.value = 'Server conversion endpoint returned an error.';
            }
        } else {
            errorMessage.value = err?.message || 'Conversion failed.';
        }
    } finally {
        processing.value = false;
    }
}

function resetTool() {
    completed.value = false;
    file.value = null;
    extractedPreview.value = '';
    resultPayload.value = null;
    errorMessage.value = '';
}
</script>

<template>
    <ToolWorkspace
        :tool="tool"
        :next-actions="nextActions"
        :processing="processing"
        :progress="progress"
        progress-label="Converting document to PDF..."
        :can-process="Boolean(file)"
        process-label="Convert to PDF & Download"
        :completed="completed"
        :result-summary="`Converted ${file?.name} into ${resultFilename}.`"
        :error-message="errorMessage"
        @process="handleProcess"
        @download-again="saveBytesAsDownload(resultPayload, resultFilename)"
        @reset="resetTool"
    >
        <template #main>
            <div class="space-y-4">
                <FileUploader
                    :files="file ? [file] : []"
                    accept=".docx,.doc,.xlsx,.xls,.pptx,.ppt,.txt,.csv,.rtf"
                    title="Drop Word (.docx), Excel, PowerPoint, or Text file"
                    subtitle="Browser Mode extracts .docx / .txt / .csv locally; Server Adapter supports full LibreOffice formats"
                    @files-selected="onFilesSelected"
                    @remove-file="resetTool"
                />

                <div v-if="extractedPreview" class="rounded-lg border border-[#E5E7EB] bg-white p-4">
                    <p class="mb-2 text-xs font-semibold text-[#5B6470] uppercase">Browser Mode Content Preview</p>
                    <pre class="max-h-60 overflow-auto whitespace-pre-wrap rounded-md border border-[#E5E7EB] bg-[#F8F9FA] p-3 text-xs text-[#2B3038]">{{ extractedPreview }}</pre>
                </div>
            </div>
        </template>

        <template #sidebar>
            <div class="space-y-3">
                <h2 class="font-sans text-sm font-bold text-[#1A1D21]">Conversion Engine</h2>

                <label class="flex cursor-pointer items-start gap-2.5 rounded-md border p-3 text-xs transition-colors" :class="engineMode === 'browser' ? 'border-[#0F6E56] bg-[#0F6E56]/5' : 'border-[#E5E7EB]'">
                    <input v-model="engineMode" type="radio" value="browser" class="mt-0.5 accent-[#0F6E56]" />
                    <div>
                        <p class="font-semibold text-[#1A1D21]">Browser Mode (Zero Upload)</p>
                        <p class="text-[#5B6470]">Extracts .docx, .txt, and .csv locally via JSZip + jsPDF.</p>
                    </div>
                </label>

                <label class="flex cursor-pointer items-start gap-2.5 rounded-md border p-3 text-xs transition-colors" :class="engineMode === 'server' ? 'border-[#0F6E56] bg-[#0F6E56]/5' : 'border-[#E5E7EB]'">
                    <input v-model="engineMode" type="radio" value="server" class="mt-0.5 accent-[#0F6E56]" />
                    <div>
                        <p class="font-semibold text-[#1A1D21]">Server LibreOffice Adapter</p>
                        <p class="text-[#5B6470]">
                            Route: <code class="rounded bg-[#F3F4F6] px-1 text-[#1A1D21]">/api/convert/office-to-pdf</code>
                            <span class="mt-1 block font-semibold" :class="libreOfficeReady ? 'text-[#0F6E56]' : 'text-[#5B6470]'">
                                {{ libreOfficeReady ? 'LibreOffice detected on server' : 'LibreOffice not installed (adapter ready)' }}
                            </span>
                        </p>
                    </div>
                </label>
            </div>
        </template>
    </ToolWorkspace>
</template>
