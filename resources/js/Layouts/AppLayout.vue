<script setup>
import { ref, computed, onBeforeUnmount } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ShieldCheck, PenTool, Menu, X, ChevronDown } from 'lucide-vue-next';
import AdSlot from '@/Components/AdSlot.vue';

const page = usePage();
const mobileOpen = ref(false);
const toolsDropdownOpen = ref(false);
let closeTimer = null;

const quickNav = [
    { label: 'Sign PDF', href: '/sign-pdf', highlight: true },
    { label: 'Merge', href: '/merge-pdf' },
    { label: 'Split', href: '/split-pdf' },
    { label: 'Compress', href: '/compress-pdf' },
    { label: 'PDF to JPG', href: '/pdf-to-jpg' },
    { label: 'Image OCR', href: '/image-to-text' },
    { label: 'Guides', href: '/guides', prefixMatch: true },
];

const isGuidesActive = computed(() => page.url === '/guides' || page.url.startsWith('/guides/'));

const isOtherToolActive = computed(() => {
    const quickHrefs = quickNav.map((i) => i.href);
    return (page.props.allTools || []).some((t) => t.path === page.url && !quickHrefs.includes(t.path));
});

const toolsByCategory = computed(() => {
    const groups = {};
    for (const tool of page.props.allTools || []) {
        if (!groups[tool.category]) groups[tool.category] = [];
        groups[tool.category].push(tool);
    }
    return Object.entries(groups).map(([name, items]) => ({ name, items }));
});

function openToolsDropdown() {
    if (closeTimer) {
        clearTimeout(closeTimer);
        closeTimer = null;
    }
    toolsDropdownOpen.value = true;
}

function scheduleCloseToolsDropdown() {
    if (closeTimer) clearTimeout(closeTimer);
    closeTimer = setTimeout(() => {
        toolsDropdownOpen.value = false;
    }, 150);
}

onBeforeUnmount(() => {
    if (closeTimer) clearTimeout(closeTimer);
});
</script>

