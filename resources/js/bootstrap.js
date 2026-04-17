// =======================================
// اسم الملف: bootstrap.js
// الوصف: تهيئة Axios وواجهات برمجية
// =======================================

import axios from 'axios';

window.axios = axios;
window.axios.defaults.withCredentials = true;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// لا تضبط X-CSRF-TOKEN من الـ meta هنا: القيمة تبقى من أول تحميل للصفحة بينما جلسة Laravel
// تُحدّث كوكي XSRF-TOKEN في كل استجابة → طلبات Inertia/Axios تفشل بـ 419.
// الاعتماد على كوكي XSRF-TOKEN + رأس X-XSRF-TOKEN الافتراضي في Axios.
window.axios.defaults.xsrfCookieName = 'XSRF-TOKEN';
window.axios.defaults.xsrfHeaderName = 'X-XSRF-TOKEN';
