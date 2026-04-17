<script setup>
import ActionIconButton from '@/Components/ActionIconButton.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import TableSortGlyph from '@/Components/TableSortGlyph.vue';
import { usePermissions } from '@/composables/usePermissions';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps({
    title: String,
    items: Object,
    filters: Object,
    filterOptions: Object,
});

const { t } = useI18n();
const { canResource } = usePermissions();
const page = usePage();

const search = ref(props.filters?.search ?? '');
const vehicleId = ref(props.filters?.vehicle_id ?? '');
const driverId = ref(props.filters?.driver_id ?? '');
const dateFrom = ref(props.filters?.date_from ?? '');
const dateTo = ref(props.filters?.date_to ?? '');

watch(
    () => props.filters,
    (f) => {
        search.value = f?.search ?? '';
        vehicleId.value = f?.vehicle_id ?? '';
        driverId.value = f?.driver_id ?? '';
        dateFrom.value = f?.date_from ?? '';
        dateTo.value = f?.date_to ?? '';
    },
    { deep: true },
);

const flashSuccess = computed(() => page.props.flash?.success);

const cleanQuery = (obj) =>
    Object.fromEntries(Object.entries(obj).filter(([, v]) => v !== null && v !== undefined && v !== ''));

const applyFilters = (overrides = {}) => {
    router.get(
        route('maintenances.index'),
        cleanQuery({
            search: search.value || undefined,
            vehicle_id: vehicleId.value || undefined,
            driver_id: driverId.value || undefined,
            date_from: dateFrom.value || undefined,
            date_to: dateTo.value || undefined,
            sort: overrides.sort ?? props.filters?.sort ?? 'date',
            direction: overrides.direction ?? props.filters?.direction ?? 'desc',
        }),
        { preserveState: true, replace: true },
    );
};

let searchTimer;
const onSearchInput = () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => applyFilters(), 350);
};

const clearFilters = () => {
    search.value = '';
    vehicleId.value = '';
    driverId.value = '';
    dateFrom.value = '';
    dateTo.value = '';
    applyFilters({ sort: 'date', direction: 'desc' });
};

const toggleSort = (col) => {
    const current = props.filters?.sort ?? 'date';
    const dir = props.filters?.direction ?? 'desc';
    let nextDir = 'asc';
    if (current === col) {
        nextDir = dir === 'asc' ? 'desc' : 'asc';
    }
    applyFilters({ sort: col, direction: nextDir });
};

const paginationLinks = computed(() => props.items?.links ?? []);

const deleteRow = (id) => {
    if (confirm(t('maintenance.confirm_delete'))) {
        router.delete(route('maintenances.destroy', id));
    }
};
</script>

