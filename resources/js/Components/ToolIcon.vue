<script setup>
import { computed } from 'vue';
import {
    PenTool,
    Files,
    Scissors,
    Trash2,
    LayoutGrid,
    Minimize2,
    RotateCw,
    Edit3,
    Hash,
    Stamp,
    Crop,
    ImagePlus,
    Images,
    FileCode2,
    FileSpreadsheet,
    FileText,
    ScanText,
    Type,
    Lock,
    Unlock,
    GitCompareArrows,
    Contrast,
} from 'lucide-vue-next';

const props = defineProps({
    name: { type: String, required: true },
    accent: { type: String, default: 'neutral' },
    size: { type: String, default: 'md' },
});

const iconMap = {
    PenTool,
    Files,
    Scissors,
    Trash2,
    LayoutGrid,
    Minimize2,
    RotateCw,
    Edit3,
    Hash,
    Stamp,
    Crop,
    ImagePlus,
    Images,
    FileCode2,
    FileSpreadsheet,
    FileText,
    ScanText,
    Type,
    Lock,
    Unlock,
    GitCompareArrows,
    Contrast,
};

const iconComponent = computed(() => iconMap[props.name] || FileText);
const boxClass = computed(() => {
    const dim = props.size === 'lg' ? 'h-11 w-11 rounded-md' : props.size === 'sm' ? 'h-8 w-8 rounded-md' : 'h-10 w-10 rounded-md';
    return `bg-[#F8F9FA] text-[#1A1D21] border border-[#E5E7EB] ${dim} inline-flex items-center justify-center shrink-0`;
});
const svgClass = computed(() => (props.size === 'lg' ? 'h-5 w-5' : props.size === 'sm' ? 'h-4 w-4' : 'h-[18px] w-[18px]'));
</script>

<template>
    <span :class="boxClass">
        <component :is="iconComponent" :class="svgClass" />
    </span>
</template>
