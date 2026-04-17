<script setup>
// =======================================
// اسم الملف: TextInput.vue
// الوصف: مكوّن Vue
// =======================================

import { computed, onMounted, ref, useAttrs, useId } from 'vue';

defineOptions({
    inheritAttrs: false,
});

const model = defineModel({
    type: String,
    required: true,
});

const props = defineProps({
    id: { type: String, default: '' },
    type: { type: String, default: 'text' },
    label: { type: String, default: '' },
    icon: { type: String, default: '' },
});

const attrs = useAttrs();
const inputRef = ref(null);
const focused = ref(false);
const fallbackId = useId();
const inputId = computed(() => props.id || fallbackId);

const isFilled = computed(() => (model.value ?? '').toString().length > 0);
const floatUp = computed(() => focused.value || isFilled.value);

const inferredIcon = computed(() => {
    if (props.icon) return props.icon;
    if (props.type === 'email') return 'mail';
    if (props.type === 'password') return 'lock';
    return null;
});

const showIcon = computed(() => !!inferredIcon.value && !!props.label);

const attrWithoutClass = computed(() => {
    const { class: _c, ...rest } = attrs;
    return rest;
});

const mergedClass = computed(() => {
    const base = [
        'w-full rounded-xl border border-slate-200/90 bg-white text-sm text-slate-800 shadow-sm',
        'transition-all duration-200 ease-out',
        'focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-500/[0.14] focus:shadow-sm',
        'hover:border-slate-300',
    ];
    if (props.label) {
        base.push('placeholder:text-transparent');
        base.push(showIcon.value ? 'ps-11 pe-4 pb-2 pt-5' : 'px-4 pb-2 pt-5');
    } else {
        base.push('px-4 py-2.5');
    }
    return [base.join(' '), attrs.class].filter(Boolean);
});

onMounted(() => {
    if (inputRef.value?.hasAttribute('autofocus')) {
        inputRef.value.focus();
    }
});

defineExpose({ focus: () => inputRef.value?.focus() });
</script>

<template>
    <div v-if="label" class="w-full">
        <div class="group relative">
            <span
                v-if="showIcon"
                class="pointer-events-none absolute start-3 top-1/2 z-[2] -translate-y-1/2 text-slate-400 transition-colors duration-200 group-focus-within:text-blue-500"
                aria-hidden="true"
            >
                <svg v-if="inferredIcon === 'mail'" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                </svg>
                <svg v-else-if="inferredIcon === 'lock'" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                </svg>
                <svg v-else class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                </svg>
            </span>
            <input
                :id="inputId"
                ref="inputRef"
                v-model="model"
                :type="type"
                placeholder=" "
                :class="mergedClass"
                v-bind="attrWithoutClass"
                @focus="focused = true"
                @blur="focused = false"
            >
            <label
                :for="inputId"
                class="pointer-events-none absolute z-[1] max-w-[calc(100%-2.5rem)] truncate transition-all duration-200 ease-out"
                :class="[
                    showIcon ? 'start-11' : 'start-4',
                    floatUp ? 'top-2 text-[11px] font-semibold text-blue-600' : 'top-1/2 -translate-y-1/2 text-sm text-slate-500',
                ]"
            >{{ label }}</label>
        </div>
    </div>
    <input
        v-else
        :id="inputId"
        ref="inputRef"
        v-model="model"
        :type="type"
        :class="mergedClass"
        v-bind="attrWithoutClass"
    >
</template>
