// ============================================================
// JS: BOOTSTRAP — ginagawa lang nito ang AXIOS (ang library para sa
// paggawa ng AJAX requests) na available sa buong website. Standard
// ito galing sa Breeze.
// ============================================================
import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
