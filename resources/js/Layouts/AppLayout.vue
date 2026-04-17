<script setup>
// =======================================
// اسم الملف: AppLayout.vue
// الوصف: تخطيط واجهة
// =======================================

import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { usePermissions } from '@/composables/usePermissions';

const { can } = usePermissions();
const page = usePage();
const isArabic = computed(() => page.props.i18n?.locale === 'ar');

/** مسارات SVG (Heroicons outline) حسب مفتاح الأيقونة */
const navIconPaths = {
    home: 'm2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25',
    users: 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
    drivers: 'M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z',
    vehicles: 'M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12',
    trips: 'M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z',
    expenses: 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z',
    accounting: 'M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    chart: 'M3 13.125C3 12.504 3.483 12 4.086 12h15.828c.603 0 1.086.504 1.086 1.125v.75c0 .621-.483 1.125-1.086 1.125H4.086A1.125 1.125 0 013 14.25v-.75zM3 6.75C3 5.784 3.784 5 4.75 5h14.5c.966 0 1.75.784 1.75 1.75v.75c0 .966-.784 1.75-1.75 1.75H4.75A1.75 1.75 0 013 8.25v-.75z',
    map: 'M15 10.5a3 3 0 11-6 0 3 3 0 016 0z M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z',
    customers: 'M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008H17.25v-.008zm0 3.75h.008v.008H17.25v-.008zm0 3.75h.008v.008H17.25v-.008z',
    cargo: 'M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z',
    maintenance:
        'M11.42 15.17 17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655-5.653a2.548 2.548 0 00-3.586-.009l-2.06 2.06a2.548 2.548 0 00-.009 3.586l5.653 4.655ZM15 6.75a3 3 0 11-6 0 3 3 0 016 0Z',
    invoices: 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
    roles: 'M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z',
    shield: 'M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z',
};

const menu = [
    { key: 'dashboard', label: 'الرئيسية', route: 'dashboard', match: 'dashboard', perm: 'dashboard.view', icon: 'home' },
    { key: 'accounting', label: 'المحاسبة', route: 'accounting.index', match: 'accounting.*', perm: 'accounting.view', icon: 'accounting' },
    { key: 'reports', label: 'التقارير', route: 'reports.index', match: 'reports.*', perm: 'reports.view', icon: 'chart' },
    { key: 'tracking', label: 'تعقب المركبات', route: 'tracking.index', match: 'tracking.*', adminOnly: true, icon: 'map' },
    { key: 'vehicles', label: 'المركبات', route: 'vehicles.index', match: 'vehicles.*', perm: 'vehicles.view_any', icon: 'vehicles' },
    { key: 'drivers', label: 'السائقين', route: 'drivers.index', match: 'drivers.*', perm: 'drivers.view_any', icon: 'drivers' },
    { key: 'customers', label: 'العملاء', route: 'customers.index', match: 'customers.*', perm: 'customers.view_any', icon: 'customers' },
    { key: 'cargo_types', label: 'أنواع الشحن', route: 'cargo-types.index', match: 'cargo-types.*', perm: 'cargo_types.view_any', icon: 'cargo' },
    { key: 'trips', label: 'الرحلات', route: 'trips.index', match: 'trips.*', perm: 'trips.view_any', icon: 'trips' },
    { key: 'expenses', label: 'المصاريف', route: 'expenses.index', match: 'expenses.*', perm: 'expenses.view_any', icon: 'expenses' },
    { key: 'maintenances', label: 'الصيانة', route: 'maintenances.index', match: 'maintenances.*', perm: 'maintenances.view_any', icon: 'maintenance' },
    { key: 'invoices', label: 'الفواتير', route: 'invoices.index', match: 'invoices.*', perm: 'invoices.view_any', icon: 'invoices' },
    { key: 'users', label: 'المستخدمين', route: 'users.index', match: 'users.*', perm: 'users.view_any', icon: 'users' },
    { key: 'roles', label: 'الأدوار', route: 'roles.index', match: 'roles.*', perm: 'roles.view_any', icon: 'roles' },
    { key: 'admin_permissions', label: 'مصفوفة الصلاحيات', route: 'admin.permissions', match: 'admin.*', adminOnly: true, icon: 'shield' },
];

function navClass(active) {
    return [
        'flex w-full items-center justify-end gap-3 rounded-lg px-3 py-2.5 text-end text-sm font-medium transition-colors',
        active
            ? 'border-l-4 border-[#2563eb] bg-[#2563eb]/20 text-white shadow-sm'
            : 'border-l-4 border-transparent text-white/85 hover:bg-white/10 hover:text-white',
    ];
}

function isActive(match) {
    return route().current(match);
}

function showNavItem(item) {
    if (item.adminOnly) {
        return !!page.props.auth?.is_admin;
    }
    return can(item.perm);
}

