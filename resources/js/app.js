import { initLiveMaps } from './live-map';
import { initLocationPickers } from './location-picker';
import { initMotion, setSmoothScroller } from './motion';
import { initPhotoCompression } from './photo-compress';
import { initPasswordToggles } from './password-toggle';

initLiveMaps();
initLocationPickers();
initPhotoCompression();
initPasswordToggles();
initMotion();

// GSAP + Lenis hanya dimuat di beranda supaya halaman lain tetap ringan.
if (document.querySelector('[data-hero]')) {
    import('./scroll-scene').then(({ initScrollScene }) => setSmoothScroller(initScrollScene()));
}
