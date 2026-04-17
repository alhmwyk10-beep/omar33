<script setup>
// =======================================
// اسم الملف: Report.vue
// الوصف: صفحة Inertia
// =======================================

import ActionIconButton from '@/Components/ActionIconButton.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { usePermissions } from '@/composables/usePermissions';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps({
    filters: {
        type: Object,
        default: () => ({}),
    },
    rows: {
        type: Array,
        default: () => [],
    },
    totals: {
        type: Object,
        default: () => ({
            total_transport: 0,
            total_expenses: 0,
            net_total: 0,
        }),
    },
    drivers: {
        type: Array,
        default: () => [],
    },
    companyName: String,
    hasReport: {
        type: Boolean,
        default: false,
    },
});

const { t } = useI18n();
const page = usePage();
const { can } = usePermissions();

const form = reactive({
    plate_number: props.filters.plate_number ?? '',
    driver_id: props.filters.driver_id != null && props.filters.driver_id !== '' ? String(props.filters.driver_id) : '',
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
});

watch(
    () => props.filters,
    (f) => {
        form.plate_number = f.plate_number ?? '';
        form.driver_id = f.driver_id != null && f.driver_id !== '' ? String(f.driver_id) : '';
        form.date_from = f.date_from ?? '';
        form.date_to = f.date_to ?? '';
    },
    { deep: true },
);

const hasResults = computed(() => props.rows && props.rows.length > 0);

const copiedTripId = ref(null);
const reportLinkCopied = ref(false);
let copyTripTimer;
let copyReportTimer;

const queryPayload = () => {
    const q = {};
    if (form.plate_number) q.plate_number = form.plate_number;
    if (form.driver_id) q.driver_id = form.driver_id;
    if (form.date_from) q.date_from = form.date_from;
    if (form.date_to) q.date_to = form.date_to;
    return q;
};

const applyFilters = () => {
    router.get(route('accounting.index'), queryPayload(), {
        preserveState: true,
        replace: true,
        preserveScroll: true,
    });
};

const onSubmit = (e) => {
    e.preventDefault();
    applyFilters();
};

const printUrl = computed(() => {
    const params = new URLSearchParams();
    if (form.plate_number) params.set('plate_number', form.plate_number);
    if (form.driver_id) params.set('driver_id', form.driver_id);
    if (form.date_from) params.set('date_from', form.date_from);
    if (form.date_to) params.set('date_to', form.date_to);
    const qs = params.toString();

    return qs ? `${route('accounting.print')}?${qs}` : route('accounting.print');
});

const openReportPrint = () => {
    const u = printUrl.value;
    const sep = u.includes('?') ? '&' : '?';
    window.open(`${u}${sep}_=${Date.now()}`, '_blank', 'noopener,noreferrer');
};

const absoluteUrl = (pathOrUrl) => {
    try {
        return new URL(pathOrUrl, window.location.origin).href;
    } catch {
        return pathOrUrl;
    }
};

const shareReportLink = async () => {
    const url = absoluteUrl(printUrl.value);
    if (navigator.share) {
        try {
            await navigator.share({
                title: t('accounting.report_title'),
                url,
            });
            return;
        } catch {
            /* user cancelled or share failed */
        }
    }
    try {
        await navigator.clipboard.writeText(url);
        reportLinkCopied.value = true;
        clearTimeout(copyReportTimer);
        copyReportTimer = setTimeout(() => {
            reportLinkCopied.value = false;
        }, 2500);
    } catch {
        window.prompt(`${t('accounting.share_btn')} — URL`, url);
    }
};

const tripInvoicePath = (tripId) => route('accounting.trip.invoice', tripId);

const openTripInvoicePage = (tripId) => {
    window.open(tripInvoicePath(tripId), '_blank', 'noopener,noreferrer');
};

