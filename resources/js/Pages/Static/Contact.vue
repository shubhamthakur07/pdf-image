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
            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Contact Us</h1>
            <p class="mt-2 text-sm text-slate-600">
                Have a feature request, bug report, privacy question, or feedback on our guides? Send us a note below and our team will reply within 1–2 business days.
            </p>

            <div
                v-if="page.props.flash?.success"
                class="mt-6 flex items-center gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800"
            >
                <CheckCircle2 class="h-5 w-5 shrink-0 text-emerald-600" />
                <span>{{ page.props.flash.success }}</span>
            </div>

            <form @submit.prevent="submit" class="mt-6 space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700">Name</label>
                        <input v-model="form.name" type="text" required class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none" />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-red-600">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700">Email</label>
                        <input v-model="form.email" type="email" required class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none" />
                        <p v-if="form.errors.email" class="mt-1 text-xs text-red-600">{{ form.errors.email }}</p>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700">Subject</label>
                    <input v-model="form.subject" type="text" required class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none" />
                    <p v-if="form.errors.subject" class="mt-1 text-xs text-red-600">{{ form.errors.subject }}</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700">Message</label>
                    <textarea v-model="form.message" rows="5" required class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none"></textarea>
                    <p v-if="form.errors.message" class="mt-1 text-xs text-red-600">{{ form.errors.message }}</p>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
                >
                    <Send class="h-4 w-4" />
                    {{ form.processing ? 'Sending...' : 'Send Message' }}
                </button>
            </form>
        </div>
    </AppLayout>
</template>
