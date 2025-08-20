require('./bootstrap');
window.Vue = require('vue').default;
import Alpine from 'alpinejs';


window.Alpine = Alpine;

Alpine.start();
import ExcelImport from './components/ExcelImport.vue';
/* import Vue from 'vue';
import ExcelImport from './components/ExcelImport.vue'; // Componente de importación
import axios from 'axios';

// Configuración de Axios (opcional, si no lo tienes en axios.js)
axios.defaults.baseURL = process.env.MIX_APP_URL; // Asegúrate de definir esta variable de entorno en tu archivo .env

// Registra Vue globalmente
Vue.component('excel-import', ExcelImport);

// Crea una nueva instancia de Vue
new Vue({
    el: '#app',
});
 */


