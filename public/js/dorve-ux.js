/**
 * DORVE.ID — UX Enhancement Script
 * Micro-interactions, scroll effects, toast notifications
 * No dependencies — vanilla JS only
 */

(function () {
    'use strict';

    /* ── Utilities ────────────────────────────────────────────── */
    const $ = (sel, ctx) => (ctx || document).querySelector(sel);
    const $$ = (sel, ctx) => [...(ctx || document).querySelectorAll(sel)];

    /* ── Page Progress Bar ────────────────────────────────────── */
    function initProgressBar() {
        const bar = document.createElement('div');
        bar.className = 'progress-bar';
        bar.style.width = '0%';
        document.body.prepend(bar);

        let progress = 0;
        const timer = setInterval(() => {
            progress += Math.random() * 18;
            if (progress > 85) { progress = 85; clearInterval(timer); }
            bar.style.width = progress + '%';
        }, 120);

        window.addEventListener('load', () => {
            clearInterval(timer);
            bar.style.width = '100%';
            setTimeout(() => { bar.style.opacity = '0'; }, 400);
            setTimeout(() => { bar.remove(); }, 700);
        });
    }

    /* ── Toast Notification System ───────────────────────────── */
    let toastWrap = null;

    function getToastWrap() {
        if (!toastWrap) {
            toastWrap = document.createElement('div');
            toastWrap.className = 'dorve-toast-wrap';
            document.body.appendChild(toastWrap);
        }
        return toastWrap;
    }

    function toast(msg, type = 'info', duration = 3200) {
        const icons = {
            success: '<svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>',
            error:   '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
            info:    '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>',
        };
        const wrap = getToastWrap();
        const el = document.createElement('div');
        el.className = `dorve-toast dorve-toast--${type}`;
        el.innerHTML = (icons[type] || icons.info) + `<span>${msg}</span>`;
        wrap.appendChild(el);

        setTimeout(() => {
            el.classList.add('leaving');
            setTimeout(() => el.remove(), 260);
        }, duration);
    }

    // Expose globally
    window.dorveToast = toast;

    /* ── Navbar Scroll Effect ─────────────────────────────────── */
    function initNavScroll() {
        const header = $('.site-header');
        if (!header) return;

        const onScroll = () => {
            header.classList.toggle('scrolled', window.scrollY > 60);
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    /* ── Back to Top ──────────────────────────────────────────── */
    function initBackToTop() {
        const btn = document.createElement('button');
        btn.className = 'back-to-top';
        btn.setAttribute('aria-label', 'Back to top');
        btn.innerHTML = '<svg viewBox="0 0 24 24"><polyline points="18 15 12 9 6 15"/></svg>';
        document.body.appendChild(btn);

        window.addEventListener('scroll', () => {
            btn.classList.toggle('show', window.scrollY > 400);
        }, { passive: true });

        btn.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    /* ── Scroll Reveal ────────────────────────────────────────── */
    function initScrollReveal() {
        const els = $$('.reveal, .section-header, .benefits-grid .benefit-item, .product-card');
        if (!els.length || !window.IntersectionObserver) return;

        const obs = new IntersectionObserver((entries) => {
            entries.forEach((e, i) => {
                if (e.isIntersecting) {
                    e.target.classList.add('visible');
                    obs.unobserve(e.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -32px 0px' });

        els.forEach(el => {
            if (!el.classList.contains('reveal')) el.classList.add('reveal');
            obs.observe(el);
        });
    }

    /* ── Cart Count Bump Animation ───────────────────────────── */
    function bumpCartCount() {
        const countEl = $('.nav-cart-count');
        if (!countEl) return;
        countEl.classList.remove('bump');
        void countEl.offsetWidth; // reflow
        countEl.classList.add('bump');
        setTimeout(() => countEl.classList.remove('bump'), 500);
    }
    window.bumpCartCount = bumpCartCount;

    /* ── Add to Cart Button Feedback ─────────────────────────── */
    function initCartButtons() {
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-add-cart]');
            if (!btn) return;
            btn.classList.add('loading');
        });
    }

    // Hook into existing fetch calls to show toast
    const _fetch = window.fetch;
    window.fetch = async function (url, opts) {
        const res = await _fetch(url, opts);
        const clone = res.clone();

        // Intercept cart add responses
        if (typeof url === 'string' && url.includes('add-to-cart')) {
            try {
                const json = await clone.json();
                if (json.success) {
                    toast('✓ Produk berhasil ditambahkan ke keranjang', 'success');
                    bumpCartCount();
                    // Update cart count in navbar
                    const cnt = $('.nav-cart-count');
                    if (cnt && json.cart_count !== undefined) {
                        cnt.textContent = json.cart_count;
                        cnt.style.display = json.cart_count > 0 ? 'flex' : 'none';
                    }
                    // Remove loading from button
                    $$('.btn.loading').forEach(b => b.classList.remove('loading'));
                } else if (json.message) {
                    toast(json.message, 'error');
                    $$('.btn.loading').forEach(b => b.classList.remove('loading'));
                }
            } catch (_) {}
        }
        return res;
    };

    /* ── Image Lazy Load ─────────────────────────────────────── */
    function initLazyLoad() {
        if (!window.IntersectionObserver) return;
        const imgs = $$('img[data-src]');
        if (!imgs.length) return;

        const obs = new IntersectionObserver((entries) => {
            entries.forEach(e => {
                if (!e.isIntersecting) return;
                const img = e.target;
                img.src = img.dataset.src;
                if (img.dataset.srcset) img.srcset = img.dataset.srcset;
                img.classList.add('lazy');
                img.onload = () => img.classList.add('loaded');
                obs.unobserve(img);
            });
        }, { rootMargin: '200px' });

        imgs.forEach(img => obs.observe(img));
    }

    /* ── Gallery Zoom ────────────────────────────────────────── */
    function initGalleryZoom() {
        const main = $('.gallery-main');
        if (!main) return;

        main.addEventListener('click', function() {
            this.classList.toggle('zoomed');
        });
    }

    /* ── Sticky Add to Cart (Product Detail) ─────────────────── */
    function initStickyATC() {
        const layout = $('.product-detail-layout');
        if (!layout) return;

        const priceEl = $('.product-price-main');
        const origEl  = $('.product-price-original');
        const addBtn  = $('.product-add-actions .btn--primary') || $('.btn--primary[data-add-cart]');
        if (!addBtn) return;

        const sticky = document.createElement('div');
        sticky.className = 'sticky-atc';
        sticky.innerHTML = `
            <div class="sticky-atc-price">
                ${origEl ? `<del>${origEl.textContent}</del>` : ''}
                ${priceEl ? priceEl.textContent : ''}
            </div>
            <button class="btn btn--primary btn--sm" id="stickyAddBtn">
                Tambah ke Keranjang
            </button>
        `;
        document.body.appendChild(sticky);

        const addSection = $('.product-add-actions');
        const obs = new IntersectionObserver(([e]) => {
            sticky.classList.toggle('visible', !e.isIntersecting);
        }, { threshold: 0 });
        if (addSection) obs.observe(addSection);

        $('#stickyAddBtn')?.addEventListener('click', () => {
            addBtn.click();
        });
    }

    /* ── Wishlist Buttons ─────────────────────────────────────── */
    function initWishlist() {
        // Add wish button to each product card
        $$('.product-card').forEach(card => {
            if (card.querySelector('.product-card__wish')) return;

            const wish = document.createElement('button');
            wish.className = 'product-card__wish';
            wish.setAttribute('aria-label', 'Tambah ke wishlist');
            wish.innerHTML = '<svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>';

            const imgWrap = card.querySelector('.product-card__img-wrap');
            if (imgWrap) imgWrap.appendChild(wish);

            const slug = card.href?.split('slug=')[1] || card.dataset.slug || '';
            const key  = 'dorve_wish_' + slug;

            if (localStorage.getItem(key)) wish.classList.add('active');

            wish.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const active = wish.classList.toggle('active');
                if (active) {
                    localStorage.setItem(key, '1');
                    toast('♥ Ditambahkan ke wishlist', 'success', 2000);
                } else {
                    localStorage.removeItem(key);
                    toast('Dihapus dari wishlist', 'info', 2000);
                }
            });
        });
    }

    /* ── Quick View Badge ─────────────────────────────────────── */
    function initQuickViewBadge() {
        $$('.product-card').forEach(card => {
            if (card.querySelector('.product-card__quick-view')) return;
            const qv = document.createElement('div');
            qv.className = 'product-card__quick-view';
            qv.textContent = 'Lihat Produk';
            card.querySelector('.product-card__img-wrap')?.appendChild(qv);
        });
    }

    /* ── Form Input Labels Float ─────────────────────────────── */
    function initFloatingLabels() {
        $$('.form-input, .form-textarea').forEach(input => {
            const group = input.closest('.form-group');
            if (!group) return;
            const label = group.querySelector('.form-label');
            if (!label || input.placeholder) return;
            if (input.value) label.style.opacity = '1';
        });
    }

    /* ── Image Error Fallback ─────────────────────────────────── */
    function initImageFallback() {
        $$('img').forEach(img => {
            img.addEventListener('error', function() {
                if (this.src.includes('/public/images/logo.png')) return;
                this.src = '/public/images/logo.png';
                this.style.objectFit = 'contain';
                this.style.padding = '20px';
                this.style.background = 'var(--blush, #FAF7F4)';
            });
        });
    }

    /* ── Smooth Anchor Links ─────────────────────────────────── */
    function initSmoothAnchors() {
        $$('a[href^="#"]').forEach(a => {
            a.addEventListener('click', e => {
                const target = document.querySelector(a.getAttribute('href'));
                if (!target) return;
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });
    }

    /* ── Number Counter Animation ────────────────────────────── */
    function initCounters() {
        const els = $$('[data-count]');
        if (!els.length || !window.IntersectionObserver) return;

        const obs = new IntersectionObserver(entries => {
            entries.forEach(e => {
                if (!e.isIntersecting) return;
                const el    = e.target;
                const end   = parseFloat(el.dataset.count);
                const dur   = 1200;
                const step  = dur / 60;
                let current = 0;
                const inc   = end / (dur / step);
                const timer = setInterval(() => {
                    current += inc;
                    if (current >= end) { current = end; clearInterval(timer); }
                    el.textContent = el.dataset.format === 'int'
                        ? Math.floor(current).toLocaleString('id-ID')
                        : current.toFixed(el.dataset.decimal || 0);
                }, step);
                obs.unobserve(el);
            });
        }, { threshold: 0.5 });

        els.forEach(el => obs.observe(el));
    }

    /* ── Init All ─────────────────────────────────────────────── */
    function init() {
        initProgressBar();
        initNavScroll();
        initBackToTop();
        initScrollReveal();
        initCartButtons();
        initLazyLoad();
        initGalleryZoom();
        initStickyATC();
        initWishlist();
        initQuickViewBadge();
        initFloatingLabels();
        initImageFallback();
        initSmoothAnchors();
        initCounters();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    // Body class for sticky ATC (used by floating btn positioning)
    const _stickyAtc = document.querySelector('.sticky-atc');
    if (_stickyAtc) {
        const stickyObs = new MutationObserver(() => {
            document.body.classList.toggle('sticky-atc-visible', _stickyAtc.classList.contains('visible'));
        });
        stickyObs.observe(_stickyAtc, { attributes: true, attributeFilter: ['class'] });
    }

    // Re-run wishlist/quickview if products loaded dynamically

    /* ── Touch Swipe for Hero Slider ─────────────────────────── */
    function initSliderSwipe() {
        const slider = document.querySelector('.hero-slider');
        if (!slider) return;
        let startX = 0, isDragging = false;
        slider.addEventListener('touchstart', e => { startX = e.touches[0].clientX; isDragging = true; }, { passive: true });
        slider.addEventListener('touchend', e => {
            if (!isDragging) return;
            isDragging = false;
            const diff = e.changedTouches[0].clientX - startX;
            if (Math.abs(diff) < 50) return;
            // Try to find prev/next buttons
            const btn = diff < 0 ? document.querySelector('.hero-next, [onclick*="nextSlide"], .slider-next') :
                                   document.querySelector('.hero-prev, [onclick*="prevSlide"], .slider-prev');
            if (btn) btn.click();
        }, { passive: true });
    }
    initSliderSwipe();

    window.dorveReinit = function() {
        initWishlist();
        initQuickViewBadge();
        initScrollReveal();
        initCounters();
    };

})();
