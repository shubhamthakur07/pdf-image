<script setup>
import { ref, computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Clock,
    Calendar,
    ChevronRight,
    ChevronDown,
    ArrowRight,
    ShieldCheck,
    BookOpen,
    UserCheck,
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
            <nav aria-label="Breadcrumb" class="mb-6 flex flex-wrap items-center gap-1.5 text-xs font-medium text-slate-500">
                <Link href="/" class="hover:text-indigo-600">Home</Link>
                <ChevronRight class="h-3.5 w-3.5 text-slate-400" />
                <Link href="/guides" class="hover:text-indigo-600">Guides</Link>
                <ChevronRight class="h-3.5 w-3.5 text-slate-400" />
                <span class="truncate text-slate-700">{{ guide.title }}</span>
            </nav>

            <div class="grid gap-8 lg:grid-cols-12">
                <!-- Article Main Column -->
                <article class="lg:col-span-8">
                    <header class="rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs sm:p-8">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700 ring-1 ring-indigo-200">
                                {{ guide.category }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500">
                                <Clock class="h-3.5 w-3.5" />
                                {{ guide.reading_time }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500">
                                <Calendar class="h-3.5 w-3.5" />
                                Updated {{ guide.updated_at }}
                            </span>
                        </div>

                        <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                            {{ guide.title }}
                        </h1>

                        <p class="mt-4 text-base leading-relaxed text-slate-600 sm:text-lg">
                            {{ guide.summary }}
                        </p>

                        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4 text-xs text-slate-500">
                            <span class="inline-flex items-center gap-1.5 font-medium text-slate-700">
                                <UserCheck class="h-4 w-4 text-indigo-600" />
                                {{ guide.author }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 font-semibold text-emerald-700">
                                <ShieldCheck class="h-4 w-4" />
                                Browser-Only Privacy Guides
                            </span>
                        </div>
                    </header>

                    <!-- Article Body -->
                    <div class="mt-6 rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs sm:p-8">
                        <div class="guide-prose" v-html="guide.body_html" />
                    </div>

                    <!-- FAQ Section -->
                    <section v-if="guide.faqs && guide.faqs.length > 0" class="mt-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-2xs sm:p-8">
                        <h2 class="text-xl font-extrabold text-slate-900">Frequently Asked Questions</h2>
                        <div class="mt-4 divide-y divide-slate-100">
                            <div v-for="(faq, idx) in guide.faqs" :key="idx" class="py-3.5 first:pt-0 last:pb-0">
                                <button
                                    type="button"
                                    @click="openFaq = openFaq === idx ? -1 : idx"
                                    class="flex w-full items-center justify-between gap-3 text-left text-sm font-bold text-slate-900 hover:text-indigo-600 sm:text-base"
                                >
                                    <span>{{ faq.q }}</span>
                                    <ChevronDown
                                        class="h-4 w-4 shrink-0 text-slate-400 transition-transform"
                                        :class="{ 'rotate-180': openFaq === idx }"
                                    />
                                </button>
                                <p v-if="openFaq === idx" class="mt-2 text-sm leading-relaxed text-slate-600">
                                    {{ faq.a }}
                                </p>
                            </div>
                        </div>
                    </section>
                </article>

                <!-- Sidebar: Related Tools & More Guides -->
                <aside class="space-y-6 lg:col-span-4">
                    <div class="sticky top-20 space-y-6">
                        <div v-if="guide.related_tools && guide.related_tools.length > 0" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                            <h2 class="text-sm font-extrabold tracking-wide text-slate-900 uppercase">Tools Mentioned in This Guide</h2>
                            <div class="mt-4 space-y-3">
                                <Link
                                    v-for="tool in guide.related_tools"
                                    :key="tool.slug"
                                    :href="tool.path"
                                    class="group flex items-start gap-3 rounded-xl border border-slate-200/80 bg-slate-50/70 p-3 transition hover:border-indigo-300 hover:bg-indigo-50/60"
                                >
                                    <ToolIcon :name="tool.icon" :accent="tool.accent" size="sm" />
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-bold text-slate-900 group-hover:text-indigo-700">{{ tool.name }}</p>
                                        <p class="mt-0.5 line-clamp-2 text-xs text-slate-600">{{ tool.tagline }}</p>
                                    </div>
                                    <ArrowRight class="mt-1 h-4 w-4 shrink-0 text-slate-400 group-hover:text-indigo-600" />
                                </Link>
                            </div>
                        </div>

                        <div v-if="relatedGuides.length > 0" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                            <div class="flex items-center justify-between">
                                <h2 class="text-sm font-extrabold tracking-wide text-slate-900 uppercase">More Guides</h2>
                                <Link href="/guides" class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:underline">
                                    <BookOpen class="h-3.5 w-3.5" />
                                    View all
                                </Link>
                            </div>
                            <div class="mt-4 divide-y divide-slate-100">
                                <Link
                                    v-for="item in relatedGuides"
                                    :key="item.slug"
                                    :href="item.path"
                                    class="block py-3 first:pt-0 last:pb-0 group"
                                >
                                    <span class="text-[11px] font-semibold text-indigo-600">{{ item.category }} · {{ item.reading_time }}</span>
                                    <p class="mt-0.5 text-sm font-bold leading-snug text-slate-900 group-hover:text-indigo-600">
                                        {{ item.title }}
                                    </p>
                                </Link>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-5">
                            <div class="flex items-center gap-2 text-xs font-bold text-emerald-800">
                                <ShieldCheck class="h-4 w-4 text-emerald-600" />
                                <span>Zero-Upload Guarantee</span>
                            </div>
                            <p class="mt-2 text-xs leading-relaxed text-emerald-900/80">
                                All core SignVault PDF tools run locally inside your browser—your contracts, images, and signatures stay on your device.
                            </p>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </AppLayout>
</template>
