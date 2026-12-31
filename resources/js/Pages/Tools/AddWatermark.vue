<script setup>
import { ref } from 'vue';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import { readFileAsUint8Array, addWatermarkToPdf, saveBytesAsDownload } from '@/utils/pdfTools';

defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const file = ref(null);
const pdfBytes = ref(null);

const mode = ref('text'); // 'text' | 'image'
const text = ref('CONFIDENTIAL');
const imageDataUrl = ref('');
const opacity = ref(0.25);
const rotation = ref(-35);
const fontSize = ref(48);
const imageScale = ref(0.35);
const color = ref('#dc2626');
const layout = ref('center'); // 'center' | 'tiled' | 'top-left' | 'bottom-right'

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

function onWatermarkImage(e) {
    const f = e.target.files?.[0];
    if (!f) return;
    const reader = new FileReader();
    reader.onload = () => (imageDataUrl.value = reader.result);
    reader.readAsDataURL(f);
    e.target.value = '';
}

async function handleProcess() {
    processing.value = true;
    progress.value = 50;
    try {
        const out = await addWatermarkToPdf(pdfBytes.value, {
            mode: mode.value,
            text: text.value,
            imageDataUrl: imageDataUrl.value,
            opacity: opacity.value,
            rotation: rotation.value,
            fontSize: fontSize.value,
            imageScale: imageScale.value,
            color: color.value,
            layout: layout.value,
        });
        progress.value = 100;
        const base = (file.value?.name || 'document').replace(/\.pdf$/i, '');
        resultBytes.value = out;
        resultFilename.value = `${base}-watermarked.pdf`;
        saveBytesAsDownload(out, resultFilename.value);
        completed.value = true;
    } catch (err) {
        errorMessage.value = err?.message || 'Failed to apply watermark.';
    } finally {
        processing.value = false;
    }
}

function resetTool() {
    completed.value = false;
    file.value = null;
    pdfBytes.value = null;
}
</script>

<template>
    <ToolWorkspace
        :tool="tool"
        :next-actions="nextActions"
        :processing="processing"
        :progress="progress"
        progress-label="Stamping watermark..."
        :can-process="Boolean(pdfBytes) && (mode === 'text' ? Boolean(text.trim()) : Boolean(imageDataUrl))"
        process-label="Apply Watermark & Download"
        :completed="completed"
        result-summary="Stamped watermark cleanly across all PDF pages."
        :error-message="errorMessage"
        @process="handleProcess"
        @download-again="saveBytesAsDownload(resultBytes, resultFilename)"
        @reset="resetTool"
    >
        <template #main>
            <div class="space-y-6">
                <FileUploader
                    :files="file ? [file] : []"
                    title="Drop a PDF to watermark"
                    subtitle="Stamp text or logo watermarks on every page"
                    @files-selected="onFilesSelected"
                    @remove-file="resetTool"
                />

                <!-- Live Watermark Preview Card -->
                <div class="rounded-lg border border-[#E5E7EB] bg-white p-6">
                    <p class="text-xs font-semibold tracking-wide text-[#5B6470] uppercase">Watermark Style Preview</p>
                    <div class="relative mx-auto mt-4 flex h-64 w-48 items-center justify-center overflow-hidden rounded-md border border-[#D1D5DB] bg-white">
                        <div class="space-y-2.5 p-4 w-full opacity-20">
                            <div class="h-2 w-full rounded bg-slate-400"></div>
                            <div class="h-2 w-5/6 rounded bg-slate-400"></div>
                            <div class="h-2 w-full rounded bg-slate-400"></div>
                            <div class="h-2 w-3/4 rounded bg-slate-400"></div>
                        </div>
                        <div
                            v-if="mode === 'text'"
                            class="pointer-events-none absolute font-extrabold tracking-wider select-none"
                            :style="{
                                color,
                                opacity,
                                fontSize: `${Math.max(12, fontSize * 0.42)}px`,
                                transform: `rotate(${rotation}deg)`,
                            }"
                        >
                            {{ text || 'WATERMARK' }}
                        </div>
                        <img
                            v-else-if="imageDataUrl"
                            :src="imageDataUrl"
                            class="pointer-events-none absolute max-w-[70%] object-contain"
                            :style="{ opacity, transform: `rotate(${rotation}deg)` }"
                            alt="Watermark preview"
                        />
                    </div>
                </div>
            </div>
        </template>

        <template #sidebar>
            <div class="space-y-4">
                <div class="grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        @click="mode = 'text'"
                        class="min-h-[38px] rounded-md border py-2 text-xs font-semibold transition-colors"
                        :class="mode === 'text' ? 'border-[#0F6E56] bg-[#0F6E56]/5 text-[#0F6E56]' : 'border-[#E5E7EB] text-[#5B6470]'"
                    >
                        Text Watermark
                    </button>
                    <button
                        type="button"
                        @click="mode = 'image'"
                        class="min-h-[38px] rounded-md border py-2 text-xs font-semibold transition-colors"
                        :class="mode === 'image' ? 'border-[#0F6E56] bg-[#0F6E56]/5 text-[#0F6E56]' : 'border-[#E5E7EB] text-[#5B6470]'"
                    >
                        Image / Logo
                    </button>
                </div>

                <div v-if="mode === 'text'" class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-[#1A1D21]">Watermark Text</label>
                        <input v-model="text" type="text" class="mt-1 w-full rounded-md border border-[#D1D5DB] px-3 py-2 text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none" />
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-[#1A1D21]">Size ({{ fontSize }}pt)</label>
                            <input v-model.number="fontSize" type="range" min="16" max="96" class="mt-2 w-full accent-[#0F6E56]" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#1A1D21]">Color</label>
                            <input v-model="color" type="color" class="mt-1 h-8 w-full rounded-md border border-[#D1D5DB]" />
                        </div>
                    </div>
                </div>

                <div v-else class="space-y-3">
                    <label class="block cursor-pointer rounded-md border border-dashed border-[#CBD5E1] bg-[#F8F9FA] p-3 text-center text-xs font-semibold text-[#1A1D21] hover:border-[#0F6E56]">
                        {{ imageDataUrl ? 'Change Watermark Image' : 'Upload PNG / JPG Logo' }}
                        <input type="file" accept="image/png,image/jpeg" class="hidden" @change="onWatermarkImage" />
                    </label>
                    <div>
                        <label class="block text-xs font-semibold text-[#1A1D21]">Image Scale ({{ Math.round(imageScale * 100) }}%)</label>
                        <input v-model.number="imageScale" type="range" min="0.1" max="0.8" step="0.05" class="mt-1 w-full accent-[#0F6E56]" />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Opacity ({{ Math.round(opacity * 100) }}%)</label>
                    <input v-model.number="opacity" type="range" min="0.05" max="0.95" step="0.05" class="mt-1 w-full accent-[#0F6E56]" />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Rotation ({{ rotation }}°)</label>
                    <input v-model.number="rotation" type="range" min="-90" max="90" step="5" class="mt-1 w-full accent-[#0F6E56]" />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Layout</label>
                    <select v-model="layout" class="mt-1 w-full rounded-md border border-[#D1D5DB] px-3 py-2 text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none">
                        <option value="center">Centered</option>
                        <option value="tiled">Tiled Pattern</option>
                        <option value="top-left">Top Left</option>
                        <option value="bottom-right">Bottom Right</option>
                    </select>
                </div>
            </div>
        </template>
    </ToolWorkspace>
</template>
