<script setup>
import { ref, watch, onMounted, nextTick } from 'vue';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import { saveBytesAsDownload } from '@/utils/pdfTools';

defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const text = ref('Privacy isn’t a feature.\nIt’s the foundation.');
const fontFamily = ref('Inter');
const fontSize = ref(64);
const textColor = ref('#ffffff');
const bgMode = ref('gradient'); // 'solid' | 'gradient'
const bgColor1 = ref('#4f46e5');
const bgColor2 = ref('#e11d48');
const align = ref('center'); // 'left' | 'center' | 'right'
const format = ref('png'); // 'png' | 'jpeg'
const sizePreset = ref('square'); // 'square' | 'portrait' | 'landscape' | 'story'

const sizeMap = {
    square: { label: 'Square (1080 × 1080)', w: 1080, h: 1080 },
    portrait: { label: 'Portrait (1080 × 1350)', w: 1080, h: 1350 },
    landscape: { label: 'Landscape (1920 × 1080)', w: 1920, h: 1080 },
    story: { label: 'Story (1080 × 1920)', w: 1080, h: 1920 },
};

const fonts = [
    { id: 'Inter', label: 'Inter (Modern Sans)' },
    { id: 'Playfair Display', label: 'Playfair Display (Editorial)' },
    { id: 'Merriweather', label: 'Merriweather (Serif)' },
    { id: 'JetBrains Mono', label: 'JetBrains Mono (Code)' },
    { id: 'Dancing Script', label: 'Dancing Script (Cursive)' },
];

const gradientPresets = [
    ['#4f46e5', '#e11d48'],
    ['#0f172a', '#334155'],
    ['#059669', '#0284c7'],
    ['#f59e0b', '#dc2626'],
    ['#ec4899', '#8b5cf6'],
];

const canvasRef = ref(null);
const processing = ref(false);
const completed = ref(false);
const lastBlob = ref(null);
const lastFilename = ref('');

function wrapTextLines(ctx, content, maxWidth) {
    const paragraphs = (content || '').split(/\r?\n/);
    const lines = [];
    for (const para of paragraphs) {
        if (!para.trim()) {
            lines.push('');
            continue;
        }
        const words = para.split(' ');
        let current = words[0];
        for (let i = 1; i < words.length; i++) {
            const test = `${current} ${words[i]}`;
            if (ctx.measureText(test).width > maxWidth) {
                lines.push(current);
                current = words[i];
            } else {
                current = test;
            }
        }
        lines.push(current);
    }
    return lines;
}

async function renderCanvas() {
    if (!canvasRef.value) return;
    if (document.fonts && document.fonts.ready) {
        await document.fonts.ready;
    }

    const canvas = canvasRef.value;
    const { w, h } = sizeMap[sizePreset.value];
    canvas.width = w;
    canvas.height = h;
    const ctx = canvas.getContext('2d');

    if (bgMode.value === 'gradient') {
        const grad = ctx.createLinearGradient(0, 0, w, h);
        grad.addColorStop(0, bgColor1.value);
        grad.addColorStop(1, bgColor2.value);
        ctx.fillStyle = grad;
    } else {
        ctx.fillStyle = bgColor1.value;
    }
    ctx.fillRect(0, 0, w, h);

    const pad = Math.round(w * 0.1);
    const maxW = w - pad * 2;
    ctx.font = `700 ${fontSize.value}px "${fontFamily.value}", sans-serif`;
    ctx.fillStyle = textColor.value;
    ctx.textBaseline = 'middle';
    ctx.textAlign = align.value;

    const lines = wrapTextLines(ctx, text.value, maxW);
    const lineHeight = fontSize.value * 1.38;
    const totalH = lines.length * lineHeight;
    let startY = (h - totalH) / 2 + lineHeight / 2;

    const drawX = align.value === 'left' ? pad : align.value === 'right' ? w - pad : w / 2;

    for (const line of lines) {
        ctx.fillText(line, drawX, startY);
        startY += lineHeight;
    }
}

onMounted(async () => {
    await nextTick();
    renderCanvas();
});

watch([text, fontFamily, fontSize, textColor, bgMode, bgColor1, bgColor2, align, sizePreset], () => {
    renderCanvas();
});

async function handleDownload() {
    processing.value = true;
    await renderCanvas();
    const mime = format.value === 'jpeg' ? 'image/jpeg' : 'image/png';
    const ext = format.value === 'jpeg' ? 'jpg' : 'png';

    canvasRef.value.toBlob(
        (blob) => {
            lastBlob.value = blob;
            lastFilename.value = `signvault-graphic-${sizePreset.value}.${ext}`;
            saveBytesAsDownload(blob, lastFilename.value, mime);
            processing.value = false;
            completed.value = true;
        },
        mime,
        0.95
    );
}
</script>

