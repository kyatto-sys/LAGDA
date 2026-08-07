// ============================================================
// JS: BOOTSTRAP — this only sets up AXIOS (the library for
// making AJAX requests) to be available across the whole site.
// Standard from Breeze.
// ============================================================
import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
