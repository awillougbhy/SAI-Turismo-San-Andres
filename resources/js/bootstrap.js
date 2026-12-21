// SAI Turismo — Configura Axios para solicitudes HTTP AJAX desde el cliente; el portal principal usa fetch.
import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
