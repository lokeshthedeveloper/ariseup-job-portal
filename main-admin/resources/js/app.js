import './bootstrap';
import { createApp } from 'vue';
import { VueQueryPlugin } from '@tanstack/vue-query';
import ThemeSelection from './components/company/theme/ThemeSelection.vue';
import WebsiteBuilder from './components/company/theme/WebsiteBuilder.vue';
import RolePermissionMatrix from './components/rbac/RolePermissionMatrix.vue';

const app = createApp({});

app.use(VueQueryPlugin);

app.component('theme-selection', ThemeSelection);
app.component('website-builder', WebsiteBuilder);
app.component('role-permission-matrix', RolePermissionMatrix);

if (document.getElementById('app')) {
  app.mount('#app');
} else if (document.getElementById('website-builder-app')) {
  app.mount('#website-builder-app');
} else if (document.getElementById('rbac-app')) {
  app.mount('#rbac-app');
}
