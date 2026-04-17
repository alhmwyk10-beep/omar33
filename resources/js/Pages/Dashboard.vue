<script setup>
// =======================================
// اسم الملف: Dashboard.vue
// الوصف: صفحة Inertia
// =======================================

import ActionIconButton from '@/Components/ActionIconButton.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { computed } from 'vue';

const { t, te } = useI18n();

function vehicleStatusLabel(status) {
    return status && te(`vehicles.status.${status}`) ? t(`vehicles.status.${status}`) : status;
}

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            trips: 0,
            revenue: 0,
            expenses: 0,
            vehicles: 0,
            tracking_total: 0,
            tracking_rows: [],
        }),
    },
    latest: {
        type: Object,
        default: () => ({
            vehicles: [],
            drivers: [],
            customers: [],
            trips: [],
        }),
    },
    tracking_table_rows: {
        type: Array,
        default: () => [],
    },
});

/** صفوف التتبع — أولوية للخاصية الجذرية ثم stats.tracking_rows */
const trackingRows = computed(() => {
    const root = props.tracking_table_rows;
    const nested = props.stats?.tracking_rows;
    if (Array.isArray(root) && root.length > 0) {
        return root;
    }
    if (Array.isArray(nested) && nested.length > 0) {
        return nested;
    }
    return Array.isArray(root) ? root : Array.isArray(nested) ? nested : [];
});

function formatStat(n) {
    const v = Number(n);
    if (Number.isNaN(v)) return '0';
    return new Intl.NumberFormat(undefined, {
        maximumFractionDigits: 2,
        minimumFractionDigits: Number.isInteger(v) ? 0 : 2,
    }).format(v);
}

function formatCoord(n) {
    if (n == null || n === '') {
        return '—';
    }
    const v = Number(n);
    if (Number.isNaN(v)) {
        return '—';
    }
    return v.toFixed(6);
}
</script>

