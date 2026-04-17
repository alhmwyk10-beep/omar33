<script setup>
// =======================================
// اسم الملف: TrackingPage.vue
// الوصف: تعقب المركبات — للمسؤول فقط
// =======================================

import AppLayout from '@/Layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, nextTick, onUnmounted, ref, watch } from 'vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

const apiBaseUrl = (import.meta.env?.VITE_API_BASE_URL ?? '').toString().replace(/\/+$/, '');

const props = defineProps({
    drivers: { type: Array, default: () => [] },
    vehicles: { type: Array, default: () => [] },
    tripDriverVehicle: { type: Array, default: () => [] },
});

const selectedDriverId = ref('');
const selectedVehicleId = ref('');
const apiError = ref('');
const loading = ref(false);
const liveActive = ref(false);
const mapShown = ref(false);

const mapEl = ref(null);
const mapRenderKey = ref(0);
let map = null;
let marker = null;
let pollTimer = null;

// Fix Leaflet default icon URLs for Vite builds
L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

function waitFrames() {
    return new Promise((resolve) => {
        requestAnimationFrame(() => {
            requestAnimationFrame(resolve);
        });
    });
}

const filteredVehicles = computed(() => {
    const all = props.vehicles ?? [];
    const links = props.tripDriverVehicle ?? [];
    const drv = selectedDriverId.value;
    if (!drv) {
        return [];
    }
    const allowed = new Set(
        links.filter((t) => String(t.driver_id) === String(drv)).map((t) => Number(t.vehicle_id)),
    );
    if (allowed.size === 0) {
        return all;
    }
    return all.filter((v) => allowed.has(Number(v.id)));
});

watch(selectedDriverId, () => {
    selectedVehicleId.value = '';
});

watch(filteredVehicles, (list) => {
    const id = selectedVehicleId.value;
    if (!id) {
        return;
    }
    if (!list.some((v) => String(v.id) === String(id))) {
        selectedVehicleId.value = '';
    }
});

function stopPolling() {
    if (pollTimer !== null) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
    liveActive.value = false;
}

async function fetchLocation() {
    const { data } = await axios.get(`${apiBaseUrl}/api/location/latest`, {
        params: {
            vehicle_id: selectedVehicleId.value,
            driver_id: selectedDriverId.value || undefined,
        },
        headers: { Accept: 'application/json' },
    });
    return data;
}

function hasValidCoords(data) {
    return (
        data &&
        data.missing !== true &&
        data.latitude != null &&
        data.longitude != null &&
        !Number.isNaN(Number(data.latitude)) &&
        !Number.isNaN(Number(data.longitude))
    );
}

function resizeMap() {
    if (map) {
        map.invalidateSize();
    }
}

function applyPosition(latitude, longitude) {
    const pos = L.latLng(Number(latitude), Number(longitude));
    const el = mapEl.value;
    if (!el) {
        return;
    }

    if (!map) {
        map = L.map(el, {
            zoomControl: true,
        }).setView(pos, 15);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors',
        }).addTo(map);

        marker = L.marker(pos, { title: 'المركبة' }).addTo(map);
        setTimeout(() => resizeMap(), 0);
    } else {
        marker?.setLatLng(pos);
        map.panTo(pos, { animate: true });
        resizeMap();
    }
}

async function onShowMap() {
    apiError.value = '';
    if (!selectedDriverId.value) {
        apiError.value = 'يرجى اختيار السائق.';
        return;
    }
    if (!selectedVehicleId.value) {
        apiError.value = 'يرجى اختيار المركبة.';
        return;
    }

    loading.value = true;
    stopPolling();
    map = null;
    marker = null;
    mapShown.value = false;
    await nextTick();

    try {
        const data = await fetchLocation();

        if (!hasValidCoords(data)) {
            apiError.value =
                typeof data?.message === 'string'
                    ? data.message
                    : 'لا يوجد موقع مسجّل لهذه المركبة والسائق في جدول التتبع بعد. تأكد أن التطبيق يرسل الإحداثيات لنفس المعرفين.';
            mapShown.value = false;
            return;
        }

        mapRenderKey.value += 1;
        mapShown.value = true;
        await nextTick();
        await waitFrames();

        applyPosition(data.latitude, data.longitude);

        liveActive.value = true;
        pollTimer = window.setInterval(async () => {
            try {
                const d = await fetchLocation();
                if (hasValidCoords(d)) {
                    applyPosition(d.latitude, d.longitude);
                }
            } catch {
                /* اترك آخر موقع */
            }
        }, 10000);
    } catch (e) {
        const msg = e.response?.data?.message;
        apiError.value = typeof msg === 'string' ? msg : 'تعذّر جلب الموقع.';
        mapShown.value = false;
    } finally {
        loading.value = false;
    }
}

onUnmounted(() => {
    stopPolling();
    if (map) {
        map.remove();
    }
    map = null;
    marker = null;
});
</script>

<template>
    <Head title="تعقب المركبات" />
    <AppLayout>
        <template #header>
            <div class="text-end">
                <h2 class="text-xl font-semibold text-slate-800">تعقب المركبات</h2>
                <p class="mt-1 text-sm text-slate-500">
                    اختر السائق والمركبة ثم اعرض الخريطة — يُجلب آخر موقع مطابق لهما من جدول التتبع (يُفضّل أن يُرسل السائق الموقع من التطبيق بنفس المعرفين).
                </p>
            </div>
        </template>

        <div class="mx-auto w-full max-w-4xl space-y-6 px-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="text-end">
                        <label for="tr-driver" class="mb-1.5 block text-sm font-medium text-slate-700">اسم السائق</label>
                        <select
                            id="tr-driver"
                            v-model="selectedDriverId"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20"
                        >
                            <option value="" disabled>— اختر السائق —</option>
                            <option v-for="d in drivers" :key="d.id" :value="String(d.id)">
                                {{ d.full_name }}
                            </option>
                        </select>
                    </div>
                    <div class="text-end">
                        <label for="tr-vehicle" class="mb-1.5 block text-sm font-medium text-slate-700">رقم لوحة المركبة</label>
                        <select
                            id="tr-vehicle"
                            v-model="selectedVehicleId"
                            :disabled="!selectedDriverId"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <option value="" disabled>— اختر المركبة —</option>
                            <option v-for="v in filteredVehicles" :key="v.id" :value="String(v.id)">
                                {{ v.plate_number }}
                            </option>
                        </select>
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap items-center gap-4">
                    <button
                        type="button"
                        class="rounded-xl bg-sky-600 px-6 py-2.5 text-sm font-semibold text-white shadow hover:bg-sky-700 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:ring-offset-2 disabled:opacity-50"
                        :disabled="loading"
                        @click="onShowMap"
                    >
                        {{ loading ? 'جاري التحميل…' : 'عرض الخريطة' }}
                    </button>
                    <span
                        v-if="liveActive"
                        class="inline-flex items-center gap-2 text-sm font-medium text-emerald-700"
                    >
                        <span class="relative flex h-2 w-2">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75" />
                            <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-600" />
                        </span>
                        تحديث تلقائي كل 10 ثوانٍ
                    </span>
                </div>

                <p v-if="apiError" class="mt-4 rounded-lg border border-red-100 bg-red-50 p-3 text-end text-sm text-red-800">
                    {{ apiError }}
                </p>
            </div>

            <div
                v-if="mapShown"
                :key="mapRenderKey"
                ref="mapEl"
                class="w-full overflow-hidden rounded-2xl border border-slate-200 bg-slate-100 shadow-inner"
                style="height: 400px"
                aria-label="خريطة التتبع"
            />
        </div>
    </AppLayout>
</template>
