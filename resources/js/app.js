/**
 * MBG SmartWaste — "Sovereign Ledger" Motion Runtime (< 6 kB)
 * Native View Transitions, IntersectionObserver, SVG Sparkline Stroke Draw,
 * Spring Segmented Controls, and Alpine Field Steppers.
 * Strictly decoupled from 3D Map / Three.js / MapLibre chunks (see maps-gl.js).
 */

const REDUCED_MOTION = () =>
    typeof window !== 'undefined' &&
    window.matchMedia &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const SPINNER_SVG =
    '<svg class="animate-spin h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">' +
    '<circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2.5"></circle>' +
    '<path class="opacity-85" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>' +
    '</svg>';

/* =====================================================================
 * 1. Top Route Progress Beam (2px #0D5C46)
 * ===================================================================== */
function initRouteProgress() {
    let barWrap = document.getElementById('mbg-route-progress');
    if (!barWrap) {
        barWrap = document.createElement('div');
        barWrap.id = 'mbg-route-progress';
        barWrap.className = 'mbg-route-progress';
        barWrap.setAttribute('aria-hidden', 'true');
        barWrap.innerHTML = '<div class="mbg-route-progress-bar"></div>';
        document.body.prepend(barWrap);
    }

    const bar = barWrap.firstElementChild;
    let trickleTimer = null;
    let resetTimer = null;

    const reset = () => {
        clearInterval(trickleTimer);
        clearTimeout(resetTimer);
        barWrap.classList.remove('is-active');
        if (bar) bar.style.transform = 'scaleX(0)';
    };

    const start = () => {
        clearInterval(trickleTimer);
        clearTimeout(resetTimer);
        let progress = 0.28;
        barWrap.classList.add('is-active');
        if (bar) bar.style.transform = `scaleX(${progress})`;
        trickleTimer = window.setInterval(() => {
            progress = Math.min(0.88, progress + (0.9 - progress) * 0.18);
            if (bar) bar.style.transform = `scaleX(${progress.toFixed(3)})`;
        }, 160);
    };

    const done = () => {
        clearInterval(trickleTimer);
        if (bar) bar.style.transform = 'scaleX(1)';
        resetTimer = window.setTimeout(() => {
            barWrap.classList.remove('is-active');
            window.setTimeout(() => {
                if (bar) bar.style.transform = 'scaleX(0)';
            }, 200);
        }, 120);
    };

    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
        const link = e.target.closest?.('a[href]');
        if (!link) return;
        const href = link.getAttribute('href') || '';
        if (
            !href ||
            href.startsWith('#') ||
            href.startsWith('javascript:') ||
            link.hasAttribute('download') ||
            link.dataset.noProgress !== undefined ||
            (link.target && link.target !== '_self') ||
            href.includes('export-pdf') ||
            href.includes('export-excel')
        ) {
            return;
        }
        try {
            const url = new URL(link.href, window.location.origin);
            if (url.origin !== window.location.origin) return;
            if (url.href === window.location.href) return;
            start();
        } catch (_) {}
    });

    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;
        const form = e.target;
        if (!form || form.dataset?.noProgress !== undefined) return;
        if ((form.method || 'get').toLowerCase() === 'get' || form.dataset?.mbgConfirmed === '1' || !form.getAttribute('onsubmit')) {
            start();
        }
    });

    window.addEventListener('pageshow', reset);
    window.mbgRouteProgress = { start, done, reset };
}

/* =====================================================================
 * 2. Physical Spring Segmented Control (mbgSlidingPill)
 * ===================================================================== */
