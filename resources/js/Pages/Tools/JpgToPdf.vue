<script setup>
import { ref } from 'vue';
import { GripVertical, Trash2 } from 'lucide-vue-next';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import { imagesToPdf, saveBytesAsDownload, formatBytes } from '@/utils/pdfTools';

defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const items = ref([]); // [{ id, file, previewUrl }]
const pageSize = ref('a4');
const orientation = ref('portrait');
const margin = ref(24);
const dragIdx = ref(null);
let nextId = 1;

const processing = ref(false);
const progress = ref(0);
const completed = ref(false);
const resultBytes = ref(null);
const errorMessage = ref('');

function onFilesSelected(files) {
    errorMessage.value = '';
    for (const f of files) {
        items.value.push({
            id: nextId++,
            file: f,
            previewUrl: URL.createObjectURL(f),
        });
    }
}

function removeItem(idx) {
    URL.revokeObjectURL(items.value[idx].previewUrl);
    items.value.splice(idx, 1);
}

function onDrop(targetIdx) {
    if (dragIdx.value === null || dragIdx.value === targetIdx) {
        dragIdx.value = null;
        return;
    }
    const copy = [...items.value];
    const [moved] = copy.splice(dragIdx.value, 1);
    copy.splice(targetIdx, 0, moved);
    dragIdx.value = null;
    items.value = copy;
}

async function handleProcess() {
    processing.value = true;
    progress.value = 10;
    errorMessage.value = '';
    try {
        const out = await imagesToPdf(
            items.value.map((i) => i.file),
            {
                pageSize: pageSize.value,
                orientation: orientation.value,
                margin: margin.value,
                onProgress: (pct) => (progress.value = pct),
            }
        );
        resultBytes.value = out;
        saveBytesAsDownload(out, 'images-to-pdf.pdf');
        completed.value = true;
    } catch (err) {
        errorMessage.value = err?.message || 'Failed to convert images to PDF.';
    } finally {
        processing.value = false;
    }
}

function resetTool() {
    completed.value = false;
    items.value.forEach((i) => URL.revokeObjectURL(i.previewUrl));
    items.value = [];
    resultBytes.value = null;
}
</script>

<template>
    <ToolWorkspace
        :tool="tool"
        :next-actions="nextActions"
        :processing="processing"
        :progress="progress"
        progress-label="Building PDF from images..."
        :can-process="items.length > 0"
        process-label="Convert to PDF & Download"
        :completed="completed"
        :result-summary="`Combined ${items.length} image(s) into a PDF (${formatBytes(resultBytes?.byteLength || 0)}).`"
        :error-message="errorMessage"
        @process="handleProcess"
        @download-again="saveBytesAsDownload(resultBytes, 'images-to-pdf.pdf')"
        @reset="resetTool"
    >
        <template #main>
            <div class="space-y-5">
                <FileUploader
                    multiple
                    :compact="items.length > 0"
                    accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                    title="Drop JPG, PNG, or WebP images"
                    subtitle="Upload one or multiple images and drag to set their page order"
                    @files-selected="onFilesSelected"
                />

                <div v-if="items.length > 0" class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4">
                    <div
                        v-for="(item, idx) in items"
                        :key="item.id"
                        draggable="true"
                        @dragstart="dragIdx = idx"
                        @dragover.prevent
                        @drop.prevent="onDrop(idx)"
                        class="group relative flex flex-col overflow-hidden rounded-lg border border-[#E5E7EB] bg-white p-2.5 cursor-grab"
                    >
                        <div class="mb-2 flex items-center justify-between text-xs font-semibold text-[#5B6470]">
                            <span class="inline-flex items-center gap-1">
                                <GripVertical class="h-3.5 w-3.5 text-[#9CA3AF]" />
                                #{{ idx + 1 }}
                            </span>
                            <button type="button" @click="removeItem(idx)" class="rounded-md p-1 text-[#5B6470] hover:bg-red-50 hover:text-red-700">
                                <Trash2 class="h-3.5 w-3.5" />
                            </button>
                        </div>
                        <div class="flex aspect-[3/4] items-center justify-center overflow-hidden rounded-md border border-[#F3F4F6] bg-[#F8F9FA]">
                            <img :src="item.previewUrl" :alt="item.file.name" class="max-h-full max-w-full object-contain" />
                        </div>
                        <p class="mt-2 truncate text-[11px] font-medium text-[#5B6470]">{{ item.file.name }}</p>
                    </div>
                </div>
            </div>
        </template>

        <template #sidebar>
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Page Size</label>
                    <select v-model="pageSize" class="mt-1.5 w-full rounded-md border border-[#D1D5DB] px-3 py-2 text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none">
                        <option value="a4">A4 (210 × 297 mm)</option>
                        <option value="letter">US Letter (8.5 × 11 in)</option>
                        <option value="fit">Fit to Image Dimensions</option>
                    </select>
                </div>

                <div v-if="pageSize !== 'fit'">
                    <label class="block text-xs font-semibold text-[#1A1D21]">Orientation</label>
                    <select v-model="orientation" class="mt-1.5 w-full rounded-md border border-[#D1D5DB] px-3 py-2 text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none">
                        <option value="portrait">Portrait</option>
                        <option value="landscape">Landscape</option>
                        <option value="auto">Auto (Match Image)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Margin ({{ margin }}pt)</label>
                    <select v-model.number="margin" class="mt-1.5 w-full rounded-md border border-[#D1D5DB] px-3 py-2 text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none">
                        <option :value="0">No Margin (0pt)</option>
                        <option :value="24">Small Margin (24pt)</option>
                        <option :value="48">Large Margin (48pt)</option>
                    </select>
                </div>
            </div>
        </template>
    </ToolWorkspace>
</template>
