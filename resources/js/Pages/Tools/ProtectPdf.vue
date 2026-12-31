<script setup>
import { ref, computed } from 'vue';
import { Eye, EyeOff } from 'lucide-vue-next';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import { readFileAsUint8Array, protectPdf, saveBytesAsDownload } from '@/utils/pdfTools';

defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const file = ref(null);
const pdfBytes = ref(null);
const userPassword = ref('');
const confirmPassword = ref('');
const showPassword = ref(false);
const allowPrinting = ref(true);
const allowCopying = ref(false);
const allowModifying = ref(false);

const processing = ref(false);
const progress = ref(0);
const completed = ref(false);
const resultBytes = ref(null);
const resultFilename = ref('');
const errorMessage = ref('');

const canProcess = computed(() => {
    return Boolean(pdfBytes.value) && userPassword.value.length >= 3 && userPassword.value === confirmPassword.value;
});

async function onFilesSelected(files) {
    const picked = files[0];
    if (!picked) return;
    file.value = picked;
    errorMessage.value = '';
    pdfBytes.value = await readFileAsUint8Array(picked);
}

async function handleProcess() {
    if (!canProcess.value) return;
    processing.value = true;
    progress.value = 55;
    errorMessage.value = '';
    try {
        const encrypted = await protectPdf(pdfBytes.value, {
            userPassword: userPassword.value,
            ownerPassword: `${userPassword.value}-owner`,
            allowPrinting: allowPrinting.value,
            allowCopying: allowCopying.value,
            allowModifying: allowModifying.value,
        });
        progress.value = 100;
        const base = (file.value?.name || 'document').replace(/\.pdf$/i, '');
        resultBytes.value = encrypted;
        resultFilename.value = `${base}-protected.pdf`;
        saveBytesAsDownload(encrypted, resultFilename.value);
        completed.value = true;
    } catch (err) {
        errorMessage.value = err?.message || 'Failed to encrypt PDF.';
    } finally {
        processing.value = false;
    }
}

function resetTool() {
    completed.value = false;
    file.value = null;
    pdfBytes.value = null;
    userPassword.value = '';
    confirmPassword.value = '';
}
</script>

<template>
    <ToolWorkspace
        :tool="tool"
        :next-actions="nextActions"
        :processing="processing"
        :progress="progress"
        progress-label="Encrypting PDF locally..."
        :can-process="canProcess"
        process-label="Protect & Download PDF"
        :completed="completed"
        result-summary="Encrypted your PDF with password protection locally in your browser."
        :error-message="errorMessage"
        @process="handleProcess"
        @download-again="saveBytesAsDownload(resultBytes, resultFilename)"
        @reset="resetTool"
    >
        <template #main>
            <FileUploader
                :files="file ? [file] : []"
                title="Drop a PDF to password-protect"
                subtitle="Your file and password never leave your device"
                @files-selected="onFilesSelected"
                @remove-file="resetTool"
            />
        </template>

        <template #sidebar>
            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Open Password (min 3 chars)</label>
                    <div class="relative mt-1">
                        <input
                            v-model="userPassword"
                            :type="showPassword ? 'text' : 'password'"
                            placeholder="Enter strong password"
                            class="w-full rounded-md border border-[#D1D5DB] py-2 pl-3 pr-9 text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none"
                        />
                        <button type="button" @click="showPassword = !showPassword" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#5B6470]">
                            <EyeOff v-if="showPassword" class="h-4 w-4" />
                            <Eye v-else class="h-4 w-4" />
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Confirm Password</label>
                    <input
                        v-model="confirmPassword"
                        :type="showPassword ? 'text' : 'password'"
                        placeholder="Repeat password"
                        class="mt-1 w-full rounded-md border border-[#D1D5DB] px-3 py-2 text-xs text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none"
                    />
                    <p v-if="confirmPassword && userPassword !== confirmPassword" class="mt-1 text-[11px] font-medium text-red-700">
                        Passwords do not match.
                    </p>
                </div>

                <div class="space-y-2 border-t border-[#E5E7EB] pt-3 text-xs">
                    <p class="font-semibold text-[#1A1D21]">Permissions</p>
                    <label class="flex items-center gap-2 text-[#5B6470]">
                        <input v-model="allowPrinting" type="checkbox" class="rounded border-[#D1D5DB] accent-[#0F6E56]" />
                        Allow high-res printing
                    </label>
                    <label class="flex items-center gap-2 text-[#5B6470]">
                        <input v-model="allowCopying" type="checkbox" class="rounded border-[#D1D5DB] accent-[#0F6E56]" />
                        Allow copying text &amp; graphics
                    </label>
                    <label class="flex items-center gap-2 text-[#5B6470]">
                        <input v-model="allowModifying" type="checkbox" class="rounded border-[#D1D5DB] accent-[#0F6E56]" />
                        Allow editing &amp; annotations
                    </label>
                </div>
            </div>
        </template>
    </ToolWorkspace>
</template>
