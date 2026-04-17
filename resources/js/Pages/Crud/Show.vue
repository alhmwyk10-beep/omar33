<script setup>
// =======================================
// اسم الملف: Show.vue
// الوصف: صفحة Inertia — CRUD عام
// =======================================

import ActionIconButton from '@/Components/ActionIconButton.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { usePermissions } from '@/composables/usePermissions';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps({
    title: String,
    resource: String,
    fields: Array,
    item: Object,
});

const { t, te } = useI18n();
const page = usePage();
const { canResource } = usePermissions();

const lightboxUrl = ref(null);

const translateLabel = (field) => {
    if (field.label) return field.label;
    const tableKey = `tables.${field.key}`;
    const formKey = `forms.${field.key}`;
    if (te(tableKey)) return t(tableKey);
    if (te(formKey)) return t(formKey);
    return field.key;
};

const displayValue = (field) => {
    if (field.type === 'image') {
        const u = props.item[field.key];
        return u || null;
    }
    if (field.type === 'datetime') {
        const v = props.item[field.key];
        if (v === null || v === undefined || v === '') return '—';
        if (typeof v === 'string') {
            const s = v.includes('T') ? v.replace('T', ' ').replace(/\.\d{3}Z?$/, '').replace(/Z$/, '') : v;
            return s.length > 19 ? s.slice(0, 19) : s;
        }
        return String(v);
    }
    const v = props.item[field.key];
    if (v === null || v === undefined || v === '') return '—';
    if (field.key === 'driver_id' && props.resource === 'trips' && props.item.driver?.full_name) {
        return props.item.driver.full_name;
    }
    if (field.key === 'trip_id' && props.resource === 'expenses' && props.item.trip) {
        return `#${props.item.trip_id} — ${props.item.trip.plate_number ?? ''}`;
    }
    if (field.key === 'status' && props.resource === 'drivers' && te(`drivers.status.${v}`)) {
        return t(`drivers.status.${v}`);
    }
    if (field.key === 'status' && props.resource === 'vehicles' && te(`vehicles.status.${v}`)) {
        return t(`vehicles.status.${v}`);
    }
    if (field.type === 'date' && typeof v === 'string') {
        return v.length > 10 ? v.slice(0, 10) : v;
    }
    return v;
};

const openLightbox = (url) => {
    if (url) lightboxUrl.value = url;
};

const closeLightbox = () => {
    lightboxUrl.value = null;
};

const imageAllowsZoom = (field) => field.type === 'image' && displayValue(field);

const onKeydown = (e) => {
    if (e.key === 'Escape') closeLightbox();
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onUnmounted(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <Head :title="title" />
    <AppLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold leading-tight text-slate-800">{{ title }}</h2>
                <div class="inline-flex flex-row flex-nowrap items-center gap-2">
                    <Link
                        class="inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50"
                        :href="route(`${resource}.index`)"
                    >{{ $t('buttons.back') }}</Link>
                    <ActionIconButton
                        v-if="canResource(resource, 'update')"
                        action="edit"
                        :href="route(`${resource}.edit`, item.id)"
                    />
                    <Link
                        v-if="resource === 'users' && page.props.auth?.is_admin"
                        class="inline-flex items-center justify-center rounded-2xl border border-violet-100 bg-violet-50 px-4 py-2 text-sm font-semibold text-violet-600 shadow-sm transition hover:bg-violet-100"
                        :href="route('users.permissions.edit', item.id)"
                    >
                        {{ $t('users.manage_permissions') }}
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
                <dl class="divide-y divide-slate-100 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <div v-for="field in fields" :key="field.key" class="grid grid-cols-1 gap-1 px-4 py-4 sm:grid-cols-3 sm:gap-4 sm:px-6">
                        <dt class="text-sm font-semibold text-slate-600 rtl:text-right">{{ translateLabel(field) }}</dt>
                        <dd v-if="field.type === 'image'" class="text-sm sm:col-span-2 rtl:text-right">
                            <div v-if="imageAllowsZoom(field)" class="space-y-2">
                                <button
                                    type="button"
                                    class="block rounded-xl border border-slate-200 bg-slate-50/80 p-2 text-start transition hover:border-blue-200 hover:bg-blue-50/50 hover:shadow-sm"
                                    :title="$t('messages.click_to_enlarge')"
                                    @click="openLightbox(displayValue(field))"
                                >
                                    <img
                                        :src="displayValue(field)"
                                        class="max-h-56 max-w-full rounded object-contain"
                                        alt=""
                                    />
                                </button>
                                <p class="text-xs text-slate-500">{{ $t('messages.click_to_enlarge') }}</p>
                            </div>
                            <span v-else class="text-slate-400">—</span>
                        </dd>
                        <dd v-else class="text-base font-medium text-slate-800 sm:col-span-2 rtl:text-right break-words">{{ displayValue(field) }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <Teleport to="body">
            <div
                v-if="lightboxUrl"
                class="fixed inset-0 z-[100] flex flex-col items-center justify-center bg-black/80 p-4"
                role="dialog"
                aria-modal="true"
                @click.self="closeLightbox"
            >
                <button
                    type="button"
                    class="absolute end-4 top-4 rounded-full bg-white/90 px-3 py-1.5 text-sm font-medium text-gray-800 shadow hover:bg-white"
                    @click="closeLightbox"
                >
                    {{ $t('buttons.cancel') }}
                </button>
                <img :src="lightboxUrl" class="max-h-[90vh] max-w-full object-contain" alt="" @click.stop />
            </div>
        </Teleport>
    </AppLayout>
</template>
