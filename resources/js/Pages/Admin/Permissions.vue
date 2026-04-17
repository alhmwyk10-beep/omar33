<script setup>
// =======================================
// اسم الملف: Permissions.vue
// الوصف: صفحة Inertia
// =======================================

import AppLayout from '@/Layouts/AppLayout.vue';
import axios from 'axios';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps({
    title: String,
    roles: {
        type: Array,
        required: true,
    },
    modules: {
        type: Array,
        required: true,
    },
    all_permission_ids: {
        type: Array,
        required: true,
    },
    matrix: {
        type: Object,
        required: true,
    },
});

const { t } = useI18n();
const page = usePage();

const matrix = ref(JSON.parse(JSON.stringify(props.matrix)));
const search = ref('');
const saveError = ref('');
const busy = ref(0);

const incBusy = () => {
    busy.value++;
};
const decBusy = () => {
    busy.value--;
};

const filteredModules = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) {
        return props.modules;
    }

    return props.modules
        .map((mod) => ({
            ...mod,
            permissions: mod.permissions.filter(
                (p) =>
                    String(p.name).toLowerCase().includes(q) ||
                    String(p.display_name || '')
                        .toLowerCase()
                        .includes(q) ||
                    String(p.short_label || '')
                        .toLowerCase()
                        .includes(q),
            ),
        }))
        .filter((mod) => mod.permissions.length > 0);
});

const isChecked = (roleId, permId) => (matrix.value[String(roleId)] ?? []).includes(permId);

const rowHasAll = (roleId) => {
    const key = String(roleId);
    const cur = matrix.value[key] ?? [];

    return props.all_permission_ids.every((id) => cur.includes(id));
};

const modulePermissionIds = (mod) => mod.permissions.map((p) => p.id);

const moduleFullySelected = (mod) => {
    const ids = modulePermissionIds(mod);
    if (!ids.length) {
        return false;
    }

    return props.roles.every((r) => {
        const cur = matrix.value[String(r.id)] ?? [];

        return ids.every((id) => cur.includes(id));
    });
};

const setCell = async (roleId, permId, granted) => {
    saveError.value = '';
    const key = String(roleId);
    const cur = [...(matrix.value[key] ?? [])];
    const has = cur.includes(permId);
    if (has === granted) {
        return;
    }

    const prev = [...cur];
    const next = granted ? [...cur, permId] : cur.filter((id) => id !== permId);
    matrix.value = { ...matrix.value, [key]: next };

    incBusy();
    try {
        await axios.post(route('admin.permissions.toggle'), {
            role_id: roleId,
            permission_id: permId,
            granted,
        });
    } catch (e) {
        matrix.value = { ...matrix.value, [key]: prev };
        saveError.value =
            e.response?.data?.message || t('admin.permissions_save_error');
    } finally {
        decBusy();
    }
};

const onCellChange = (roleId, permId, ev) => {
    void setCell(roleId, permId, ev.target.checked);
};

const toggleRowAll = async (roleId) => {
    saveError.value = '';
    const key = String(roleId);
    const select = !rowHasAll(roleId);
    const nextIds = select ? [...props.all_permission_ids] : [];
    const prev = [...(matrix.value[key] ?? [])];
    matrix.value = { ...matrix.value, [key]: nextIds };

    incBusy();
    try {
        await axios.put(route('admin.permissions.sync-role', roleId), {
            permission_ids: nextIds,
        });
    } catch (e) {
        matrix.value = { ...matrix.value, [key]: prev };
        saveError.value =
            e.response?.data?.message || t('admin.permissions_save_error');
    } finally {
        decBusy();
    }
};

