<script setup>
import { ref, computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Search, ArrowRight, PenTool } from 'lucide-vue-next';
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
        <!-- Editorial Hero Section -->
        <section class="border-b border-[#E5E7EB] bg-white">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
                <div class="grid gap-8 lg:grid-cols-12 lg:items-end">
                    <div class="lg:col-span-8">
                        <p class="text-xs font-semibold tracking-wider text-[#5B6470] uppercase">
                            {{ tools.length }} Browser-Based PDF &amp; Image Utilities · Zero Server Uploads
                        </p>

                        <h1 class="mt-3 font-serif text-3xl font-bold tracking-tight text-[#1A1D21] sm:text-5xl sm:leading-[1.12]">
                            All-in-one PDF &amp; Image tools,
                            <span class="text-[#0F6E56]">100% in your browser.</span>
                        </h1>

                        <p class="mt-4 max-w-2xl text-[17px] leading-relaxed text-[#5B6470]">
                            Merge, split, compress, convert, OCR, edit, protect, and e-sign PDFs and images locally on your device without creating an account or uploading confidential files.
                        </p>

                        <div class="mt-7 flex flex-wrap items-center gap-3">
                            <Link
                                href="/sign-pdf"
                                class="inline-flex min-h-[44px] items-center gap-2 rounded-md bg-[#0F6E56] px-5 py-2.5 text-[15px] font-semibold text-white transition-colors hover:bg-[#0B5542]"
                            >
                                <PenTool class="h-4 w-4" />
                                <span>Sign PDF</span>
                            </Link>
                            <a
                                href="#all-tools"
                                class="inline-flex min-h-[44px] items-center gap-2 rounded-md border border-[#E5E7EB] bg-white px-5 py-2.5 text-[15px] font-semibold text-[#1A1D21] transition-colors hover:border-[#1A1D21] hover:bg-[#F8F9FA]"
                            >
                                <span>Explore All {{ tools.length }} Free Tools</span>
                                <ArrowRight class="h-4 w-4" />
                            </a>
                            <Link
                                href="/guides"
                                class="inline-flex min-h-[44px] items-center px-3 py-2 text-[15px] font-semibold text-[#0F6E56] hover:underline"
                            >
                                Read Guides &rarr;
                            </Link>
                        </div>
                    </div>

                    <!-- Concise Key Facts Column -->
                    <div class="border-t border-[#E5E7EB] pt-5 lg:col-span-4 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-8">
                        <dl class="space-y-3 text-sm">
                            <div class="flex items-baseline justify-between border-b border-[#E5E7EB] pb-2.5">
                                <dt class="font-medium text-[#5B6470]">File handling</dt>
                                <dd class="font-semibold text-[#1A1D21]">Processed in browser memory</dd>
                            </div>
                            <div class="flex items-baseline justify-between border-b border-[#E5E7EB] pb-2.5">
                                <dt class="font-medium text-[#5B6470]">Registration</dt>
                                <dd class="font-semibold text-[#1A1D21]">No account or watermark</dd>
                            </div>
                            <div class="flex items-baseline justify-between">
                                <dt class="font-medium text-[#5B6470]">Compatibility</dt>
                                <dd class="font-semibold text-[#1A1D21]">Desktop, iOS &amp; Android</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <!-- Quick Links Bar -->
                <div class="mt-8 flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-[#E5E7EB] pt-4 text-sm">
                    <span class="text-xs font-semibold tracking-wider text-[#5B6470] uppercase">Quick jump:</span>
                    <Link
                        v-for="item in popularShortcuts"
                        :key="item.href"
                        :href="item.href"
                        class="font-medium text-[#1A1D21] transition-colors hover:text-[#0F6E56] hover:underline"
                    >
                        {{ item.label }}
                    </Link>
                </div>
            </div>
        </section>

        <!-- Search & Category Filter + Hairline Tool Directory -->
        <section id="all-tools" class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 lg:py-12">
            <div class="flex flex-col justify-between gap-4 border-b border-[#E5E7EB] pb-5 md:flex-row md:items-center">
                <!-- Category Filter Tabs -->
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
                                : 'bg-white text-[#5B6470] border border-[#E5E7EB] hover:text-[#1A1D21] hover:border-[#D1D5DB]'
                        "
                    >
                        {{ cat }}
                    </button>
                </div>

                <!-- Search Input -->
                <div class="relative w-full md:w-72">
                    <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#5B6470]" />
                    <input
                        v-model="searchQuery"
                        type="search"
                        placeholder="Filter tools (e.g. sign, merge, ocr)..."
                        class="min-h-[42px] w-full rounded-md border border-[#D1D5DB] bg-white py-2 pl-9 pr-3 text-sm text-[#1A1D21] placeholder:text-[#5B6470] focus:border-[#0F6E56] focus:outline-none"
                    />
                </div>
            </div>

            <!-- Hairline Directory Grid -->
            <div
                v-if="filteredTools.length > 0"
                class="mt-6 grid grid-cols-1 gap-px overflow-hidden rounded-lg border border-[#E5E7EB] bg-[#E5E7EB] sm:grid-cols-2 lg:grid-cols-3"
            >
                <Link
                    v-for="tool in filteredTools"
                    :key="tool.slug"
                    :href="tool.path"
                    class="group flex flex-col justify-between bg-white p-5 transition-colors hover:bg-[#FAFBFB] sm:p-6"
                >
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <ToolIcon :name="tool.icon" :accent="tool.accent" />
                            <span
                                v-if="tool.badge"
                                class="text-[11px] font-semibold tracking-wider text-[#0F6E56] uppercase"
                            >
                                {{ tool.badge }}
                            </span>
                        </div>

                        <h2 class="mt-4 font-serif text-lg font-semibold text-[#1A1D21] group-hover:text-[#0F6E56]">
                            {{ tool.name }}
                        </h2>
                        <p class="mt-1.5 text-[15px] leading-relaxed text-[#5B6470]">
                            {{ tool.tagline }}
                        </p>
                    </div>

                    <div class="mt-5 flex items-center justify-between border-t border-[#F3F4F6] pt-3 text-xs font-medium text-[#5B6470] group-hover:text-[#0F6E56]">
                        <span>{{ tool.category }}</span>
                        <ArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-0.5" />
                    </div>
                </Link>
            </div>

            <div v-else class="mt-8 rounded-lg border border-[#E5E7EB] bg-white p-10 text-center">
                <p class="font-serif text-lg font-semibold text-[#1A1D21]">No tools matched "{{ searchQuery }}"</p>
                <p class="mt-1 text-sm text-[#5B6470]">Clear your search or switch back to the All category.</p>
                <button
                    type="button"
                    @click="searchQuery = ''; selectedCategory = 'All'"
                    class="mt-4 min-h-[40px] rounded-md bg-[#0F6E56] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0B5542]"
                >
                    Reset Filters
                </button>
            </div>
        </section>
    </AppLayout>
</template>