window.mbgSlidingPill = function (config = {}) {
    return {
        pillX: 0,
        pillY: 0,
        pillWidth: 0,
        pillHeight: 0,
        pillOpacity: 0,
        pillInstant: true,
        storageKey: config.key ? `mbg_slide_${config.key}` : null,
        activeIndex: -1,
        _ro: null,
        _resizeHandler: null,

        init() {
            this.$el.dataset.alpineSlidingManaged = '1';
            const items = this.getItems();
            this.activeIndex = items.findIndex((el) => el.dataset.active === 'true');
            if (this.activeIndex < 0) return;

            let prevIndex = null;
            if (this.storageKey) {
                try {
                    const raw = sessionStorage.getItem(this.storageKey);
                    if (raw !== null) {
                        const parsed = Number(raw);
                        if (Number.isInteger(parsed) && parsed >= 0 && parsed < items.length) {
                            prevIndex = parsed;
                        }
                    }
                } catch (_) {}
            }

            if (prevIndex !== null && prevIndex !== this.activeIndex && !REDUCED_MOTION()) {
                this.moveTo(items[prevIndex], true);
                requestAnimationFrame(() => {
                    requestAnimationFrame(() => {
                        this.moveTo(items[this.activeIndex], false);
                    });
                });
            } else {
                this.moveTo(items[this.activeIndex], true);
            }

            if (this.storageKey) {
                try {
                    sessionStorage.setItem(this.storageKey, String(this.activeIndex));
                } catch (_) {}
            }

            items.forEach((item, idx) => {
                item.addEventListener('click', () => {
                    this.activeIndex = idx;
                    this.moveTo(item, false);
                    if (this.storageKey) {
                        try {
                            sessionStorage.setItem(this.storageKey, String(idx));
                        } catch (_) {}
                    }
                });
            });

            this._resizeHandler = () => {
                const current = this.getItems()[this.activeIndex];
                if (current) this.moveTo(current, true);
            };
            window.addEventListener('resize', this._resizeHandler);

            if (typeof ResizeObserver !== 'undefined') {
                this._ro = new ResizeObserver(this._resizeHandler);
                this._ro.observe(this.$el);
            }
        },

        destroy() {
            if (this._resizeHandler) window.removeEventListener('resize', this._resizeHandler);
            if (this._ro) this._ro.disconnect();
        },

        getItems() {
            return Array.from(this.$el.querySelectorAll('[data-sliding-item]'));
        },

        moveTo(targetEl, immediate = false) {
            if (!targetEl) return;
            this.pillInstant = Boolean(immediate || REDUCED_MOTION());
            this.pillX = targetEl.offsetLeft;
            this.pillY = targetEl.offsetTop;
            this.pillWidth = targetEl.offsetWidth;
            this.pillHeight = targetEl.offsetHeight;
            this.pillOpacity = 1;

            if (this.pillInstant) {
                this.$nextTick(() => {
                    const pillEl = this.$refs.pill || this.$el.querySelector('[data-sliding-pill]');
                    pillEl?.getBoundingClientRect();
                    this.pillInstant = false;
                });
            }
        },

        pillStyle() {
            return [
                `width: ${this.pillWidth}px`,
                `height: ${this.pillHeight}px`,
                `transform: translate3d(${this.pillX}px, ${this.pillY}px, 0)`,
                `opacity: ${this.pillOpacity}`,
                this.pillInstant ? 'transition: none' : '',
            ]
                .filter(Boolean)
                .join('; ');
        },
    };
};

/* =====================================================================
 * 3. Dynamic Sticky Scroll-Shadow (Topbar & Table Headers)
 * ===================================================================== */
function initScrollShadows() {
    const targets = document.querySelectorAll('[data-scroll-shadow]');
    if (!targets.length) return;

    targets.forEach((el) => {
        const mode = el.dataset.scrollShadow || 'self';
        if (mode === 'window') {
            let ticking = false;
            const syncWindow = () => {
                el.classList.toggle('is-scrolled', window.scrollY > 4);
                ticking = false;
            };
            syncWindow();
            window.addEventListener(
                'scroll',
                () => {
                    if (!ticking) {
                        ticking = true;
                        requestAnimationFrame(syncWindow);
                    }
                },
                { passive: true }
            );
        } else {
            let ticking = false;
            const thead = el.querySelector('thead');
            const syncSelf = () => {
                const scrolled = el.scrollTop > 4;
                el.classList.toggle('is-scrolled', scrolled);
                if (thead) thead.classList.toggle('is-scrolled', scrolled);
                ticking = false;
            };
            syncSelf();
            el.addEventListener(
                'scroll',
                () => {
                    if (!ticking) {
                        ticking = true;
                        requestAnimationFrame(syncSelf);
                    }
                },
                { passive: true }
            );
        }
    });
}