const toggleModuleAll = async (mod) => {
    saveError.value = '';
    const ids = modulePermissionIds(mod);
    if (!ids.length) {
        return;
    }

    const select = !moduleFullySelected(mod);
    const snapshots = {};
    props.roles.forEach((r) => {
        snapshots[r.id] = [...(matrix.value[String(r.id)] ?? [])];
    });

    const nextByRole = {};
    props.roles.forEach((r) => {
        const key = String(r.id);
        const set = new Set(matrix.value[key] ?? []);
        if (select) {
            ids.forEach((id) => set.add(id));
        } else {
            ids.forEach((id) => set.delete(id));
        }
        nextByRole[r.id] = [...set];
    });

    const nextMatrix = { ...matrix.value };
    props.roles.forEach((r) => {
        nextMatrix[String(r.id)] = nextByRole[r.id];
    });
    matrix.value = nextMatrix;

    incBusy();
    try {
        for (const r of props.roles) {
            await axios.put(route('admin.permissions.sync-role', r.id), {
                permission_ids: nextByRole[r.id],
            });
        }
    } catch (e) {
        const revert = { ...matrix.value };
        props.roles.forEach((r) => {
            revert[String(r.id)] = snapshots[r.id];
        });
        matrix.value = revert;
        saveError.value =
            e.response?.data?.message || t('admin.permissions_save_error');
    } finally {
        decBusy();
    }
};
</script>

