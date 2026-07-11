import './bootstrap';
import { createApp } from 'vue';
import { VueQueryPlugin } from '@tanstack/vue-query';
import ThemeSelection from './components/company/theme/ThemeSelection.vue';

const app = createApp({});

app.use(VueQueryPlugin);

app.component('theme-selection', ThemeSelection);

console.log('ThemeSelection UI updated');

app.mount('#app');
