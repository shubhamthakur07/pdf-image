<script setup>
import { ref } from 'vue';
import { RotateCw, RotateCcw, Trash2, Check, GripVertical } from 'lucide-vue-next';

const props = defineProps({
    pages: {
        type: Array,
        required: true, // [{ id, pageNumber, dataUrl, rotation: 0, selected: false }]
    },
    selectable: { type: Boolean, default: false },
    selectTone: { type: String, default: 'indigo' }, // 'indigo' | 'red'
    draggable: { type: Boolean, default: false },
    allowRotate: { type: Boolean, default: false },
    allowDelete: { type: Boolean, default: false },
    badgeLabel: { type: String, default: '' },
});

const emit = defineEmits(['toggle-select', 'reorder', 'rotate-page', 'delete-page']);

const dragIndex = ref(null);

function onDragStart(idx) {
    if (!props.draggable) return;
    dragIndex.value = idx;
}

function onDrop(targetIdx) {
    if (!props.draggable || dragIndex.value === null || dragIndex.value === targetIdx) {
        dragIndex.value = null;
        return;
    }
    const updated = [...props.pages];
    const [moved] = updated.splice(dragIndex.value, 1);
    updated.splice(targetIdx, 0, moved);
    dragIndex.value = null;
    emit('reorder', updated);
}

function cardBorderClass(page) {
    if (!props.selectable || !page.selected) return 'border-slate-200 hover:border-indigo-300';
    return props.selectTone === 'red'
        ? 'border-red-500 ring-2 ring-red-200 bg-red-50/40'
        : 'border-indigo-600 ring-2 ring-indigo-200 bg-indigo-50/40';
}
</script>

<template>
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
        <div
            v-for="(page, idx) in pages"
            :key="page.id || page.pageNumber"
            :draggable="draggable"
            @dragstart="onDragStart(idx)"
            @dragover.prevent
            @drop.prevent="onDrop(idx)"
            @click="selectable ? $emit('toggle-select', idx) : null"
            class="group relative flex flex-col overflow-hidden rounded-2xl border bg-white p-2.5 shadow-2xs transition"
            :class="[
                cardBorderClass(page),
                selectable ? 'cursor-pointer' : draggable ? 'cursor-grab active:cursor-grabbing' : '',
            ]"
        >
            <!-- Top Badge / Grip -->
            <div class="mb-2 flex items-center justify-between text-xs font-semibold text-slate-500">
                <span class="inline-flex items-center gap-1">
                    <GripVertical v-if="draggable" class="h-3.5 w-3.5 text-slate-400" />
                    Page {{ page.pageNumber }}
                </span>

                <span
                    v-if="selectable && page.selected"
                    class="inline-flex h-5 w-5 items-center justify-center rounded-full text-white"
                    :class="selectTone === 'red' ? 'bg-red-600' : 'bg-indigo-600'"
                >
                    <Trash2 v-if="selectTone === 'red'" class="h-3 w-3" />
                    <Check v-else class="h-3 w-3" />
                </span>
                <span v-else-if="badgeLabel" class="text-[11px] text-slate-400">{{ badgeLabel }}</span>
            </div>

            <!-- Thumbnail Canvas Image -->
            <div class="relative flex aspect-[3/4] items-center justify-center overflow-hidden rounded-xl bg-slate-100">
                <img
                    :src="page.dataUrl"
                    :alt="`Page ${page.pageNumber}`"
                    class="max-h-full max-w-full object-contain transition-transform duration-200"
                    :style="{ transform: `rotate(${page.rotation || 0}deg)` }"
                />

                <div
                    v-if="selectable && page.selected && selectTone === 'red'"
                    class="absolute inset-0 flex items-center justify-center bg-red-600/20 backdrop-blur-[1px]"
                >
                    <span class="rounded-full bg-red-600 px-2.5 py-1 text-[11px] font-bold text-white shadow">
                        Marked for Removal
                    </span>
                </div>
            </div>

            <!-- Per-Page Actions -->
            <div v-if="allowRotate || allowDelete" class="mt-2.5 flex items-center justify-center gap-1.5" @click.stop>
                <button
                    v-if="allowRotate"
                    type="button"
                    @click="$emit('rotate-page', idx, -90)"
                    class="rounded-lg border border-slate-200 p-1.5 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
                    title="Rotate Left 90°"
                >
                    <RotateCcw class="h-3.5 w-3.5" />
                </button>
                <button
                    v-if="allowRotate"
                    type="button"
                    @click="$emit('rotate-page', idx, 90)"
                    class="rounded-lg border border-slate-200 p-1.5 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
                    title="Rotate Right 90°"
                >
                    <RotateCw class="h-3.5 w-3.5" />
                </button>
                <button
                    v-if="allowDelete"
                    type="button"
                    @click="$emit('delete-page', idx)"
                    class="rounded-lg border border-slate-200 p-1.5 text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                    title="Remove Page"
                >
                    <Trash2 class="h-3.5 w-3.5" />
                </button>
            </div>
        </div>
    </div>
</template>
