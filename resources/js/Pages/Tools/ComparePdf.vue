<script setup>
import { ref, computed, nextTick, onBeforeUnmount } from 'vue';
import { ChevronLeft, ChevronRight, ZoomIn, ZoomOut, Eye } from 'lucide-vue-next';
import ToolWorkspace from '@/Components/ToolWorkspace.vue';
import FileUploader from '@/Components/FileUploader.vue';
import { readFileAsUint8Array, loadPdfJsDocument, renderPdfPageToCanvas } from '@/utils/pdfTools';

defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
});

const fileA = ref(null);
const fileB = ref(null);
let docA = null;
let docB = null;

const pagesA = ref(0);
const pagesB = ref(0);
const currentPage = ref(1);
const zoom = ref(1.0);
const highlightDiff = ref(false);
const diffPercent = ref(null);
const errorMessage = ref('');

const canvasARef = ref(null);
const canvasBRef = ref(null);
const canvasDiffRef = ref(null);

const maxPages = computed(() => Math.max(pagesA.value, pagesB.value));
const bothLoaded = computed(() => Boolean(fileA.value && fileB.value));

async function onSelectA(files) {
    const picked = files[0];
    if (!picked) return;
    fileA.value = picked;
    errorMessage.value = '';
    try {
        const bytes = await readFileAsUint8Array(picked);
        if (docA) await docA.destroy();
        docA = await loadPdfJsDocument(bytes);
        pagesA.value = docA.numPages;
        currentPage.value = 1;
        await nextTick();
        await renderBoth();
    } catch {
        errorMessage.value = 'Could not load Original PDF.';
    }
}

async function onSelectB(files) {
    const picked = files[0];
    if (!picked) return;
    fileB.value = picked;
    errorMessage.value = '';
    try {
        const bytes = await readFileAsUint8Array(picked);
        if (docB) await docB.destroy();
        docB = await loadPdfJsDocument(bytes);
        pagesB.value = docB.numPages;
        currentPage.value = 1;
        await nextTick();
        await renderBoth();
    } catch {
        errorMessage.value = 'Could not load Revised PDF.';
    }
}

async function renderBoth() {
    if (docA && canvasARef.value && currentPage.value <= pagesA.value) {
        await renderPdfPageToCanvas(docA, currentPage.value, canvasARef.value, zoom.value);
    }
    if (docB && canvasBRef.value && currentPage.value <= pagesB.value) {
        await renderPdfPageToCanvas(docB, currentPage.value, canvasBRef.value, zoom.value);
    }
    if (highlightDiff.value && docA && docB) {
        await nextTick();
        computePixelDiff();
    }
}

function computePixelDiff() {
    const cA = canvasARef.value;
    const cB = canvasBRef.value;
    const cDiff = canvasDiffRef.value;
    if (!cA || !cB || !cDiff) return;

    const w = Math.min(cA.width, cB.width);
    const h = Math.min(cA.height, cB.height);
    if (w <= 0 || h <= 0) return;

    cDiff.width = w;
    cDiff.height = h;
    cDiff.style.width = cA.style.width;
    cDiff.style.height = cA.style.height;

    const ctxA = cA.getContext('2d');
    const ctxB = cB.getContext('2d');
    const ctxD = cDiff.getContext('2d');

    const imgA = ctxA.getImageData(0, 0, w, h).data;
    const imgB = ctxB.getImageData(0, 0, w, h).data;
    const out = ctxD.createImageData(w, h);

    let changed = 0;
    const totalPixels = w * h;

    for (let i = 0; i < imgA.length; i += 4) {
        const diff = Math.abs(imgA[i] - imgB[i]) + Math.abs(imgA[i + 1] - imgB[i + 1]) + Math.abs(imgA[i + 2] - imgB[i + 2]);
        if (diff > 45) {
            changed++;
            out.data[i] = 225;
            out.data[i + 1] = 29;
            out.data[i + 2] = 72;
            out.data[i + 3] = 220;
        } else {
            // Subtle faded background from revised doc
            out.data[i] = imgB[i];
            out.data[i + 1] = imgB[i + 1];
            out.data[i + 2] = imgB[i + 2];
            out.data[i + 3] = 70;
        }
    }

    ctxD.putImageData(out, 0, 0);
    diffPercent.value = ((changed / totalPixels) * 100).toFixed(2);
}

async function toggleDiff() {
    highlightDiff.value = !highlightDiff.value;
    await nextTick();
    if (highlightDiff.value) {
        computePixelDiff();
    }
}

async function changePage(delta) {
    const target = currentPage.value + delta;
    if (target < 1 || target > maxPages.value) return;
    currentPage.value = target;
    await renderBoth();
}

async function adjustZoom(delta) {
    zoom.value = Math.max(0.5, Math.min(2.0, Number((zoom.value + delta).toFixed(2))));
    await renderBoth();
}

async function resetTool() {
    fileA.value = null;
    fileB.value = null;
    pagesA.value = 0;
    pagesB.value = 0;
    diffPercent.value = null;
    if (docA) { await docA.destroy(); docA = null; }
    if (docB) { await docB.destroy(); docB = null; }
}

onBeforeUnmount(async () => {
    if (docA) await docA.destroy();
    if (docB) await docB.destroy();
});
</script>

