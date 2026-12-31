<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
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
        <article class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="rounded-lg border border-[#E5E7EB] bg-white px-6 py-8 sm:px-10 sm:py-10">
                <header class="border-b border-[#E5E7EB] pb-5">
                    <h1 class="font-serif text-3xl font-bold tracking-tight text-[#1A1D21]">Terms of Service</h1>
                    <p class="mt-2 text-sm text-[#5B6470]">Last updated: December 28, 2026</p>
                </header>

                <section class="mt-6 space-y-4 text-[16px] leading-[1.7] text-[#2B3038]">
                    <h2 class="pt-2 font-serif text-xl font-bold text-[#1A1D21]">1. Acceptance of Terms</h2>
                    <p>
                        By accessing or using SignVault PDF, our browser-based PDF utilities, or our educational <Link href="/guides" class="font-semibold text-[#0F6E56] underline">Guides</Link>, you agree to be bound by these Terms of Service and all applicable local, national, and international laws.
                    </p>

                    <h2 class="pt-3 font-serif text-xl font-bold text-[#1A1D21]">2. Authorized Document Use</h2>
                    <p>
                        You represent and warrant that you own or hold lawful authorization to view, edit, sign, convert, watermark, encrypt, or unlock any document or image you process using SignVault PDF. Unlocking a password-protected PDF requires entering the valid existing password; our tools do not bypass unknown encryption.
                    </p>

                    <h2 class="pt-3 font-serif text-xl font-bold text-[#1A1D21]">3. Electronic Signatures &amp; Educational Guides Disclaimer</h2>
                    <p>
                        SignVault PDF embeds visual electronic signatures, initials, dates, and annotations directly into PDF files inside your browser. While simple electronic signatures are widely recognized under the US ESIGN Act, UETA, and UK eIDAS for most commercial and personal documents, certain deeds, wills, or regulated filings require notarization, physical witnessing, or Qualified Electronic Signatures. Users are responsible for confirming legal suitability for their specific transaction. Our articles and guides are provided for educational purposes and do not constitute legal advice.
                    </p>

                    <h2 class="pt-3 font-serif text-xl font-bold text-[#1A1D21]">4. Acceptable Use &amp; Service Availability</h2>
                    <p>
                        Tools and informational content are provided on an "as is" and "as available" basis without warranties of any kind. Always retain an unmodified backup copy of important original files before editing, compressing, or encrypting them. You agree not to automate abusive requests against optional server conversion endpoints or interfere with site availability.
                    </p>

                    <h2 class="pt-3 font-serif text-xl font-bold text-[#1A1D21]">5. Limitation of Liability &amp; Contact</h2>
                    <p>
                        To the maximum extent permitted by applicable law, SignVault PDF shall not be liable for any indirect, incidental, or consequential damages arising from your use of client-side tools or reliance on editorial guides. Questions about these terms may be sent via our <Link href="/contact" class="font-semibold text-[#0F6E56] underline">Contact Us</Link> page.
                    </p>
                </section>
            </div>
        </article>
    </AppLayout>
</template>
