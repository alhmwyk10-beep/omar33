<script setup>
// =======================================
// اسم الملف: GuestLayout.vue
// الوصف: تخطيط واجهة
// =======================================

import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div
        class="flex min-h-screen flex-col items-center bg-[#eef2ff] pt-6 sm:justify-center sm:pt-0"
    >
        <div>
            <Link href="/">
                <ApplicationLogo class="h-20 w-20 fill-current text-slate-400" />
            </Link>
        </div>

        <div
            class="mt-6 w-full overflow-hidden rounded-xl border border-slate-200 bg-white px-6 py-6 shadow-sm sm:max-w-md sm:p-8"
        >
            <slot />
        </div>
    </div>
</template>