/* =====================================================================
 * 4. Editorial Mask & Architectural Stagger Reveals
 * ===================================================================== */
function initRevealObserver() {
    const items = Array.from(document.querySelectorAll('[data-reveal], .sl-mask-reveal'));
    if (!items.length) return;

    if (REDUCED_MOTION() || typeof IntersectionObserver === 'undefined') {
        items.forEach((el) => el.classList.add('is-revealed'));
        return;
    }

    const groups = new Map();
    items.forEach((el) => {
        if (!el.hasAttribute('data-reveal')) return;
        const groupEl = el.closest('[data-reveal-group]') || document.body;
        const idx = groups.get(groupEl) ?? 0;
        const order = el.dataset.revealIndex !== undefined ? Number(el.dataset.revealIndex) : Math.min(idx, 6);
        el.style.setProperty('--reveal-order', String(order));
        groups.set(groupEl, idx + 1);
    });

    const revealEl = (el) => {
        if (!el.classList.contains('is-revealed')) {
            el.classList.add('is-revealed');
        }
    };

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    revealEl(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.03, rootMargin: '0px 0px -10px 0px' }
    );

    items.forEach((el) => {
        const rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight * 0.98) {
            requestAnimationFrame(() => revealEl(el));
        } else {
            observer.observe(el);
        }
    });

    window.setTimeout(() => {
        items.forEach((el) => {
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight + 160) {
                revealEl(el);
            }
        });
    }, 500);
}

/* =====================================================================
 * 5. Animated SVG Sparkline Stroke Draw, Counter Roll & Progress Fill
 * ===================================================================== */
function initSparklineDraw() {
    const lines = document.querySelectorAll('.sl-spark-line');
    if (!lines.length) return;

    const prepareAndDraw = (line) => {
        try {
            const len = typeof line.getTotalLength === 'function' ? Math.ceil(line.getTotalLength()) : 120;
            line.style.setProperty('--spark-len', String(Math.max(40, len)));
        } catch (_) {}
        requestAnimationFrame(() => {
            line.classList.add('is-drawn');
        });
    };

    if (REDUCED_MOTION() || typeof IntersectionObserver === 'undefined') {
        lines.forEach((l) => l.classList.add('is-drawn'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    prepareAndDraw(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.1 }
    );

    lines.forEach((l) => observer.observe(l));
}

function initCountUp() {
    const counters = document.querySelectorAll('.count-up');
    if (!counters.length) return;

    const reduced = REDUCED_MOTION();
    const formatVal = (val, decimals) =>
        val.toLocaleString('id-ID', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        });

    const animateCounter = (counter) => {
        if (counter.dataset.counted === '1') return;
        counter.dataset.counted = '1';

        const target = parseFloat(counter.getAttribute('data-target')) || 0;
        const decimals = parseInt(counter.getAttribute('data-decimals') || '0', 10);

        if (reduced || target === 0) {
            counter.textContent = formatVal(target, decimals);
            return;
        }

        const duration = 480;
        const startTime = performance.now();

        const tick = (now) => {
            const elapsed = now - startTime;
            const progress = Math.min(1, elapsed / duration);
            const eased = 1 - Math.pow(1 - progress, 4);
            const rawVal = target * eased;
            const displayVal = decimals > 0 ? Number(rawVal.toFixed(decimals)) : Math.round(rawVal);

            counter.textContent = formatVal(displayVal, decimals);

            if (progress < 1) {
                requestAnimationFrame(tick);
            } else {
                counter.textContent = formatVal(target, decimals);
            }
        };

        requestAnimationFrame(tick);
    };

    if (typeof IntersectionObserver === 'undefined' || reduced) {
        counters.forEach(animateCounter);
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    animateCounter(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.08 }
    );

    counters.forEach((c) => observer.observe(c));
}

function initProgressFills() {
    const bars = document.querySelectorAll('[data-progress-fill]');
    if (!bars.length) return;

    const fillBar = (bar) => {
        const raw = parseFloat(bar.getAttribute('data-progress-fill') || '0');
        const clamped = Math.max(0, Math.min(100, Number.isFinite(raw) ? raw : 0));
        bar.style.setProperty('--progress-target', (clamped / 100).toFixed(4));
        bar.classList.add('is-filled');
    };

    if (REDUCED_MOTION() || typeof IntersectionObserver === 'undefined') {
        bars.forEach(fillBar);
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    requestAnimationFrame(() => fillBar(entry.target));
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.08 }
    );

    bars.forEach((bar) => observer.observe(bar));
}

