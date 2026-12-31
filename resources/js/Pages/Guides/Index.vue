<script setup>
import { ref, computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Clock, ArrowRight, Search, PenTool } from 'lucide-vue-next';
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
        <section class="border-b border-[#E5E7EB] bg-white">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-12">
                <div class="max-w-3xl">
                    <p class="text-xs font-semibold tracking-wider text-[#0F6E56] uppercase">
                        US &amp; UK Document Guides · Practical PDF &amp; E-Sign Tutorials
                    </p>
                    <h1 class="mt-2.5 font-serif text-3xl font-bold tracking-tight text-[#1A1D21] sm:text-4xl">
                        PDF, Security &amp; E-Signature Guides
                    </h1>
                    <p class="mt-3 text-[17px] leading-relaxed text-[#5B6470]">
                        Clear, step-by-step walkthroughs covering free online PDF signing, ESIGN Act &amp; UK eIDAS compliance, image signatures, document security, and lossless compression.
                    </p>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-4 border-b border-[#E5E7EB] pb-5 md:flex-row md:items-center">
                <div class="flex flex-wrap items-center gap-1.5">
                    <button
                        v-for="cat in categories"
                        :key="cat"
                        type="button"
                        @click="selectedCategory = cat"
                        class="min-h-[40px] rounded-md px-3.5 py-1.5 text-sm font-semibold transition-colors"
                        :class="
                            selectedCategory === cat
                                ? 'bg-[#0F6E56] text-white'
                                : 'border border-[#E5E7EB] bg-white text-[#5B6470] hover:border-[#D1D5DB] hover:text-[#1A1D21]'
                        "
                    >
                        {{ cat }}
                    </button>
                </div>

                <div class="relative w-full md:w-72">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#5B6470]" />
                    <input
                        v-model="searchQuery"
                        type="search"
                        placeholder="Search guides (e.g. ESIGN, JPG, compress)..."
                        class="min-h-[42px] w-full rounded-md border border-[#D1D5DB] bg-white py-2 pl-9 pr-3 text-sm text-[#1A1D21] placeholder:text-[#5B6470] focus:border-[#0F6E56] focus:outline-none"
                    />
                </div>
            </div>

            <div
                v-if="filteredGuides.length > 0"
                class="mt-6 grid grid-cols-1 gap-px overflow-hidden rounded-lg border border-[#E5E7EB] bg-[#E5E7EB] md:grid-cols-2 lg:grid-cols-3"
            >
                <Link
                    v-for="guide in filteredGuides"
                    :key="guide.slug"
                    :href="guide.path"
                    class="group flex flex-col justify-between bg-white p-6 transition-colors hover:bg-[#FAFBFB]"
                >
                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-xs font-semibold tracking-wider text-[#0F6E56] uppercase">
                                {{ guide.category }}
                            </span>
                            <span class="inline-flex items-center gap-1 text-xs font-medium text-[#5B6470]">
                                <Clock class="h-3.5 w-3.5" />
                                {{ guide.reading_time }}
                            </span>
                        </div>

                        <h2 class="mt-3 font-serif text-xl font-semibold leading-snug text-[#1A1D21] group-hover:text-[#0F6E56]">
                            {{ guide.title }}
                        </h2>
                        <p class="mt-2.5 text-[15px] leading-relaxed text-[#5B6470]">
                            {{ guide.summary }}
                        </p>
                    </div>

                    <div class="mt-6 flex items-center justify-between border-t border-[#F3F4F6] pt-4 text-xs font-medium text-[#5B6470] group-hover:text-[#0F6E56]">
                        <span>Updated {{ guide.updated_at }}</span>
                        <span class="inline-flex items-center gap-1 font-semibold">
                            Read guide
                            <ArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-0.5" />
                        </span>
                    </div>
                </Link>
            </div>

            <div v-else class="mt-8 rounded-lg border border-[#E5E7EB] bg-white p-10 text-center">
                <p class="font-serif text-lg font-semibold text-[#1A1D21]">No guides matched "{{ searchQuery }}"</p>
                <p class="mt-1 text-sm text-[#5B6470]">Reset filters to browse all PDF and e-signature articles.</p>
                <button
                    type="button"
                    @click="searchQuery = ''; selectedCategory = 'All'"
                    class="mt-4 min-h-[40px] rounded-md bg-[#0F6E56] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0B5542]"
                >
                    Show All Guides
                </button>
            </div>

            <!-- Editorial CTA Strip -->
            <div class="mt-12 flex flex-col items-start justify-between gap-6 rounded-lg border border-[#E5E7EB] bg-white p-6 sm:p-8 md:flex-row md:items-center">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold tracking-wider text-[#0F6E56] uppercase">
                        Client-Side Browser Tools
                    </p>
                    <h2 class="mt-1.5 font-serif text-2xl font-bold text-[#1A1D21]">Put these workflows into practice right away</h2>
                    <p class="mt-1.5 text-[15px] leading-relaxed text-[#5B6470]">
                        Sign contracts, merge multi-page packets, compress oversized scans, or add password protection without uploading your documents to a remote server.
                    </p>
                </div>
                <div class="flex shrink-0 flex-wrap gap-3">
                    <Link
                        href="/sign-pdf"
                        class="inline-flex min-h-[44px] items-center gap-2 rounded-md bg-[#0F6E56] px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0B5542]"
                    >
                        <PenTool class="h-4 w-4" />
                        Sign a PDF Free
                    </Link>
                    <Link
                        href="/#all-tools"
                        class="inline-flex min-h-[44px] items-center rounded-md border border-[#E5E7EB] bg-white px-5 py-2.5 text-sm font-semibold text-[#1A1D21] transition-colors hover:border-[#1A1D21] hover:bg-[#F8F9FA]"
                    >
                        Browse All Tools
                    </Link>
                </div>
            </div>
        </section>
    </AppLayout>
</template>
