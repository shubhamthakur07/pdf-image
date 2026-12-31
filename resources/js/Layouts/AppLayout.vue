<script setup>
import { ref, computed, onBeforeUnmount } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { PenTool, Menu, X, ChevronDown } from 'lucide-vue-next';
import AdSlot from '@/Components/AdSlot.vue';

const page = usePage();
const mobileOpen = ref(false);
const toolsDropdownOpen = ref(false);
let closeTimer = null;

const quickNav = [
    { label: 'Sign PDF', href: '/sign-pdf' },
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
    <div class="flex min-h-screen flex-col bg-[#F8F9FA] text-[#1A1D21]">
        <!-- Top Navigation -->
        <header class="sticky top-0 z-40 border-b border-[#E5E7EB] bg-white">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-6">
                    <Link href="/" class="flex items-center gap-2.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-md bg-[#0F6E56] text-white">
                            <PenTool class="h-4 w-4" />
                        </span>
                        <span class="font-serif text-lg font-bold tracking-tight text-[#1A1D21]">
                            SignVault PDF
                        </span>
                    </Link>

                    <nav class="hidden items-center gap-1 lg:flex" aria-label="Main navigation">
                        <Link
                            v-for="item in quickNav"
                            :key="item.href"
                            :href="item.href"
                            class="rounded-md px-3 py-1.5 text-[15px] font-medium transition-colors"
                            :class="[
                                (item.prefixMatch ? isGuidesActive : page.url === item.href)
                                    ? 'bg-[#F3F4F6] text-[#0F6E56] font-semibold'
                                    : 'text-[#5B6470] hover:bg-[#F3F4F6] hover:text-[#1A1D21]',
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
                                class="inline-flex items-center gap-1 rounded-md px-3 py-1.5 text-[15px] font-medium transition-colors"
                                :class="
                                    toolsDropdownOpen || isOtherToolActive
                                        ? 'bg-[#F3F4F6] text-[#0F6E56] font-semibold'
                                        : 'text-[#5B6470] hover:bg-[#F3F4F6] hover:text-[#1A1D21]'
                                "
                            >
                                All Tools
                                <ChevronDown class="h-4 w-4 transition-transform" :class="{ 'rotate-180': toolsDropdownOpen }" />
                            </button>

                            <div
                                v-if="toolsDropdownOpen"
                                class="absolute left-0 top-full z-50 w-[680px] pt-2"
                            >
                                <div class="grid grid-cols-3 gap-5 rounded-lg border border-[#E5E7EB] bg-white p-5 shadow-sm">
                                    <div v-for="group in toolsByCategory" :key="group.name" class="space-y-1.5">
                                        <p class="px-2 text-[11px] font-semibold tracking-wider text-[#5B6470] uppercase">
                                            {{ group.name }}
                                        </p>
                                        <div class="flex flex-col gap-0.5">
                                            <Link
                                                v-for="t in group.items"
                                                :key="t.slug"
                                                :href="t.path"
                                                @click="toolsDropdownOpen = false"
                                                class="rounded-md px-2 py-1.5 text-sm font-medium transition-colors"
                                                :class="
                                                    page.url === t.path
                                                        ? 'bg-[#F3F4F6] text-[#0F6E56] font-semibold'
                                                        : 'text-[#1A1D21] hover:bg-[#F8F9FA] hover:text-[#0F6E56]'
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
                    <span class="hidden text-xs font-medium text-[#5B6470] xl:inline">
                        Processed locally in your browser
                    </span>

                    <Link
                        href="/sign-pdf"
                        class="hidden rounded-md bg-[#0F6E56] px-3.5 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#0B5542] sm:inline-flex"
                    >
                        Sign a PDF
                    </Link>

                    <button
                        type="button"
                        @click="mobileOpen = !mobileOpen"
                        class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-md border border-[#E5E7EB] text-[#1A1D21] hover:bg-[#F8F9FA] lg:hidden"
                        aria-label="Toggle Menu"
                    >
                        <X v-if="mobileOpen" class="h-5 w-5" />
                        <Menu v-else class="h-5 w-5" />
                    </button>
                </div>
            </div>

            <!-- Mobile Drawer -->
            <div v-if="mobileOpen" class="border-t border-[#E5E7EB] bg-white px-4 py-4 lg:hidden">
                <div class="mb-3 border-b border-[#E5E7EB] pb-3">
                    <Link
                        href="/guides"
                        @click="mobileOpen = false"
                        class="flex min-h-[44px] items-center justify-between rounded-md border border-[#E5E7EB] bg-[#F8F9FA] px-3.5 py-2 text-[15px] font-semibold text-[#0F6E56]"
                    >
                        <span>PDF &amp; E-Sign Guides</span>
                        <span class="text-xs">View all &rarr;</span>
                    </Link>
                </div>
                <div class="grid grid-cols-2 gap-1.5">
                    <Link
                        v-for="t in page.props.allTools"
                        :key="t.slug"
                        :href="t.path"
                        @click="mobileOpen = false"
                        class="flex min-h-[44px] items-center rounded-md px-3 py-2 text-sm font-medium text-[#1A1D21] hover:bg-[#F8F9FA] hover:text-[#0F6E56]"
                    >
                        {{ t.name }}
                    </Link>
                </div>
            </div>
        </header>

        <!-- Reserved Non-Intrusive Top Banner Ad Slot -->
        <div class="mx-auto w-full max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
            <AdSlot placement="top_banner" />
        </div>

        <!-- Main Content -->
        <main class="flex-1">
            <slot />
        </main>

        <!-- Footer -->
        <footer class="mt-16 border-t border-[#E5E7EB] bg-white">
            <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="grid gap-8 md:grid-cols-5">
                    <div class="md:col-span-2">
                        <Link href="/" class="inline-flex items-center gap-2.5">
                            <span class="flex h-7 w-7 items-center justify-center rounded-md bg-[#0F6E56] text-white">
                                <PenTool class="h-3.5 w-3.5" />
                            </span>
                            <span class="font-serif text-base font-bold text-[#1A1D21]">SignVault PDF</span>
                        </Link>
                        <p class="mt-3 max-w-md text-[15px] leading-relaxed text-[#5B6470]">
                            Browser-based PDF editing and e-signature tools for US and UK users. Signing, merging, splitting, compression, OCR, and conversion run locally inside your browser without uploading files to external servers.
                        </p>
                    </div>

                    <div>
                        <h3 class="font-sans text-xs font-semibold tracking-wider text-[#1A1D21] uppercase">Popular Tools</h3>
                        <ul class="mt-3 space-y-2 text-[15px] text-[#5B6470]">
                            <li><Link href="/sign-pdf" class="hover:text-[#0F6E56] hover:underline">E-Sign PDF</Link></li>
                            <li><Link href="/merge-pdf" class="hover:text-[#0F6E56] hover:underline">Merge PDF</Link></li>
                            <li><Link href="/split-pdf" class="hover:text-[#0F6E56] hover:underline">Split PDF</Link></li>
                            <li><Link href="/compress-pdf" class="hover:text-[#0F6E56] hover:underline">Compress PDF</Link></li>
                            <li><Link href="/protect-pdf" class="hover:text-[#0F6E56] hover:underline">Protect PDF</Link></li>
                            <li><Link href="/image-to-text" class="hover:text-[#0F6E56] hover:underline">Image to Text (OCR)</Link></li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="font-sans text-xs font-semibold tracking-wider text-[#1A1D21] uppercase">Guides</h3>
                        <ul class="mt-3 space-y-2 text-[15px] text-[#5B6470]">
                            <li><Link href="/guides" class="font-semibold text-[#0F6E56] hover:underline">All PDF Guides</Link></li>
                            <li><Link href="/guides/how-to-sign-a-pdf-online-free" class="hover:text-[#0F6E56] hover:underline">Sign a PDF Online Free</Link></li>
                            <li><Link href="/guides/are-electronic-signatures-legally-binding-us-uk" class="hover:text-[#0F6E56] hover:underline">US &amp; UK E-Sign Laws</Link></li>
                            <li><Link href="/guides/how-to-add-handwritten-signature-to-jpg-png" class="hover:text-[#0F6E56] hover:underline">Sign JPG &amp; PNG Images</Link></li>
                            <li><Link href="/guides/pdf-security-best-practices-protect-contracts" class="hover:text-[#0F6E56] hover:underline">PDF Security Best Practices</Link></li>
                            <li><Link href="/guides/how-to-compress-merge-and-sign-pdf-files" class="hover:text-[#0F6E56] hover:underline">Compress, Merge &amp; Sign</Link></li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="font-sans text-xs font-semibold tracking-wider text-[#1A1D21] uppercase">Company &amp; Legal</h3>
                        <ul class="mt-3 space-y-2 text-[15px] text-[#5B6470]">
                            <li><Link href="/about" class="hover:text-[#0F6E56] hover:underline">About Us</Link></li>
                            <li><Link href="/contact" class="hover:text-[#0F6E56] hover:underline">Contact Us</Link></li>
                            <li><Link href="/privacy-policy" class="hover:text-[#0F6E56] hover:underline">Privacy Policy</Link></li>
                            <li><Link href="/terms-of-service" class="hover:text-[#0F6E56] hover:underline">Terms of Service</Link></li>
                            <li><a href="/sitemap.xml" class="hover:text-[#0F6E56] hover:underline">XML Sitemap</a></li>
                        </ul>
                    </div>
                </div>

                <div class="mt-10 flex flex-col items-start justify-between gap-3 border-t border-[#E5E7EB] pt-6 text-sm text-[#5B6470] sm:flex-row sm:items-center">
                    <p>&copy; {{ new Date().getFullYear() }} SignVault PDF. Processed locally in your browser.</p>
                    <p>Zero-upload client-side architecture</p>
                </div>
            </div>
        </footer>
    </div>
</template>
