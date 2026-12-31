<script setup>
import { ref, computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { BookOpen, Clock, ArrowRight, Search, ShieldCheck, PenTool } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    guides: { type: Array, required: true },
    categories: { type: Array, required: true },
    seo: { type: Object, required: true },
});

const page = usePage();
const canonicalUrl = computed(() => page.props.canonicalUrl || '');
const selectedCategory = ref('All');
const searchQuery = ref('');

const filteredGuides = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return props.guides.filter((guide) => {
        const matchesCat = selectedCategory.value === 'All' || guide.category === selectedCategory.value;
        const matchesQuery = !q
            || guide.title.toLowerCase().includes(q)
            || guide.summary.toLowerCase().includes(q)
            || guide.category.toLowerCase().includes(q);
        return matchesCat && matchesQuery;
    });
});
</script>

<template>
    <Head>
        <title>{{ seo.title }}</title>
        <meta head-key="description" name="description" :content="seo.description" />
        <link head-key="canonical" rel="canonical" :href="canonicalUrl" />
        <meta head-key="og:type" property="og:type" :content="seo.og_type || 'website'" />
        <meta head-key="og:title" property="og:title" :content="seo.title" />
        <meta head-key="og:description" property="og:description" :content="seo.description" />
        <meta head-key="og:url" property="og:url" :content="canonicalUrl" />
    </Head>

    <AppLayout>
        <section class="border-b border-slate-200/80 bg-white bg-grid-slate">
            <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-3xl text-center">
                    <div class="inline-flex items-center gap-2 rounded-full border border-indigo-200 bg-indigo-50 px-3.5 py-1.5 text-xs font-semibold text-indigo-700">
                        <BookOpen class="h-4 w-4" />
                        <span>US &amp; UK Document Guides · Practical PDF &amp; E-Sign Tutorials</span>
                    </div>
                    <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                        PDF, Security &amp; E-Signature Guides
                    </h1>
                    <p class="mt-3 text-base text-slate-600 sm:text-lg">
                        Clear, step-by-step walkthroughs covering free online PDF signing, ESIGN Act &amp; UK eIDAS compliance, image signatures, document security, and lossless compression.
                    </p>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-4 md:flex-row md:items-center">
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

                <div class="relative w-full md:w-72">
                    <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                    <input
                        v-model="searchQuery"
                        type="search"
                        placeholder="Search guides (e.g. ESIGN, JPG, compress)..."
                        class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none"
                    />
                </div>
            </div>

            <div v-if="filteredGuides.length > 0" class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                <Link
                    v-for="guide in filteredGuides"
                    :key="guide.slug"
                    :href="guide.path"
                    class="group flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs transition-all duration-200 hover:-translate-y-1 hover:border-indigo-300 hover:shadow-md"
                >
                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-indigo-200/80">
                                {{ guide.category }}
                            </span>
                            <span class="inline-flex items-center gap-1 text-xs font-medium text-slate-500">
                                <Clock class="h-3.5 w-3.5" />
                                {{ guide.reading_time }}
                            </span>
                        </div>

                        <h2 class="mt-4 text-lg font-bold leading-snug text-slate-900 group-hover:text-indigo-600">
                            {{ guide.title }}
                        </h2>
                        <p class="mt-2.5 text-sm leading-relaxed text-slate-600">
                            {{ guide.summary }}
                        </p>
                    </div>

                    <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-xs font-semibold text-slate-500 group-hover:text-indigo-600">
                        <span>Updated {{ guide.updated_at }}</span>
                        <span class="inline-flex items-center gap-1">
                            Read guide
                            <ArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-0.5" />
                        </span>
                    </div>
                </Link>
            </div>

            <div v-else class="mt-10 rounded-2xl border border-slate-200 bg-white p-10 text-center">
                <p class="text-base font-semibold text-slate-900">No guides matched "{{ searchQuery }}"</p>
                <p class="mt-1 text-sm text-slate-500">Reset filters to browse all PDF and e-signature articles.</p>
                <button
                    type="button"
                    @click="searchQuery = ''; selectedCategory = 'All'"
                    class="mt-4 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700"
                >
                    Show All Guides
                </button>
            </div>

            <!-- CTA Banner -->
            <div class="mt-14 flex flex-col items-start justify-between gap-6 rounded-3xl border border-indigo-100 bg-gradient-to-r from-indigo-50/90 via-white to-rose-50/70 p-8 md:flex-row md:items-center">
                <div class="max-w-2xl">
                    <div class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700">
                        <ShieldCheck class="h-4 w-4" />
                        <span>100% Client-Side Browser Tools</span>
                    </div>
                    <h2 class="mt-2 text-2xl font-extrabold text-slate-900">Put these workflows into practice right away</h2>
                    <p class="mt-1.5 text-sm text-slate-600">
                        Sign contracts, merge multi-page packets, compress oversized scans, or add password protection without uploading your documents to a remote server.
                    </p>
                </div>
                <div class="flex shrink-0 flex-wrap gap-3">
                    <Link
                        href="/sign-pdf"
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700"
                    >
                        <PenTool class="h-4 w-4" />
                        Sign a PDF Free
                    </Link>
                    <Link
                        href="/#all-tools"
                        class="rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        Browse All Tools
                    </Link>
                </div>
            </div>
        </section>
    </AppLayout>
</template>
