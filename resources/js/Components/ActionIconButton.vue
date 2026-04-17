<script setup>
// =======================================
// اسم الملف: ActionIconButton.vue
// الوصف: مكوّن Vue
// =======================================

import { Link } from '@inertiajs/vue3';
import { computed, useAttrs } from 'vue';
import { useI18n } from 'vue-i18n';

defineOptions({
    inheritAttrs: false,
});

const props = defineProps({
    /** edit | delete | restore | view | print — share uses gray styling (accounting) */
    action: {
        type: String,
        required: true,
        validator: (v) => ['edit', 'delete', 'restore', 'view', 'print', 'share'].includes(v),
    },
    href: { type: String, default: null },
    external: { type: Boolean, default: false },
    ariaLabel: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
});

const emit = defineEmits(['click']);

const { t } = useI18n();
const attrs = useAttrs();

const label = computed(() => {
    if (props.ariaLabel) return props.ariaLabel;
    if (props.action === 'share') return t('accounting.share_btn');
    return t(`buttons.${props.action}`);
});

/** Ultra-light pastels (/50 fills), *-500 icons, gentle hover lift */
const variantClass = computed(() => {
    const shell =
        'border shadow-sm shadow-black/[0.03] active:scale-[0.97] focus-visible:ring-2 focus-visible:ring-offset-0';
    const map = {
        edit: `${shell} border-blue-200/35 bg-blue-50/50 text-blue-500 hover:border-blue-300/45 hover:bg-blue-50/70 hover:text-blue-600 active:bg-blue-100/40 focus-visible:ring-blue-400/20`,
        delete: `${shell} border-red-200/35 bg-red-50/50 text-red-500 hover:border-red-300/45 hover:bg-red-50/70 hover:text-red-600 active:bg-red-100/40 focus-visible:ring-red-400/20`,
        restore: `${shell} border-green-200/35 bg-green-50/50 text-green-500 hover:border-green-300/45 hover:bg-green-50/70 hover:text-green-600 active:bg-green-100/40 focus-visible:ring-green-400/20`,
        view: `${shell} border-slate-200/50 bg-slate-50/80 text-slate-500 hover:border-slate-300/60 hover:bg-slate-100/80 hover:text-slate-600 active:bg-slate-100/50 focus-visible:ring-slate-400/20`,
        print: `${shell} border-purple-200/35 bg-purple-50/50 text-purple-500 hover:border-purple-300/45 hover:bg-purple-50/70 hover:text-purple-600 active:bg-purple-100/40 focus-visible:ring-purple-400/20`,
        share: `${shell} border-slate-200/50 bg-slate-50/80 text-slate-500 hover:border-slate-300/60 hover:bg-slate-100/80 hover:text-slate-600 active:bg-slate-100/50 focus-visible:ring-slate-400/20`,
    };
    return map[props.action];
});

const baseClass =
    'inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl text-current transition-[color,background-color,border-color,box-shadow,transform] duration-200 ease-out focus:outline-none disabled:pointer-events-none disabled:opacity-35';

const mergedClass = computed(() => [baseClass, variantClass.value, attrs.class]);

const passthrough = computed(() => {
    const { class: _c, ...rest } = attrs;
    return rest;
});

const rootIs = computed(() => {
    if (props.href && !props.external) return Link;
    if (props.href && props.external) return 'a';
    return 'button';
});

const rootBind = computed(() => {
    const base = {
        ...passthrough.value,
        class: mergedClass.value,
        'aria-label': label.value,
        title: label.value,
    };
    if (props.href && !props.external) {
        return { ...base, href: props.href };
    }
    if (props.href && props.external) {
        return {
            ...base,
            href: props.href,
            target: '_blank',
            rel: 'noopener noreferrer',
        };
    }
    return {
        ...base,
        type: 'button',
        disabled: props.disabled,
    };
});

const onRootClick = (e) => {
    if (!props.href) {
        emit('click', e);
    }
};
</script>

<template>
    <component :is="rootIs" v-bind="rootBind" @click="onRootClick">
        <!-- pencil outline -->
        <svg
            v-if="action === 'edit'"
            class="h-5 w-5"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="2"
            aria-hidden="true"
        >
            <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10"
            />
        </svg>
        <!-- trash outline -->
        <svg
            v-else-if="action === 'delete'"
            class="h-5 w-5"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="2"
            aria-hidden="true"
        >
            <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"
            />
        </svg>
        <!-- undo outline -->
        <svg
            v-else-if="action === 'restore'"
            class="h-5 w-5"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="2"
            aria-hidden="true"
        >
            <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3"
            />
        </svg>
        <!-- eye outline -->
        <svg
            v-else-if="action === 'view'"
            class="h-5 w-5"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="2"
            aria-hidden="true"
        >
            <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"
            />
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
        </svg>
        <!-- printer outline -->
        <svg
            v-else-if="action === 'print'"
            class="h-5 w-5"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="2"
            aria-hidden="true"
        >
            <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.131m-13.256 0c-.38 0-.75.007-1.11.027C3.798 6.44 3 7.255 3 8.25v7.5A2.25 2.25 0 0 0 5.25 18h1.318m13.256 0c.38 0 .75-.007 1.11-.027a2.25 2.25 0 0 0 2.163-2.163c.027-.36.027-.73.027-1.11V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.131M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.131m9.256 0a48.11 48.11 0 0 0-10.56 0m10.56 0a48.11 48.11 0 0 1-10.56 0m10.56 0a48.11 48.11 0 0 0-10.56 0m10.56 0a48.11 48.11 0 0 1-10.56 0"
            />
        </svg>
        <!-- share outline -->
        <svg
            v-else
            class="h-5 w-5"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
            stroke-width="2"
            aria-hidden="true"
        >
            <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="M7.217 10.907a2.25 2.25 0 1 0 0 2.186m0-2.186c.18.336.39.663.64.951m-1.64-.951a2.25 2.25 0 0 1 0-2.186m0 2.186c-.18-.336-.39-.663-.64-.951m6.125 7.396c.181.336.41.663.645.951m-1.645-.951a2.25 2.25 0 0 1 0-2.186m0 2.186c-.174-.336-.366-.663-.58-.951m6.125 2.684c.183.336.41.663.645.951m-.645-.951a2.25 2.25 0 0 1 0-2.186m0 2.186c-.174-.336-.366-.663-.58-.951m-11.125-2.684c-.174-.336-.366-.663-.58-.951m.58.951a2.25 2.25 0 0 1 0-2.186m0 2.186c.174-.336.366-.663.58-.951"
            />
        </svg>
    </component>
</template>
