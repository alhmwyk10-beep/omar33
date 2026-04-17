<script setup>
// =======================================
// اسم الملف: Create.vue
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
    options: Object,
    assignmentSummary: {
        type: String,
        default: '',
    },
});
const { t, te } = useI18n();

// بناء الحالة الابتدائية للفورم حسب نوع المورد والحقل
const initial = {};
props.fields.forEach((f) => {
    if (f.type === 'select' && f.key === 'status' && props.options?.status?.[0]?.value !== undefined) {
        initial[f.key] = props.options.status[0].value;
    } else if (
        props.resource === 'expenses'
        && f.type === 'select'
        && f.key === 'type'
        && props.options?.type?.[0]?.value !== undefined
    ) {
        initial[f.key] = props.options.type[0].value;
    } else if (
        props.resource === 'expenses'
        && f.type === 'select'
        && f.key === 'driver_id'
        && props.options?.driver_id?.[0]?.value !== undefined
    ) {
        initial[f.key] = String(props.options.driver_id[0].value);
    } else if (props.resource === 'users' && f.key === 'role_id' && props.options?.role_id?.[0]?.value !== undefined) {
        initial[f.key] = String(props.options.role_id[0].value);
    } else if (props.resource === 'users' && (f.key === 'driver_id' || f.key === 'vehicle_id')) {
        initial[f.key] = '';
    } else if (props.resource === 'trips' && f.key === 'vehicle_id') {
        initial[f.key] = '';
    } else if (props.resource === 'expenses' && f.key === 'amount') {
        initial[f.key] = '0';
    } else if (f.type === 'file') {
        initial[f.key] = null;
    } else if (props.resource === 'users' && (f.key === 'password' || f.key === 'password_confirmation')) {
        initial[f.key] = '';
    } else {
        initial[f.key] = '';
    }
});
const form = useForm(initial);

// هل يوجد حقل ملفات لاستخدام forceFormData عند الإرسال
const hasFileFields = computed(() => props.fields.some((field) => field.type === 'file'));

// للمستخدمين: معرفة slug الدور المختار لإظهار الحقول المشروطة
const roleSlugForUsers = computed(() => {
    if (props.resource !== 'users') {
        return null;
    }
    const id = form.role_id;
    const opt = props.options?.role_id?.find((r) => String(r.value) === String(id));

    return opt?.name ?? null;
});

// إظهار الحقل أو إخفاؤه حسب شرط الدور (مستخدمون فقط)
const fieldVisible = (field) => {
    if (props.resource !== 'users') {
        return true;
    }
    const roleName = field.showWhen?.roleName;
    if (!roleName) {
        return true;
    }

    return roleSlugForUsers.value === roleName;
};

// عند تغيير دور المستخدم: إفراغ السائق المرتبط إن لم يعد الدور «سائق»
watch(roleSlugForUsers, (slug) => {
    if (props.resource !== 'users') {
        return;
    }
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

const onFileChange = (key, event) => {
    const file = event.target.files?.[0];
    form[key] = file ?? null;
};

// إرسال الإنشاء إلى Laravel (نموذج عادي أو multipart للصور)
const submit = () => {
    const url = route(`${props.resource}.store`);
    if (hasFileFields.value) {
        form.post(url, { forceFormData: true });
    } else {
        form.post(url);
    }
};
</script>

<template>
    <Head :title="`${$t('buttons.create')} ${title}`" />
    <AppLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-slate-800">{{ $t('buttons.create') }} {{ title }}</h2>
        </template>
        <div class="py-8">
            <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">
                <!-- فورم إنشاء ديناميكي: الحقول تأتي من الخادم -->
                <form class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8" @submit.prevent="submit">
                    <div
                        v-if="assignmentSummary"
                        class="rounded-xl border border-blue-100 bg-blue-50/80 px-4 py-3 text-sm text-blue-900"
                        role="status"
                    >
                        {{ assignmentSummary }}
                    </div>
                    <div v-for="field in fields" v-show="fieldVisible(field)" :key="field.key">
                        <div v-if="field.type === 'file'" class="rounded-xl border border-slate-200/90 bg-slate-50/40 p-4 transition-colors hover:border-slate-300">
                            <label class="mb-3 block text-sm font-medium text-slate-700">{{ translateLabel(field) }}</label>
                            <input
                                type="file"
                                accept="image/*"
                                class="block w-full text-sm text-slate-600 file:me-4 file:rounded-2xl file:border-0 file:bg-blue-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-blue-600 file:shadow-sm hover:file:bg-blue-100"
                                @change="onFileChange(field.key, $event)"
                            />
                        </div>
                        <FloatingField
                            v-else
                            v-model="form[field.key]"
                            :label="translateLabel(field)"
                            :field-key="field.key"
                            :type="field.type === 'textarea' ? 'textarea' : field.type === 'select' ? 'select' : (field.type || 'text')"
                            :options="options?.[field.key] || []"
                            :error="form.errors[field.key]"
                        />
                    </div>
                    <div class="flex flex-wrap gap-3 pt-2">
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center rounded-2xl border border-blue-100 bg-blue-50 px-5 py-2.5 text-sm font-semibold text-blue-600 shadow-sm transition hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-blue-500/25"
                        >
                            {{ $t('buttons.save') }}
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
