import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';
import 'lenis/dist/lenis.css';

gsap.registerPlugin(ScrollTrigger);

const REDUCED_MOTION = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * Beranda: gulir halus, peta hero sedikit ikut kursor, lalu melayang naik pelan saat digulir.
 *
 * @returns {Lenis|null}
 */
export function initScrollScene() {
    const hero = document.querySelector('[data-hero]');
    if (!hero || REDUCED_MOTION) return null;

    const lenis = new Lenis({ anchors: true });
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add((time) => lenis.raf(time * 1000));
    gsap.ticker.lagSmoothing(0);

    const layers = [...hero.querySelectorAll('[data-hero-parallax]')];
    const parallax = layers.map((layer) => ({
        depth: Number(layer.dataset.heroParallax),
        x: gsap.quickTo(layer, 'x', { duration: 1.2, ease: 'power3' }),
        y: gsap.quickTo(layer, 'y', { duration: 1.2, ease: 'power3' }),
    }));
    hero.addEventListener('pointermove', (event) => {
        const box = hero.getBoundingClientRect();
        const offsetX = (event.clientX - box.left) / box.width - 0.5;
        const offsetY = (event.clientY - box.top) / box.height - 0.5;
        parallax.forEach(({ depth, x, y }) => {
            x(offsetX * depth);
            y(offsetY * depth);
        });
    });

    gsap.to(layers, {
        yPercent: -8,
        ease: 'none',
        scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: 1 },
    });

    return lenis;
}
