import Alpine from 'alpinejs';
import { Html5Qrcode } from 'html5-qrcode';

window.Alpine = Alpine;
window.Html5Qrcode = Html5Qrcode;

document.addEventListener('alpine:init', () => {
    // Motion Primitives / Magic UI inspired Number Ticker
    Alpine.data('numberTicker', (target = 0, suffix = '') => ({
        display: 0,
        target: Number(target) || 0,
        suffix,
        init() {
            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (prefersReduced || this.target === 0) {
                this.display = this.target;
                return;
            }
            const duration = 620;
            const start = performance.now();
            const step = (now) => {
                const progress = Math.min(1, (now - start) / duration);
                const eased = 1 - Math.pow(1 - progress, 3);
                this.display = Math.round(eased * this.target);
                if (progress < 1) {
                    requestAnimationFrame(step);
                } else {
                    this.display = this.target;
                }
            };
            requestAnimationFrame(step);
        },
    }));

    // Smooth Animated Progress / Bar Chart Fill
    Alpine.data('progressFill', (target = 0, delay = 80) => ({
        width: 0,
        init() {
            const val = Math.min(100, Math.max(0, Number(target) || 0));
            requestAnimationFrame(() => {
                setTimeout(() => {
                    this.width = val;
                }, delay);
            });
        },
    }));
});

Alpine.start();

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
