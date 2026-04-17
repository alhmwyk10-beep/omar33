<script setup>
// =======================================
// اسم الملف: Edit.vue
// الوصف: صفحة Inertia — CRUD عام
// =======================================

import FloatingField from '@/Components/FloatingField.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps({
    title: String,
    resource: String,
    fields: Array,
    item: Object,
    options: Object,
    assignmentSummary: {
        type: String,
        default: '',
    },
});
const { t, te } = useI18n();

// ربط حقول الملفات بمفاتيح معاينة URL القادمة من الخادم
const previewUrlMap = {
    profile_image: 'profile_image_url',
    id_image: 'id_image_url',
    license_image: 'license_image_url',
    id_card_image: 'id_card_image_url',
    passport_image: 'passport_image_url',
};

// تهيئة الفورم من السجل الحالي مع تطبيع التواريخ والمحددات
const initial = {};
props.fields.forEach((f) => {
    let v = props.item?.[f.key] ?? '';
    if (f.type === 'date' && typeof v === 'string' && v.length > 10) {
        v = v.slice(0, 10);
    }
    if (
        (f.key === 'driver_id' || f.key === 'vehicle_id')
        && props.resource === 'trips'
        && v !== ''
        && v !== null
        && v !== undefined
    ) {
        v = String(v);
    } else if (f.key === 'driver_id' && v !== '' && v !== null && v !== undefined) {
        v = String(v);
    }
    if (props.resource === 'users' && f.key === 'role_id' && v !== '' && v !== null && v !== undefined) {
        v = String(v);
    }
    if (props.resource === 'users' && (f.key === 'driver_id' || f.key === 'vehicle_id') && v !== '' && v !== null && v !== undefined) {
        v = String(v);
    }
    if (f.key === 'trip_id' && props.resource === 'expenses' && v !== '' && v !== null && v !== undefined) {
        v = String(v);
    }
    if (f.type === 'file') {
        v = null;
    }
    if (props.resource === 'users' && (f.key === 'password' || f.key === 'password_confirmation')) {
        v = '';
    }
    initial[f.key] = v;
});
const form = useForm(initial);

const hasFileFields = computed(() => props.fields.some((field) => field.type === 'file'));

// مستخدمون: slug الدور لحقول showWhen
const roleSlugForUsers = computed(() => {
    if (props.resource !== 'users') {
        return null;
    }
    const id = form.role_id;
    const opt = props.options?.role_id?.find((r) => String(r.value) === String(id));

    return opt?.name ?? null;
});

const fieldVisible = (field) => {
    if (props.resource !== 'users') {
        return true;
    }
    // التحقق من شرط الدور لإظهار الحقل
    const roleName = field.showWhen?.roleName;
    if (!roleName) {
        return true;
    }

    return roleSlugForUsers.value === roleName;
};

watch(roleSlugForUsers, (slug) => {
    if (props.resource !== 'users') {
        return;
    }
    // إزالة السائق المرتبط عند مغادرة دور السائق
    if (slug !== 'driver' && form.driver_id !== '' && form.driver_id != null) {
        form.driver_id = '';
    }
});

const translateLabel = (field) => {
    if (field.label) return field.label;
    const tableKey = `tables.${field.key}`;
    const formKey = `forms.${field.key}`;
    if (te(tableKey)) return t(tableKey);
    if (te(formKey)) return t(formKey);
    return field.key;
};

const imagePreviewUrl = (key) => {
    const urlKey = previewUrlMap[key];
    return urlKey ? props.item?.[urlKey] : null;
};

const onFileChange = (key, event) => {
    const file = event.target.files?.[0];
    form[key] = file ?? null;
};

// تحديث السجل (PUT أو PATCH مع ملفات)
const submit = () => {
    const url = route(`${props.resource}.update`, props.item.id);
    if (hasFileFields.value) {
        form.patch(url, { forceFormData: true });
    } else {
        form.put(url);
    }
};
</script>

<template>
    <Head :title="`${$t('buttons.edit')} ${title}`" />
    <AppLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ $t('buttons.edit') }} {{ title }}</h2>
        </template>
        <div class="py-8">
            <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">
                <!-- فورم تعديل ديناميكي -->
                <form class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8" @submit.prevent="submit">
                    <div
                        v-if="assignmentSummary"
                        class="rounded-xl border border-blue-100 bg-blue-50/80 px-4 py-3 text-sm text-blue-900"
                        role="status"
                    >
                        {{ assignmentSummary }}
                    </div>
                    <div v-for="field in fields" v-show="fieldVisible(field)" :key="field.key">
                        <div v-if="field.type === 'file'" class="space-y-3 rounded-xl border border-slate-200/90 bg-slate-50/40 p-4 transition-colors hover:border-slate-300">
                            <label class="block text-sm font-medium text-slate-700">{{ translateLabel(field) }}</label>
                            <img
                                v-if="imagePreviewUrl(field.key)"
                                :src="imagePreviewUrl(field.key)"
                                alt=""
                                class="max-h-32 max-w-xs rounded-lg border border-slate-200 object-contain shadow-sm"
                            />
                            <input
                                type="file"
                                accept="image/*"
                                class="block w-full text-sm text-slate-600 file:me-4 file:rounded-2xl file:border-0 file:bg-blue-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-blue-600 file:shadow-sm hover:file:bg-blue-100"
                                @change="onFileChange(field.key, $event)"
                            />
                            <p v-if="resource === 'users' || resource === 'drivers'" class="text-xs text-slate-500">{{ $t('messages.upload_replace_hint') }}</p>
                            <p v-if="form.errors[field.key]" class="text-end text-xs font-medium text-red-600">{{ form.errors[field.key] }}</p>
                        </div>
                        <FloatingField
                            v-else
                            v-model="form[field.key]"
                            :label="translateLabel(field)"
                            :field-key="field.key"
                            :type="field.type === 'textarea' ? 'textarea' : field.type === 'select' ? 'select' : (field.type || 'text')"
                            :options="options?.[field.key] || []"
                            :error="form.errors[field.key]"
                            :readonly="field.readonly === true"
                        />
                    </div>
                    <div class="flex flex-wrap gap-3 pt-2">
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center rounded-2xl border border-blue-100 bg-blue-50 px-5 py-2.5 text-sm font-semibold text-blue-600 shadow-sm transition hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-blue-500/25"
                        >
                            {{ $t('buttons.update') }}
                        </button>
                        <Link
                            :href="route(`${resource}.index`)"
                            class="inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 px-5 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-100"
                        >
                            {{ $t('buttons.cancel') }}
                        </Link>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
