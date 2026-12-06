import './bootstrap';

import Alpine from 'alpinejs';
import L from 'leaflet';
import Chart from 'chart.js/auto';

import { initQuickWeatherCards } from './components/quick-weather';
import { initHomeMaps } from './components/home-map';
import { initEpicenterMiniMaps } from './components/epicenter-mini-map';
import { registerWeatherExplorer } from './components/weather-explorer';

window.Alpine = Alpine;
window.L = L;
window.Chart = Chart;

registerWeatherExplorer(Alpine);
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    initQuickWeatherCards();
    initHomeMaps();
    initEpicenterMiniMaps();
});
