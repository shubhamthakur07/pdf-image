<script setup>
import { ref } from 'vue';
import { UploadCloud, FileText, X, AlertCircle } from 'lucide-vue-next';
import { formatBytes } from '@/utils/pdfTools';

const props = defineProps({
    accept: { type: String, default: '.pdf,application/pdf' },
    multiple: { type: Boolean, default: false },
    files: { type: Array, default: () => [] },
    title: { type: String, default: 'Drop your PDF file here' },
    subtitle: { type: String, default: 'Or click to browse from your device' },
    maxSizeMb: { type: Number, default: 100 },
    compact: { type: Boolean, default: false },
});

const emit = defineEmits(['files-selected', 'remove-file']);

const isDragging = ref(false);
const errorMessage = ref('');
const fileInputRef = ref(null);

function matchesAccept(file) {
    if (!props.accept || props.accept === '*') return true;
    const tokens = props.accept.split(',').map((t) => t.trim().toLowerCase());
    const name = (file.name || '').toLowerCase();
    const mime = (file.type || '').toLowerCase();

    return tokens.some((token) => {
        if (token.startsWith('.')) return name.endsWith(token);
        if (token.endsWith('/*')) return mime.startsWith(token.slice(0, -1));
        return mime === token;
    });
}

function handleFileList(fileList) {
    errorMessage.value = '';
    const incoming = Array.from(fileList || []);
    if (incoming.length === 0) return;

    const valid = [];
    const maxBytes = props.maxSizeMb * 1024 * 1024;

    for (const file of incoming) {
        if (!matchesAccept(file)) {
            errorMessage.value = `Unsupported file format: "${file.name}". Allowed: ${props.accept}`;
            continue;
        }
        if (file.size > maxBytes) {
            errorMessage.value = `"${file.name}" exceeds the ${props.maxSizeMb} MB browser limit.`;
            continue;
        }
        valid.push(file);
    }

    if (valid.length > 0) {
        emit('files-selected', props.multiple ? valid : [valid[0]]);
    }
}

function onDrop(e) {
    isDragging.value = false;
    handleFileList(e.dataTransfer?.files);
}

function onInputChange(e) {
    handleFileList(e.target.files);
    e.target.value = '';
}
</script>

<template>
    <div class="space-y-3">
        <div
            role="button"
            tabindex="0"
            @keydown.enter.prevent="fileInputRef?.click()"
            @keydown.space.prevent="fileInputRef?.click()"
            @dragover.prevent="isDragging = true"
            @dragleave.prevent="isDragging = false"
            @drop.prevent="onDrop"
            @click="fileInputRef?.click()"
            class="group relative flex cursor-pointer flex-col items-center justify-center rounded-lg border border-dashed text-center transition-colors"
            :class="[
                compact ? 'px-4 py-6' : 'px-6 py-11',
                isDragging
                    ? 'border-[#0F6E56] bg-[#0F6E56]/5'
                    : 'border-[#CBD5E1] bg-white hover:border-[#0F6E56] hover:bg-[#F8F9FA]',
            ]"
        >
            <input
                ref="fileInputRef"
                type="file"
                class="hidden"
                :accept="accept"
                :multiple="multiple"
                @change="onInputChange"
            />

            <div
                class="flex items-center justify-center rounded-md border border-[#E5E7EB] bg-[#F8F9FA] text-[#0F6E56]"
                :class="compact ? 'h-10 w-10' : 'h-12 w-12'"
            >
                <UploadCloud :class="compact ? 'h-5 w-5' : 'h-6 w-6'" />
            </div>

            <p class="mt-3 text-base font-semibold text-[#1A1D21]">{{ title }}</p>
            <p class="mt-1 text-sm text-[#5B6470]">{{ subtitle }}</p>
            <p class="mt-3 text-xs text-[#5B6470]">Files stay in your browser and are never uploaded.</p>
        </div>

        <div v-if="errorMessage" class="flex items-center gap-2 rounded-md border border-red-200 bg-red-50 px-3.5 py-2.5 text-sm text-red-700">
            <AlertCircle class="h-4 w-4 shrink-0" />
            <span>{{ errorMessage }}</span>
        </div>

        <!-- Selected Files List -->
        <div v-if="files.length > 0" class="space-y-2">
            <div
                v-for="(f, idx) in files"
                :key="`${f.name}-${idx}`"
                class="flex items-center justify-between gap-3 rounded-md border border-[#E5E7EB] bg-white px-3.5 py-2.5"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md border border-[#E5E7EB] bg-[#F8F9FA] text-[#1A1D21]">
                        <FileText class="h-4 w-4" />
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-[#1A1D21]">{{ f.name }}</p>
                        <p class="text-xs text-[#5B6470]">{{ formatBytes(f.size) }}</p>
                    </div>
                </div>
                <button
                    type="button"
                    @click.stop="$emit('remove-file', idx)"
                    class="inline-flex min-h-[36px] min-w-[36px] items-center justify-center rounded-md text-[#5B6470] transition-colors hover:bg-red-50 hover:text-red-700"
                    title="Remove file"
                    aria-label="Remove file"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>
        </div>
    </div>
</template>
