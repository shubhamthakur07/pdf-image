<script setup>
import { ref } from 'vue';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import { htmlToPdfBytes, textToCleanPdfBytes, saveBytesAsDownload } from '@/utils/pdfTools';

defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const inputMode = ref('html'); // 'html' | 'text'
const documentTitle = ref('Project Proposal');
const htmlInput = ref(`<h1>Project Overview</h1>
<p>This document was generated 100% locally inside your browser using SignVault PDF with zero server uploads.</p>
<h2>Key Deliverables</h2>
<ul>
  <li>Privacy-first client-side document workflows</li>
  <li>Clean typography and multi-page layout</li>
  <li>Instant PDF export ready for e-signing</li>
</ul>`);
const textInput = ref('Paste or write your clean notes, article, or contract text here.\n\nEvery paragraph automatically wraps across clean PDF pages.');

const pageSize = ref('a4');
const margin = ref(42);
const fontSize = ref(11);
const showPreview = ref(false);

const processing = ref(false);
const progress = ref(0);
const completed = ref(false);
const resultBytes = ref(null);
const errorMessage = ref('');

async function handleProcess() {
    processing.value = true;
    progress.value = 50;
    errorMessage.value = '';
    try {
        const bytes = inputMode.value === 'html'
            ? await htmlToPdfBytes(htmlInput.value, { pageSize: pageSize.value, margin: margin.value })
            : textToCleanPdfBytes(textInput.value, {
                title: documentTitle.value,
                pageSize: pageSize.value,
                margin: margin.value,
                fontSize: fontSize.value,
            });
        progress.value = 100;
        resultBytes.value = bytes;
        saveBytesAsDownload(bytes, 'converted-document.pdf');
        completed.value = true;
    } catch (err) {
        errorMessage.value = err?.message || 'Failed to generate PDF.';
    } finally {
        processing.value = false;
    }
}

function resetTool() {
    completed.value = false;
    resultBytes.value = null;
}
</script>

<template>
    <ToolWorkspace
        :tool="tool"
        :next-actions="nextActions"
        :processing="processing"
        :progress="progress"
        progress-label="Generating PDF..."
        :can-process="inputMode === 'html' ? Boolean(htmlInput.trim()) : Boolean(textInput.trim())"
        process-label="Generate & Download PDF"
        :completed="completed"
        result-summary="Generated a clean multi-page PDF directly from your content."
        :error-message="errorMessage"
        @process="handleProcess"
        @download-again="saveBytesAsDownload(resultBytes, 'converted-document.pdf')"
        @reset="resetTool"
    >
        <template #main>
            <div class="space-y-4 rounded-lg border border-[#E5E7EB] bg-white p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div class="flex gap-2">
                        <button
                            type="button"
                            @click="inputMode = 'html'"
                            class="min-h-[36px] rounded-md px-3.5 py-1.5 text-xs font-semibold transition-colors"
                            :class="inputMode === 'html' ? 'bg-[#0F6E56] text-white' : 'border border-[#E5E7EB] bg-[#F8F9FA] text-[#5B6470]'"
                        >
                            Formatted HTML
                        </button>
                        <button
                            type="button"
                            @click="inputMode = 'text'"
                            class="min-h-[36px] rounded-md px-3.5 py-1.5 text-xs font-semibold transition-colors"
                            :class="inputMode === 'text' ? 'bg-[#0F6E56] text-white' : 'border border-[#E5E7EB] bg-[#F8F9FA] text-[#5B6470]'"
                        >
                            Plain Text
                        </button>
                    </div>

                    <button
                        v-if="inputMode === 'html'"
                        type="button"
                        @click="showPreview = !showPreview"
                        class="text-xs font-semibold text-[#0F6E56] hover:underline"
                    >
                        {{ showPreview ? 'Edit HTML' : 'Preview Rendered' }}
                    </button>
                </div>

                <div v-if="inputMode === 'html'">
                    <div
                        v-if="showPreview"
                        class="guide-prose min-h-80 rounded-md border border-[#E5E7EB] bg-[#F8F9FA] p-5"
                        v-html="htmlInput"
                    ></div>
                    <textarea
                        v-else
                        v-model="htmlInput"
                        rows="14"
                        class="w-full rounded-md border border-[#D1D5DB] bg-[#F8F9FA] p-4 font-mono text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:bg-white focus:outline-none"
                        placeholder="<h1>Title</h1><p>Paste HTML here...</p>"
                    ></textarea>
                </div>

                <div v-else class="space-y-3">
                    <input
                        v-model="documentTitle"
                        type="text"
                        placeholder="Document Heading (optional)"
                        class="w-full rounded-md border border-[#D1D5DB] px-3.5 py-2 text-sm font-semibold text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none"
                    />
                    <textarea
                        v-model="textInput"
                        rows="13"
                        class="w-full rounded-md border border-[#D1D5DB] bg-[#F8F9FA] p-4 text-sm text-[#1A1D21] focus:border-[#0F6E56] focus:bg-white focus:outline-none"
                        placeholder="Write or paste text..."
                    ></textarea>
                </div>
            </div>
        </template>

        <template #sidebar>
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Page Size</label>
                    <select v-model="pageSize" class="mt-1.5 w-full rounded-md border border-[#D1D5DB] px-3 py-2 text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none">
                        <option value="a4">A4</option>
                        <option value="letter">US Letter</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Margins ({{ margin }}pt)</label>
                    <input v-model.number="margin" type="range" min="20" max="72" class="mt-1 w-full accent-[#0F6E56]" />
                </div>
                <div v-if="inputMode === 'text'">
                    <label class="block text-xs font-semibold text-[#1A1D21]">Font Size ({{ fontSize }}pt)</label>
                    <input v-model.number="fontSize" type="range" min="9" max="18" class="mt-1 w-full accent-[#0F6E56]" />
                </div>
            </div>
        </template>
    </ToolWorkspace>
</template>
