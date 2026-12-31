<script setup>
import { ref, computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ShieldCheck,
    CheckCircle2,
    Download,
    RotateCcw,
    ChevronDown,
    ArrowRight,
    Loader2,
} from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import ToolIcon from './ToolIcon.vue';
import AdSlot from './AdSlot.vue';

const props = defineProps({
    tool: { type: Object, required: true },
    nextActions: { type: Array, default: () => [] },
    processing: { type: Boolean, default: false },
    progress: { type: Number, default: 0 },
    progressLabel: { type: String, default: '' },
    canProcess: { type: Boolean, default: false },
    processLabel: { type: String, default: 'Process & Download' },
    completed: { type: Boolean, default: false },
    resultSummary: { type: String, default: '' },
    errorMessage: { type: String, default: '' },
    wideWorkspace: { type: Boolean, default: false },
});

const emit = defineEmits(['process', 'download-again', 'reset']);
const openFaq = ref(0);
const page = usePage();
const canonicalUrl = computed(() => page.props.canonicalUrl || '');
</script>

<template>
    <Head>
        <title>{{ tool.seo_title }}</title>
        <meta head-key="description" name="description" :content="tool.seo_description" />
        <link head-key="canonical" rel="canonical" :href="canonicalUrl" />
        <meta head-key="og:type" property="og:type" content="website" />
        <meta head-key="og:title" property="og:title" :content="tool.seo_title" />
        <meta head-key="og:description" property="og:description" :content="tool.seo_description" />
        <meta head-key="og:url" property="og:url" :content="canonicalUrl" />
    </Head>

    <AppLayout>
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <!-- Tool Header -->
            <div class="mb-8 flex flex-col justify-between gap-4 border-b border-slate-200/80 pb-6 md:flex-row md:items-center">
                <div class="flex items-start gap-4">
                    <ToolIcon :name="tool.icon" :accent="tool.accent" size="lg" />
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                                {{ tool.name }}
                            </h1>
                            <span
                                v-if="tool.badge"
                                class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 ring-1 ring-indigo-200"
                            >
                                {{ tool.badge }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-slate-600 sm:text-base">{{ tool.tagline }}</p>
                    </div>
                </div>

                <div class="inline-flex shrink-0 items-center gap-2 self-start rounded-xl border border-emerald-200 bg-emerald-50/90 px-3.5 py-2 text-xs font-semibold text-emerald-800 md:self-auto">
                    <ShieldCheck class="h-4 w-4 text-emerald-600" />
                    <span>100% Client-Side · Private in Your Browser</span>
                </div>
            </div>

            <!-- Step 3 Completed Success Screen -->
            <div
                v-if="completed"
                class="mx-auto max-w-2xl rounded-3xl border border-emerald-200 bg-white p-8 text-center shadow-sm"
            >
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                    <CheckCircle2 class="h-9 w-9" />
                </div>
                <h2 class="mt-4 text-2xl font-bold text-slate-900">Your document is ready!</h2>
                <p class="mt-2 text-sm text-slate-600">
                    {{ resultSummary || 'Processed locally in your browser with zero server uploads.' }}
                </p>

                <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                    <button
                        type="button"
                        @click="$emit('download-again')"
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
                    >
                        <Download class="h-4 w-4" />
                        Download Again
                    </button>
                    <button
                        type="button"
                        @click="$emit('reset')"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        <RotateCcw class="h-4 w-4" />
                        Process Another File
                    </button>
                </div>

                <!-- Post-Download Ad Slot -->
                <div class="mt-7">
                    <AdSlot placement="post_download" />
                </div>

                <!-- Quick "Do another action" Links -->
                <div v-if="nextActions.length > 0" class="mt-7 border-t border-slate-100 pt-6">
                    <p class="text-xs font-bold tracking-wider text-slate-400 uppercase">Continue with your file</p>
                    <div class="mt-3 flex flex-wrap items-center justify-center gap-2.5">
                        <Link
                            v-for="next in nextActions"
                            :key="next.slug"
                            :href="next.path"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700"
                        >
                            <ToolIcon :name="next.icon" :accent="next.accent" size="sm" />
                            <span>{{ next.name }}</span>
                            <ArrowRight class="h-3.5 w-3.5 opacity-60" />
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Active 3-Step Workspace -->
            <div v-else class="grid gap-6 lg:grid-cols-12">
                <!-- Main Workspace (Upload + Visual Preview / Canvas) -->
                <div :class="wideWorkspace ? 'lg:col-span-8 xl:col-span-9' : 'lg:col-span-8'">
                    <slot name="main" />
                </div>

                <!-- Sidebar Controls + Prominent Process Button -->
                <aside :class="wideWorkspace ? 'lg:col-span-4 xl:col-span-3' : 'lg:col-span-4'">
                    <div class="sticky top-20 space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                        <slot name="sidebar" />

                        <div v-if="errorMessage" class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700">
                            {{ errorMessage }}
                        </div>

                        <!-- Progress Indicator -->
                        <div v-if="processing" class="space-y-1.5">
                            <div class="flex items-center justify-between text-xs font-semibold text-indigo-700">
                                <span>{{ progressLabel || 'Processing in browser...' }}</span>
                                <span>{{ progress }}%</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-indigo-100">
                                <div
                                    class="h-full rounded-full bg-indigo-600 transition-all duration-200"
                                    :style="{ width: `${Math.max(8, progress)}%` }"
                                ></div>
                            </div>
                        </div>

                        <button
                            type="button"
                            :disabled="!canProcess || processing"
                            @click="$emit('process')"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                        >
                            <Loader2 v-if="processing" class="h-4 w-4 animate-spin" />
                            <span>{{ processing ? 'Processing...' : processLabel }}</span>
                        </button>
                    </div>
                </aside>
            </div>

            <!-- SEO Section: How To Use & FAQ Accordion -->
            <section class="mt-16 grid gap-8 border-t border-slate-200 pt-12 lg:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-6">
                    <h2 class="text-lg font-bold text-slate-900">How to use {{ tool.name }}</h2>
                    <ol class="mt-4 space-y-3">
                        <li
                            v-for="(step, idx) in tool.how_to"
                            :key="idx"
                            class="flex items-start gap-3 text-sm text-slate-600"
                        >
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-xs font-bold text-indigo-700">
                                {{ idx + 1 }}
                            </span>
                            <span class="pt-0.5 leading-relaxed">{{ step }}</span>
                        </li>
                    </ol>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6">
                    <h2 class="text-lg font-bold text-slate-900">Frequently Asked Questions</h2>
                    <div class="mt-4 divide-y divide-slate-100">
                        <div v-for="(faq, idx) in tool.faqs" :key="idx" class="py-3 first:pt-0 last:pb-0">
                            <button
                                type="button"
                                @click="openFaq = openFaq === idx ? -1 : idx"
                                class="flex w-full items-center justify-between gap-3 text-left text-sm font-semibold text-slate-800 hover:text-indigo-600"
                            >
                                <span>{{ faq.q }}</span>
                                <ChevronDown
                                    class="h-4 w-4 shrink-0 text-slate-400 transition-transform"
                                    :class="{ 'rotate-180': openFaq === idx }"
                                />
                            </button>
                            <p v-if="openFaq === idx" class="mt-2 text-sm leading-relaxed text-slate-600">
                                {{ faq.a }}
                            </p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
