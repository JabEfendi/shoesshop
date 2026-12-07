/**
 * resources/js/bootstrap.js
 * Konfigurasi awal Axios global (header SPA, kredensial, dan XSRF token otomatis).
 */
import axios from 'axios';
window.axios = axios;

// Setiap request Axios dianggap SPA: kirim kredensial cookie + XSRF token otomatis.
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.withCredentials = true;
axios.defaults.withXSRFToken = true;
