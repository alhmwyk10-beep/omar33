<script setup>
// =======================================
// اسم الملف: Index.vue
// الوصف: صفحة Inertia — CRUD عام
// =======================================

import DataTable from '@/Components/DataTable.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { usePermissions } from '@/composables/usePermissions';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const flashError = computed(() => page.props.flash?.error);

const props = defineProps({
    title: String,
    resource: String,
    columns: Array,
    items: Object,
    filters: {
        type: Object,
        default: () => ({}),
    },
    printRouteName: {
        type: String,
        default: null,
    },
    /** Resources without soft-delete trash (e.g. users) must set false so route() is not called for a missing route. */
    showTrash: {
        type: Boolean,
        default: true,
    },
});

const { canResource } = usePermissions();

const listPageResources = ['trips', 'expenses', 'drivers', 'vehicles', 'users'];
const useListPageStyle = computed(() => listPageResources.includes(props.resource));
</script>

<template>
    <Head :title="title" />
    <AppLayout>
        <template v-if="!useListPageStyle" #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold leading-tight text-slate-800">{{ title }}</h2>
                <div class="flex flex-wrap gap-2">
                    <Link
                        v-if="canResource(resource, 'create')"
                        class="inline-flex items-center justify-center rounded-2xl border border-blue-100 bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-600 shadow-sm transition hover:bg-blue-100"
                        :href="route(`${resource}.create`)"
                    >
                        {{ $t('buttons.create') }}
                    </Link>
                    <Link
                        v-if="showTrash && canResource(resource, 'delete')"
                        class="inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50"
                        :href="route(`${resource}.trash`)"
                    >
                        {{ $t('buttons.trash') }}
                    </Link>
                </div>
            </div>
        </template>

        <div
            v-if="useListPageStyle"
            class="-m-4 min-h-full p-4 sm:-m-6 sm:p-6"
            dir="rtl"
        >
            <div class="mx-auto max-w-7xl space-y-5">
                <div
                    v-if="flashError"
                    class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"
                >
                    {{ flashError }}
                </div>
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <h1 class="text-xl font-bold text-slate-900 sm:text-2xl">
                        {{ title }}
                    </h1>
                    <div class="flex flex-wrap items-center gap-2">
                        <Link
                            v-if="showTrash && canResource(resource, 'delete')"
                            class="inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50"
                            :href="route(`${resource}.trash`)"
                        >
                            {{ $t('buttons.trash') }}
                        </Link>
                        <Link
                            v-if="canResource(resource, 'create')"
                            class="inline-flex items-center justify-center rounded-2xl border border-blue-100 bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-600 shadow-sm transition hover:bg-blue-100"
                            :href="route(`${resource}.create`)"
                        >
                            {{ $t('buttons.create') }}
                        </Link>
                    </div>
                </div>

                <DataTable
                    minimal-list
                    :resource="resource"
                    :columns="columns"
                    :items="items"
                    :filters="filters"
                    :print-route-name="printRouteName"
                />
            </div>
        </div>

        <div v-else class="py-8">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div
                    v-if="flashError"
                    class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"
                >
                    {{ flashError }}
                </div>
                <DataTable
                    :resource="resource"
                    :columns="columns"
                    :items="items"
                    :filters="filters"
                    :print-route-name="printRouteName"
                />
            </div>
        </div>
    </AppLayout>
</template>
