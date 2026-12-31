<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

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
    <div
        v-if="isVisible && (hasAdsense || showPlaceholder)"
        class="w-full"
        :class="placement === 'top_banner' ? 'min-h-[60px] sm:min-h-[90px]' : 'min-h-[250px]'"
        aria-label="Advertisement"
    >
        <!-- Real Google AdSense Slot when configured in .env -->
        <div
            v-if="hasAdsense"
            class="overflow-hidden rounded-md border border-[#E5E7EB] bg-white p-2 text-center"
            :class="placement === 'top_banner' ? 'min-h-[60px] sm:min-h-[90px]' : 'min-h-[250px]'"
        >
            <p class="mb-1 text-[10px] font-medium tracking-wider text-[#5B6470] uppercase">Advertisement</p>
            <ins
                class="adsbygoogle block"
                style="display: block"
                :data-ad-client="adsConfig.adsense_client"
                :data-ad-slot="slotConfig.slot_id"
                data-ad-format="auto"
                data-full-width-responsive="true"
            ></ins>
        </div>

        <!-- Reserved Placeholder Space -->
        <div
            v-else-if="placement === 'top_banner'"
            class="flex min-h-[56px] flex-wrap items-center justify-between gap-3 rounded-md border border-[#E5E7EB] bg-white px-4 py-2.5 text-xs text-[#5B6470]"
        >
            <div class="flex items-center gap-2">
                <span class="border border-[#E5E7EB] bg-[#F8F9FA] px-1.5 py-0.5 text-[10px] font-semibold tracking-wide text-[#5B6470] uppercase">
                    Ad Space · Top Banner
                </span>
                <span>
                    Set <code class="rounded bg-[#F3F4F6] px-1 py-0.5 font-mono text-[11px] text-[#1A1D21]">ADSENSE_CLIENT_ID</code> in <code class="rounded bg-[#F3F4F6] px-1 py-0.5 font-mono text-[11px] text-[#1A1D21]">.env</code> when ready.
                </span>
            </div>
            <span class="text-xs font-medium text-[#0F6E56]">Client-side processing</span>
        </div>

        <div
            v-else
            class="flex min-h-[250px] flex-col items-center justify-center rounded-md border border-dashed border-[#D1D5DB] bg-[#F8F9FA] p-5 text-center text-xs text-[#5B6470]"
        >
            <p class="font-semibold tracking-wide text-[#1A1D21] uppercase">Ad Space · Post-Download</p>
            <p class="mt-1 max-w-sm">
                Reserved 250px placement to prevent layout shift (configure <code class="rounded bg-white px-1 py-0.5 font-mono text-[11px]">ADSENSE_POST_DOWNLOAD_SLOT</code> in <code class="rounded bg-white px-1 py-0.5 font-mono text-[11px]">.env</code>).
            </p>
        </div>
    </div>
</template>
