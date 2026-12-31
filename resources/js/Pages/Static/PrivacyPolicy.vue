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
                    <h1 class="font-serif text-3xl font-bold tracking-tight text-[#1A1D21]">Privacy Policy</h1>
                    <p class="mt-2 text-sm text-[#5B6470]">Last updated: December 28, 2026</p>
                </header>

                <section class="mt-6 space-y-4 text-[16px] leading-[1.7] text-[#2B3038]">
                    <h2 class="pt-2 font-serif text-xl font-bold text-[#1A1D21]">1. Client-Side Document &amp; File Privacy</h2>
                    <p>
                        SignVault PDF is built on a privacy-first, zero-upload architecture. All core PDF and image utilities—including Document E-Sign, Merge, Split, Compress, Rotate, Edit, Page Numbers, Watermark, Crop, JPG/PNG conversion, Password Protect/Unlock, Grayscale, Compare, Text-to-Image, and Image OCR—run 100% locally inside your web browser using client-side JavaScript and WebAssembly.
                    </p>
                    <p>
                        Your PDFs, images, passwords, and documents stay in your browser's local memory and are never uploaded to, viewed by, or stored on our servers during client-side operations.
                    </p>

                    <h2 class="pt-3 font-serif text-xl font-bold text-[#1A1D21]">2. Optional Server Conversion Mode</h2>
                    <p>
                        Only when you explicitly select the optional "Server LibreOffice Adapter" on the Office-to-PDF or PDF-to-Word pages is a document transmitted over HTTPS for transient conversion. Uploaded files are processed in an isolated temporary directory and deleted immediately after the converted file is streamed back to your browser.
                    </p>

                    <h2 class="pt-3 font-serif text-xl font-bold text-[#1A1D21]">3. Electronic Signatures &amp; Personal Information</h2>
                    <p>
                        Drawn, typed, and uploaded handwritten signatures remain exclusively in your active browser session memory and are discarded when you close or refresh the tab. We do not collect or archive copies of your signature. If you submit our <Link href="/contact" class="font-semibold text-[#0F6E56] underline">Contact Us</Link> form, we collect your name, email address, subject, and message solely to respond to your inquiry.
                    </p>

                    <h2 class="pt-3 font-serif text-xl font-bold text-[#1A1D21]">4. Google AdSense &amp; Third-Party Advertising Cookies</h2>
                    <p>
                        To keep our PDF and e-signature tools free without paywalls or mandatory accounts, SignVault PDF displays advertising through <strong>Google AdSense</strong>. Third-party vendors, including Google, use cookies (such as the DoubleClick/Google advertising cookies) to serve ads based on your prior visits to this website or other websites on the internet.
                    </p>
                    <ul class="list-disc space-y-1.5 pl-5">
                        <li>Google's use of advertising cookies enables it and its partners to serve ads to users based on their visit to SignVault PDF and/or other sites across the web.</li>
                        <li>Users in the United States, United Kingdom, and European Economic Area may opt out of personalized advertising by visiting <a href="https://adssettings.google.com" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#0F6E56] underline">Google Ads Settings</a>.</li>
                        <li>You may also manage third-party vendor cookies for interest-based advertising via <a href="https://www.aboutads.info/choices/" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#0F6E56] underline">aboutads.info</a> (US) or <a href="https://www.youronlinechoices.eu/" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#0F6E56] underline">youronlinechoices.eu</a> (UK &amp; EU).</li>
                    </ul>

                    <h2 class="pt-3 font-serif text-xl font-bold text-[#1A1D21]">5. Essential Cookies &amp; Server Logs</h2>
                    <p>
                        We use strictly necessary first-party session cookies for security (such as CSRF protection on contact form submissions). Standard web server logs may temporarily record anonymized technical diagnostics (such as HTTP status codes and user-agent headers) to maintain uptime and prevent abuse.
                    </p>

                    <h2 class="pt-3 font-serif text-xl font-bold text-[#1A1D21]">6. US State Privacy &amp; UK GDPR Rights</h2>
                    <p>
                        We do not sell personal document data—because your documents are processed locally on your own device. If you are located in the United Kingdom, the EEA, or a US state with data privacy rights (such as California under the CCPA/CPRA), and have submitted an inquiry via our contact form, you may request access to or deletion of your correspondence at any time through our <Link href="/contact" class="font-semibold text-[#0F6E56] underline">Contact Us</Link> page.
                    </p>
                </section>
            </div>
        </article>
    </AppLayout>
</template>
