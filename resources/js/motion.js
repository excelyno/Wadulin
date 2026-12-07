const REDUCED_MOTION = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const numberFormat = new Intl.NumberFormat('id-ID');

/** Elemen [data-reveal] muncul saat masuk layar; yang sudah terlihat tidak pernah disembunyikan. */
function initReveal() {
    const items = [...document.querySelectorAll('[data-reveal]')];
    if (REDUCED_MOTION || !items.length || !('IntersectionObserver' in window)) return;

    const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-revealed');
        observer.unobserve(entry.target);
    }), { rootMargin: '0px 0px -10% 0px' });

    items.forEach((item) => {
        if (item.getBoundingClientRect().top < window.innerHeight * 0.9) item.classList.add('is-revealed');
        else observer.observe(item);
    });
    document.documentElement.classList.add('js-motion');
}

/** Angka [data-count-to] dihitung naik saat pertama terlihat. */
function initCountUp() {
    const counters = [...document.querySelectorAll('[data-count-to]')];
    if (REDUCED_MOTION || !counters.length || !('IntersectionObserver' in window)) return;

    const run = (counter) => {
        const target = Number(counter.dataset.countTo);
        const start = performance.now();
        const step = (now) => {
            const progress = Math.min(1, (now - start) / 1200);
            counter.textContent = numberFormat.format(Math.round(target * (1 - (1 - progress) ** 4)));
            if (progress < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    };

    const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        run(entry.target);
        observer.unobserve(entry.target);
    }));
    counters.forEach((counter) => {
        counter.textContent = '0';
        observer.observe(counter);
    });
}

let smoothScroller = null;

/** Dipanggil setelah Lenis siap agar gulir terprogram tidak bertabrakan dengan gulir halus. */
export function setSmoothScroller(lenis) {
    smoothScroller = lenis;
}

/** Gulir ke elemen (posisi tengah layar) lalu jalankan onComplete. */
function scrollToElement(target, onComplete) {
    if (smoothScroller) {
        smoothScroller.scrollTo(target, { offset: -Math.max(80, (window.innerHeight - target.offsetHeight) / 2), duration: 1.2, onComplete });
        return;
    }
    target.scrollIntoView({ behavior: REDUCED_MOTION ? 'auto' : 'smooth', block: 'center' });
    setTimeout(onComplete, REDUCED_MOTION ? 0 : 650);
}

/** Titik cakrawala membawa warga ke titik yang sama di peta langsung. */
function initHorizonLinks() {
    document.querySelectorAll('[data-horizon-map]').forEach((horizon) => {
        const mapRoot = document.querySelector(horizon.dataset.horizonMap);
        if (!mapRoot) return;

        const focusOnMap = (event) => {
            const point = event.target.closest('[data-horizon-point]');
            if (!point) return;
            scrollToElement(mapRoot, () => mapRoot.dispatchEvent(new CustomEvent('live-map:focus', { detail: { ticket: point.dataset.ticket } })));
        };

        horizon.addEventListener('click', focusOnMap);
        // Partikel SVG memakai role="button", jadi Enter dan Spasi harus ditangani sendiri.
        horizon.addEventListener('keydown', (event) => {
            if (event.target.tagName === 'BUTTON' || !['Enter', ' '].includes(event.key)) return;
            event.preventDefault();
            focusOnMap(event);
        });
    });
}

/** Tab langkah pelaporan: klik, panah kiri/kanan, atau tombol "Tahap berikutnya". */
function initStepTabs() {
    document.querySelectorAll('[data-step-tabs]').forEach((root) => {
        const tabs = [...root.querySelectorAll('[role="tab"]')];
        const counter = root.querySelector('[data-step-counter]');

        const select = (index, focus = false) => {
            tabs.forEach((tab, tabIndex) => {
                const isActive = tabIndex === index;
                tab.setAttribute('aria-selected', String(isActive));
                tab.tabIndex = isActive ? 0 : -1;
                document.getElementById(tab.getAttribute('aria-controls')).hidden = !isActive;
            });
            if (counter) counter.textContent = String(index + 1).padStart(2, '0');
            if (focus) tabs[index].focus();
        };

        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => select(index));
            tab.addEventListener('keydown', (event) => {
                const offset = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
                if (!offset) return;
                event.preventDefault();
                select((index + offset + tabs.length) % tabs.length, true);
            });
        });

        root.querySelectorAll('[data-step-next]').forEach((button) => button.addEventListener('click', () => {
            const current = tabs.findIndex((tab) => tab.getAttribute('aria-selected') === 'true');
            select((current + 1) % tabs.length, true);
        }));
    });
}

export function initMotion() {
    initStepTabs();
    initReveal();
    initCountUp();
    initHorizonLinks();
}
