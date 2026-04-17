// =======================================
// اسم الملف: bootstrap.js
// الوصف: تهيئة Axios وواجهات برمجية
// =======================================

import axios from 'axios';
window.axios = axios;

window.axios.defaults.withCredentials = true;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const csrf = document.head.querySelector('meta[name="csrf-token"]');
if (csrf?.content) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrf.content;
}
