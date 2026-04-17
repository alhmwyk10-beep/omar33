<script setup>
// =======================================
// اسم الملف: SecondaryButton.vue
// الوصف: مكوّن Vue
// =======================================

defineProps({
    type: {
        type: String,
        default: 'button',
    },
});
</script>

<template>
    <button
        :type="type"
        class="inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition duration-150 ease-in-out hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500/25 focus:ring-offset-2 focus:ring-offset-[#eef2ff] disabled:opacity-40"
    >
        <slot />
    </button>
</template>
