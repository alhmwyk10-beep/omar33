<script setup>
// =======================================
// اسم الملف: Index.vue
// الوصف: صفحة Inertia
// =======================================

import AppLayout from '@/Layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Reports" />
    <AppLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-slate-800">Reports</h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <ul class="list-disc space-y-2 ps-5 text-base font-medium text-slate-800">
                        <li>Trips report</li>
                        <li>Profit report</li>
                        <li>Expenses report</li>
                        <li>Driver report</li>
                        <li>Vehicle report</li>
                        <li>Customer report</li>
                    </ul>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
