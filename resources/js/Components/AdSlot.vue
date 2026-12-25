<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { ShieldCheck } from 'lucide-vue-next';

const props = defineProps({
    placement: {
        type: String,
        default: 'top_banner', // 'top_banner' | 'post_download'
    },
});

const page = usePage();
const adsConfig = computed(() => page.props.ads || {});
const slotConfig = computed(() => adsConfig.value?.slots?.[props.placement] || {});
const isVisible = computed(() => adsConfig.value?.enabled && slotConfig.value?.enabled);
const hasAdsense = computed(() => Boolean(adsConfig.value?.adsense_client && slotConfig.value?.slot_id));
const showPlaceholder = computed(() => !hasAdsense.value && adsConfig.value?.show_placeholders);
</script>

<template>
    <div v-if="isVisible && (hasAdsense || showPlaceholder)" class="w-full">
        <!-- Real Google AdSense Slot when configured in .env -->
        <div v-if="hasAdsense" class="overflow-hidden rounded-xl border border-slate-200 bg-white p-2 text-center">
            <ins
                class="adsbygoogle block"
                style="display: block"
                :data-ad-client="adsConfig.adsense_client"
                :data-ad-slot="slotConfig.slot_id"
                data-ad-format="auto"
                data-full-width-responsive="true"
            ></ins>
        </div>

        <!-- Non-intrusive configurable placeholder / privacy highlight -->
        <div
            v-else-if="placement === 'top_banner'"
            class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200/80 bg-white/80 px-4 py-2.5 text-xs text-slate-600 shadow-xs backdrop-blur-xs"
        >
            <div class="flex items-center gap-2">
                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold tracking-wide text-slate-500 uppercase">Ad Slot · Top Banner</span>
                <span>Configure <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[11px]">ADSENSE_CLIENT_ID</code> in <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[11px]">.env</code> to monetize.</span>
            </div>
            <div class="inline-flex items-center gap-1.5 font-medium text-emerald-700">
                <ShieldCheck class="h-3.5 w-3.5" />
                <span>Zero-Upload Browser Processing</span>
            </div>
        </div>

        <div
            v-else
            class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/80 p-5 text-center text-xs text-slate-500"
        >
            <p class="font-semibold tracking-wide text-slate-600 uppercase">Ad Slot · Post-Download Card</p>
            <p class="mt-1">Non-intrusive AdSense rectangle placement (configure <code class="rounded bg-white px-1 py-0.5 font-mono text-[11px]">ADSENSE_POST_DOWNLOAD_SLOT</code> in <code class="rounded bg-white px-1 py-0.5 font-mono text-[11px]">.env</code>).</p>
        </div>
    </div>
</template>