/* =====================================================================
 * 6. Morphing Submit Button (Double-Submit Prevention)
 * ===================================================================== */
function restoreMorphButtons() {
    document.querySelectorAll('form[data-mbg-submitting="1"]').forEach((form) => {
        delete form.dataset.mbgSubmitting;
    });
    document.querySelectorAll('button[data-mbg-orig-html]').forEach((btn) => {
        btn.innerHTML = btn.dataset.mbgOrigHtml;
        btn.disabled = false;
        btn.classList.remove('opacity-80', 'cursor-wait');
        delete btn.dataset.mbgOrigHtml;
    });
}

function initMorphForms() {
    document.addEventListener('submit', (e) => {
        if (e.defaultPrevented) return;
        const form = e.target;
        if (!form || form.tagName !== 'FORM') return;

        const method = (form.getAttribute('method') || 'get').toLowerCase();
        if (method === 'get' && form.dataset.morphSubmit === undefined) return;

        if (form.getAttribute('onsubmit')?.includes('mbgConfirmForm') && form.dataset.mbgConfirmed !== '1') {
            return;
        }

        if (form.dataset.mbgSubmitting === '1') {
            e.preventDefault();
            return;
        }

        const btn =
            (e.submitter && e.submitter.tagName === 'BUTTON' ? e.submitter : null) ||
            form.querySelector('button[type="submit"]:not([data-no-morph])');

        if (!btn || btn.dataset.noMorph !== undefined) return;

        form.dataset.mbgSubmitting = '1';
        if (!btn.dataset.mbgOrigHtml) {
            btn.dataset.mbgOrigHtml = btn.innerHTML;
        }

        const loadingText = btn.dataset.loadingText || 'Memproses...';
        btn.disabled = true;
        btn.classList.add('opacity-80', 'cursor-wait');
        btn.innerHTML = `${SPINNER_SVG}<span>${loadingText}</span>`;
    });

    window.addEventListener('pageshow', restoreMorphButtons);
}

/* =====================================================================
 * 7. Blur-Up Image Reveal & Camera/Gallery Photo Dropzone
 * ===================================================================== */
function initBlurUpImages() {
    const imgs = document.querySelectorAll('img.mbg-blur-up');
    imgs.forEach((img) => {
        if (img.dataset.alpineBlurManaged === '1') return;
        const markLoaded = () => img.classList.add('is-loaded');
        if (img.complete && img.naturalWidth > 0) {
            markLoaded();
        } else {
            img.addEventListener('load', markLoaded, { once: true });
            img.addEventListener('error', markLoaded, { once: true });
        }
    });
}

