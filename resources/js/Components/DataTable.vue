<script setup>
// =======================================
// اسم الملف: DataTable.vue
// الوصف: مكوّن Vue
// =======================================

import ActionIconButton from '@/Components/ActionIconButton.vue';
import TableSortGlyph from '@/Components/TableSortGlyph.vue';
import { Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { usePermissions } from '@/composables/usePermissions';

const props = defineProps({
    resource: {
        type: String,
        required: true,
    },
    columns: {
        type: Array,
        required: true,
    },
    items: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    /** Extra query params preserved on sort/search (e.g. trip filters on accounting index). */
    mergeQuery: {
        type: Object,
        default: () => ({}),
    },
    printRouteName: {
        type: String,
        default: null,
    },
    /** Minimal list layout (trips, expenses, drivers, vehicles, users index only). */
    minimalList: {
        type: Boolean,
        default: false,
    },
});

// إزالة مفاتيح فارغة من استعلام التصفية
const cleanQuery = (obj) =>
    Object.fromEntries(
        Object.entries(obj).filter(([, v]) => v !== null && v !== undefined && v !== ''),
    );

const { t, te } = useI18n();
const { canResource, canPrint } = usePermissions();

const search = ref(props.filters?.search ?? '');

watch(
    () => props.filters?.search,
    (v) => {
        search.value = v ?? '';
    },
);

let searchTimer;
// تأخير بسيط للبحث لتقليل الطلبات
const onSearchInput = () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(applyFilters, 350);
};

const indexRoute = computed(() => `${props.resource}.index`);

// عنوان عمود الجدول مع دعم حالات status الخاصة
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