<template>
    <ToolWorkspace
        :tool="tool"
        :next-actions="nextActions"
        :processing="processing"
        :progress="100"
        :can-process="Boolean(text.trim())"
        :process-label="`Download ${format.toUpperCase()} Image`"
        :completed="completed"
        :result-summary="`Exported ${sizeMap[sizePreset].label} graphic as ${format.toUpperCase()}.`"
        @process="handleDownload"
        @download-again="saveBytesAsDownload(lastBlob, lastFilename, lastBlob?.type)"
        @reset="completed = false"
    >
        <template #main>
            <div class="space-y-4">
                <div class="rounded-lg border border-[#E5E7EB] bg-white p-4">
                    <label class="block text-xs font-semibold text-[#5B6470] uppercase">Your Text</label>
                    <textarea
                        v-model="text"
                        rows="3"
                        class="mt-2 w-full rounded-md border border-[#D1D5DB] p-3 text-sm text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none"
                        placeholder="Type quote, title, or announcement..."
                    ></textarea>
                </div>

                <div class="flex items-center justify-center rounded-lg border border-[#E5E7EB] bg-[#F3F4F6] p-4">
                    <canvas
                        ref="canvasRef"
                        class="max-h-[460px] max-w-full rounded-md border border-[#D1D5DB] shadow-sm"
                    ></canvas>
                </div>
            </div>
        </template>

        <template #sidebar>
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Canvas Size</label>
                    <select v-model="sizePreset" class="mt-1 w-full rounded-md border border-[#D1D5DB] px-3 py-2 text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none">
                        <option v-for="(val, key) in sizeMap" :key="key" :value="key">{{ val.label }}</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Font Family</label>
                    <select v-model="fontFamily" class="mt-1 w-full rounded-md border border-[#D1D5DB] px-3 py-2 text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none">
                        <option v-for="f in fonts" :key="f.id" :value="f.id">{{ f.label }}</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-[#1A1D21]">Size ({{ fontSize }}px)</label>
                        <input v-model.number="fontSize" type="range" min="24" max="120" class="mt-2 w-full accent-[#0F6E56]" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#1A1D21]">Text Color</label>
                        <input v-model="textColor" type="color" class="mt-1 h-8 w-full rounded-md border border-[#D1D5DB]" />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Alignment</label>
                    <div class="mt-1.5 grid grid-cols-3 gap-1.5">
                        <button
                            v-for="a in ['left', 'center', 'right']"
                            :key="a"
                            type="button"
                            @click="align = a"
                            class="min-h-[34px] rounded-md border py-1.5 text-xs font-semibold capitalize"
                            :class="align === a ? 'border-[#0F6E56] bg-[#0F6E56]/5 text-[#0F6E56]' : 'border-[#E5E7EB] text-[#5B6470]'"
                        >
                            {{ a }}
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Background</label>
                    <div class="mt-1.5 grid grid-cols-2 gap-2">
                        <button type="button" @click="bgMode = 'gradient'" class="min-h-[34px] rounded-md border py-1.5 text-xs font-semibold" :class="bgMode === 'gradient' ? 'border-[#0F6E56] bg-[#0F6E56]/5 text-[#0F6E56]' : 'border-[#E5E7EB] text-[#5B6470]'">Gradient</button>
                        <button type="button" @click="bgMode = 'solid'" class="min-h-[34px] rounded-md border py-1.5 text-xs font-semibold" :class="bgMode === 'solid' ? 'border-[#0F6E56] bg-[#0F6E56]/5 text-[#0F6E56]' : 'border-[#E5E7EB] text-[#5B6470]'">Solid</button>
                    </div>

                    <div class="mt-2 flex items-center gap-2">
                        <input v-model="bgColor1" type="color" class="h-8 w-full rounded-md border border-[#D1D5DB]" />
                        <input v-if="bgMode === 'gradient'" v-model="bgColor2" type="color" class="h-8 w-full rounded-md border border-[#D1D5DB]" />
                    </div>

                    <div v-if="bgMode === 'gradient'" class="mt-2 flex gap-1.5">
                        <button
                            v-for="(pair, idx) in gradientPresets"
                            :key="idx"
                            type="button"
                            @click="bgColor1 = pair[0]; bgColor2 = pair[1]"
                            class="h-6 flex-1 rounded border border-[#E5E7EB]"
                            :style="{ background: `linear-gradient(135deg, ${pair[0]}, ${pair[1]})` }"
                        ></button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Export Format</label>
                    <div class="mt-1.5 grid grid-cols-2 gap-2">
                        <button type="button" @click="format = 'png'" class="min-h-[34px] rounded-md border py-1.5 text-xs font-semibold" :class="format === 'png' ? 'border-[#0F6E56] bg-[#0F6E56]/5 text-[#0F6E56]' : 'border-[#E5E7EB] text-[#5B6470]'">PNG</button>
                        <button type="button" @click="format = 'jpeg'" class="min-h-[34px] rounded-md border py-1.5 text-xs font-semibold" :class="format === 'jpeg' ? 'border-[#0F6E56] bg-[#0F6E56]/5 text-[#0F6E56]' : 'border-[#E5E7EB] text-[#5B6470]'">JPG</button>
                    </div>
                </div>
            </div>
        </template>
    </ToolWorkspace>
</template>
