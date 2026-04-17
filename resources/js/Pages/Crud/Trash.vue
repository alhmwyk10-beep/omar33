<script setup>
// =======================================
// اسم الملف: Trash.vue
// الوصف: صفحة Inertia — CRUD عام
// =======================================

import ActionIconButton from '@/Components/ActionIconButton.vue';
import TableSortGlyph from '@/Components/TableSortGlyph.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { usePermissions } from '@/composables/usePermissions';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps({
    title: String,
    resource: String,
    columns: Array,
    items: Object,
    /** When set, search/sort match the trash route query (see DriverController::trash). */
    filters: {
        type: Object,
        default: undefined,
    },
});

const { t, te } = useI18n();
const { canResource } = usePermissions();

const hasFilters = computed(() => props.filters !== undefined);

const search = ref(props.filters?.search ?? '');

watch(
    () => props.filters?.search,
    (v) => {
        search.value = v ?? '';
    },
);

const cleanQuery = (obj) =>
    Object.fromEntries(Object.entries(obj).filter(([, v]) => v !== null && v !== undefined && v !== ''));

const trashRoute = computed(() => `${props.resource}.trash`);

const translateCol = (col) => {
    if (col === 'status') {
        if (props.resource === 'vehicles' && te('vehicles.fields.status')) {
            return t('vehicles.fields.status');
        }
        if (props.resource === 'drivers' && te('drivers.fields.status')) {
            return t('drivers.fields.status');
        }
    }
    const key = `tables.${String(col).toLowerCase()}`;
    return t(key, col);
};

const cellDisplay = (row, col) => {
    const v = row[col];
    if (col === 'driver_id' && props.resource === 'trips' && row.driver?.full_name) {
        return row.driver.full_name;
    }
    if (col === 'status' && props.resource === 'drivers' && v != null && te(`drivers.status.${v}`)) {
        return t(`drivers.status.${v}`);
    }
    if (col === 'status' && props.resource === 'vehicles' && v != null && te(`vehicles.status.${v}`)) {
        return t(`vehicles.status.${v}`);
    }
    if (
        (col === 'start_date' || col === 'license_expiry_date' || col === 'insurance_expiry_date')
        && typeof v === 'string'
        && v.length > 10
    ) {
        return v.slice(0, 10);
    }
    return v ?? '—';
};

let searchTimer;
const applyFilters = (overrides = {}) => {
    if (!hasFilters.value) return;
    const payload = cleanQuery({
        search: search.value || undefined,
        sort: overrides.sort ?? props.filters?.sort ?? 'id',
        direction: overrides.direction ?? props.filters?.direction ?? 'desc',
        ...overrides,
    });
    router.get(route(trashRoute.value), payload, {
        preserveState: true,
        replace: true,
    });
};

const onSearchInput = () => {
    if (!hasFilters.value) return;
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 350);
};

const toggleSort = (col) => {
    if (!hasFilters.value) return;
    const current = props.filters?.sort ?? 'id';
    const dir = props.filters?.direction ?? 'desc';
    let nextDir = 'asc';
    if (current === col) {
        nextDir = dir === 'asc' ? 'desc' : 'asc';
    }
    applyFilters({ sort: col, direction: nextDir });
};

const driverThumbColumns = ['id_card_image', 'license_image', 'passport_image'];

const columnSortDisabled = (col) => props.resource === 'drivers' && driverThumbColumns.includes(col);

const driverThumbUrl = (row, col) => {
    if (col === 'id_card_image') return row.id_card_image_url;
    if (col === 'license_image') return row.license_image_url;
    if (col === 'passport_image') return row.passport_image_url;
    return null;
};

const isDriverThumbColumn = (col) => props.resource === 'drivers' && driverThumbColumns.includes(col);

const paginationLinks = computed(() => props.items?.links ?? []);

const restoreItem = (id) => router.patch(route(`${props.resource}.restore`, id));
const forceDeleteItem = (id) => {
    if (confirm(t('messages.confirm_force_delete'))) {
        router.delete(route(`${props.resource}.force-delete`, id));
    }
};
</script>

