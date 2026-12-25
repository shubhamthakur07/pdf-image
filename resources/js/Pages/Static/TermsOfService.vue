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
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Terms of Service</h1>

            <section class="space-y-3 rounded-2xl border border-slate-200 bg-white p-6 text-sm leading-relaxed text-slate-700">
                <h2 class="text-lg font-bold text-slate-900">1. Acceptance of Terms</h2>
                <p>
                    By accessing or using SignVault PDF, you agree to be bound by these Terms of Service and applicable laws in your jurisdiction.
                </p>

                <h2 class="pt-3 text-lg font-bold text-slate-900">2. Authorized Document Use</h2>
                <p>
                    You represent that you own or have legal permission to edit, sign, convert, encrypt, or unlock any document you process using our browser utilities. Unlocking a password-protected PDF requires providing the valid existing password.
                </p>

                <h2 class="pt-3 text-lg font-bold text-slate-900">3. Electronic Signatures Disclaimer</h2>
                <p>
                    SignVault PDF embeds visual electronic signatures, initials, dates, and annotations directly into PDF files. Users are responsible for verifying compliance with local e-signature regulations (such as ESIGN, UETA, or eIDAS) where specific audit-trail certificates are required.
                </p>

                <h2 class="pt-3 text-lg font-bold text-slate-900">4. Service Availability</h2>
                <p>
                    Tools are provided "as is" without warranties of any kind. Always retain a backup copy of important original documents before modifying or encrypting them.
                </p>
            </section>
        </article>
    </AppLayout>
</template>