window.mbgPhotoDropzone = function () {
    return {
        isDragging: false,
        photoPreview: null,
        previewLoaded: false,
        fileName: '',
        fileSizeLabel: '',
        errorMessage: '',
        handleFileChange(event) {
            const file = event.target.files?.[0];
            this.processFile(file);
        },
        handleCameraChange(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            if (this.$refs.fileInput && typeof DataTransfer !== 'undefined') {
                const dt = new DataTransfer();
                dt.items.add(file);
                this.$refs.fileInput.files = dt.files;
            }
            this.processFile(file);
        },
        handleDrop(event) {
            this.isDragging = false;
            const file = event.dataTransfer?.files?.[0];
            if (!file) return;
            if (this.$refs.fileInput && typeof DataTransfer !== 'undefined') {
                const dt = new DataTransfer();
                dt.items.add(file);
                this.$refs.fileInput.files = dt.files;
            }
            this.processFile(file);
        },
        processFile(file) {
            this.errorMessage = '';
            if (!file) return;
            const allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
            if (file.type && !allowed.includes(file.type) && !file.type.startsWith('image/')) {
                this.errorMessage = 'Format berkas harus berupa gambar (PNG, JPG, atau WEBP).';
                this.clearFile();
                return;
            }
            if (file.size > 5 * 1024 * 1024) {
                this.errorMessage = 'Ukuran foto melebihi batas maksimal 5 MB.';
                this.clearFile();
                return;
            }
            if (this.photoPreview) URL.revokeObjectURL(this.photoPreview);
            this.previewLoaded = false;
            this.photoPreview = URL.createObjectURL(file);
            this.fileName = file.name;
            this.fileSizeLabel =
                file.size >= 1024 * 1024
                    ? `${(file.size / (1024 * 1024)).toFixed(2)} MB`
                    : `${Math.max(1, Math.round(file.size / 1024))} KB`;
        },
        clearFile() {
            if (this.photoPreview) URL.revokeObjectURL(this.photoPreview);
            this.photoPreview = null;
            this.previewLoaded = false;
            this.fileName = '';
            this.fileSizeLabel = '';
            if (this.$refs.fileInput) this.$refs.fileInput.value = '';
            if (this.$refs.cameraInput) this.$refs.cameraInput.value = '';
        },
    };
};

/* =====================================================================
 * 8. Integrated Field Numeric Quick Stepper (-10 / -1 / +1 / +10)
 * ===================================================================== */
window.mbgQuickStepper = function ({ value = 0, min = 0, max = null } = {}) {
    const clamp = (n) => {
        let next = Number.isFinite(n) ? Math.round(n) : (Number(min) || 0);
        if (min !== null && min !== undefined && next < min) next = min;
        if (max !== null && max !== undefined && next > max) next = max;
        return next;
    };

    return {
        val: value === '' || value === null || value === undefined ? '' : clamp(Number(value)),
        min: min ?? 0,
        max: max ?? null,
        step(delta) {
            const base = this.val === '' || this.val === null ? (Number(this.min) || 0) : Number(this.val);
            this.val = clamp(base + delta);
            this.$nextTick(() => {
                const input = this.$refs.input;
                if (input) {
                    input.value = String(this.val);
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        },
        setTo(target) {
            this.val = clamp(Number(target));
            this.$nextTick(() => {
                const input = this.$refs.input;
                if (input) {
                    input.value = String(this.val);
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        },
        syncFromInput(event) {
            const raw = event.target.value;
            if (raw === '') {
                this.val = '';
                return;
            }
            const parsed = Number(raw);
            if (Number.isFinite(parsed)) this.val = parsed;
        },
    };
};

window.mbgSidebarCollapsed = function () {
    try {
        return localStorage.getItem('mbg_sidebar_collapsed') === '1';
    } catch (_) {
        return false;
    }
};

window.mbgToggleSidebarCollapse = function (next) {
    const collapsed = typeof next === 'boolean' ? next : document.documentElement.dataset.sidebarCollapsed !== 'true';
    document.documentElement.dataset.sidebarCollapsed = collapsed ? 'true' : 'false';
    try {
        localStorage.setItem('mbg_sidebar_collapsed', collapsed ? '1' : '0');
    } catch (_) {}
    return collapsed;
};

document.addEventListener('DOMContentLoaded', () => {
    initRouteProgress();
    initScrollShadows();
    initRevealObserver();
    initSparklineDraw();
    initCountUp();
    initProgressFills();
    initMorphForms();
    initBlurUpImages();
});