// عرض قيمة الخلية مع علاقات (سائق، رحلة، حالة)
const cellDisplay = (row, col) => {
    const v = row[col];
    if (col === 'driver_id' && props.resource === 'trips' && row.driver?.full_name) {
        return row.driver.full_name;
    }
    if (col === 'trip_id' && props.resource === 'expenses' && row.trip) {
        return `#${row.trip_id} — ${row.trip.plate_number ?? ''}`;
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
    if (col === 'notes' && props.resource === 'expenses' && typeof v === 'string' && v.length > 80) {
        return `${v.slice(0, 80)}…`;
    }
    if (col === 'description' && props.resource === 'expenses' && typeof v === 'string' && v.length > 80) {
        return `${v.slice(0, 80)}…`;
    }
    if (col === 'type' && props.resource === 'expenses' && v != null && te(`expenses.types.${v}`)) {
        return t(`expenses.types.${v}`);
    }
    return v ?? '—';
};

const applyFilters = (overrides = {}) => {
    const payload = cleanQuery({
        ...props.mergeQuery,
        search: search.value || undefined,
        sort: overrides.sort ?? props.filters?.sort ?? 'id',
        direction: overrides.direction ?? props.filters?.direction ?? 'desc',
        ...overrides,
    });
    router.get(route(indexRoute.value), payload, {
        preserveState: true,
        replace: true,
    });
};

const toggleSort = (col) => {
    const current = props.filters?.sort ?? 'id';
    const dir = props.filters?.direction ?? 'desc';
    let nextDir = 'asc';
    if (current === col) {
        nextDir = dir === 'asc' ? 'desc' : 'asc';
    }
    applyFilters({ sort: col, direction: nextDir });
};

const driverThumbColumns = ['id_card_image', 'license_image', 'passport_image'];

const columnSortDisabled = (col) =>
    (props.resource === 'users' && (col === 'profile_image' || col === 'role_display'))
    || (props.resource === 'drivers' && driverThumbColumns.includes(col));

const driverThumbUrl = (row, col) => {
    if (col === 'id_card_image') return row.id_card_image_url;
    if (col === 'license_image') return row.license_image_url;
    if (col === 'passport_image') return row.passport_image_url;
    return null;
};

const isDriverThumbColumn = (col) => props.resource === 'drivers' && driverThumbColumns.includes(col);

const removeItem = (id) => {
    if (confirm(t('messages.confirm_delete'))) {
        router.delete(route(`${props.resource}.destroy`, id), {
            preserveScroll: true,
        });
    }
};

const paginationLinks = computed(() => props.items?.links ?? []);
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div :class="minimalList ? 'relative w-full' : 'relative max-w-md flex-1'">
                <input
                    v-model="search"
                    type="search"
                    :class="[
                        'w-full rounded-xl border py-2.5 text-sm shadow-sm focus:outline-none',
                        minimalList
                            ? 'border-slate-200 bg-white pe-3 ps-10 text-end text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20'
                            : 'border-slate-200 bg-white pe-3 ps-9 text-start text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20',
                    ]"
                    :placeholder="$t('buttons.search')"
                    @input="onSearchInput"
                />
                <span
                    class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3 text-slate-400"
                    aria-hidden="true"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </span>
            </div>
        </div>

        <div
            :class="[
                'overflow-x-auto rounded-xl border border-slate-200/90 bg-white shadow-sm',
            ]"
        >
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th
                            scope="col"
                            :class="[
                                'whitespace-nowrap p-4 text-sm font-semibold text-slate-600',
                                minimalList ? 'text-end' : 'text-start',
                            ]"
                        >
                            <button
                                type="button"
                                :class="[
                                    'gap-1 text-slate-600 hover:text-blue-600',
                                    minimalList ? 'inline-flex w-full items-center justify-end' : 'inline-flex items-center',
                                ]"
                                @click="toggleSort('id')"
                            >
                                {{ $t('tables.id') }}
                                <TableSortGlyph
                                    column="id"
                                    :active-sort="filters?.sort ?? 'id'"
                                    :direction="filters?.direction ?? 'desc'"
                                />
                            </button>
                        </th>
                        <th
                            v-for="col in columns"
                            :key="col"
                            scope="col"
                            :class="[
                                'whitespace-nowrap p-4 text-sm font-semibold text-slate-600',
                                minimalList ? 'text-end' : 'text-start',
                            ]"
                        >
                            <span
                                v-if="columnSortDisabled(col)"
                                :class="minimalList ? 'inline-flex w-full justify-end' : 'inline-flex items-center gap-1'"
                            >
                                {{ translateCol(col) }}
                            </span>
                            <button
                                v-else
                                type="button"
                                :class="[
                                    'gap-1 text-slate-600 hover:text-blue-600',
                                    minimalList ? 'inline-flex w-full items-center justify-end' : 'inline-flex items-center',
                                ]"
                                @click="toggleSort(col)"
                            >
                                {{ translateCol(col) }}
                                <TableSortGlyph
                                    :column="col"
                                    :active-sort="filters?.sort ?? 'id'"
                                    :direction="filters?.direction ?? 'desc'"
                                />
                            </button>
                        </th>
                        <th
                            scope="col"
                            :class="[
                                'whitespace-nowrap p-4 text-sm font-semibold text-slate-600',
                                minimalList ? 'text-end' : 'text-start',
                            ]"
                        >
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
                        <td
                            :class="[
                                'whitespace-nowrap p-4 text-base font-medium text-slate-800',
                                minimalList ? 'text-end tabular-nums' : 'text-start',
                            ]"
                        >
                            {{ row.id }}
                        </td>
                        <td
                            v-for="col in columns"
                            :key="`${row.id}-${col}`"
                            :class="[
                                'max-w-xs p-4 text-base font-medium text-slate-800',
                                minimalList ? 'text-end' : 'text-start',
                                (col === 'profile_image' && resource === 'users') || isDriverThumbColumn(col) ? '' : 'truncate',
                            ]"
                            :title="(col === 'profile_image' && resource === 'users') || isDriverThumbColumn(col) ? '' : String(cellDisplay(row, col))"
                        >
                            <template v-if="col === 'profile_image' && resource === 'users'">
                                <img
                                    v-if="row.profile_image_url"
                                    :src="row.profile_image_url"
                                    alt=""
                                    class="h-10 w-10 rounded-full object-cover ring-1 ring-slate-200"
                                />
                                <span v-else class="text-slate-400">—</span>
                            </template>
                            <template v-else-if="isDriverThumbColumn(col)">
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
                        <td
                            :class="[
                                'whitespace-nowrap p-4 align-middle',
                                minimalList ? 'text-end' : 'text-start',
                            ]"
                        >
                            <div
                                :class="[
                                    'inline-flex flex-row flex-nowrap items-center gap-2',
                                    minimalList ? 'justify-end' : 'justify-start',
                                ]"
                            >
                                <ActionIconButton
                                    v-if="canResource(resource, 'view')"
                                    action="view"
                                    :href="route(`${resource}.show`, row.id)"
                                />
                                <ActionIconButton
                                    v-if="canResource(resource, 'update') && !(resource === 'expenses' && row.maintenance_id)"
                                    action="edit"
                                    :href="route(`${resource}.edit`, row.id)"
                                />
                                <ActionIconButton
                                    v-if="printRouteName && canPrint(printRouteName, resource)"
                                    action="print"
                                    :href="`${route(printRouteName, row.id)}?v=${encodeURIComponent(row.updated_at || row.id)}`"
                                    external
                                />
                                <ActionIconButton
                                    v-if="canResource(resource, 'delete') && !(resource === 'expenses' && row.maintenance_id)"
                                    action="delete"
                                    @click="removeItem(row.id)"
                                />
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!items?.data?.length">
                        <td
                            :colspan="columns.length + 2"
                            class="p-4 py-12 text-center text-base font-medium text-slate-600"
                        >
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
            <p
                v-if="items.total"
                :class="['text-sm font-medium text-slate-600', minimalList ? 'text-end' : 'text-start']"
            >
                {{ items.from }}–{{ items.to }} / {{ items.total }}
            </p>
            <div class="flex flex-wrap gap-1">
                <template v-for="(link, i) in paginationLinks" :key="i">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="inline-flex min-w-[2.25rem] items-center justify-center rounded-xl border px-2.5 py-1.5 text-sm font-medium"
                        :class="
                            link.active
                                ? 'border-blue-200 bg-blue-50 text-blue-600'
                                : 'border-slate-200 bg-white text-slate-600 hover:bg-blue-50/80'
                        "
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
</template>