<template>
    <Head :title="$t('menu.dashboard')" />

    <AppLayout>
        <template #header>
            <div class="w-full space-y-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                        {{ $t('menu.dashboard') }}
                    </h1>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ $t('menu.dashboard_subtitle') }}
                    </p>
                </div>

                <!-- جدول التتبع داخل شريط عنوان الصفحة ليظهر فوراً فوق الإحصائيات -->
                <section
                    id="dashboard-tracking-table"
                    class="w-full rounded-xl bg-white shadow-lg"
                    style="box-sizing: border-box; min-height: 8rem; border: 4px solid #0284c7"
                >
                    <div class="border-b border-sky-100 bg-sky-50 px-4 py-3 sm:px-5">
                        <h2 class="text-lg font-bold text-slate-900">
                            {{ $t('menu.latest_vehicle_tracking') }}
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-600">
                            {{ $t('menu.stats_tracking_total') }}: {{ formatStat(stats.tracking_total ?? 0) }}
                        </p>
                    </div>
                    <div class="max-w-full overflow-x-auto">
                        <table class="w-full min-w-[640px] text-end">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50 text-sm font-semibold text-slate-600">
                                    <th class="p-3 sm:p-4">{{ $t('tables.plate_number') }}</th>
                                    <th class="p-3 sm:p-4">{{ $t('tables.driver_id') }}</th>
                                    <th class="p-3 sm:p-4">{{ $t('tables.latitude') }}</th>
                                    <th class="p-3 sm:p-4">{{ $t('tables.longitude') }}</th>
                                    <th class="p-3 sm:p-4">{{ $t('tables.recorded_at') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr
                                    v-for="(row, idx) in trackingRows"
                                    :key="row.id != null ? `vt-${row.id}` : `vt-i-${idx}`"
                                    class="transition-colors duration-150 even:bg-gray-50 hover:bg-blue-50"
                                >
                                    <td class="p-3 text-sm font-semibold text-slate-800 sm:p-4 sm:text-base">
                                        {{ row.plate_number ?? '—' }}
                                    </td>
                                    <td class="p-3 text-sm font-medium text-slate-800 sm:p-4 sm:text-base">
                                        {{ row.driver_name ?? '—' }}
                                    </td>
                                    <td class="p-3 font-mono text-xs tabular-nums text-slate-800 sm:p-4 sm:text-sm">
                                        {{ formatCoord(row.latitude) }}
                                    </td>
                                    <td class="p-3 font-mono text-xs tabular-nums text-slate-800 sm:p-4 sm:text-sm">
                                        {{ formatCoord(row.longitude) }}
                                    </td>
                                    <td class="p-3 text-sm font-medium text-slate-800 sm:p-4 sm:text-base">
                                        {{ row.recorded_at ?? '—' }}
                                    </td>
                                </tr>
                                <tr v-if="!trackingRows.length">
                                    <td colspan="5" class="p-6 text-center text-sm font-medium text-slate-600 sm:p-10 sm:text-base">
                                        {{ $t('messages.no_vehicle_tracking_yet') }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Stat cards -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-200/60">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-slate-500">
                                {{ $t('menu.stats_total_trips') }}
                            </p>
                            <p class="mt-2 text-3xl font-bold tabular-nums text-slate-900">
                                {{ formatStat(stats.trips) }}
                            </p>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#2563eb]/10 text-[#2563eb]">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-200/60">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-slate-500">
                                {{ $t('menu.stats_revenue') }}
                            </p>
                            <p class="mt-2 text-3xl font-bold tabular-nums text-slate-900">
                                {{ formatStat(stats.revenue) }}
                            </p>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-200/60">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-slate-500">
                                {{ $t('menu.stats_expenses') }}
                            </p>
                            <p class="mt-2 text-3xl font-bold tabular-nums text-slate-900">
                                {{ formatStat(stats.expenses) }}
                            </p>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-500/10 text-amber-600">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-200/60">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-slate-500">
                                {{ $t('menu.stats_vehicles') }}
                            </p>
                            <p class="mt-2 text-3xl font-bold tabular-nums text-slate-900">
                                {{ formatStat(stats.vehicles) }}
                            </p>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-slate-500/10 text-slate-600">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="rounded-xl border-2 border-sky-200 bg-white p-5 shadow-sm shadow-slate-200/60">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-slate-500">
                                {{ $t('menu.stats_tracking_total') }}
                            </p>
                            <p class="mt-2 text-3xl font-bold tabular-nums text-sky-800">
                                {{ formatStat(stats.tracking_total ?? 0) }}
                            </p>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-sky-500/15 text-sky-800">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Chart placeholders -->
            <div class="grid gap-4 lg:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-200/60">
                    <h3 class="text-base font-semibold text-slate-900">
                        {{ $t('menu.chart_revenue') }}
                    </h3>
                    <p class="mt-0.5 text-xs text-slate-400">
                        {{ $t('menu.chart_placeholder') }}
                    </p>
                    <div class="mt-4 flex h-64 items-end justify-between gap-2 rounded-lg border border-dashed border-slate-200 bg-slate-50/80 px-4 pb-4 pt-8">
                        <div
                            v-for="(h, i) in [40, 65, 45, 80, 55, 90, 70]"
                            :key="i"
                            class="w-full max-w-[2.5rem] rounded-t-md bg-[#2563eb]/80 transition-all hover:bg-[#2563eb]"
                            :style="{ height: `${h}%` }"
                        />
                    </div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm shadow-slate-200/60">
                    <h3 class="text-base font-semibold text-slate-900">
                        {{ $t('menu.chart_trips') }}
                    </h3>
                    <p class="mt-0.5 text-xs text-slate-400">
                        {{ $t('menu.chart_placeholder') }}
                    </p>
                    <div class="relative mt-4 h-64 rounded-lg border border-dashed border-slate-200 bg-slate-50/80 p-4">
                        <svg class="h-full w-full text-[#2563eb]/30" preserveAspectRatio="none" viewBox="0 0 400 120">
                            <polyline
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                points="0,100 60,70 120,85 180,40 240,55 300,25 360,45 400,30"
                            />
                            <polygon
                                fill="currentColor"
                                opacity="0.15"
                                points="0,100 60,70 120,85 180,40 240,55 300,25 360,45 400,30 400,120 0,120"
                            />
                        </svg>
                    </div>
                </div>
            </div>

            <!-- جداول أحدث السجلات -->
            <div>
                <h2 class="mb-4 text-lg font-bold text-slate-900">
                    {{ $t('menu.dashboard_tables_section') }}
                </h2>
                <div class="grid gap-4 lg:grid-cols-2">
                    <!-- المركبات -->
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm shadow-slate-200/60">
                        <div class="border-b border-slate-200 px-5 py-3">
                            <h3 class="text-base font-semibold text-slate-900">
                                {{ $t('menu.vehicles') }}
                            </h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[320px] text-end">
                                <thead>
                                    <tr class="border-b border-slate-200 bg-slate-50 text-sm font-semibold text-slate-600">
                                        <th class="p-4">{{ $t('tables.plate_number') }}</th>
                                        <th class="p-4">{{ $t('tables.vehicle_type') }}</th>
                                        <th class="p-4">{{ $t('tables.color') }}</th>
                                        <th class="p-4">{{ $t('vehicles.fields.status') }}</th>
                                        <th class="w-14 p-4">{{ $t('tables.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr
                                        v-for="v in latest.vehicles"
                                        :key="`v-${v.id}`"
                                        class="transition-colors duration-150 even:bg-gray-50 hover:bg-blue-50"
                                    >
                                        <td class="p-4 text-base font-semibold text-slate-800">
                                            {{ v.plate_number }}
                                        </td>
                                        <td class="p-4 text-base font-medium text-slate-800">{{ v.vehicle_type }}</td>
                                        <td class="p-4 text-base font-medium text-slate-800">{{ v.color }}</td>
                                        <td class="p-4 text-base font-medium text-slate-800">{{ vehicleStatusLabel(v.status) }}</td>
                                        <td class="p-4">
                                            <div class="inline-flex flex-row flex-nowrap items-center justify-end gap-2">
                                                <ActionIconButton action="view" :href="route('vehicles.show', v.id)" />
                                            </div>
                                        </td>
                                    </tr>
                                    <tr v-if="!latest.vehicles?.length">
                                        <td colspan="5" class="p-4 py-10 text-center text-base font-medium text-slate-600">
                                            {{ $t('messages.no_data') }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- السائقون -->
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm shadow-slate-200/60">
                        <div class="border-b border-slate-200 px-5 py-3">
                            <h3 class="text-base font-semibold text-slate-900">
                                {{ $t('menu.drivers') }}
                            </h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[280px] text-end">
                                <thead>
                                    <tr class="border-b border-slate-200 bg-slate-50 text-sm font-semibold text-slate-600">
                                        <th class="p-4">{{ $t('tables.full_name') }}</th>
                                        <th class="p-4">{{ $t('tables.phone') }}</th>
                                        <th class="w-14 p-4">{{ $t('tables.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr
                                        v-for="d in latest.drivers"
                                        :key="`d-${d.id}`"
                                        class="transition-colors duration-150 even:bg-gray-50 hover:bg-blue-50"
                                    >
                                        <td class="p-4 text-base font-semibold text-slate-800">
                                            {{ d.full_name }}
                                        </td>
                                        <td class="p-4 text-base font-medium text-slate-800">{{ d.phone }}</td>
                                        <td class="p-4">
                                            <div class="inline-flex flex-row flex-nowrap items-center justify-end gap-2">
                                                <ActionIconButton action="view" :href="route('drivers.show', d.id)" />
                                            </div>
                                        </td>
                                    </tr>
                                    <tr v-if="!latest.drivers?.length">
                                        <td colspan="3" class="p-4 py-10 text-center text-base font-medium text-slate-600">
                                            {{ $t('messages.no_data') }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- العملاء -->
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm shadow-slate-200/60">
                        <div class="border-b border-slate-200 px-5 py-3">
                            <h3 class="text-base font-semibold text-slate-900">
                                {{ $t('menu.customers') }}
                            </h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[320px] text-end">
                                <thead>
                                    <tr class="border-b border-slate-200 bg-slate-50 text-sm font-semibold text-slate-600">
                                        <th class="p-4">{{ $t('tables.name') }}</th>
                                        <th class="p-4">{{ $t('tables.company') }}</th>
                                        <th class="p-4">{{ $t('tables.balance') }}</th>
                                        <th class="w-14 p-4">{{ $t('tables.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr
                                        v-for="c in latest.customers"
                                        :key="`c-${c.id}`"
                                        class="transition-colors duration-150 even:bg-gray-50 hover:bg-blue-50"
                                    >
                                        <td class="p-4 text-base font-semibold text-slate-800">
                                            {{ c.name }}
                                        </td>
                                        <td class="p-4 text-base font-medium text-slate-800">{{ c.company }}</td>
                                        <td class="p-4 text-base font-medium tabular-nums text-slate-800">{{ c.balance }}</td>
                                        <td class="p-4">
                                            <div class="inline-flex flex-row flex-nowrap items-center justify-end gap-2">
                                                <ActionIconButton action="view" :href="route('customers.show', c.id)" />
                                            </div>
                                        </td>
                                    </tr>
                                    <tr v-if="!latest.customers?.length">
                                        <td colspan="4" class="p-4 py-10 text-center text-base font-medium text-slate-600">
                                            {{ $t('messages.no_data') }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- الرحلات -->
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm shadow-slate-200/60 lg:col-span-2">
                        <div class="border-b border-slate-200 px-5 py-3">
                            <h3 class="text-base font-semibold text-slate-900">
                                {{ $t('menu.latest_trips') }}
                            </h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[640px] text-end">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-sm font-semibold text-slate-600">
                                <th class="p-4">
                                    {{ $t('tables.cargo_type') }}
                                </th>
                                <th class="p-4">
                                    {{ $t('tables.start_date') }}
                                </th>
                                <th class="p-4">
                                    {{ $t('tables.trip_price') }}
                                </th>
                                <th class="p-4">
                                    {{ $t('tables.loading_location') }}
                                </th>
                                <th class="p-4">
                                    {{ $t('tables.unloading_location') }}
                                </th>
                                <th class="w-14 p-4">{{ $t('tables.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="trip in latest.trips"
                                :key="trip.id"
                                class="transition-colors duration-150 even:bg-gray-50 hover:bg-blue-50"
                            >
                                <td class="p-4 text-base font-semibold text-slate-800">
                                    {{ trip.cargo_type }}
                                </td>
                                <td class="p-4 text-base font-medium text-slate-800">
                                    {{ trip.start_date }}
                                </td>
                                <td class="p-4 text-base font-medium tabular-nums text-slate-800">
                                    {{ formatStat(trip.trip_price) }}
                                </td>
                                <td class="max-w-[10rem] truncate p-4 text-base font-medium text-slate-800">
                                    {{ trip.loading_location }}
                                </td>
                                <td class="max-w-[10rem] truncate p-4 text-base font-medium text-slate-800">
                                    {{ trip.unloading_location }}
                                </td>
                                <td class="p-4">
                                    <div class="inline-flex flex-row flex-nowrap items-center justify-end gap-2">
                                        <ActionIconButton action="view" :href="route('trips.show', trip.id)" />
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!latest.trips?.length">
                                <td colspan="6" class="p-4 py-10 text-center text-base font-medium text-slate-600">
                                    {{ $t('messages.no_data') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
