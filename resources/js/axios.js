
import axios from 'axios';
window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
import 'bootstrap/dist/css/bootstrap.min.css';   // Bootstrap CSS
import 'bootstrap/dist/js/bootstrap.bundle.min.js'; // Bootstrap JS






// កំណត់ឱ្យផ្ញើទៅកាន់ Server របស់បង
// axios.defaults.baseURL = 'https://dev.koykoy.online';
// axios.defaults.withCredentials = true;



// // បង្ខំឱ្យផ្ញើ Header ពិសេសរបស់ Inertia
// axios.defaults.headers.common['X-Inertia'] = true;
// axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';