<script setup>
import { ref, watch, nextTick, onBeforeUnmount } from 'vue';
import SignaturePad from 'signature_pad';
import { X, PenTool, Type, Upload, Eraser, Check, Sparkles } from 'lucide-vue-next';
import { removeWhiteBackgroundFromDataUrl, renderTypedSignatureToDataUrl } from '@/utils/pdfTools';

const props = defineProps({
    open: { type: Boolean, default: false },
    modeLabel: { type: String, default: 'Signature' }, // 'Signature' | 'Initials'
});

const emit = defineEmits(['close', 'save']);

const activeTab = ref('draw'); // 'draw' | 'type' | 'upload'
const penColor = ref('#0f172a');
const colors = [
    { label: 'Ink Black', hex: '#0f172a' },
    { label: 'Royal Blue', hex: '#1d4ed8' },
    { label: 'Crimson', hex: '#be123c' },
];

// Draw tab
const padCanvas = ref(null);
let signaturePad = null;

// Type tab
const typedText = ref(props.modeLabel === 'Initials' ? 'JD' : 'John Doe');
const cursiveFonts = [
    { name: 'Dancing Script', label: 'Classic Flow' },
    { name: 'Great Vibes', label: 'Formal Script' },
    { name: 'Pacifico', label: 'Bold Brush' },
    { name: 'Sacramento', label: 'Fine Monoline' },
    { name: 'Caveat', label: 'Natural Hand' },
];
const selectedFont = ref('Dancing Script');

// Upload tab
const rawUploadDataUrl = ref('');
const processedUploadDataUrl = ref('');
const removeWhiteBg = ref(true);

function initSignaturePad() {
    if (!padCanvas.value) return;
    const canvas = padCanvas.value;
    const ratio = Math.max(window.devicePixelRatio || 1, 1);
    const rect = canvas.getBoundingClientRect();
    canvas.width = (rect.width || 460) * ratio;
    canvas.height = (rect.height || 180) * ratio;
    const ctx = canvas.getContext('2d');
    ctx.scale(ratio, ratio);

    signaturePad = new SignaturePad(canvas, {
        minWidth: 1.2,
        maxWidth: 3.2,
        penColor: penColor.value,
    });
}

watch(
    () => props.open,
    async (isOpen) => {
        if (isOpen) {
            typedText.value = props.modeLabel === 'Initials' ? 'JD' : 'John Doe';
            await nextTick();
            if (activeTab.value === 'draw') {
                initSignaturePad();
            }
        }
    }
);

watch(activeTab, async (tab) => {
    if (tab === 'draw' && props.open) {
        await nextTick();
        initSignaturePad();
    }
});

watch(penColor, (newColor) => {
    if (signaturePad) {
        signaturePad.penColor = newColor;
    }
});

onBeforeUnmount(() => {
    signaturePad = null;
});

function clearPad() {
    signaturePad?.clear();
}