<template>
    <div class="flex min-h-screen flex-col bg-slate-50 text-slate-900">
        <!-- Top Navigation -->
        <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-6">
                    <Link href="/" class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-600 to-rose-500 text-white shadow-sm">
                            <PenTool class="h-5 w-5" />
                        </span>
                        <span class="text-lg font-extrabold tracking-tight text-slate-900">
                            SignVault <span class="text-indigo-600">PDF</span>
                        </span>
                    </Link>

                    <nav class="hidden items-center gap-1 lg:flex">
                        <Link
                            v-for="item in quickNav"
                            :key="item.href"
                            :href="item.href"
                            class="rounded-lg px-3 py-1.5 text-sm font-medium transition"
                            :class="[
                                (item.prefixMatch ? isGuidesActive : page.url === item.href)
                                    ? 'bg-indigo-50 text-indigo-700'
                                    : item.highlight
                                        ? 'text-rose-600 hover:bg-rose-50 font-semibold'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                            ]"
                        >
                            {{ item.label }}
                        </Link>

                        <div
                            class="relative"
                            @mouseenter="openToolsDropdown"
                            @mouseleave="scheduleCloseToolsDropdown"
                        >
                            <button
                                type="button"
                                @click="toolsDropdownOpen = !toolsDropdownOpen"
                                class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-sm font-medium transition"
                                :class="
                                    toolsDropdownOpen || isOtherToolActive
                                        ? 'bg-indigo-50 text-indigo-700'
                                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                                "
                            >
                                All Tools
                                <ChevronDown class="h-4 w-4 transition-transform" :class="{ 'rotate-180': toolsDropdownOpen }" />
                            </button>

                            <div
                                v-if="toolsDropdownOpen"
                                class="absolute left-0 top-full z-50 w-[680px] pt-2"
                            >
                                <div class="grid grid-cols-3 gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-xl">
                                    <div v-for="group in toolsByCategory" :key="group.name" class="space-y-1.5">
                                        <p class="px-2 text-[11px] font-bold tracking-wider text-slate-400 uppercase">
                                            {{ group.name }}
                                        </p>
                                        <div class="flex flex-col gap-0.5">
                                            <Link
                                                v-for="t in group.items"
                                                :key="t.slug"
                                                :href="t.path"
                                                @click="toolsDropdownOpen = false"
                                                class="rounded-lg px-2 py-1.5 text-xs font-medium transition"
                                                :class="
                                                    page.url === t.path
                                                        ? 'bg-indigo-50 text-indigo-700 font-semibold'
                                                        : 'text-slate-700 hover:bg-indigo-50 hover:text-indigo-700'
                                                "
                                            >
                                                {{ t.name }}
                                            </Link>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </nav>
                </div>

                <div class="flex items-center gap-3">
                    <div class="hidden items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 sm:inline-flex">
                        <ShieldCheck class="h-3.5 w-3.5" />
                        <span>Files stay in your browser</span>
                    </div>

                    <Link
                        href="/#all-tools"
                        class="hidden rounded-xl bg-indigo-600 px-3.5 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700 sm:inline-flex"
                    >
                        All {{ (page.props.allTools || []).length }} Tools
                    </Link>

                    <button
                        type="button"
                        @click="mobileOpen = !mobileOpen"
                        class="inline-flex items-center justify-center rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
                        aria-label="Toggle Menu"
                    >
                        <X v-if="mobileOpen" class="h-5 w-5" />
                        <Menu v-else class="h-5 w-5" />
                    </button>
                </div>
            </div>

            <!-- Mobile Drawer -->
            <div v-if="mobileOpen" class="border-t border-slate-200 bg-white px-4 py-4 lg:hidden">
                <div class="mb-3 border-b border-slate-100 pb-3">
                    <Link
                        href="/guides"
                        @click="mobileOpen = false"
                        class="flex items-center justify-between rounded-lg bg-indigo-50 px-3 py-2 text-sm font-semibold text-indigo-700"
                    >
                        <span>Guides &amp; Tutorials</span>
                        <span class="text-xs">Read all &rarr;</span>
                    </Link>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <Link
                        v-for="t in page.props.allTools"
                        :key="t.slug"
                        :href="t.path"
                        @click="mobileOpen = false"
                        class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-indigo-50 hover:text-indigo-700"
                    >
                        {{ t.name }}
                    </Link>
                </div>
            </div>
        </header>

        <!-- Non-Intrusive Top Banner Ad Slot -->
        <div class="mx-auto w-full max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
            <AdSlot placement="top_banner" />
        </div>

        <!-- Main Content -->
        <main class="flex-1">
            <slot />
        </main>

        <!-- Footer -->
        <footer class="mt-16 border-t border-slate-200 bg-white">
            <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="grid gap-8 md:grid-cols-5">
                    <div class="md:col-span-2">
                        <Link href="/" class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-600 to-rose-500 text-white">
                                <PenTool class="h-4 w-4" />
                            </span>
                            <span class="text-base font-extrabold text-slate-900">SignVault PDF</span>
                        </Link>
                        <p class="mt-3 max-w-md text-sm leading-relaxed text-slate-600">
                            Privacy-first PDF &amp; E-Signature studio for US and UK users. All PDF signing, merging, splitting, compression, OCR, and conversion happens directly inside your browser — keeping your confidential files private.
                        </p>
                    </div>

                    <div>
                        <h3 class="text-xs font-bold tracking-wider text-slate-900 uppercase">Popular Tools</h3>
                        <ul class="mt-3 space-y-2 text-sm text-slate-600">
                            <li><Link href="/sign-pdf" class="hover:text-indigo-600">E-Sign PDF</Link></li>
                            <li><Link href="/merge-pdf" class="hover:text-indigo-600">Merge PDF</Link></li>
                            <li><Link href="/split-pdf" class="hover:text-indigo-600">Split PDF</Link></li>
                            <li><Link href="/compress-pdf" class="hover:text-indigo-600">Compress PDF</Link></li>
                            <li><Link href="/protect-pdf" class="hover:text-indigo-600">Protect PDF</Link></li>
                            <li><Link href="/image-to-text" class="hover:text-indigo-600">Image to Text (OCR)</Link></li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="text-xs font-bold tracking-wider text-slate-900 uppercase">Guides</h3>
                        <ul class="mt-3 space-y-2 text-sm text-slate-600">
                            <li><Link href="/guides" class="font-medium text-indigo-600 hover:underline">All PDF Guides</Link></li>
                            <li><Link href="/guides/how-to-sign-a-pdf-online-free" class="hover:text-indigo-600">Sign a PDF Online Free</Link></li>
                            <li><Link href="/guides/are-electronic-signatures-legally-binding-us-uk" class="hover:text-indigo-600">US &amp; UK E-Sign Laws</Link></li>
                            <li><Link href="/guides/how-to-add-handwritten-signature-to-jpg-png" class="hover:text-indigo-600">Sign JPG &amp; PNG Images</Link></li>
                            <li><Link href="/guides/pdf-security-best-practices-protect-contracts" class="hover:text-indigo-600">PDF Security Best Practices</Link></li>
                            <li><Link href="/guides/how-to-compress-merge-and-sign-pdf-files" class="hover:text-indigo-600">Compress, Merge &amp; Sign</Link></li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="text-xs font-bold tracking-wider text-slate-900 uppercase">Company &amp; Legal</h3>
                        <ul class="mt-3 space-y-2 text-sm text-slate-600">
                            <li><Link href="/about" class="hover:text-indigo-600">About Us</Link></li>
                            <li><Link href="/contact" class="hover:text-indigo-600">Contact Us</Link></li>
                            <li><Link href="/privacy-policy" class="hover:text-indigo-600">Privacy Policy</Link></li>
                            <li><Link href="/terms-of-service" class="hover:text-indigo-600">Terms of Service</Link></li>
                            <li><a href="/sitemap.xml" class="hover:text-indigo-600">XML Sitemap</a></li>
                        </ul>
                    </div>
                </div>

                <div class="mt-10 flex flex-col items-center justify-between gap-4 border-t border-slate-100 pt-6 text-xs text-slate-500 sm:flex-row">
                    <p>&copy; {{ new Date().getFullYear() }} SignVault PDF. Processed securely in your browser.</p>
                    <p class="inline-flex items-center gap-1.5 text-emerald-700 font-medium">
                        <ShieldCheck class="h-4 w-4" />
                        Zero-Upload Architecture
                    </p>
                </div>
            </div>
        </footer>
    </div>
</template>
