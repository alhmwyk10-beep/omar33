<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import MaintenanceForm from './Form.vue';

defineProps({
    title: String,
    maintenance: Object,
    options: Object,
});

const { t } = useI18n();
</script>

<template>
    <Head :title="title" />
    <AppLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold text-slate-800">{{ t('maintenance.edit') }}</h2>
                <Link
                    :href="route('maintenances.index')"
                    class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50"
                >
                    {{ t('buttons.back') }}
                </Link>
            </div>
        </template>

        <div class="mx-auto max-w-4xl">
            <div class="rounded-2xl border border-slate-200/90 bg-white p-6 shadow-sm sm:p-8">
                <MaintenanceForm :maintenance="maintenance" :options="options" />
            </div>
        </div>
    </AppLayout>
</template>
