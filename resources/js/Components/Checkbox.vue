<script setup>
// =======================================
// اسم الملف: Checkbox.vue
// الوصف: مكوّن Vue
// =======================================

import { computed } from 'vue';

const emit = defineEmits(['update:checked']);

const props = defineProps({
    checked: {
        type: [Array, Boolean],
        required: true,
    },
    value: {
        default: null,
    },
});

const proxyChecked = computed({
    get() {
        return props.checked;
    },

    set(val) {
        emit('update:checked', val);
    },
});
</script>

<template>
    <input
        type="checkbox"
        :value="value"
        v-model="proxyChecked"
        class="rounded-md border-slate-300 text-blue-600 shadow-sm focus:ring-2 focus:ring-blue-500/30"
    />
</template>
