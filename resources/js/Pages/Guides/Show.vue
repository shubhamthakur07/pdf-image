<script setup>
import { ref, computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ChevronRight,
    ChevronDown,
    ArrowRight,
} from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import ToolIcon from '@/Components/ToolIcon.vue';

const props = defineProps({
    guide: { type: Object, required: true },
    relatedGuides: { type: Array, default: () => [] },
    jsonLd: { type: Array, default: () => [] },
    seo: { type: Object, required: true },
});

const page = usePage();
const canonicalUrl = computed(() => page.props.canonicalUrl || '');
const openFaq = ref(0);
</script>

<template>
    <Head>
        <title>{{ seo.title }}</title>
        <meta head-key="description" name="description" :content="seo.description" />
        <link head-key="canonical" rel="canonical" :href="canonicalUrl" />
        <meta head-key="og:type" property="og:type" :content="seo.og_type || 'article'" />
        <meta head-key="og:title" property="og:title" :content="seo.title" />
        <meta head-key="og:description" property="og:description" :content="seo.description" />
        <meta head-key="og:url" property="og:url" :content="canonicalUrl" />
        <component
            :is="'script'"
            v-for="(schema, idx) in jsonLd"
            :key="guide.slug + '-ld-' + idx"
            :head-key="'json-ld-' + idx"
            type="application/ld+json"
            v-text="JSON.stringify(schema)"
        />
    </Head>

    <AppLayout>
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <!-- Breadcrumbs -->
            <nav aria-label="Breadcrumb" class="mb-6 flex flex-wrap items-center gap-1.5 text-sm text-[#5B6470]">
                <Link href="/" class="hover:text-[#0F6E56] hover:underline">Home</Link>
                <ChevronRight class="h-3.5 w-3.5 text-[#9CA3AF]" />
                <Link href="/guides" class="hover:text-[#0F6E56] hover:underline">Guides</Link>
                <ChevronRight class="h-3.5 w-3.5 text-[#9CA3AF]" />
                <span class="truncate text-[#1A1D21]">{{ guide.title }}</span>
            </nav>

            <div class="grid gap-8 lg:grid-cols-12">
                <!-- Editorial Article Column -->
                <article class="lg:col-span-8">
                    <div class="rounded-lg border border-[#E5E7EB] bg-white px-5 py-7 sm:px-10 sm:py-10">
                        <header class="max-w-3xl border-b border-[#E5E7EB] pb-6">
                            <p class="text-xs font-semibold tracking-wider text-[#0F6E56] uppercase">
                                {{ guide.category }}
                            </p>

                            <h1 class="mt-2.5 font-serif text-2xl font-bold tracking-tight text-[#1A1D21] sm:text-4xl sm:leading-[1.16]">
                                {{ guide.title }}
                            </h1>

                            <p class="mt-4 text-[17px] leading-relaxed text-[#5B6470]">
                                {{ guide.summary }}
                            </p>

                            <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-[#5B6470]">
                                <span class="font-medium text-[#1A1D21]">{{ guide.author }}</span>
                                <span aria-hidden="true">·</span>
                                <span>Updated {{ guide.updated_at }}</span>
                                <span aria-hidden="true">·</span>
                                <span>{{ guide.reading_time }}</span>
                            </div>
                        </header>

                        <!-- Article Body -->
                        <div class="mt-7 max-w-3xl">
                            <div class="guide-prose" v-html="guide.body_html" />
                        </div>

                        <!-- FAQ Section -->
                        <section v-if="guide.faqs && guide.faqs.length > 0" class="mt-10 max-w-3xl border-t border-[#E5E7EB] pt-8">
                            <h2 class="font-serif text-2xl font-bold text-[#1A1D21]">Frequently Asked Questions</h2>
                            <div class="mt-5 divide-y divide-[#E5E7EB]">
                                <div v-for="(faq, idx) in guide.faqs" :key="idx" class="py-4 first:pt-0 last:pb-0">
                                    <button
                                        type="button"
                                        @click="openFaq = openFaq === idx ? -1 : idx"
                                        class="flex min-h-[44px] w-full items-center justify-between gap-4 text-left text-base font-semibold text-[#1A1D21] hover:text-[#0F6E56]"
                                    >
                                        <span>{{ faq.q }}</span>
                                        <ChevronDown
                                            class="h-4 w-4 shrink-0 text-[#5B6470] transition-transform"
                                            :class="{ 'rotate-180': openFaq === idx }"
                                        />
                                    </button>
                                    <p v-if="openFaq === idx" class="mt-2 text-[16px] leading-relaxed text-[#5B6470]">
                                        {{ faq.a }}
                                    </p>
                                </div>
                            </div>
                        </section>
                    </div>
                </article>

                <!-- Sidebar: Related Tools & More Guides -->
                <aside class="space-y-6 lg:col-span-4">
                    <div class="sticky top-20 space-y-6">
                        <div v-if="guide.related_tools && guide.related_tools.length > 0" class="rounded-lg border border-[#E5E7EB] bg-white p-5">
                            <h2 class="font-sans text-xs font-semibold tracking-wider text-[#1A1D21] uppercase">Tools Mentioned in This Guide</h2>
                            <div class="mt-4 divide-y divide-[#F3F4F6]">
                                <Link
                                    v-for="tool in guide.related_tools"
                                    :key="tool.slug"
                                    :href="tool.path"
                                    class="group flex items-start gap-3 py-3 first:pt-0 last:pb-0"
                                >
                                    <ToolIcon :name="tool.icon" :accent="tool.accent" size="sm" />
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-semibold text-[#1A1D21] group-hover:text-[#0F6E56]">{{ tool.name }}</p>
                                        <p class="mt-0.5 line-clamp-2 text-xs leading-relaxed text-[#5B6470]">{{ tool.tagline }}</p>
                                    </div>
                                    <ArrowRight class="mt-1 h-4 w-4 shrink-0 text-[#5B6470] group-hover:text-[#0F6E56]" />
                                </Link>
                            </div>
                        </div>

                        <div v-if="relatedGuides.length > 0" class="rounded-lg border border-[#E5E7EB] bg-white p-5">
                            <div class="flex items-center justify-between border-b border-[#E5E7EB] pb-3">
                                <h2 class="font-sans text-xs font-semibold tracking-wider text-[#1A1D21] uppercase">More Guides</h2>
                                <Link href="/guides" class="text-xs font-semibold text-[#0F6E56] hover:underline">
                                    View all
                                </Link>
                            </div>
                            <div class="mt-3 divide-y divide-[#F3F4F6]">
                                <Link
                                    v-for="item in relatedGuides"
                                    :key="item.slug"
                                    :href="item.path"
                                    class="group block py-3 first:pt-0 last:pb-0"
                                >
                                    <span class="text-xs font-medium text-[#5B6470]">{{ item.category }} · {{ item.reading_time }}</span>
                                    <p class="mt-0.5 text-sm font-semibold leading-snug text-[#1A1D21] group-hover:text-[#0F6E56]">
                                        {{ item.title }}
                                    </p>
                                </Link>
                            </div>
                        </div>

                        <div class="rounded-lg border border-[#E5E7EB] bg-white p-5">
                            <p class="text-xs font-semibold tracking-wider text-[#0F6E56] uppercase">Browser-Only Processing</p>
                            <p class="mt-1.5 text-sm leading-relaxed text-[#5B6470]">
                                Core SignVault PDF tools run locally inside your browser so your contracts, images, and signatures remain on your device.
                            </p>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </AppLayout>
</template>