<template>
    <Head :title="`${title} ${$t('buttons.trash')}`" />
    <AppLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold leading-tight text-slate-800">{{ title }} {{ $t('buttons.trash') }}</h2>
                <Link
                    class="inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50"
                    :href="route(`${resource}.index`)"
                >{{ $t('buttons.back') }}</Link>
            </div>
        </template>
        <div class="py-8">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-4">
                <div v-if="hasFilters" class="relative max-w-md">
                    <input
                        v-model="search"
                        type="search"
                        class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pe-3 ps-9 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        :placeholder="$t('buttons.search')"
                        @input="onSearchInput"
                    />
                    <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3 text-slate-400" aria-hidden="true">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    </span>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200/90 bg-white shadow-sm">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th
                                    scope="col"
                                    class="whitespace-nowrap p-4 text-start text-sm font-semibold text-slate-600"
                                >
                                    <button
                                        v-if="hasFilters"
                                        type="button"
                                        class="inline-flex items-center gap-1 text-slate-600 hover:text-blue-600"
                                        @click="toggleSort('id')"
                                    >
                                        {{ $t('tables.id') }}
                                        <TableSortGlyph
                                            column="id"
                                            :active-sort="filters?.sort ?? 'id'"
                                            :direction="filters?.direction ?? 'desc'"
                                        />
                                    </button>
                                    <span v-else>{{ $t('tables.id') }}</span>
                                </th>
                                <th
                                    v-for="col in columns"
                                    :key="col"
                                    scope="col"
                                    class="whitespace-nowrap p-4 text-start text-sm font-semibold text-slate-600"
                                >
                                    <span
                                        v-if="columnSortDisabled(col)"
                                        class="inline-flex items-center gap-1"
                                    >
                                        {{ translateCol(col) }}
                                    </span>
                                    <button
                                        v-else-if="hasFilters"
                                        type="button"
                                        class="inline-flex items-center gap-1 text-slate-600 hover:text-blue-600"
                                        @click="toggleSort(col)"
                                    >
                                        {{ translateCol(col) }}
                                        <TableSortGlyph
                                            :column="col"
                                            :active-sort="filters?.sort ?? 'id'"
                                            :direction="filters?.direction ?? 'desc'"
                                        />
                                    </button>
                                    <span v-else>{{ translateCol(col) }}</span>
                                </th>
                                <th scope="col" class="whitespace-nowrap p-4 text-start text-sm font-semibold text-slate-600">
                                    {{ $t('tables.actions') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr
                                v-for="row in items.data"
                                :key="row.id"
                                class="transition-colors duration-150 even:bg-gray-50 hover:bg-blue-50"
                            >
                                <td class="whitespace-nowrap p-4 text-start text-base font-medium text-slate-800">{{ row.id }}</td>
                                <td
                                    v-for="col in columns"
                                    :key="`${row.id}-${col}`"
                                    class="max-w-xs p-4 text-start text-base font-medium text-slate-800"
                                    :class="isDriverThumbColumn(col) ? '' : 'truncate'"
                                    :title="isDriverThumbColumn(col) ? '' : String(cellDisplay(row, col))"
                                >
                                    <template v-if="isDriverThumbColumn(col)">
                                        <img
                                            v-if="driverThumbUrl(row, col)"
                                            :src="driverThumbUrl(row, col)"
                                            alt=""
                                            class="h-10 w-10 rounded-md object-cover ring-1 ring-slate-200"
                                        />
                                        <span v-else class="text-slate-400">—</span>
                                    </template>
                                    <template v-else>
                                        {{ cellDisplay(row, col) }}
                                    </template>
                                </td>
                                <td class="whitespace-nowrap p-4">
                                    <div class="inline-flex flex-row flex-nowrap items-center gap-2">
                                        <ActionIconButton
                                            v-if="canResource(resource, 'restore')"
                                            action="restore"
                                            @click="restoreItem(row.id)"
                                        />
                                        <ActionIconButton
                                            v-if="canResource(resource, 'force_delete')"
                                            action="delete"
                                            :aria-label="$t('buttons.force_delete')"
                                            @click="forceDeleteItem(row.id)"
                                        />
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!items?.data?.length">
                                <td :colspan="columns.length + 2" class="p-4 py-12 text-center text-base font-medium text-slate-600">
                                    {{ $t('messages.no_data') }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <nav
                    v-if="paginationLinks.length > 0"
                    class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-4"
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
