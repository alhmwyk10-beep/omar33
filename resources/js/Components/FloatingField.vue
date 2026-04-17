<script setup>
// =======================================
// اسم الملف: FloatingField.vue
// الوصف: مكوّن Vue
// =======================================

import { computed, ref, useId } from 'vue';

const model = defineModel({
    type: [String, Number, null],
    default: '',
});

const props = defineProps({
    label: { type: String, required: true },
    fieldKey: { type: String, default: '' },
    type: { type: String, default: 'text' },
    options: { type: Array, default: () => [] },
    error: { type: String, default: '' },
    rows: { type: Number, default: 4 },
    readonly: { type: Boolean, default: false },
});

const inputId = useId();
const focused = ref(false);

const isFilled = computed(() => {
    const v = model.value;
    if (v === null || v === undefined) return false;
    if (typeof v === 'number') {
        return !Number.isNaN(v);
    }
    return String(v).trim().length > 0;
});

const floatUp = computed(() => focused.value || isFilled.value || props.readonly);

const iconKind = computed(() => {
    const k = (props.fieldKey || '').toLowerCase();
    if (k.includes('email')) return 'mail';
    if (k.includes('password')) return 'lock';
    if (k.includes('phone') || k.includes('mobile') || k === 'phone') return 'phone';
    if ((k.includes('name') || k === 'full_name') && !k.includes('company')) return 'user';
    if (
        k.includes('cost')
        || k.includes('price')
        || k.includes('amount')
        || k.includes('balance')
        || k === 'transport_price'
        || k === 'trip_price'
    ) {
        return 'currency';
    }
    if (k.includes('date') || k.includes('_at')) return 'calendar';
    if (k.includes('location') || k.includes('address') || k.includes('notes') || k === 'cargo_type') return 'doc';
    return null;
});

const showIcon = computed(
    () => iconKind.value && props.type !== 'select' && props.type !== 'textarea',
);

const fieldClassList = computed(() => {
    const list = [
        'peer w-full rounded-xl border border-slate-200/90 bg-white text-sm text-slate-800 shadow-sm',
        'transition-all duration-200 ease-out placeholder:text-transparent',
        'focus:border-blue-500 focus:outline-none focus:ring-4 focus:ring-blue-500/[0.14] focus:shadow-sm',
        'hover:border-slate-300',
    ];
    if (props.readonly) {
        list.push('cursor-default bg-slate-50/80');
    }
    if (props.error) {
        list.push('border-red-300 focus:border-red-500 focus:ring-red-500/15');
    }
    if (props.type === 'select') {
        list.push('cursor-pointer appearance-none px-4 pb-2 pt-5 pe-10');
    } else if (props.type === 'textarea') {
        list.push('min-h-[7rem] resize-y');
        list.push(showIcon.value ? 'ps-11 pe-4 pb-3 pt-7' : 'px-4 pb-3 pt-7');
    } else if (showIcon.value) {
        list.push('ps-11 pe-4 pb-2 pt-5');
    } else {
        list.push('px-4 pb-2 pt-5');
    }
    if (props.type === 'number') {
        list.push(
            '[appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none',
        );
    }
    return list;
});

const labelClassList = computed(() => {
    const list = [
        'pointer-events-none absolute z-[1] max-w-[calc(100%-2.5rem)] truncate transition-all duration-200 ease-out',
    ];
    if (props.type === 'select') {
        list.push('start-4');
    } else if (showIcon.value) {
        list.push('start-11');
    } else {
        list.push('start-4');
    }
    if (props.type === 'textarea') {
        if (floatUp.value) {
            list.push('top-3 text-[11px] font-semibold text-blue-600');
        } else {
            list.push('top-5 text-sm text-slate-500');
        }
    } else if (floatUp.value) {
        list.push('top-2 text-[11px] font-semibold text-blue-600');
    } else {
        list.push('top-1/2 -translate-y-1/2 text-sm text-slate-500');
    }
    return list;
});

</script>

<template>
    <div class="w-full">
        <div class="group relative">
            <span
                v-if="showIcon"
                class="pointer-events-none absolute start-3 top-1/2 z-[2] -translate-y-1/2 text-slate-400 transition-colors duration-200 group-focus-within:text-blue-500"
                aria-hidden="true"
            >
                <svg v-if="iconKind === 'mail'" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                </svg>
                <svg v-else-if="iconKind === 'lock'" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                </svg>
                <svg v-else-if="iconKind === 'phone'" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z" />
                </svg>
                <svg v-else-if="iconKind === 'user'" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                </svg>
                <svg v-else-if="iconKind === 'currency'" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <svg v-else-if="iconKind === 'calendar'" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5a2.25 2.25 0 002.25-2.25m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5a2.25 2.25 0 012.25 2.25v7.5" />
                </svg>
                <svg v-else class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
            </span>

            <textarea
                v-if="type === 'textarea'"
                :id="inputId"
                v-model="model"
                :rows="rows"
                :readonly="readonly"
                placeholder=" "
                :class="fieldClassList"
                @focus="focused = true"
                @blur="focused = false"
            />

            <template v-else-if="type === 'select'">
                <select
                    :id="inputId"
                    v-model="model"
                    :class="fieldClassList"
                    @focus="focused = true"
                    @blur="focused = false"
                >
                    <option value="">{{ $t('forms.select') }}</option>
                    <option v-for="opt in options" :key="String(opt.value)" :value="opt.value">
                        {{ opt.label }}
                    </option>
                </select>
                <span class="pointer-events-none absolute end-3 top-1/2 z-[2] -translate-y-1/2 text-slate-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                    </svg>
                </span>
            </template>

            <input
                v-else
                :id="inputId"
                :type="type || 'text'"
                v-model="model"
                :readonly="readonly"
                placeholder=" "
                :class="fieldClassList"
                @focus="focused = true"
                @blur="focused = false"
            >

            <label :for="inputId" :class="labelClassList">{{ label }}</label>
        </div>
        <p v-if="error" class="mt-1.5 text-end text-xs font-medium text-red-600">
            {{ error }}
        </p>
    </div>
</template>
