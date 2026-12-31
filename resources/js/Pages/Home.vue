<script setup>
import { ref, computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Search, ShieldCheck, Zap, Lock, ArrowRight, Sparkles, Layers } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import ToolIcon from '@/Components/ToolIcon.vue';

const props = defineProps({
    seo: { type: Object, required: true },
    tools: { type: Array, required: true },
    categories: { type: Array, required: true },
});

const page = usePage();
const canonicalUrl = computed(() => page.props.canonicalUrl || '');

const searchQuery = ref('');
const selectedCategory = ref('All');

const popularShortcuts = [
    { label: 'Merge PDF', href: '/merge-pdf' },
    { label: 'Split PDF', href: '/split-pdf' },
    { label: 'Compress PDF', href: '/compress-pdf' },
    { label: 'JPG to PDF', href: '/jpg-to-pdf' },
    { label: 'PDF to JPG', href: '/pdf-to-jpg' },
    { label: 'Image OCR', href: '/image-to-text' },
    { label: 'Protect PDF', href: '/protect-pdf' },
    { label: 'Sign PDF', href: '/sign-pdf' },
];

const filteredTools = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return props.tools.filter((tool) => {
        const matchesCat = selectedCategory.value === 'All' || tool.category === selectedCategory.value;
        const matchesSearch = !q
            || tool.name.toLowerCase().includes(q)
            || tool.tagline.toLowerCase().includes(q)
            || tool.category.toLowerCase().includes(q);
        return matchesCat && matchesSearch;
    });
});
</script>

