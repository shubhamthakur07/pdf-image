<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { PenTool, BookOpen } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({ seo: { type: Object, required: true } });

const page = usePage();
const canonicalUrl = computed(() => page.props.canonicalUrl || '');
</script>

<template>
    <Head>
        <title>{{ seo.title }}</title>
        <meta head-key="description" name="description" :content="seo.description" />
        <link head-key="canonical" rel="canonical" :href="canonicalUrl" />
        <meta head-key="og:title" property="og:title" :content="seo.title" />
        <meta head-key="og:description" property="og:description" :content="seo.description" />
        <meta head-key="og:url" property="og:url" :content="canonicalUrl" />
    </Head>

    <AppLayout>
        <div class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="rounded-lg border border-[#E5E7EB] bg-white px-6 py-8 sm:px-10 sm:py-10">
                <h1 class="font-serif text-3xl font-bold tracking-tight text-[#1A1D21]">About SignVault PDF</h1>
                <p class="mt-4 max-w-3xl text-[17px] leading-relaxed text-[#2B3038]">
                    SignVault PDF was built around a simple conviction: signing a contract, merging financial statements, compressing a visa packet, or running OCR on an ID scan should never require handing your private files to a remote cloud server.
                </p>
                <p class="mt-3 max-w-3xl text-[17px] leading-relaxed text-[#5B6470]">
                    Designed for individuals, freelancers, and small businesses across the United States, the United Kingdom, and worldwide, our studio pairs fast client-side document utilities with plain-English guides on electronic signature rules and PDF security.
                </p>

                <div class="mt-8 grid gap-px overflow-hidden rounded-lg border border-[#E5E7EB] bg-[#E5E7EB] sm:grid-cols-3">
                    <div class="bg-[#F8F9FA] p-5">
                        <h2 class="font-serif text-base font-bold text-[#1A1D21]">Zero-Upload Core</h2>
                        <p class="mt-1.5 text-sm leading-relaxed text-[#5B6470]">All flagship PDF editing, signing, splitting, compression, and OCR executes inside your browser memory.</p>
                    </div>
                    <div class="bg-[#F8F9FA] p-5">
                        <h2 class="font-serif text-base font-bold text-[#1A1D21]">Instant Performance</h2>
                        <p class="mt-1.5 text-sm leading-relaxed text-[#5B6470]">No upload queues or waiting on remote workers. Large documents process at native browser speed.</p>
                    </div>
                    <div class="bg-[#F8F9FA] p-5">
                        <h2 class="font-serif text-base font-bold text-[#1A1D21]">Built for Everyone</h2>
                        <p class="mt-1.5 text-sm leading-relaxed text-[#5B6470]">Free, responsive across desktop and mobile touchscreens, and ready without account registration.</p>
                    </div>
                </div>

                <div class="mt-8 border-t border-[#E5E7EB] pt-7">
                    <h2 class="font-serif text-xl font-bold text-[#1A1D21]">Ready to get started?</h2>
                    <p class="mt-1.5 text-[15px] text-[#5B6470]">Try our browser-based E-Signature studio, read our practical guides, or explore the full suite of tools.</p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <Link href="/sign-pdf" class="inline-flex min-h-[44px] items-center gap-2 rounded-md bg-[#0F6E56] px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#0B5542]">
                            <PenTool class="h-4 w-4" />
                            Open Sign PDF
                        </Link>
                        <Link href="/guides" class="inline-flex min-h-[44px] items-center gap-2 rounded-md border border-[#E5E7EB] bg-white px-4 py-2 text-sm font-semibold text-[#0F6E56] transition-colors hover:border-[#0F6E56]">
                            <BookOpen class="h-4 w-4" />
                            Read PDF Guides
                        </Link>
                        <Link href="/" class="inline-flex min-h-[44px] items-center rounded-md border border-[#E5E7EB] bg-white px-4 py-2 text-sm font-semibold text-[#1A1D21] transition-colors hover:border-[#1A1D21]">
                            View All Tools
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