function iconPath(icon) {
    return navIconPaths[icon] ?? navIconPaths.accounting;
}
</script>

<template>
    <div
        dir="rtl"
        lang="ar"
        class="min-h-screen bg-[#eef2ff] antialiased"
    >
        <aside
            class="fixed left-auto right-0 top-0 z-50 flex h-screen w-[250px] flex-col bg-[#1e293b] shadow-xl"
        >
            <div class="flex h-16 shrink-0 items-center justify-end gap-2 border-b border-white/10 px-4">
                <Link
                    :href="route('dashboard')"
                    class="flex items-center gap-2 text-end text-white"
                >
                    <span class="text-lg font-bold tracking-tight">لوحة التحكم</span>
                    <ApplicationLogo class="h-8 w-8 shrink-0 [&_path]:fill-[#2563eb]" />
                </Link>
            </div>

            <nav class="flex flex-1 flex-col space-y-1 overflow-y-auto px-3 py-4 text-end">
                <template v-for="item in menu" :key="item.key">
                    <Link
                        v-if="showNavItem(item)"
                        :href="route(item.route)"
                        :class="navClass(isActive(item.match))"
                    >
                        <span>{{ item.label }}</span>
                        <svg
                            class="h-5 w-5 shrink-0 opacity-90"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.5"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                :d="iconPath(item.icon)"
                            />
                        </svg>
                    </Link>
                </template>
            </nav>

            <div class="border-t border-white/10 p-3 text-end text-xs text-slate-400">
                <span class="block truncate px-2">{{ $page.props.auth.user?.email }}</span>
            </div>
        </aside>

        <div class="mr-[250px] flex min-h-screen flex-col">
            <header
                class="sticky top-0 z-30 flex h-16 shrink-0 flex-row-reverse flex-wrap items-center justify-between gap-3 border-b border-slate-200/90 bg-white px-4 shadow-sm sm:px-6"
            >
                <div class="flex flex-row-reverse items-center gap-2 sm:gap-3">
                    <Dropdown align="right" width="48">
                        <template #trigger>
                            <button
                                type="button"
                                class="flex flex-row-reverse items-center gap-2 rounded-xl border border-slate-200 bg-white py-1.5 pe-2 ps-1.5 text-end hover:bg-slate-50 sm:ps-2"
                            >
                                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                </svg>
                                <span class="hidden max-w-[8rem] truncate text-sm font-medium text-slate-800 sm:block">
                                    {{ $page.props.auth.user?.name }}
                                </span>
                                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#2563eb]/10 text-sm font-bold text-[#2563eb]">
                                    {{ $page.props.auth.user?.name?.charAt(0) ?? '?' }}
                                </span>
                            </button>
                        </template>
                        <template #content>
                            <DropdownLink :href="route('profile.edit')">
                                {{ $t('menu.profile') }}
                            </DropdownLink>
                            <DropdownLink :href="route('logout')" method="post" as="button">
                                {{ $t('menu.logout') }}
                            </DropdownLink>
                        </template>
                    </Dropdown>

                    <button
                        type="button"
                        class="relative rounded-xl p-2 text-slate-600 hover:bg-blue-50"
                        :aria-label="$t('menu.notifications')"
                    >
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                        </svg>
                        <span class="absolute end-1.5 top-1.5 h-2 w-2 rounded-full bg-[#2563eb] ring-2 ring-white" />
                    </button>

                    <Link
                        as="button"
                        method="post"
                        :href="route('locale.switch', 'en')"
                        class="rounded-xl border border-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-50"
                        :class="!isArabic ? 'border-blue-200 bg-blue-50 text-blue-600' : ''"
                    >
                        EN
                    </Link>
                    <Link
                        as="button"
                        method="post"
                        :href="route('locale.switch', 'ar')"
                        class="rounded-xl border border-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-50"
                        :class="isArabic ? 'border-blue-200 bg-blue-50 text-blue-600' : ''"
                    >
                        AR
                    </Link>
                </div>

                <div class="relative min-w-0 flex-1 md:max-w-md">
                    <span class="pointer-events-none absolute inset-y-0 flex items-center ps-3 text-slate-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </span>
                    <input
                        type="search"
                        :placeholder="$t('menu.search_placeholder')"
                        class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pe-3 ps-10 text-end text-sm text-slate-800 shadow-sm placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                    >
                </div>
            </header>

            <div
                v-if="$slots.header"
                class="border-b border-slate-200/80 bg-white px-4 py-5 text-end sm:px-6"
            >
                <slot name="header" />
            </div>

            <main class="min-w-0 flex-1 overflow-y-auto p-4 text-end sm:p-6">
                <slot />
            </main>
        </div>
    </div>
</template>
