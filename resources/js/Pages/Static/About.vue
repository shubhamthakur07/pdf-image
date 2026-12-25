<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ShieldCheck, Cpu, Lock, PenTool } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({ seo: { type: Object, required: true } });
</script>

<template>
    <Head>
        <title>{{ seo.title }}</title>
        <meta name="description" :content="seo.description" />
    </Head>

    <AppLayout>
        <div class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">About SignVault PDF</h1>
            <p class="mt-4 text-base leading-relaxed text-slate-600">
                SignVault PDF was built around a simple conviction: signing a contract, merging financial statements, or running OCR on an ID card should never require handing your private files to a remote cloud server.
            </p>

            <div class="mt-8 grid gap-5 sm:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <ShieldCheck class="h-7 w-7 text-emerald-600" />
                    <h2 class="mt-3 text-base font-bold text-slate-900">Zero-Upload Core</h2>
                    <p class="mt-1.5 text-sm text-slate-600">All flagship PDF editing, signing, splitting, and OCR executes inside your browser memory.</p>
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
                <p class="mt-1 text-sm text-slate-600">Try our flagship browser-based E-Signature studio or explore the full suite of tools.</p>
                <div class="mt-4 flex gap-3">
                    <Link href="/sign-pdf" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        <PenTool class="h-4 w-4" />
                        Open Sign PDF
                    </Link>
                    <Link href="/" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        View All Tools
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
