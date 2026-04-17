<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps({
    maintenance: {
        type: Object,
        default: null,
    },
    options: {
        type: Object,
        required: true,
    },
});

const { t } = useI18n();
const isEdit = computed(() => props.maintenance?.id != null);

const initial = {
    trip_id: props.maintenance?.trip_id ?? '',
    oil_cost: props.maintenance?.oil_cost ?? '0',
    oil_invoice: null,
    trailer_repair_type: props.maintenance?.trailer_repair_type ?? '',
    trailer_repair_cost: props.maintenance?.trailer_repair_cost ?? '0',
    trailer_invoice: null,
    general_repair_type: props.maintenance?.general_repair_type ?? '',
    general_repair_cost: props.maintenance?.general_repair_cost ?? '0',
    general_invoice: null,
    notes: props.maintenance?.notes ?? '',
    date: props.maintenance?.date ?? '',
};

const form = useForm(initial);

const computedTotal = computed(() => {
    const o = parseFloat(form.oil_cost) || 0;
    const t = parseFloat(form.trailer_repair_cost) || 0;
    const g = parseFloat(form.general_repair_cost) || 0;
    return (o + t + g).toFixed(2);
});

const submitLabel = computed(() => (isEdit.value ? t('buttons.save') : t('buttons.create')));

function submit() {
    const opts = { forceFormData: true, preserveScroll: true };
    if (isEdit.value) {
        form.transform((data) => ({
            ...data,
            _method: 'put',
        })).post(route('maintenances.update', props.maintenance.id), opts);
    } else {
        form.post(route('maintenances.store'), opts);
    }
}

function onFile(key, e) {
    const f = e.target.files?.[0];
    form[key] = f ?? null;
}
</script>

<template>
    <form class="space-y-6" @submit.prevent="submit">
        <div class="rounded-xl border border-blue-100 bg-blue-50/50 px-4 py-3 text-sm text-slate-700">
            <span class="font-semibold text-slate-800">{{ t('maintenance.column_total') }}:</span>
            {{ computedTotal }}
            <span class="ms-2 text-xs text-slate-500">({{ t('maintenance.fields.trip') }} → {{ t('expenses.types.maintenance') }})</span>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-sm font-semibold text-slate-700">{{ t('maintenance.fields.trip') }}</label>
                <select
                    v-model="form.trip_id"
                    required
                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                >
                    <option value="" disabled>{{ t('expenses.fields.trip_id') }}</option>
                    <option v-for="x in options.trips" :key="x.value" :value="x.value">{{ x.label }}</option>
                </select>
                <p v-if="form.errors.trip_id" class="mt-1 text-sm text-red-600">{{ form.errors.trip_id }}</p>
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-semibold text-slate-700">{{ t('maintenance.fields.date') }}</label>
                <input
                    v-model="form.date"
                    type="date"
                    required
                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                >
                <p v-if="form.errors.date" class="mt-1 text-sm text-red-600">{{ form.errors.date }}</p>
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-semibold text-slate-700">{{ t('maintenance.fields.oil_cost') }}</label>
                <input
                    v-model="form.oil_cost"
                    type="number"
                    step="0.01"
                    min="0"
                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                >
                <p v-if="form.errors.oil_cost" class="mt-1 text-sm text-red-600">{{ form.errors.oil_cost }}</p>
            </div>

            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-sm font-semibold text-slate-700">{{ t('maintenance.fields.oil_invoice') }}</label>
                <input
                    type="file"
                    accept="image/*"
                    class="w-full text-sm text-slate-600 file:me-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:font-semibold file:text-blue-700 hover:file:bg-blue-100"
                    @change="onFile('oil_invoice', $event)"
                >
                <p v-if="isEdit && maintenance?.oil_invoice_url" class="mt-2">
                    <a :href="maintenance.oil_invoice_url" target="_blank" rel="noopener" class="text-sm font-medium text-blue-600 hover:underline">{{ t('buttons.view') }}</a>
                </p>
                <p v-if="form.errors.oil_invoice" class="mt-1 text-sm text-red-600">{{ form.errors.oil_invoice }}</p>
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-semibold text-slate-700">{{ t('maintenance.fields.trailer_repair_type') }}</label>
                <input
                    v-model="form.trailer_repair_type"
                    type="text"
                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                >
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-semibold text-slate-700">{{ t('maintenance.fields.trailer_repair_cost') }}</label>
                <input
                    v-model="form.trailer_repair_cost"
                    type="number"
                    step="0.01"
                    min="0"
                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                >
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-sm font-semibold text-slate-700">{{ t('maintenance.fields.trailer_invoice') }}</label>
                <input
                    type="file"
                    accept="image/*"
                    class="w-full text-sm text-slate-600 file:me-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:font-semibold file:text-blue-700 hover:file:bg-blue-100"
                    @change="onFile('trailer_invoice', $event)"
                >
                <p v-if="isEdit && maintenance?.trailer_invoice_url" class="mt-2">
                    <a :href="maintenance.trailer_invoice_url" target="_blank" rel="noopener" class="text-sm font-medium text-blue-600 hover:underline">{{ t('buttons.view') }}</a>
                </p>
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-semibold text-slate-700">{{ t('maintenance.fields.general_repair_type') }}</label>
                <input
                    v-model="form.general_repair_type"
                    type="text"
                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                >
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-semibold text-slate-700">{{ t('maintenance.fields.general_repair_cost') }}</label>
                <input
                    v-model="form.general_repair_cost"
                    type="number"
                    step="0.01"
                    min="0"
                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                >
            </div>
            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-sm font-semibold text-slate-700">{{ t('maintenance.fields.general_invoice') }}</label>
                <input
                    type="file"
                    accept="image/*"
                    class="w-full text-sm text-slate-600 file:me-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:font-semibold file:text-blue-700 hover:file:bg-blue-100"
                    @change="onFile('general_invoice', $event)"
                >
                <p v-if="isEdit && maintenance?.general_invoice_url" class="mt-2">
                    <a :href="maintenance.general_invoice_url" target="_blank" rel="noopener" class="text-sm font-medium text-blue-600 hover:underline">{{ t('buttons.view') }}</a>
                </p>
            </div>

            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-sm font-semibold text-slate-700">{{ t('maintenance.fields.notes') }}</label>
                <textarea
                    v-model="form.notes"
                    rows="3"
                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                />
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 pt-6">
            <Link
                :href="route('maintenances.index')"
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50"
            >
                {{ t('buttons.cancel') }}
            </Link>
            <button
                type="submit"
                class="inline-flex items-center justify-center rounded-xl border border-blue-200 bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:opacity-50"
                :disabled="form.processing"
            >
                {{ submitLabel }}
            </button>
        </div>
    </form>
</template>