<template>
    <Head :title="title" />
    <AppLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold text-slate-800">{{ title }}</h2>
                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        v-if="canResource('maintenances', 'delete')"
                        :href="route('maintenances.trash')"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50"
                    >
                        {{ t('buttons.trash') }}
                    </Link>
                    <Link
                        v-if="canResource('maintenances', 'create')"
                        :href="route('maintenances.create')"
                        class="inline-flex items-center justify-center rounded-xl border border-blue-200 bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700"
                    >
                        {{ t('buttons.create') }}
                    </Link>
                </div>
            </div>
        </template>

        <div class="mx-auto max-w-7xl space-y-5">
            <div
                v-if="flashSuccess"
                class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800"
            >
                {{ flashSuccess }}
            </div>

            <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-sm sm:p-6">
                <div class="mb-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                    <div class="relative xl:col-span-2">
                        <input
                            v-model="search"
                            type="search"
                            class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pe-3 ps-9 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                            :placeholder="t('maintenance.search_placeholder')"
                            @input="onSearchInput"
                        >
                        <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3 text-slate-400">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        </span>
                    </div>
                    <div>
                        <select
                            v-model="vehicleId"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                            @change="applyFilters()"
                        >
                            <option value="">{{ t('maintenance.filter_vehicle') }}</option>
                            <option v-for="v in filterOptions.vehicles" :key="v.value" :value="String(v.value)">{{ v.label }}</option>
                        </select>
                    </div>
                    <div>
                        <select
                            v-model="driverId"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                            @change="applyFilters()"
                        >
                            <option value="">{{ t('maintenance.filter_driver') }}</option>
                            <option v-for="d in filterOptions.drivers" :key="d.value" :value="String(d.value)">{{ d.label }}</option>
                        </select>
                    </div>
                    <div>
                        <input
                            v-model="dateFrom"
                            type="date"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                            @change="applyFilters()"
                        >
                        <span class="mt-1 block text-xs text-slate-500">{{ t('maintenance.filter_date_from') }}</span>
                    </div>
                    <div>
                        <input
                            v-model="dateTo"
                            type="date"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                            @change="applyFilters()"
                        >
                        <span class="mt-1 block text-xs text-slate-500">{{ t('maintenance.filter_date_to') }}</span>
                    </div>
                    <div class="flex items-end">
                        <button
                            type="button"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100"
                            @click="clearFilters"
                        >
                            {{ t('maintenance.clear_filters') }}
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-100">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50/80">
                            <tr>
                                <th class="whitespace-nowrap p-4 text-start text-sm font-semibold text-slate-600">
                                    <button type="button" class="inline-flex items-center gap-1 text-slate-600 hover:text-blue-600" @click="toggleSort('id')">
                                        {{ t('tables.id') }}
                                        <TableSortGlyph column="id" :active-sort="filters?.sort ?? 'date'" :direction="filters?.direction ?? 'desc'" />
                                    </button>
                                </th>
                                <th class="whitespace-nowrap p-4 text-start text-sm font-semibold text-slate-600">{{ t('maintenance.column_driver') }}</th>
                                <th class="whitespace-nowrap p-4 text-start text-sm font-semibold text-slate-600">{{ t('maintenance.column_vehicle') }}</th>
                                <th class="whitespace-nowrap p-4 text-start text-sm font-semibold text-slate-600">
                                    <button type="button" class="inline-flex items-center gap-1 text-slate-600 hover:text-blue-600" @click="toggleSort('total_cost')">
                                        {{ t('maintenance.column_total') }}
                                        <TableSortGlyph column="total_cost" :active-sort="filters?.sort ?? 'date'" :direction="filters?.direction ?? 'desc'" />
                                    </button>
                                </th>
                                <th class="whitespace-nowrap p-4 text-start text-sm font-semibold text-slate-600">
                                    <button type="button" class="inline-flex items-center gap-1 text-slate-600 hover:text-blue-600" @click="toggleSort('date')">
                                        {{ t('maintenance.column_date') }}
                                        <TableSortGlyph column="date" :active-sort="filters?.sort ?? 'date'" :direction="filters?.direction ?? 'desc'" />
                                    </button>
                                </th>
                                <th class="whitespace-nowrap p-4 text-start text-sm font-semibold text-slate-600">{{ t('tables.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr
                                v-for="row in items.data"
                                :key="row.id"
                                class="transition-colors even:bg-slate-50/50 hover:bg-blue-50/40"
                            >
                                <td class="whitespace-nowrap p-4 text-sm font-medium text-slate-800">{{ row.id }}</td>
                                <td class="p-4 text-sm text-slate-800">{{ row.driver?.full_name ?? '—' }}</td>
                                <td class="p-4 text-sm text-slate-800">{{ row.vehicle?.plate_number ?? '—' }}</td>
                                <td class="whitespace-nowrap p-4 text-sm font-semibold text-slate-800">{{ row.total_cost }}</td>
                                <td class="whitespace-nowrap p-4 text-sm text-slate-800">
                                    {{ typeof row.date === 'string' ? row.date.slice(0, 10) : row.date }}
                                </td>
                                <td class="whitespace-nowrap p-4">
                                    <div class="inline-flex items-center gap-2">
                                        <ActionIconButton
                                            v-if="canResource('maintenances', 'update')"
                                            action="edit"
                                            :href="route('maintenances.edit', row.id)"
                                        />
                                        <ActionIconButton
                                            v-if="canResource('maintenances', 'delete')"
                                            action="delete"
                                            @click="deleteRow(row.id)"
                                        />
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!items?.data?.length">
                                <td colspan="6" class="p-12 text-center text-sm font-medium text-slate-500">
                                    {{ t('messages.no_data') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <nav
                    v-if="paginationLinks.length > 0"
                    class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4"
                    aria-label="Pagination"
                >
                    <p v-if="items.total" class="text-sm font-medium text-slate-600">
                        {{ items.from }}–{{ items.to }} / {{ items.total }}
                    </p>
                    <div class="flex flex-wrap gap-1">
                        <template v-for="(link, i) in paginationLinks" :key="i">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="inline-flex min-w-[2.25rem] items-center justify-center rounded-xl border px-2.5 py-1.5 text-sm font-medium"
                                :class="link.active ? 'border-blue-200 bg-blue-50 text-blue-600' : 'border-slate-200 bg-white text-slate-600 hover:bg-blue-50/80'"
                                preserve-scroll
                                v-html="link.label"
                            />
                            <span
                                v-else
                                class="inline-flex min-w-[2.25rem] items-center justify-center px-2 py-1 text-sm text-slate-400"
                                v-html="link.label"
                            />
                        </template>
                    </div>
                </nav>
            </div>
        </div>
    </AppLayout>
</template>