<template>
    <ToolWorkspace
        :tool="tool"
        :next-actions="nextActions"
        :can-process="bothLoaded"
        :process-label="highlightDiff ? 'Refresh Pixel Diff' : 'Compare & Highlight Differences'"
        :completed="false"
        :error-message="errorMessage"
        wide-workspace
        @process="highlightDiff ? computePixelDiff() : toggleDiff()"
        @reset="resetTool"
    >
        <template #main>
            <div class="space-y-5">
                <div class="grid gap-4 md:grid-cols-2">
                    <FileUploader
                        compact
                        :files="fileA ? [fileA] : []"
                        title="Original PDF (Left)"
                        subtitle="Drop first version"
                        @files-selected="onSelectA"
                        @remove-file="fileA = null; pagesA = 0"
                    />
                    <FileUploader
                        compact
                        :files="fileB ? [fileB] : []"
                        title="Revised PDF (Right)"
                        subtitle="Drop second version"
                        @files-selected="onSelectB"
                        @remove-file="fileB = null; pagesB = 0"
                    />
                </div>

                <div v-if="fileA || fileB" class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-[#E5E7EB] bg-white px-4 py-2 text-xs">
                        <div class="flex items-center gap-2">
                            <button type="button" :disabled="currentPage <= 1" @click="changePage(-1)" class="inline-flex min-h-[34px] min-w-[34px] items-center justify-center rounded-md border border-[#E5E7EB] disabled:opacity-40">
                                <ChevronLeft class="h-4 w-4" />
                            </button>
                            <span class="font-semibold text-[#1A1D21]">Page {{ currentPage }} / {{ maxPages }}</span>
                            <button type="button" :disabled="currentPage >= maxPages" @click="changePage(1)" class="inline-flex min-h-[34px] min-w-[34px] items-center justify-center rounded-md border border-[#E5E7EB] disabled:opacity-40">
                                <ChevronRight class="h-4 w-4" />
                            </button>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" @click="adjustZoom(-0.15)" class="inline-flex min-h-[34px] min-w-[34px] items-center justify-center rounded-md border border-[#E5E7EB]"><ZoomOut class="h-4 w-4" /></button>
                            <span class="font-semibold text-[#5B6470]">{{ Math.round(zoom * 100) }}%</span>
                            <button type="button" @click="adjustZoom(0.15)" class="inline-flex min-h-[34px] min-w-[34px] items-center justify-center rounded-md border border-[#E5E7EB]"><ZoomIn class="h-4 w-4" /></button>
                        </div>
                    </div>

                    <!-- Side-by-Side Viewer -->
                    <div class="grid gap-4 lg:grid-cols-2">
                        <div class="overflow-auto rounded-lg border border-[#E5E7EB] bg-[#F3F4F6] p-3 text-center">
                            <p class="mb-2 text-xs font-semibold text-[#5B6470]">Original ({{ pagesA }} pages)</p>
                            <canvas v-if="fileA && currentPage <= pagesA" ref="canvasARef" class="mx-auto border border-[#D1D5DB] bg-white shadow-sm"></canvas>
                            <p v-else class="py-16 text-xs text-[#5B6470]">No page {{ currentPage }}</p>
                        </div>

                        <div class="overflow-auto rounded-lg border border-[#E5E7EB] bg-[#F3F4F6] p-3 text-center">
                            <p class="mb-2 text-xs font-semibold text-[#5B6470]">Revised ({{ pagesB }} pages)</p>
                            <canvas v-if="fileB && currentPage <= pagesB" ref="canvasBRef" class="mx-auto border border-[#D1D5DB] bg-white shadow-sm"></canvas>
                            <p v-else class="py-16 text-xs text-[#5B6470]">No page {{ currentPage }}</p>
                        </div>
                    </div>

                    <!-- Visual Pixel Difference Overlay -->
                    <div v-if="highlightDiff && bothLoaded" class="overflow-auto rounded-lg border border-[#0F6E56] bg-white p-4 text-center">
                        <p class="mb-2 text-xs font-semibold text-[#0F6E56]">
                            Pixel Difference Map ({{ diffPercent }}% pixels changed on page {{ currentPage }})
                        </p>
                        <canvas ref="canvasDiffRef" class="mx-auto border border-[#D1D5DB] bg-white shadow-sm"></canvas>
                    </div>
                </div>
            </div>
        </template>

        <template #sidebar>
            <div class="space-y-4">
                <h2 class="font-sans text-sm font-bold text-[#1A1D21]">Comparison Controls</h2>
                <button
                    type="button"
                    :disabled="!bothLoaded"
                    @click="toggleDiff"
                    class="flex min-h-[40px] w-full items-center justify-center gap-2 rounded-md border px-3.5 py-2 text-xs font-semibold transition-colors disabled:opacity-40"
                    :class="highlightDiff ? 'border-[#0F6E56] bg-[#0F6E56]/5 text-[#0F6E56]' : 'border-[#E5E7EB] bg-white text-[#1A1D21] hover:border-[#0F6E56]'"
                >
                    <Eye class="h-4 w-4" />
                    {{ highlightDiff ? 'Hide Difference Map' : 'Show Pixel Diff Map' }}
                </button>
                <p class="text-xs leading-relaxed text-[#5B6470]">
                    Synchronized page navigation lets you inspect contracts side-by-side. Differences highlight in crimson.
                </p>
            </div>
        </template>
    </ToolWorkspace>
</template>
