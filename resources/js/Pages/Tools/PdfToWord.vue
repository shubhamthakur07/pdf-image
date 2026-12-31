<script setup>
import { ref, onMounted } from 'vue';
import axios from 'axios';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import {
    readFileAsUint8Array,
    extractPdfTextByPage,
    buildDocxFromPages,
    saveBytesAsDownload,
} from '@/utils/pdfTools';

defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const file = ref(null);
const pdfBytes = ref(null);
const outputFormat = ref('docx'); // 'docx' | 'txt'
const engineMode = ref('browser'); // 'browser' | 'server'
const libreOfficeReady = ref(false);
const previewPages = ref([]);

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
    try {
        pdfBytes.value = await readFileAsUint8Array(picked);
        previewPages.value = await extractPdfTextByPage(pdfBytes.value);
    } catch {
        errorMessage.value = 'Unable to extract text from this PDF.';
    }
}

async function handleProcess() {
    if (!file.value) return;
    processing.value = true;
    progress.value = 25;
    errorMessage.value = '';
    const baseName = file.value.name.replace(/\.pdf$/i, '');

    try {
        if (engineMode.value === 'server') {
            const form = new FormData();
            form.append('file', file.value);
            const resp = await axios.post('/api/convert/pdf-to-word', form, { responseType: 'blob' });
            progress.value = 100;
            resultPayload.value = resp.data;
            resultFilename.value = `${baseName}.docx`;
            saveBytesAsDownload(resp.data, resultFilename.value);
            completed.value = true;
        } else {
            const pages = previewPages.value.length > 0
                ? previewPages.value
                : await extractPdfTextByPage(pdfBytes.value, (pct) => (progress.value = pct));

            if (outputFormat.value === 'txt') {
                const txt = pages.map((p) => `--- Page ${p.pageNumber} ---\n${p.text}`).join('\n\n');
                const blob = new Blob([txt], { type: 'text/plain;charset=utf-8' });
                resultPayload.value = blob;
                resultFilename.value = `${baseName}.txt`;
                saveBytesAsDownload(blob, resultFilename.value, 'text/plain');
            } else {
                const docxBlob = await buildDocxFromPages(pages);
                resultPayload.value = docxBlob;
                resultFilename.value = `${baseName}.docx`;
                saveBytesAsDownload(docxBlob, resultFilename.value);
            }
            progress.value = 100;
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
    pdfBytes.value = null;
    previewPages.value = [];
    resultPayload.value = null;
}
</script>

<template>
    <ToolWorkspace
        :tool="tool"
        :next-actions="nextActions"
        :processing="processing"
        :progress="progress"
        progress-label="Extracting document..."
        :can-process="Boolean(file)"
        :process-label="`Export as .${outputFormat} & Download`"
        :completed="completed"
        :result-summary="`Extracted ${previewPages.length} page(s) into ${resultFilename}.`"
        :error-message="errorMessage"
        @process="handleProcess"
        @download-again="saveBytesAsDownload(resultPayload, resultFilename)"
        @reset="resetTool"
    >
        <template #main>
            <div class="space-y-4">
                <FileUploader
                    :files="file ? [file] : []"
                    title="Drop a PDF to export to Word (.docx) or Text (.txt)"
                    subtitle="Extracts selectable text privately in your browser"
                    @files-selected="onFilesSelected"
                    @remove-file="resetTool"
                />

                <div v-if="previewPages.length > 0" class="rounded-lg border border-[#E5E7EB] bg-white p-4">
                    <p class="mb-2 text-xs font-semibold text-[#5B6470] uppercase">Extracted Text Preview ({{ previewPages.length }} pages)</p>
                    <div class="max-h-72 space-y-3 overflow-auto rounded-md border border-[#E5E7EB] bg-[#F8F9FA] p-3 text-xs text-[#2B3038]">
                        <div v-for="p in previewPages" :key="p.pageNumber">
                            <p class="font-bold text-[#0F6E56]">Page {{ p.pageNumber }}</p>
                            <p class="whitespace-pre-wrap">{{ p.text || '(No selectable text found on this page — try Image OCR)' }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <template #sidebar>
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Export Format</label>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        <button
                            type="button"
                            @click="outputFormat = 'docx'"
                            class="min-h-[38px] rounded-md border py-2 text-xs font-semibold transition-colors"
                            :class="outputFormat === 'docx' ? 'border-[#0F6E56] bg-[#0F6E56]/5 text-[#0F6E56]' : 'border-[#E5E7EB] text-[#5B6470]'"
                        >
                            Word (.docx)
                        </button>
                        <button
                            type="button"
                            @click="outputFormat = 'txt'"
                            class="min-h-[38px] rounded-md border py-2 text-xs font-semibold transition-colors"
                            :class="outputFormat === 'txt' ? 'border-[#0F6E56] bg-[#0F6E56]/5 text-[#0F6E56]' : 'border-[#E5E7EB] text-[#5B6470]'"
                        >
                            Plain (.txt)
                        </button>
                    </div>
                </div>

                <div class="space-y-2 border-t border-[#E5E7EB] pt-3">
                    <label class="block text-xs font-semibold text-[#1A1D21]">Conversion Engine</label>
                    <label class="flex cursor-pointer items-start gap-2 rounded-md border p-2.5 text-xs transition-colors" :class="engineMode === 'browser' ? 'border-[#0F6E56] bg-[#0F6E56]/5' : 'border-[#E5E7EB]'">
                        <input v-model="engineMode" type="radio" value="browser" class="mt-0.5 accent-[#0F6E56]" />
                        <span>Browser Mode (Zero Upload)</span>
                    </label>
                    <label class="flex cursor-pointer items-start gap-2 rounded-md border p-2.5 text-xs transition-colors" :class="engineMode === 'server' ? 'border-[#0F6E56] bg-[#0F6E56]/5' : 'border-[#E5E7EB]'">
                        <input v-model="engineMode" type="radio" value="server" class="mt-0.5 accent-[#0F6E56]" />
                        <span>
                            Server Adapter
                            <span class="block text-[11px]" :class="libreOfficeReady ? 'text-[#0F6E56]' : 'text-[#5B6470]'">
                                {{ libreOfficeReady ? 'LibreOffice available' : 'LibreOffice not installed' }}
                            </span>
                        </span>
                    </label>
                </div>
            </div>
        </template>
    </ToolWorkspace>
</template>
