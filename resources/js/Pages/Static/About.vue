<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ShieldCheck, Cpu, Lock, PenTool, BookOpen } from 'lucide-vue-next';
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
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">About SignVault PDF</h1>
            <p class="mt-4 text-base leading-relaxed text-slate-600">
                SignVault PDF was built around a simple conviction: signing a contract, merging financial statements, compressing a visa packet, or running OCR on an ID scan should never require handing your private files to a remote cloud server.
            </p>
            <p class="mt-3 text-base leading-relaxed text-slate-600">
                Designed for individuals, freelancers, and small businesses across the United States, the United Kingdom, and worldwide, our studio pairs fast client-side document utilities with plain-English guides on electronic signature rules and PDF security.
            </p>

            <div class="mt-8 grid gap-5 sm:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <ShieldCheck class="h-7 w-7 text-emerald-600" />
                    <h2 class="mt-3 text-base font-bold text-slate-900">Zero-Upload Core</h2>
                    <p class="mt-1.5 text-sm text-slate-600">All flagship PDF editing, signing, splitting, compression, and OCR executes inside your browser memory.</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <Cpu class="h-7 w-7 text-indigo-600" />
                    <h2 class="mt-3 text-base font-bold text-slate-900">Instant Performance</h2>
                    <p class="mt-1.5 text-sm text-slate-600">No upload queues or waiting on remote workers. Large documents process at native browser speed.</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <Lock class="h-7 w-7 text-rose-600" />
                    <h2 class="mt-3 text-base font-bold text-slate-900">Built for Everyone</h2>
                    <p class="mt-1.5 text-sm text-slate-600">Free, responsive across desktop and mobile touchscreens, and ready without account registration.</p>
                </div>
            </div>

            <div class="mt-10 rounded-2xl border border-indigo-100 bg-indigo-50/70 p-6">
                <h2 class="text-lg font-bold text-slate-900">Ready to get started?</h2>
                <p class="mt-1 text-sm text-slate-600">Try our flagship browser-based E-Signature studio, read our practical guides, or explore the full suite of tools.</p>
                <div class="mt-4 flex flex-wrap gap-3">
                    <Link href="/sign-pdf" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        <PenTool class="h-4 w-4" />
                        Open Sign PDF
                    </Link>
                    <Link href="/guides" class="inline-flex items-center gap-2 rounded-xl border border-indigo-200 bg-white px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">
                        <BookOpen class="h-4 w-4" />
                        Read PDF Guides
                    </Link>
                    <Link href="/" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        View All Tools
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
