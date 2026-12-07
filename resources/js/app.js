import { initLiveMaps } from './live-map';
import { initLocationPickers } from './location-picker';
import { initMotion, setSmoothScroller } from './motion';
import { initPhotoCompression } from './photo-compress';
import { initPasswordToggles } from './password-toggle';
import { initSiteNav } from './site-nav';
import { initPanelNav } from './panel-nav';

initLiveMaps();
initLocationPickers();
initPhotoCompression();
initPasswordToggles();
initSiteNav();
initPanelNav();
initMotion();

// GSAP + Lenis hanya dimuat di beranda supaya halaman lain tetap ringan.
if (document.querySelector('[data-hero]')) {
    import('./scroll-scene').then(({ initScrollScene }) => setSmoothScroller(initScrollScene()));
}

// Chart.js hanya dimuat di halaman yang punya grafik (dashboard admin).
if (document.querySelector('canvas[data-chart]')) {
    import('./dashboard-charts').then(({ initDashboardCharts }) => initDashboardCharts());
}

// Chart.js hanya dimuat di halaman yang punya grafik (dashboard admin).
if (document.querySelector('[data-chart]')) {
    import('./dashboard-charts').then(({ initDashboardCharts }) => initDashboardCharts());
}