<template>
    <Head>
        <title>{{ seo.title }}</title>
        <meta head-key="description" name="description" :content="seo.description" />
        <link head-key="canonical" rel="canonical" :href="canonicalUrl" />
        <meta head-key="og:type" property="og:type" content="website" />
        <meta head-key="og:title" property="og:title" :content="seo.title" />
        <meta head-key="og:description" property="og:description" :content="seo.description" />
        <meta head-key="og:url" property="og:url" :content="canonicalUrl" />
    </Head>

    <AppLayout>
        <!-- Hero Section -->
        <section class="relative overflow-hidden border-b border-slate-200/80 bg-white bg-grid-slate">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-12">
                <div class="mx-auto max-w-4xl text-center">
                    <div class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3.5 py-1.5 text-xs font-semibold text-emerald-800 shadow-2xs">
                        <ShieldCheck class="h-4 w-4 text-emerald-600" />
                        <span>{{ tools.length }} Free PDF &amp; Image Tools · Files Never Leave Your Device</span>
                    </div>

                    <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-5xl">
                        All-in-one PDF &amp; Image tools,
                        <span class="bg-gradient-to-r from-indigo-600 to-rose-500 bg-clip-text text-transparent">
                            100% in your browser.
                        </span>
                    </h1>

                    <p class="mx-auto mt-3 max-w-2xl text-base text-slate-600 sm:text-lg">
                        Merge, split, compress, convert, OCR, edit, protect &amp; e-sign PDFs and images at native speed with zero server uploads.
                    </p>

                    <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                        <a
                            href="#all-tools"
                            class="inline-flex items-center gap-2 rounded-2xl bg-gradient-to-r from-indigo-600 to-violet-600 px-6 py-3 text-sm font-bold text-white shadow-md transition hover:opacity-95"
                        >
                            <Layers class="h-4 w-4" />
                            <span>Explore All {{ tools.length }} Free Tools</span>
                            <ArrowRight class="h-4 w-4" />
                        </a>
                        <Link
                            href="/merge-pdf"
                            class="inline-flex items-center gap-2 rounded-2xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                        >
                            Merge PDF
                        </Link>
                        <Link
                            href="/compress-pdf"
                            class="inline-flex items-center gap-2 rounded-2xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                        >
                            Compress PDF
                        </Link>
                        <Link
                            href="/sign-pdf"
                            class="inline-flex items-center gap-2 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-3 text-sm font-semibold text-rose-700 transition hover:bg-rose-100"
                        >
                            Sign PDF
                        </Link>
                    </div>

                    <!-- Popular Feature Shortcuts Strip -->
                    <div class="mt-6 flex flex-wrap items-center justify-center gap-2">
                        <span class="mr-1 text-xs font-semibold text-slate-400">Popular:</span>
                        <Link
                            v-for="item in popularShortcuts"
                            :key="item.href"
                            :href="item.href"
                            class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-medium text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700"
                        >
                            {{ item.label }}
                        </Link>
                    </div>

                    <!-- Trust Highlights -->
                    <div class="mt-6 grid grid-cols-1 gap-3 text-xs font-medium text-slate-600 sm:grid-cols-3">
                        <div class="flex items-center justify-center gap-2 rounded-xl bg-slate-50 px-3 py-2 ring-1 ring-slate-200/70">
                            <Lock class="h-4 w-4 text-indigo-600" />
                            <span>Zero Server File Storage</span>
                        </div>
                        <div class="flex items-center justify-center gap-2 rounded-xl bg-slate-50 px-3 py-2 ring-1 ring-slate-200/70">
                            <Zap class="h-4 w-4 text-amber-500" />
                            <span>Instant Client-Side Speed</span>
                        </div>
                        <div class="flex items-center justify-center gap-2 rounded-xl bg-slate-50 px-3 py-2 ring-1 ring-slate-200/70">
                            <Sparkles class="h-4 w-4 text-rose-500" />
                            <span>No Sign-Up or Watermarks</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Search & Category Filter + Tool Grid -->
        <section id="all-tools" class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-4 md:flex-row md:items-center">
                <!-- Category Filter Pills -->
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-for="cat in categories"
                        :key="cat"
                        type="button"
                        @click="selectedCategory = cat"
                        class="rounded-full px-4 py-2 text-xs font-semibold transition sm:text-sm"
                        :class="
                            selectedCategory === cat
                                ? 'bg-slate-900 text-white shadow-xs'
                                : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-100 hover:text-slate-900'
                        "
                    >
                        {{ cat }}
                    </button>
                </div>

                <!-- Search Bar -->
                <div class="relative w-full md:w-72">
                    <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="searchQuery"
                        type="search"
                        placeholder="Search tools (e.g. sign, merge, ocr)..."
                        class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                    />
                </div>
            </div>

            <!-- Tool Cards Grid -->
            <div v-if="filteredTools.length > 0" class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <Link
                    v-for="tool in filteredTools"
                    :key="tool.slug"
                    :href="tool.path"
                    class="group relative flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs transition-all duration-200 hover:-translate-y-1 hover:border-indigo-300 hover:shadow-md"
                >
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <ToolIcon :name="tool.icon" :accent="tool.accent" />
                            <span
                                v-if="tool.badge"
                                class="rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                                :class="
                                    tool.badge === 'Flagship'
                                        ? 'bg-rose-50 text-rose-600 ring-1 ring-rose-200'
                                        : 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-200'
                                "
                            >
                                {{ tool.badge }}
                            </span>
                        </div>

                        <h2 class="mt-4 text-base font-bold text-slate-900 group-hover:text-indigo-600">
                            {{ tool.name }}
                        </h2>
                        <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
                            {{ tool.tagline }}
                        </p>
                    </div>

                    <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs font-semibold text-slate-400 group-hover:text-indigo-600">
                        <span>{{ tool.category }}</span>
                        <ArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-0.5" />
                    </div>
                </Link>
            </div>

            <div v-else class="mt-12 rounded-2xl border border-slate-200 bg-white p-10 text-center">
                <p class="text-base font-semibold text-slate-900">No tools matched "{{ searchQuery }}"</p>
                <p class="mt-1 text-sm text-slate-500">Try clearing your search or switching back to the All category.</p>
                <button
                    type="button"
                    @click="searchQuery = ''; selectedCategory = 'All'"
                    class="mt-4 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700"
                >
                    Reset Filters
                </button>
            </div>
        </section>
    </AppLayout>
</template>
