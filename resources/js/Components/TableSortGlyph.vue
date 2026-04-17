<script setup>
// =======================================
// اسم الملف: TableSortGlyph.vue
// الوصف: مكوّن Vue
// =======================================

import { computed } from 'vue';

const props = defineProps({
    column: { type: String, required: true },
    activeSort: { type: String, default: 'id' },
    direction: { type: String, default: 'desc' },
});

const state = computed(() => {
    if (props.activeSort !== props.column) return 'none';
    return props.direction === 'asc' ? 'asc' : 'desc';
});
</script>

<template>
    <span
        class="inline-flex h-4 w-4 shrink-0 items-center justify-center text-current opacity-70"
        aria-hidden="true"
    >
        <!-- unsorted: up + down chevrons, outline -->
        <svg
            v-if="state === 'none'"
            class="h-3.5 w-3.5"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="2"
        >
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10l4-4 4 4M8 14l4 4 4-4" />
        </svg>
        <!-- asc -->
        <svg
            v-else-if="state === 'asc'"
            class="h-3.5 w-3.5"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="2"
        >
            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75 12 8.25 19.5 15.75" />
        </svg>
        <!-- desc -->
        <svg
            v-else
            class="h-3.5 w-3.5"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="2"
        >
            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 8.25 12 15.75 19.5 8.25" />
        </svg>
    </span>
</template>