<template>
    <Head :title="title" />
    <AppLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="text-xl font-semibold leading-tight text-slate-800">{{ title }}</h2>
                <Link
                    :href="route('roles.index')"
                    class="inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50"
                >
                    {{ $t('menu.roles') }}
                </Link>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-[100vw] px-4 sm:px-6 lg:px-8">
                <div
                    v-if="page.props.flash?.success"
                    class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 transition"
                >
                    {{ page.props.flash.success }}
                </div>

                <div
                    v-if="saveError"
                    class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                >
                    {{ saveError }}
                </div>

                <p class="mb-3 max-w-3xl text-sm text-slate-600">
                    {{ $t('admin.permissions_matrix_hint') }}
                </p>

                <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        {{ $t('admin.permissions_autosave_hint') }}
                    </p>
                    <div class="w-full max-w-md">
                        <label class="sr-only" for="perm-search">{{ $t('admin.permissions_search_label') }}</label>
                        <input
                            id="perm-search"
                            v-model="search"
                            type="search"
                            autocomplete="off"
                            :placeholder="$t('admin.permissions_search_placeholder')"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        />
                    </div>
                </div>

                <div
                    class="relative max-h-[calc(100vh-14rem)] overflow-auto rounded-xl border border-slate-200 bg-white shadow-sm transition-shadow duration-200"
                >
                    <table class="min-w-max border-collapse text-sm">
                        <thead class="sticky top-0 z-20">
                            <tr class="border-b border-slate-200 bg-slate-50 text-slate-700">
                                <th
                                    class="sticky start-0 z-30 min-w-[11rem] border border-slate-200 bg-slate-50 px-3 py-3 text-start text-xs font-semibold uppercase tracking-wide text-slate-600"
                                >
                                    {{ $t('admin.role_column') }}
                                </th>
                                <th
                                    v-for="mod in filteredModules"
                                    :key="mod.key"
                                    class="border border-slate-200 px-1 py-2 text-center align-bottom transition-colors duration-200"
                                    :colspan="mod.permissions.length"
                                >
                                    <div class="flex flex-col items-center gap-1">
                                        <span class="text-xs font-semibold leading-tight text-slate-700">{{ mod.label }}</span>
                                        <button
                                            type="button"
                                            class="rounded-2xl border border-blue-100 bg-blue-50 px-2 py-1 text-[10px] font-semibold text-blue-600 shadow-sm transition hover:bg-blue-100 disabled:cursor-not-allowed disabled:opacity-50"
                                            :disabled="busy > 0"
                                            @click="toggleModuleAll(mod)"
                                        >
                                            {{ $t('admin.select_module') }}
                                        </button>
                                    </div>
                                </th>
                            </tr>
                            <tr class="border-b border-slate-200 bg-slate-50 text-slate-700">
                                <th
                                    class="sticky start-0 z-30 border border-slate-200 bg-slate-50 px-2 py-2 text-start text-xs font-semibold text-slate-600"
                                >
                                    {{ $t('admin.permission_abbr') }}
                                </th>
                                <th
                                    v-for="mod in filteredModules"
                                    :key="`sub-${mod.key}`"
                                    class="border border-slate-200 p-0"
                                    :colspan="mod.permissions.length"
                                >
                                    <div class="flex">
                                        <div
                                            v-for="p in mod.permissions"
                                            :key="p.id"
                                            class="flex min-w-[3.25rem] max-w-[6rem] flex-1 flex-col items-center justify-end border-e border-slate-200 px-1 py-2 transition-colors duration-200 last:border-e-0"
                                            :title="p.display_name + ' — ' + p.name"
                                        >
                                            <span
                                                class="block truncate text-[10px] font-semibold leading-tight text-slate-800"
                                            >
                                                {{ p.short_label }}
                                            </span>
                                        </div>
                                    </div>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            <tr
                                v-for="role in roles"
                                :key="role.id"
                                class="transition-colors duration-150 even:bg-gray-50 hover:bg-blue-50/80"
                            >
                                <td
                                    class="sticky start-0 z-10 border border-slate-200 bg-slate-50 px-3 py-2 align-middle shadow-[2px_0_4px_-2px_rgba(15,23,42,0.06)]"
                                >
                                    <div class="flex flex-col gap-2">
                                        <label
                                            class="inline-flex cursor-pointer items-center gap-2 text-start text-xs font-semibold text-blue-600 transition hover:text-blue-700"
                                        >
                                            <input
                                                type="checkbox"
                                                class="h-3.5 w-3.5 rounded border-slate-300 text-blue-600 transition focus:ring-2 focus:ring-blue-500/30"
                                                :checked="rowHasAll(role.id)"
                                                :disabled="busy > 0"
                                                @change="toggleRowAll(role.id)"
                                            />
                                            <span>{{ $t('admin.select_row') }}</span>
                                        </label>
                                        <div>
                                            <p class="font-semibold text-slate-800">{{ role.display_name }}</p>
                                            <p class="text-xs text-slate-500">{{ role.name }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td
                                    v-for="mod in filteredModules"
                                    :key="`${role.id}-${mod.key}`"
                                    class="border border-slate-200 p-0"
                                    :colspan="mod.permissions.length"
                                >
                                    <div class="flex">
                                        <div
                                            v-for="p in mod.permissions"
                                            :key="`${role.id}-${p.id}`"
                                            class="flex min-w-[3.25rem] flex-1 border-e border-slate-100 transition-all duration-200 last:border-e-0"
                                            :class="
                                                isChecked(role.id, p.id)
                                                    ? 'bg-emerald-50/95 hover:bg-emerald-100'
                                                    : 'bg-rose-50/95 hover:bg-rose-100'
                                            "
                                        >
                                            <label
                                                class="flex min-h-[2.75rem] w-full cursor-pointer flex-col items-center justify-center gap-1 px-0.5 py-1.5"
                                            >
                                                <input
                                                    type="checkbox"
                                                    class="sr-only"
                                                    :checked="isChecked(role.id, p.id)"
                                                    :disabled="busy > 0"
                                                    @change="onCellChange(role.id, p.id, $event)"
                                                />
                                                <span
                                                    class="flex h-6 w-6 items-center justify-center rounded-full border transition-all duration-200"
                                                    :class="
                                                        isChecked(role.id, p.id)
                                                            ? 'border-emerald-500 bg-emerald-100 text-emerald-700'
                                                            : 'border-rose-400 bg-rose-100 text-rose-700'
                                                    "
                                                    aria-hidden="true"
                                                >
                                                    <svg
                                                        v-if="isChecked(role.id, p.id)"
                                                        class="h-3.5 w-3.5"
                                                        fill="none"
                                                        viewBox="0 0 24 24"
                                                        stroke="currentColor"
                                                        stroke-width="2.5"
                                                    >
                                                        <path
                                                            stroke-linecap="round"
                                                            stroke-linejoin="round"
                                                            d="M5 13l4 4L19 7"
                                                        />
                                                    </svg>
                                                    <svg
                                                        v-else
                                                        class="h-3.5 w-3.5"
                                                        fill="none"
                                                        viewBox="0 0 24 24"
                                                        stroke="currentColor"
                                                        stroke-width="2.5"
                                                    >
                                                        <path
                                                            stroke-linecap="round"
                                                            stroke-linejoin="round"
                                                            d="M6 18L18 6M6 6l12 12"
                                                        />
                                                    </svg>
                                                </span>
                                            </label>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
