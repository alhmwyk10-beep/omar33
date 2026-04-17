<script setup>
// =======================================
// اسم الملف: Create.vue
// الوصف: صفحة Inertia
// =======================================

import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    title: String,
});

const form = useForm({
    name: '',
    display_name: '',
    description: '',
});

const submit = () => {
    form.post(route('roles.store'));
};
</script>

<template>
    <Head :title="title" />
    <AppLayout>
        <template #header>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="text-xl font-semibold leading-tight text-slate-800">{{ title }}</h2>
                <Link
                    :href="route('roles.index')"
                    class="text-sm font-medium text-slate-600 underline-offset-2 hover:text-blue-600 hover:underline"
                >
                    {{ $t('buttons.back') }} — {{ $t('roles.title') }}
                </Link>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-2xl sm:px-6 lg:px-8">
                <form
                    class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8"
                    @submit.prevent="submit"
                >
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700" for="role-name">{{
                            $t('roles.name')
                        }}</label>
                        <input
                            id="role-name"
                            v-model="form.name"
                            type="text"
                            autocomplete="off"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                            :class="form.errors.name ? 'border-red-400' : ''"
                        />
                        <p class="mt-1 text-xs text-slate-500">{{ $t('roles.name_help') }}</p>
                        <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">{{ form.errors.name }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700" for="role-display">{{
                            $t('roles.display_name')
                        }}</label>
                        <input
                            id="role-display"
                            v-model="form.display_name"
                            type="text"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                            :class="form.errors.display_name ? 'border-red-400' : ''"
                        />
                        <p v-if="form.errors.display_name" class="mt-1 text-sm text-red-600">
                            {{ form.errors.display_name }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700" for="role-desc">{{
                            $t('roles.description')
                        }}</label>
                        <textarea
                            id="role-desc"
                            v-model="form.description"
                            rows="4"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                            :class="form.errors.description ? 'border-red-400' : ''"
                        />
                        <p v-if="form.errors.description" class="mt-1 text-sm text-red-600">
                            {{ form.errors.description }}
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-3 pt-2">
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center rounded-2xl border border-blue-100 bg-blue-50 px-5 py-2.5 text-sm font-semibold text-blue-600 shadow-sm transition hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-blue-500/25 disabled:opacity-50"
                            :disabled="form.processing"
                        >
                            {{ $t('buttons.save') }}
                        </button>
                        <Link
                            :href="route('roles.index')"
                            class="inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-slate-50 px-5 py-2.5 text-sm font-semibold text-slate-600 shadow-sm hover:bg-slate-100"
                        >
                            {{ $t('buttons.cancel') }}
                        </Link>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
