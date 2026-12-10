import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import './helpers/theme.js';
import router from './router/index.js';

const app = createApp(App);

app.use(createPinia());
app.use(router);
app.mount('#app');