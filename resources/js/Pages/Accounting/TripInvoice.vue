<script setup>
// =======================================
// اسم الملف: TripInvoice.vue
// الوصف: صفحة Inertia
// =======================================

import ActionIconButton from '@/Components/ActionIconButton.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { usePermissions } from '@/composables/usePermissions';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    trip: {
        type: Object,
        required: true,
    },
    driver: {
        type: Object,
        default: null,
    },
    expenseBreakdown: {
        type: Object,
        required: true,
    },
    linkedInvoiceId: {
        type: Number,
        default: null,
    },
    printInvoiceUrl: {
        type: String,
        default: null,
    },
});

const { can } = usePermissions();

/** يمنع عارض PDF من إظهار نسخة قديمة من نفس الرابط */
const printInvoiceHref = computed(() => {
    if (!props.printInvoiceUrl) {
        return null;
    }
    const sep = props.printInvoiceUrl.includes('?') ? '&' : '?';
    const stamp = props.linkedInvoiceId ?? props.trip?.id ?? Date.now();
    return `${props.printInvoiceUrl}${sep}v=${encodeURIComponent(String(stamp))}`;
});

const formatNum = (v) => {
    const n = Number(v);
    return Number.isFinite(n) ? n.toFixed(2) : '—';
};
</script>

<template>
    <Head :title="$t('accounting.trip_invoice_title')" />

    <AppLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-xl font-semibold leading-tight text-slate-800">{{ $t('accounting.trip_invoice_title') }}</h2>
                <Link
                    :href="route('accounting.index')"
                    class="inline-flex items-center justify-center rounded-2xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50"
                >
                    {{ $t('buttons.back') }}
                </Link>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
                <div class="space-y-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm rtl:text-right">
                    <div class="border-b border-slate-100 pb-4">
                        <p class="text-sm text-slate-500">{{ $t('accounting.trip_invoice_subtitle') }}</p>
                        <p class="mt-1 text-lg font-semibold text-slate-800">#{{ trip.id }}</p>
                        <p v-if="linkedInvoiceId" class="mt-1 text-xs text-slate-500">
                            {{ $t('accounting.linked_invoice') }} #{{ linkedInvoiceId }}
                        </p>
                    </div>

                    <dl class="grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-slate-500">{{ $t('accounting.plate_number') }}</dt>
                            <dd class="font-medium text-slate-800">{{ trip.plate_number }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">{{ $t('tables.start_date') }}</dt>
                            <dd class="font-medium text-slate-800">{{ trip.start_date }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">{{ $t('tables.cargo_type') }}</dt>
                            <dd class="font-medium text-gray-900">{{ trip.cargo_type }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">{{ $t('accounting.driver') }}</dt>
                            <dd class="font-medium text-slate-800">{{ driver?.full_name ?? '—' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-slate-500">{{ $t('tables.loading_location') }}</dt>
                            <dd class="font-medium text-slate-800">{{ trip.loading_location }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-slate-500">{{ $t('tables.unloading_location') }}</dt>
                            <dd class="font-medium text-slate-800">{{ trip.unloading_location }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">{{ $t('accounting.trip_price_label') }}</dt>
                            <dd class="font-semibold text-blue-600">{{ formatNum(trip.trip_price) }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">{{ $t('accounting.total_trip_expenses') }}</dt>
                            <dd class="font-medium text-slate-800">{{ formatNum(trip.total_expenses) }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">{{ $t('accounting.net_profit') }}</dt>
                            <dd class="font-semibold text-emerald-700">{{ formatNum(trip.net_profit) }}</dd>
                        </div>
                    </dl>

                    <div>
                        <h3 class="mb-2 text-sm font-semibold text-slate-800">{{ $t('accounting.expense_breakdown') }}</h3>
                        <ul class="space-y-1 rounded-xl border border-slate-100 bg-slate-50/80 p-4 text-sm text-slate-800">
                            <li class="flex justify-between gap-2">
                                <span>{{ $t('accounting.expense_maintenance') }}</span>
                                <span>{{ formatNum(expenseBreakdown.maintenance) }}</span>
                            </li>
                            <li class="flex justify-between gap-2">
                                <span>{{ $t('accounting.expense_fuel') }}</span>
                                <span>{{ formatNum(expenseBreakdown.fuel) }}</span>
                            </li>
                            <li class="flex justify-between gap-2">
                                <span>{{ $t('accounting.expense_other') }}</span>
                                <span>{{ formatNum(expenseBreakdown.other) }}</span>
                            </li>
                            <li class="flex justify-between gap-2 border-t border-slate-200 pt-2 font-semibold">
                                <span>{{ $t('accounting.total_expenses_row') }}</span>
                                <span>{{ formatNum(expenseBreakdown.total) }}</span>
                            </li>
                        </ul>
                    </div>

                    <div class="inline-flex flex-row flex-nowrap items-center gap-2 border-t border-gray-100 pt-4">
                        <ActionIconButton
                            v-if="printInvoiceHref && can('invoices.view')"
                            action="print"
                            :href="printInvoiceHref"
                            external
                            :aria-label="$t('accounting.print_btn')"
                        />
                        <p v-else class="text-sm text-amber-700">{{ $t('accounting.no_invoice_linked') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