const shareTripInvoiceLink = async (tripId) => {
    const url = absoluteUrl(tripInvoicePath(tripId));
    if (navigator.share) {
        try {
            await navigator.share({
                title: t('accounting.trip_invoice_title'),
                url,
            });
            return;
        } catch {
            /* user cancelled or share failed */
        }
    }
    try {
        await navigator.clipboard.writeText(url);
        copiedTripId.value = tripId;
        clearTimeout(copyTripTimer);
        copyTripTimer = setTimeout(() => {
            copiedTripId.value = null;
        }, 2500);
    } catch {
        window.prompt(`${t('accounting.share_btn')} — URL`, url);
    }
};

const formatNum = (v) => {
    const n = Number(v);
    return Number.isFinite(n) ? n.toFixed(2) : '—';
};
</script>

<template>
    <Head :title="$t('menu.accounting')" />

    <AppLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-slate-800">{{ $t('menu.accounting') }}</h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <p class="mb-4 text-sm text-slate-600">{{ companyName }}</p>

                    <form class="space-y-4" role="search" @submit="onSubmit">
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-slate-700">{{ $t('accounting.plate_number') }}</label>
                                <input
                                    v-model="form.plate_number"
                                    type="text"
                                    name="plate_number"
                                    autocomplete="off"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                                    @keydown.enter.prevent="applyFilters"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-slate-700">{{ $t('accounting.driver') }}</label>
                                <select
                                    v-model="form.driver_id"
                                    name="driver_id"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                                    @keydown.enter.prevent="applyFilters"
                                >
                                    <option value="">{{ $t('forms.select') }}</option>
                                    <option v-for="d in drivers" :key="d.id" :value="String(d.id)">{{ d.full_name }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-slate-700">{{ $t('tables.date_from') }}</label>
                                <input
                                    v-model="form.date_from"
                                    type="date"
                                    name="date_from"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                                    @keydown.enter.prevent="applyFilters"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium text-slate-700">{{ $t('tables.date_to') }}</label>
                                <input
                                    v-model="form.date_to"
                                    type="date"
                                    name="date_to"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                                    @keydown.enter.prevent="applyFilters"
                                />
                            </div>
                        </div>

                        <div v-if="page.props.errors && Object.keys(page.props.errors).length" class="rounded-xl border border-red-100 bg-red-50 p-4 text-sm text-red-800">
                            <ul class="list-inside list-disc space-y-1">
                                <li v-for="(err, key) in page.props.errors" :key="key">{{ Array.isArray(err) ? err[0] : err }}</li>
                            </ul>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <button
                                type="submit"
                                class="inline-flex items-center justify-center rounded-2xl border border-blue-100 bg-blue-50 px-4 py-2.5 text-sm font-semibold text-blue-600 shadow-sm transition hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-blue-500/25"
                            >
                                {{ $t('accounting.calculate_totals') }}
                            </button>
                            <div class="inline-flex flex-row flex-nowrap items-center gap-2">
                                <ActionIconButton
                                    v-if="can('accounting.print')"
                                    action="print"
                                    :aria-label="$t('accounting.print_btn')"
                                    @click="openReportPrint"
                                />
                                <ActionIconButton
                                    v-if="can('accounting.print')"
                                    action="share"
                                    @click="shareReportLink"
                                />
                                <span v-if="reportLinkCopied" class="text-xs font-medium text-green-600">{{ $t('accounting.link_copied') }}</span>
                            </div>
                        </div>
                    </form>

                    <div v-if="hasResults" class="mt-8 overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 rtl:text-right">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="whitespace-nowrap p-4 text-sm font-semibold text-slate-600">{{ $t('tables.start_date') }}</th>
                                    <th class="whitespace-nowrap p-4 text-sm font-semibold text-slate-600">{{ $t('tables.cargo_type') }}</th>
                                    <th class="whitespace-nowrap p-4 text-sm font-semibold text-slate-600">{{ $t('tables.loading_location') }}</th>
                                    <th class="whitespace-nowrap p-4 text-sm font-semibold text-slate-600">{{ $t('tables.unloading_location') }}</th>
                                    <th class="whitespace-nowrap p-4 text-sm font-semibold text-slate-600">{{ $t('tables.trip_price') }}</th>
                                    <th class="whitespace-nowrap p-4 text-sm font-semibold text-slate-600">{{ $t('accounting.expense_maintenance') }}</th>
                                    <th class="whitespace-nowrap p-4 text-sm font-semibold text-slate-600">{{ $t('accounting.expense_fuel') }}</th>
                                    <th class="whitespace-nowrap p-4 text-sm font-semibold text-slate-600">{{ $t('accounting.expense_other') }}</th>
                                    <th class="whitespace-nowrap p-4 text-sm font-semibold text-slate-600">{{ $t('accounting.total_expenses_row') }}</th>
                                    <th class="whitespace-nowrap p-4 text-sm font-semibold text-slate-600">{{ $t('tables.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <tr
                                    v-for="row in rows"
                                    :key="row.id"
                                    class="transition-colors duration-150 even:bg-gray-50 hover:bg-blue-50"
                                >
                                    <td class="whitespace-nowrap p-4 text-base font-medium text-slate-800">{{ row.start_date }}</td>
                                    <td class="p-4 text-base font-medium text-slate-800">{{ row.cargo_type }}</td>
                                    <td class="p-4 text-base font-medium text-slate-800">{{ row.loading_location }}</td>
                                    <td class="p-4 text-base font-medium text-slate-800">{{ row.unloading_location }}</td>
                                    <td class="whitespace-nowrap p-4 text-base font-medium tabular-nums text-slate-800">{{ formatNum(row.trip_price) }}</td>
                                    <td class="whitespace-nowrap p-4 text-base font-medium tabular-nums text-slate-800">{{ formatNum(row.expense_maintenance) }}</td>
                                    <td class="whitespace-nowrap p-4 text-base font-medium tabular-nums text-slate-800">{{ formatNum(row.expense_fuel) }}</td>
                                    <td class="whitespace-nowrap p-4 text-base font-medium tabular-nums text-slate-800">{{ formatNum(row.expense_other) }}</td>
                                    <td class="whitespace-nowrap p-4 text-base font-medium tabular-nums text-slate-800">{{ formatNum(row.row_expenses_sum) }}</td>
                                    <td class="whitespace-nowrap p-4 align-middle">
                                        <div class="inline-flex flex-row flex-nowrap items-center gap-2">
                                            <ActionIconButton
                                                v-if="can('accounting.view')"
                                                action="print"
                                                :aria-label="$t('accounting.trip_invoice_title')"
                                                @click="openTripInvoicePage(row.id)"
                                            />
                                            <ActionIconButton
                                                v-if="can('accounting.view')"
                                                action="share"
                                                :aria-label="$t('accounting.share_btn')"
                                                @click="shareTripInvoiceLink(row.id)"
                                            />
                                        </div>
                                        <p v-if="copiedTripId === row.id" class="mt-1 text-xs font-medium text-green-600">
                                            {{ $t('accounting.link_copied') }}
                                        </p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-else-if="filters.plate_number && filters.driver_id && filters.date_from && filters.date_to" class="mt-6 text-center text-sm text-slate-500">
                        {{ $t('messages.no_data') }}
                    </div>

                    <div v-if="hasReport" class="mt-6 grid gap-3 rounded-xl border border-slate-200 bg-slate-50/80 p-4 sm:grid-cols-3 sm:p-6">
                        <div>
                            <p class="text-xs text-slate-500">{{ $t('accounting.total_transport') }}</p>
                            <p class="text-lg font-semibold text-slate-800">{{ formatNum(totals.total_transport) }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">{{ $t('accounting.total_expenses') }}</p>
                            <p class="text-lg font-semibold text-slate-800">{{ formatNum(totals.total_expenses) }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">{{ $t('accounting.net_total') }}</p>
                            <p class="text-lg font-semibold text-blue-600">{{ formatNum(totals.net_total) }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
