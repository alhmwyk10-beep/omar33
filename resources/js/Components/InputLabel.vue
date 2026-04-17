<script setup>
// =======================================
// اسم الملف: InputLabel.vue
// الوصف: مكوّن Vue
// =======================================

defineProps({
    value: {
        type: String,
    },
});
</script>

<template>
    <label class="block text-sm font-medium text-gray-700">
        <span v-if="value">{{ value }}</span>
        <span v-else><slot /></span>
    </label>
</template>
