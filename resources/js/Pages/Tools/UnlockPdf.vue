<script setup>
import { ref } from 'vue';
import { Eye, EyeOff } from 'lucide-vue-next';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import { readFileAsUint8Array, unlockPdf, saveBytesAsDownload } from '@/utils/pdfTools';

defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const file = ref(null);
const pdfBytes = ref(null);
const password = ref('');
const showPassword = ref(false);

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

async function handleProcess() {
    if (!pdfBytes.value || !password.value) return;
    processing.value = true;
    progress.value = 55;
    errorMessage.value = '';
    try {
        const plainBytes = await unlockPdf(pdfBytes.value, password.value);
        progress.value = 100;
        const base = (file.value?.name || 'document').replace(/\.pdf$/i, '');
        resultBytes.value = plainBytes;
        resultFilename.value = `${base}-unlocked.pdf`;
        saveBytesAsDownload(plainBytes, resultFilename.value);
        completed.value = true;
    } catch (err) {
        errorMessage.value = 'Incorrect password or unsupported encryption format. Please verify the current password.';
    } finally {
        processing.value = false;
    }
}

function resetTool() {
    completed.value = false;
    file.value = null;
    pdfBytes.value = null;
    password.value = '';
    errorMessage.value = '';
}
</script>

<template>
    <ToolWorkspace
        :tool="tool"
        :next-actions="nextActions"
        :processing="processing"
        :progress="progress"
        progress-label="Decrypting PDF..."
        :can-process="Boolean(pdfBytes) && Boolean(password)"
        process-label="Unlock & Download PDF"
        :completed="completed"
        result-summary="Removed password protection cleanly inside your browser."
        :error-message="errorMessage"
        @process="handleProcess"
        @download-again="saveBytesAsDownload(resultBytes, resultFilename)"
        @reset="resetTool"
    >
        <template #main>
            <FileUploader
                :files="file ? [file] : []"
                title="Drop a password-protected PDF"
                subtitle="Enter the known password to save an unlocked copy"
                @files-selected="onFilesSelected"
                @remove-file="resetTool"
            />
        </template>

        <template #sidebar>
            <div class="space-y-3">
                <label class="block text-xs font-semibold text-[#1A1D21]">Current PDF Password</label>
                <div class="relative">
                    <input
                        v-model="password"
                        :type="showPassword ? 'text' : 'password'"
                        placeholder="Enter existing password"
                        class="w-full rounded-md border border-[#D1D5DB] py-2 pl-3 pr-9 text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none"
                    />
                    <button type="button" @click="showPassword = !showPassword" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#5B6470]">
                        <EyeOff v-if="showPassword" class="h-4 w-4" />
                        <Eye v-else class="h-4 w-4" />
                    </button>
                </div>
                <p class="text-[11px] leading-relaxed text-[#5B6470]">
                    For authorized owners: strips the password prompt so you can merge, sign, or print freely.
                </p>
            </div>
        </template>
    </ToolWorkspace>
</template>
