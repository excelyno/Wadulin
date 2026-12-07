import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';
import 'lenis/dist/lenis.css';

gsap.registerPlugin(ScrollTrigger);

const REDUCED_MOTION = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const HALO_CENTER = { x: 600, y: 330 };

/**
 * Sapaan beranda: titik masuk dari pusat, ikut kursor, lalu cincin meluas dan titik mencar saat digulir.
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

    const rings = hero.querySelectorAll('[data-hero-ring]');
    const dots = [...hero.querySelectorAll('[data-hero-dot]')];
    const layers = [...hero.querySelectorAll('[data-hero-parallax]')];
    const content = hero.querySelector('[data-hero-content]');

    gsap.from(layers, { scale: 0.55, opacity: 0, svgOrigin: `${HALO_CENTER.x} ${HALO_CENTER.y}`, duration: 1.8, ease: 'expo.out', stagger: 0.15 });

    const parallax = layers.map((layer) => ({
        depth: Number(layer.dataset.heroParallax),
        x: gsap.quickTo(layer, 'x', { duration: 1.4, ease: 'power3' }),
        y: gsap.quickTo(layer, 'y', { duration: 1.4, ease: 'power3' }),
    }));
    hero.addEventListener('pointermove', (event) => {
        const box = hero.getBoundingClientRect();
        const offsetX = (event.clientX - box.left) / box.width - 0.5;
        const offsetY = (event.clientY - box.top) / box.height - 0.5;
        parallax.forEach(({ depth, x, y }) => {
            x(offsetX * depth * 2);
            y(offsetY * depth * 2);
        });
    });

    // Sapaan ditahan di tempat sementara tirai di bawahnya naik menutupi.
    gsap.timeline({
        defaults: { ease: 'none' },
        scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: 1, pin: true, pinSpacing: false },
    })
        .to(rings, { scale: (index) => 1.6 + index * 0.4, opacity: 0, svgOrigin: `${HALO_CENTER.x} ${HALO_CENTER.y}`, stagger: 0.03 }, 0)
        .to(dots, {
            x: (index, dot) => (dot.cx.baseVal.value - HALO_CENTER.x) * (1.4 + (index % 4) * 0.5),
            y: (index, dot) => (dot.cy.baseVal.value - HALO_CENTER.y) * (1.4 + (index % 3) * 0.6),
            scale: (index) => 1 + (index % 3),
            transformOrigin: '50% 50%',
            opacity: 0,
        }, 0)
        .to(content, { yPercent: -14, scale: 0.94, opacity: 0, ease: 'power1.in' }, 0);

    const curtain = document.querySelector('.hero-curtain');
    if (curtain) {
        gsap.from(curtain, {
            scale: 0.94,
            transformOrigin: '50% 0%',
            scrollTrigger: { trigger: curtain, start: 'top bottom', end: 'top 25%', scrub: 1 },
        });
    }

    return lenis;
}
