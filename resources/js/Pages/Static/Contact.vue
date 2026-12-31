<script setup>
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2, Send } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({ seo: { type: Object, required: true } });

const page = usePage();
const canonicalUrl = computed(() => page.props.canonicalUrl || '');
const form = useForm({
    name: '',
    email: '',
    subject: '',
    message: '',
});

function submit() {
    form.post('/contact', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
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
        <div class="mx-auto max-w-2xl px-4 py-12 sm:px-6 lg:px-8">
            <h1 class="font-serif text-3xl font-bold tracking-tight text-[#1A1D21]">Contact Us</h1>
            <p class="mt-2.5 text-[16px] leading-relaxed text-[#5B6470]">
                Have a feature request, bug report, privacy question, or feedback on our guides? Send us a note below and our team will reply within 1–2 business days.
            </p>

            <div
                v-if="page.props.flash?.success"
                class="mt-6 flex items-center gap-2.5 rounded-lg border border-[#0F6E56]/40 bg-[#0F6E56]/5 p-4 text-sm font-medium text-[#0F6E56]"
            >
                <CheckCircle2 class="h-5 w-5 shrink-0 text-[#0F6E56]" />
                <span>{{ page.props.flash.success }}</span>
            </div>

            <form @submit.prevent="submit" class="mt-6 space-y-4 rounded-lg border border-[#E5E7EB] bg-white p-6 sm:p-8">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-[#1A1D21]">Name</label>
                        <input v-model="form.name" type="text" required class="mt-1.5 min-h-[42px] w-full rounded-md border border-[#D1D5DB] px-3.5 py-2 text-sm text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none" />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-red-700">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#1A1D21]">Email</label>
                        <input v-model="form.email" type="email" required class="mt-1.5 min-h-[42px] w-full rounded-md border border-[#D1D5DB] px-3.5 py-2 text-sm text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none" />
                        <p v-if="form.errors.email" class="mt-1 text-xs text-red-700">{{ form.errors.email }}</p>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Subject</label>
                    <input v-model="form.subject" type="text" required class="mt-1.5 min-h-[42px] w-full rounded-md border border-[#D1D5DB] px-3.5 py-2 text-sm text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none" />
                    <p v-if="form.errors.subject" class="mt-1 text-xs text-red-700">{{ form.errors.subject }}</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1A1D21]">Message</label>
                    <textarea v-model="form.message" rows="5" required class="mt-1.5 w-full rounded-md border border-[#D1D5DB] px-3.5 py-2.5 text-sm text-[#1A1D21] focus:border-[#0F6E56] focus:outline-none"></textarea>
                    <p v-if="form.errors.message" class="mt-1 text-xs text-red-700">{{ form.errors.message }}</p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex min-h-[44px] items-center gap-2 rounded-md bg-[#0F6E56] px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0B5542] disabled:opacity-50"
                >
                    <Send class="h-4 w-4" />
                    {{ form.processing ? 'Sending...' : 'Send Message' }}
                </button>
            </form>
        </div>
    </AppLayout>
</template>
