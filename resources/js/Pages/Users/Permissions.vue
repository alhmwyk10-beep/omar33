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
    user: {
        type: Object,
        required: true,
    },
    permission_groups: {
        type: Array,
        default: () => [],
    },
    extra_permission_ids: {
        type: Array,
        default: () => [],
    },
});

const { t } = useI18n();
const page = usePage();

const extraIds = ref(props.extra_permission_ids.map((id) => Number(id)));
const search = ref('');
const saveError = ref('');
const busy = ref(0);
const savedPulse = ref(false);

let savedTimer;

const incBusy = () => {
    busy.value++;
};
const decBusy = () => {
    busy.value--;
};

const pulseSaved = () => {
    savedPulse.value = true;
    clearTimeout(savedTimer);
    savedTimer = setTimeout(() => {
        savedPulse.value = false;
    }, 1600);
};

const modules = computed(() =>
    props.permission_groups.map((g) => ({
        ...g,
        permissions: g.permissions.map((p) => ({
            ...p,
            short_label: p.name.includes('.') ? p.name.slice(p.name.indexOf('.') + 1) : p.name,
        })),
    })),
);

const filteredModules = computed(() => {
    const q = search.value.trim().toLowerCase();
    if (!q) {
        return modules.value;
    }

    return modules.value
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

const togglableIds = computed(() =>
    modules.value.flatMap((g) => g.permissions.filter((p) => !p.from_role).map((p) => p.id)),
);

const isEffective = (p) => p.from_role || extraIds.value.includes(p.id);

const moduleTogglableIds = (mod) => mod.permissions.filter((p) => !p.from_role).map((p) => p.id);

const moduleExtrasAllOn = (mod) => {
    const ids = moduleTogglableIds(mod);
    if (!ids.length) {
        return false;
    }

    return ids.every((id) => extraIds.value.includes(id));
};

const rowHasAllExtras = () => {
    const ids = togglableIds.value;
    if (!ids.length) {
        return false;
    }

    return ids.every((id) => extraIds.value.includes(id));
};

const axiosJson = () => ({
    headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

const syncExtras = async (nextIds) => {
    saveError.value = '';
    const prev = [...extraIds.value];
    extraIds.value = [...nextIds];
    incBusy();
    try {
        const { data } = await axios.put(
            route('users.permissions.update', props.user.id),
            { permission_ids: nextIds },
            axiosJson(),
        );
        if (data?.extra_permission_ids) {
            extraIds.value = data.extra_permission_ids.map((id) => Number(id));
        }
        pulseSaved();
    } catch (e) {
        extraIds.value = prev;
        saveError.value = e.response?.data?.message || t('users.permissions_save_error');
    } finally {
        decBusy();
    }
};

const setCell = async (p, granted) => {
    if (p.from_role) {
        return;
    }

    saveError.value = '';
    const has = extraIds.value.includes(p.id);
    if (has === granted) {
        return;
    }

    const prev = [...extraIds.value];
    const next = granted ? [...prev, p.id] : prev.filter((id) => id !== p.id);
    extraIds.value = next;

    incBusy();
    try {
        await axios.post(
            route('users.permissions.toggle', props.user.id),
            {
                permission_id: p.id,
                granted,
            },
            axiosJson(),
        );
        pulseSaved();
    } catch (e) {
        extraIds.value = prev;
        saveError.value =
            e.response?.data?.message || t('users.permissions_save_error');
    } finally {
        decBusy();
    }
};

const onCellChange = (p, ev) => {
    void setCell(p, ev.target.checked);
};

const toggleRowAllExtras = async () => {
    const ids = togglableIds.value;
    if (!ids.length) {
        return;
    }

    await syncExtras(rowHasAllExtras() ? [] : [...ids]);
};

const toggleModuleExtras = async (mod) => {
    const ids = moduleTogglableIds(mod);
    if (!ids.length) {
        return;
    }

    const select = !moduleExtrasAllOn(mod);
    const set = new Set(extraIds.value);
    if (select) {
        ids.forEach((id) => set.add(id));
    } else {
        ids.forEach((id) => set.delete(id));
    }

    await syncExtras([...set]);
};
</script>

<template>
    <Head :title="title" />
    <AppLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-slate-800">{{ title }}</h2>
                    <p class="mt-1 text-lg font-medium text-slate-900">{{ user.name }}</p>
                    <p class="text-sm text-slate-600">
                        {{ user.email }}
                        <span v-if="user.role_display" class="text-slate-500"> · {{ user.role_display }}</span>
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Link
                        :href="route('users.show', user.id)"
                        class="inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50"
                    >
                        {{ $t('buttons.back') }}
                    </Link>
                    <Link
                        :href="route('users.index')"
                        class="inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100"
                    >
                        {{ $t('users.title_plural') }}
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-6xl space-y-6 sm:px-6 lg:px-8">
                <div
                    v-if="page.props.flash?.success"
                    class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 transition-opacity duration-300"
                >
                    {{ page.props.flash.success }}
                </div>

                <div
                    v-if="saveError"
                    class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 transition-opacity duration-300"
                >
                    {{ saveError }}
                </div>

                <div
                    v-if="savedPulse"
                    class="rounded-xl border border-emerald-200 bg-emerald-50/90 px-4 py-2 text-xs font-medium text-emerald-800 shadow-sm transition-all duration-300"
                    role="status"
                >
                    {{ $t('users.permissions_saved_inline') }}
                </div>

                <p class="text-sm text-slate-600">{{ $t('users.permissions_hint') }}</p>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                        {{ $t('users.permissions_autosave_hint') }}
                    </p>
                    <div class="flex w-full flex-col gap-2 sm:max-w-md">
                        <label class="sr-only" for="user-perm-search">{{ $t('users.permissions_search_label') }}</label>
                        <input
                            id="user-perm-search"
                            v-model="search"
                            type="search"
                            autocomplete="off"
                            :placeholder="$t('users.permissions_search_placeholder')"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm transition focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        />
                        <button
                            type="button"
                            class="rounded-2xl border border-blue-100 bg-blue-50 px-3 py-2 text-left text-xs font-semibold text-blue-600 shadow-sm transition hover:bg-blue-100 disabled:cursor-not-allowed disabled:opacity-50"
                            :disabled="busy > 0 || togglableIds.length === 0"
                            @click="toggleRowAllExtras"
                        >
                            {{
                                rowHasAllExtras()
                                    ? $t('users.clear_all_extras')
                                    : $t('users.select_all_extras')
                            }}
                        </button>
                    </div>
                </div>

                <div
                    v-if="modules.length === 0"
                    class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-6 text-center text-sm text-amber-900"
                >
                    لا توجد مجموعات صلاحيات للعرض. تحقق من إعدادات النظام أو صلاحيات المسؤول.
                </div>
                <div
                    v-else-if="filteredModules.length === 0"
                    class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-6 text-center text-sm text-slate-700"
                >
                    لا نتائج مطابقة للبحث. امسح حقل البحث أو جرّب كلمات أخرى.
                </div>
                <div
                    v-else
                    class="space-y-6 rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition-shadow duration-200 sm:p-6"
                >
                    <div
                        v-for="mod in filteredModules"
                        :key="mod.key"
                        class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition-shadow duration-200"
                    >
                        <div
                            class="flex flex-col gap-2 border-b border-slate-200 bg-slate-50 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div>
                                <h3 class="text-sm font-semibold text-slate-800">{{ mod.label }}</h3>
                                <p class="text-[11px] uppercase tracking-wide text-slate-500">{{ mod.key }}</p>
                            </div>
                            <button
                                type="button"
                                class="rounded-2xl border border-blue-100 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-600 shadow-sm transition hover:bg-blue-100 disabled:cursor-not-allowed disabled:opacity-50"
                                :disabled="busy > 0 || moduleTogglableIds(mod).length === 0"
                                @click="toggleModuleExtras(mod)"
                            >
                                {{
                                    moduleExtrasAllOn(mod)
                                        ? $t('users.clear_module_extras')
                                        : $t('users.grant_module_extras')
                                }}
                            </button>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full border-collapse">
                                <thead>
                                    <tr class="bg-slate-50 text-left text-sm font-semibold text-slate-600">
                                        <th class="border-b border-slate-200 px-4 py-3">{{ $t('users.permission_label') }}</th>
                                        <th class="border-b border-slate-200 px-4 py-3 text-center">
                                            {{ $t('users.permission_source') }}
                                        </th>
                                        <th class="border-b border-slate-200 px-4 py-3 text-center">
                                            {{ $t('users.permission_status') }}
                                        </th>
                                        <th class="border-b border-slate-200 px-4 py-3 text-center">
                                            {{ $t('users.extra_permission') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr
                                        v-for="p in mod.permissions"
                                        :key="p.id"
                                        class="transition-colors duration-200"
                                        :class="
                                            isEffective(p)
                                                ? 'bg-emerald-50/70 hover:bg-emerald-100/80'
                                                : 'bg-rose-50/70 hover:bg-rose-100/80'
                                        "
                                    >
                                        <td class="px-4 py-3 align-middle">
                                            <p class="text-base font-semibold text-slate-800">{{ p.display_name }}</p>
                                            <p class="mt-0.5 text-sm font-medium text-slate-600">{{ p.name }}</p>
                                        </td>
                                        <td class="px-4 py-3 text-center align-middle">
                                            <span
                                                v-if="p.from_role"
                                                class="inline-flex rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-700 transition-transform duration-200 hover:scale-105"
                                            >
                                                {{ $t('users.from_role') }}
                                            </span>
                                            <span
                                                v-else-if="extraIds.includes(p.id)"
                                                class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-900"
                                            >
                                                {{ $t('users.source_extra') }}
                                            </span>
                                            <span
                                                v-else
                                                class="inline-flex rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-900"
                                            >
                                                {{ $t('users.source_denied') }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-center align-middle">
                                            <span
                                                class="inline-flex h-8 w-8 items-center justify-center rounded-full border-2 transition-transform duration-200 hover:scale-105"
                                                :class="
                                                    isEffective(p)
                                                        ? 'border-emerald-500 bg-emerald-100 text-emerald-700'
                                                        : 'border-rose-400 bg-rose-100 text-rose-700'
                                                "
                                                :title="isEffective(p) ? $t('users.status_allowed') : $t('users.status_denied')"
                                            >
                                                <svg
                                                    v-if="isEffective(p)"
                                                    class="h-4 w-4"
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
                                                    class="h-4 w-4"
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
                                        </td>
                                        <td class="px-4 py-3 text-center align-middle">
                                            <template v-if="p.from_role">
                                                <span class="text-xs text-slate-500">{{ $t('users.covered_by_role') }}</span>
                                            </template>
                                            <label
                                                v-else
                                                class="inline-flex cursor-pointer flex-col items-center gap-1"
                                            >
                                                <input
                                                    type="checkbox"
                                                    class="sr-only"
                                                    :checked="extraIds.includes(p.id)"
                                                    :disabled="busy > 0"
                                                    @change="onCellChange(p, $event)"
                                                />
                                                <span
                                                    class="flex h-9 w-9 items-center justify-center rounded-full border-2 transition-all duration-200"
                                                    :class="
                                                        extraIds.includes(p.id)
                                                            ? 'border-emerald-500 bg-emerald-100 text-emerald-700 shadow-sm hover:shadow'
                                                            : 'border-rose-400 bg-rose-100 text-rose-700 shadow-sm hover:shadow'
                                                    "
                                                >
                                                    <svg
                                                        v-if="extraIds.includes(p.id)"
                                                        class="h-4 w-4"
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
                                                        class="h-4 w-4"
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
