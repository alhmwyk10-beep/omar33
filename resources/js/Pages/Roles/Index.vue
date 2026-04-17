<script setup>
// =======================================
// اسم الملف: Index.vue
// الوصف: صفحة Inertia
// =======================================

import ActionIconButton from '@/Components/ActionIconButton.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { usePermissions } from '@/composables/usePermissions';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

defineProps({
    title: String,
    roles: {
        type: Array,
        default: () => [],
    },
});

const { t } = useI18n();
const { can } = usePermissions();
const page = usePage();

const removeRole = (row) => {
    if (!can('roles.delete')) {
        return;
    }
    if (row.is_system_role || row.users_count > 0) {
        return;
    }
    if (!confirm(t('roles.confirm_delete'))) {
        return;
    }
    router.delete(route('roles.destroy', row.id), { preserveScroll: true });
};

const canDeleteRow = (row) =>
    can('roles.delete') && !row.is_system_role && row.users_count === 0;
</script>

<template>
    <Head :title="title" />
    <AppLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="text-xl font-semibold leading-tight text-slate-800">{{ title }}</h2>
                <Link
                    v-if="can('roles.create')"
                    :href="route('roles.create')"
                    class="inline-flex items-center justify-center rounded-2xl border border-blue-100 bg-blue-50 px-4 py-2.5 text-sm font-semibold text-blue-600 shadow-sm transition hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-blue-500/25"
                >
                    {{ $t('buttons.create') }} — {{ $t('roles.create_title') }}
                </Link>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-4 sm:px-6 lg:px-8">
                <div
                    v-if="page.props.flash?.success"
                    class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
                >
                    {{ page.props.flash.success }}
                </div>
                <div
                    v-if="page.props.flash?.error"
                    class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                >
                    {{ page.props.flash.error }}
                </div>

                <div class="overflow-hidden rounded-xl border border-slate-200/90 bg-white shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th
                                        scope="col"
                                        class="p-4 text-start text-sm font-semibold text-slate-600"
                                    >
                                        {{ $t('roles.name') }}
                                    </th>
                                    <th
                                        scope="col"
                                        class="p-4 text-start text-sm font-semibold text-slate-600"
                                    >
                                        {{ $t('roles.display_name') }}
                                    </th>
                                    <th
                                        scope="col"
                                        class="p-4 text-start text-sm font-semibold text-slate-600"
                                    >
                                        {{ $t('roles.description') }}
                                    </th>
                                    <th
                                        scope="col"
                                        class="p-4 text-end text-sm font-semibold text-slate-600"
                                    >
                                        {{ $t('roles.permissions_count') }}
                                    </th>
                                    <th
                                        scope="col"
                                        class="p-4 text-end text-sm font-semibold text-slate-600"
                                    >
                                        {{ $t('roles.users_count') }}
                                    </th>
                                    <th
                                        scope="col"
                                        class="p-4 text-start text-sm font-semibold text-slate-600"
                                    >
                                        {{ $t('roles.actions') }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <tr
                                    v-for="row in roles"
                                    :key="row.id"
                                    class="transition-colors duration-150 even:bg-gray-50 hover:bg-blue-50"
                                >
                                    <td class="whitespace-nowrap p-4 text-base font-semibold text-slate-800">
                                        {{ row.name }}
                                    </td>
                                    <td class="p-4 text-base font-medium text-slate-800">
                                        {{ row.display_name }}
                                    </td>
                                    <td class="max-w-xs p-4 text-base font-medium text-slate-800">
                                        {{ row.description ?? '—' }}
                                    </td>
                                    <td class="whitespace-nowrap p-4 text-end text-base font-medium tabular-nums text-slate-800">
                                        {{ row.permissions_count }}
                                    </td>
                                    <td class="whitespace-nowrap p-4 text-end text-base font-medium tabular-nums text-slate-800">
                                        {{ row.users_count }}
                                    </td>
                                    <td class="whitespace-nowrap p-4">
                                        <div class="inline-flex flex-row flex-nowrap items-center gap-2">
                                            <ActionIconButton
                                                v-if="can('roles.update')"
                                                action="edit"
                                                :href="route('roles.edit', row.id)"
                                            />
                                            <ActionIconButton
                                                v-if="canDeleteRow(row)"
                                                action="delete"
                                                @click="removeRole(row)"
                                            />
                                            <span
                                                v-else-if="can('roles.delete') && (row.is_system_role || row.users_count > 0)"
                                                class="text-xs text-slate-400"
                                                :title="
                                                    row.is_system_role
                                                        ? $t('roles.cannot_delete_system_role')
                                                        : $t('roles.cannot_delete_role_with_users')
                                                "
                                            >
                                                —
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="!roles.length">
                                    <td colspan="6" class="p-4 py-12 text-center text-base font-medium text-slate-600">
                                        {{ $t('messages.no_data') }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
