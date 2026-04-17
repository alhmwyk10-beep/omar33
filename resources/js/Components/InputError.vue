<script setup>
// =======================================
// اسم الملف: InputError.vue
// الوصف: مكوّن Vue
// =======================================

defineProps({
    message: {
        type: String,
    },
});
</script>

<template>
    <div v-show="message">
        <p class="text-sm text-red-600">
            {{ message }}
        </p>
    </div>
</template>
