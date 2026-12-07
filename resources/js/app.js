import './bootstrap';

import Alpine from 'alpinejs';
import L from 'leaflet';
import Chart from 'chart.js/auto';

import { initQuickWeatherCards } from './components/quick-weather';
import { initHomeMaps } from './components/home-map';
import { initEpicenterMiniMaps } from './components/epicenter-mini-map';
import { initPinPickers } from './components/pin-picker';
import { initReportMiniMaps } from './components/report-mini-map';
import { registerWeatherExplorer } from './components/weather-explorer';
import { registerWatchedLocationForm } from './components/watched-location-form';
import { initAdminDashboards } from './components/admin-dashboard';
import { registerAdminUsers } from './components/admin-users';

window.Alpine = Alpine;
window.L = L;
window.Chart = Chart;

registerWeatherExplorer(Alpine);
registerWatchedLocationForm(Alpine);
registerAdminUsers(Alpine);
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    initQuickWeatherCards();
    initHomeMaps();
    initEpicenterMiniMaps();
    initPinPickers();
    initReportMiniMaps();
    initAdminDashboards();
});
