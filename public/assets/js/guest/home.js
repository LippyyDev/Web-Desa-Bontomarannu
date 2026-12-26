/**
 * home.js — Lazy Loading untuk Home Page
 *
 * Scroll animations sekarang ditangani oleh AOS (Animate On Scroll).
 * File ini hanya bertugas untuk lazy load iframe Google Maps
 * via IntersectionObserver (native, tanpa CDN tambahan).
 *
 * Manfaat lazy iframe:
 *   - Google Maps touchstart/touchmove violation TIDAK muncul saat page load
 *   - Hemat bandwidth jika user tidak scroll ke section peta
 */

(function () {
    'use strict';

    /* ============================================================
       LAZY LOAD IFRAME (Google Maps)
       Tunggu sampai user mulai scroll / interaksi agar iframe Maps
       (15-20 HTTP request) tidak dimuat saat initial load di posisi y=0.
       ============================================================ */
    function initLazyIframes() {
        var lazyIframes = document.querySelectorAll('iframe[data-src]');
        if (!lazyIframes.length) return;

        var observerStarted = false;

        function startObserving() {
            if (observerStarted) return;
            observerStarted = true;

            if (!('IntersectionObserver' in window)) {
                lazyIframes.forEach(function (iframe) {
                    iframe.src = iframe.getAttribute('data-src');
                    iframe.removeAttribute('data-src');
                });
                return;
            }

            var iframeObserver = new IntersectionObserver(
                function (entries) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            var iframe = entry.target;
                            iframe.src = iframe.getAttribute('data-src');
                            iframe.removeAttribute('data-src');
                            iframeObserver.unobserve(iframe);
                        }
                    });
                },
                {
                    rootMargin: '0px 0px 400px 0px',
                    threshold: 0,
                }
            );

            lazyIframes.forEach(function (iframe) {
                iframeObserver.observe(iframe);
            });
        }

        // Jika halaman dibuka langsung pada posisi scroll di bawah (misal #about)
        if (window.pageYOffset > 50 || window.location.hash) {
            startObserving();
            return;
        }

        var onUserScroll = function () {
            if (window.pageYOffset > 20) {
                startObserving();
                window.removeEventListener('scroll', onUserScroll);
            }
        };
        window.addEventListener('scroll', onUserScroll, { passive: true });
    }

    /* ============================================================
       LAZY LOAD HERO CAROUSEL SLIDES (Slide 2..N)
       Slide 1 dimuat sebagai <img> fetchpriority="high" untuk LCP.
       Slide berikutnya diberi background-image tepat sebelum transisi.
       ============================================================ */
    function initLazyHeroSlides() {
        var carousel = document.getElementById('heroBgCarousel');
        if (!carousel) return;

        function applySlideBg(slide) {
            if (!slide) return;
            var bg = slide.getAttribute('data-hero-bg');
            if (bg) {
                slide.style.backgroundImage = "url('" + bg + "')";
                slide.removeAttribute('data-hero-bg');
            }
        }

        // Isi slide tujuan tepat sebelum Bootstrap fade masuk
        carousel.addEventListener('slide.bs.carousel', function (event) {
            applySlideBg(event.relatedTarget);
        });
    }

    /* ============================================================
       INIT
       ============================================================ */
    function initAll() {
        initLazyIframes();
        initLazyHeroSlides();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }

})();
