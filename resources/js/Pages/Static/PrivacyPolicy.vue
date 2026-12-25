<script setup>
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({ seo: { type: Object, required: true } });
</script>

<template>
    <Head>
        <title>{{ seo.title }}</title>
        <meta name="description" :content="seo.description" />
    </Head>

    <AppLayout>
        <article class="mx-auto max-w-3xl space-y-6 px-4 py-12 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Privacy Policy</h1>
            <p class="text-sm text-slate-500">Last updated: {{ new Date().toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' }) }}</p>

            <section class="space-y-3 rounded-2xl border border-slate-200 bg-white p-6 text-sm leading-relaxed text-slate-700">
                <h2 class="text-lg font-bold text-slate-900">1. Client-Side Document Processing</h2>
                <p>
                    All core PDF tools on SignVault PDF—including Document E-Sign, Merge, Split, Compress, Rotate, Edit, Page Numbers, Watermark, Crop, JPG/PNG conversion, Password Protect/Unlock, Grayscale, Compare, Text-to-Image, and Image OCR—process your files 100% locally inside your web browser. Your files are not transmitted to or stored on our servers.
                </p>

                <h2 class="pt-3 text-lg font-bold text-slate-900">2. Optional Server Conversion Mode</h2>
                <p>
                    Only when you explicitly select "Server LibreOffice Adapter" on the Office-to-PDF or PDF-to-Word pages is your file uploaded for transient conversion. Uploaded files are processed in an isolated temporary directory and deleted immediately after the converted file is streamed back to your browser.
                </p>

                <h2 class="pt-3 text-lg font-bold text-slate-900">3. Signatures &amp; Personal Data</h2>
                <p>
                    Drawn, typed, and uploaded signatures remain solely in your active browser session memory and are cleared when you close or refresh the tab. If you submit the Contact Us form, we collect your name, email, and message solely to respond to your inquiry.
                </p>

                <h2 class="pt-3 text-lg font-bold text-slate-900">4. Cookies &amp; Advertising</h2>
                <p>
                    We use essential session cookies for security (CSRF protection). When Google AdSense is enabled by the site administrator, third-party ad partners may use cookies in accordance with their privacy policies.
                </p>
            </section>
        </article>
    </AppLayout>
</template>
