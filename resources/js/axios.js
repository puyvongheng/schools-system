
import axios from 'axios';
window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
window.axios.defaults.withCredentials = true;
window.axios.defaults.withXSRFToken = true;

// Add a request interceptor to attach the current locale
axios.interceptors.request.use(config => {
    const locale = localStorage.getItem('locale') || 'en';
    config.headers['X-Locale'] = locale;
    config.headers['Accept-Language'] = locale === 'km' ? 'km,en;q=0.9' : 'en,km;q=0.9';
    return config;
}, error => {
    return Promise.reject(error);
});

import 'bootstrap/dist/css/bootstrap.min.css';   // Bootstrap CSS
import 'bootstrap/dist/js/bootstrap.bundle.min.js'; // Bootstrap JS