async function handleImageUpload(e) {
    const file = e.target.files?.[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = async () => {
        rawUploadDataUrl.value = reader.result;
        await applyBgRemoval();
    };
    reader.readAsDataURL(file);
    e.target.value = '';
}

async function applyBgRemoval() {
    if (!rawUploadDataUrl.value) return;
    if (removeWhiteBg.value) {
        processedUploadDataUrl.value = await removeWhiteBackgroundFromDataUrl(rawUploadDataUrl.value);
    } else {
        processedUploadDataUrl.value = rawUploadDataUrl.value;
    }
}

watch(removeWhiteBg, () => {
    applyBgRemoval();
});

async function handleSave() {
    let dataUrl = '';

    if (activeTab.value === 'draw') {
        if (!signaturePad || signaturePad.isEmpty()) return;
        dataUrl = signaturePad.toDataURL('image/png');
    } else if (activeTab.value === 'type') {
        if (!typedText.value.trim()) return;
        dataUrl = await renderTypedSignatureToDataUrl(typedText.value, selectedFont.value, penColor.value);
    } else if (activeTab.value === 'upload') {
        dataUrl = processedUploadDataUrl.value;
        if (!dataUrl) return;
    }

    emit('save', dataUrl);
    emit('close');
}
</script>

<template>
    <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div class="w-full max-w-xl overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-lg font-bold text-slate-900">Create {{ modeLabel }}</h3>
                <button
                    type="button"
                    @click="$emit('close')"
                    class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <!-- Tabs -->
            <div class="flex border-b border-slate-200 bg-slate-50/60 px-6 pt-3">
                <button
                    type="button"
                    @click="activeTab = 'draw'"
                    class="inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-semibold transition"
                    :class="activeTab === 'draw' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-800'"
                >
                    <PenTool class="h-4 w-4" />
                    Draw
                </button>
                <button
                    type="button"
                    @click="activeTab = 'type'"
                    class="inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-semibold transition"
                    :class="activeTab === 'type' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-800'"
                >
                    <Type class="h-4 w-4" />
                    Type
                </button>
                <button
                    type="button"
                    @click="activeTab = 'upload'"
                    class="inline-flex items-center gap-2 border-b-2 px-4 py-2.5 text-sm font-semibold transition"
                    :class="activeTab === 'upload' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-800'"
                >
                    <Upload class="h-4 w-4" />
                    Upload Image
                </button>
            </div>

            <div class="p-6">
                <!-- Color Picker for Draw / Type -->
                <div v-if="activeTab !== 'upload'" class="mb-4 flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500 uppercase">Ink Color</span>
                    <div class="flex items-center gap-2">
                        <button
                            v-for="c in colors"
                            :key="c.hex"
                            type="button"
                            @click="penColor = c.hex"
                            class="h-7 w-7 rounded-full border-2 transition"
                            :style="{ backgroundColor: c.hex }"
                            :class="penColor === c.hex ? 'border-indigo-500 scale-110 ring-2 ring-indigo-200' : 'border-white shadow-xs'"
                            :title="c.label"
                        ></button>
                    </div>
                </div>

                <!-- Draw Tab -->
                <div v-if="activeTab === 'draw'" class="space-y-3">
                    <div class="relative overflow-hidden rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/50">
                        <canvas
                            ref="padCanvas"
                            class="h-48 w-full touch-none cursor-crosshair"
                        ></canvas>
                        <span class="pointer-events-none absolute bottom-2 left-4 right-4 border-b border-slate-300/80"></span>
                    </div>
                    <div class="flex items-center justify-between text-xs text-slate-500">
                        <span>Draw smoothly using mouse, trackpad, or touch</span>
                        <button
                            type="button"
                            @click="clearPad"
                            class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1 font-semibold text-slate-600 hover:bg-slate-100"
                        >
                            <Eraser class="h-3.5 w-3.5" />
                            Clear
                        </button>
                    </div>
                </div>

                <!-- Type Tab -->
                <div v-else-if="activeTab === 'type'" class="space-y-4">
                    <input
                        v-model="typedText"
                        type="text"
                        placeholder="Type your name or initials..."
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                    />
                    <div class="grid max-h-56 gap-2 overflow-y-auto pr-1">
                        <button
                            v-for="font in cursiveFonts"
                            :key="font.name"
                            type="button"
                            @click="selectedFont = font.name"
                            class="flex items-center justify-between rounded-xl border px-4 py-3 text-left transition"
                            :class="
                                selectedFont === font.name
                                    ? 'border-indigo-600 bg-indigo-50/60 ring-1 ring-indigo-200'
                                    : 'border-slate-200 hover:border-slate-300'
                            "
                        >
                            <span
                                class="text-2xl leading-none"
                                :style="{ fontFamily: `'${font.name}', cursive`, color: penColor }"
                            >
                                {{ typedText || 'Signature' }}
                            </span>
                            <span class="text-xs font-medium text-slate-400">{{ font.label }}</span>
                        </button>
                    </div>
                </div>

                <!-- Upload Tab -->
                <div v-else class="space-y-4">
                    <label class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center transition hover:border-indigo-400">
                        <Upload class="h-7 w-7 text-indigo-600" />
                        <span class="mt-2 text-sm font-semibold text-slate-800">Upload handwritten signature image</span>
                        <span class="mt-0.5 text-xs text-slate-500">PNG, JPG, or WebP</span>
                        <input type="file" accept="image/png,image/jpeg,image/webp" class="hidden" @change="handleImageUpload" />
                    </label>

                    <div v-if="processedUploadDataUrl" class="space-y-3">
                        <div class="flex items-center justify-between rounded-xl bg-slate-100 px-3.5 py-2.5">
                            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-700">
                                <input v-model="removeWhiteBg" type="checkbox" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />
                                <Sparkles class="h-3.5 w-3.5 text-indigo-600" />
                                <span>Remove white paper background (transparent)</span>
                            </label>
                        </div>

                        <div class="flex h-32 items-center justify-center rounded-2xl border border-slate-200 bg-[linear-gradient(45deg,#f1f5f9_25%,transparent_25%),linear-gradient(-45deg,#f1f5f9_25%,transparent_25%),linear-gradient(45deg,transparent_75%,#f1f5f9_75%),linear-gradient(-45deg,transparent_75%,#f1f5f9_75%)] bg-[length:16px_16px] bg-[position:0_0,0_8px,8px_-8px,-8px_0px] p-3">
                            <img :src="processedUploadDataUrl" alt="Uploaded signature preview" class="max-h-24 object-contain" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 border-t border-slate-100 bg-slate-50 px-6 py-4">
                <button
                    type="button"
                    @click="$emit('close')"
                    class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    @click="handleSave"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 px-5 py-2 text-sm font-semibold text-white shadow-xs hover:bg-indigo-700"
                >
                    <Check class="h-4 w-4" />
                    Use {{ modeLabel }}
                </button>
            </div>
        </div>
    </div>
</template>
