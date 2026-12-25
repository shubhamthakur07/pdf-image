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
    accent: { type: String, default: 'indigo' },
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

const accentClasses = {
    rose: 'bg-rose-50 text-rose-600 ring-rose-200/70',
    indigo: 'bg-indigo-50 text-indigo-600 ring-indigo-200/70',
    violet: 'bg-violet-50 text-violet-600 ring-violet-200/70',
    red: 'bg-red-50 text-red-600 ring-red-200/70',
    blue: 'bg-blue-50 text-blue-600 ring-blue-200/70',
    emerald: 'bg-emerald-50 text-emerald-600 ring-emerald-200/70',
    teal: 'bg-teal-50 text-teal-600 ring-teal-200/70',
    amber: 'bg-amber-50 text-amber-600 ring-amber-200/70',
    sky: 'bg-sky-50 text-sky-600 ring-sky-200/70',
    fuchsia: 'bg-fuchsia-50 text-fuchsia-600 ring-fuchsia-200/70',
    orange: 'bg-orange-50 text-orange-600 ring-orange-200/70',
    cyan: 'bg-cyan-50 text-cyan-600 ring-cyan-200/70',
    purple: 'bg-purple-50 text-purple-600 ring-purple-200/70',
    pink: 'bg-pink-50 text-pink-600 ring-pink-200/70',
    slate: 'bg-slate-100 text-slate-700 ring-slate-300/70',
    zinc: 'bg-zinc-100 text-zinc-700 ring-zinc-300/70',
};

const iconComponent = computed(() => iconMap[props.name] || FileText);
const boxClass = computed(() => {
    const color = accentClasses[props.accent] || accentClasses.indigo;
    const dim = props.size === 'lg' ? 'h-12 w-12 rounded-2xl' : props.size === 'sm' ? 'h-9 w-9 rounded-xl' : 'h-11 w-11 rounded-xl';
    return `${color} ${dim} inline-flex items-center justify-center ring-1 shrink-0`;
});
const svgClass = computed(() => (props.size === 'lg' ? 'h-6 w-6' : props.size === 'sm' ? 'h-4 w-4' : 'h-5 w-5'));
</script>

<template>
    <span :class="boxClass">
        <component :is="iconComponent" :class="svgClass" />
    </span>
</template>
