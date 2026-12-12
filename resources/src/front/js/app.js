/**
 * This file is part of Dixlase.
 *
 * Copyright (C) 2025 exc-D inc.
 * Website: https://exc-d.com
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

// =============================================================================
// Dixlase Default Theme - Main JavaScript Entry Point
// =============================================================================

// Alpine.js はコア（common/js/app.js）で読み込み済み
// テーマではグローバルの Alpine を使用する
const Alpine = window.Alpine;



// =============================================================================
// Alpine.js 外観モード関数
// =============================================================================

/**
 * Appearance mode for the front end.
 *
 * `defaultValue` is the theme setting ('0' auto / '1' light / '2' dark) and
 * acts as the default. When the front-end switcher is enabled
 * (`toggleEnabled`), a visitor can override it; that choice is kept in
 * localStorage under STORAGE_KEY and wins on every later page. While the
 * switcher is disabled the stored choice is ignored, so turning the switcher
 * off returns every visitor to the operator's mode. A stored choice is a
 * fixed value: picking the mode that matches today's setting does not follow
 * a later change of that setting.
 *
 * The same precedence is duplicated in the FOUC guard in layouts/app.blade.php,
 * which runs before Alpine and has to reach the same answer; keep the two in
 * step.
 */
window.APPEARANCE_STORAGE_KEY = 'dls-appearance-mode';

// How long the surface colours cross-fade when the appearance mode
// changes. Keep in step with `--dls-theme-fade` in style.scss.
window.APPEARANCE_FADE_MS = 300;

window.appearanceTheme = function (defaultValue, toggleEnabled = false) {
    return {
        theme: defaultValue,
        isDark: false,

        // The visitor's stored choice while the switcher is enabled, otherwise
        // the theme setting.
        resolveInitialTheme() {
            if (!toggleEnabled) {
                return defaultValue;
            }
            try {
                const stored = window.localStorage.getItem(window.APPEARANCE_STORAGE_KEY);
                if (stored === '0' || stored === '1' || stored === '2') {
                    return stored;
                }
            } catch (e) {
                // Private mode or blocked storage: fall back to the setting.
            }

            return defaultValue;
        },

        // Classes for <html>: `:class="rootClasses()"`
        rootClasses() {
            return this.isDark ? 'dark' : 'light';
        },

        applyTheme() {
            this.isDark = this.theme === '2' ||
                (this.theme === '0' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', this.isDark);
            document.documentElement.classList.toggle('light', !this.isDark);
        },

        // Timer that takes the cross-fade class off again.
        fadeTimer: null,

        // Turn the colour transition on for the length of one switch only.
        // The surface colours come from Tailwind utilities spread over every
        // section, so the universal selector is the only way to reach them
        // all — and a permanent `* { transition: color }` would slow down
        // every hover and fade the whole page in on first paint. Scoping it
        // to a class that lives for APPEARANCE_FADE_MS keeps it to the
        // switch itself.
        beginFade() {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }

            const root = document.documentElement;
            root.classList.add('dls-theme-switching');

            if (this.fadeTimer !== null) {
                window.clearTimeout(this.fadeTimer);
            }

            this.fadeTimer = window.setTimeout(() => {
                root.classList.remove('dls-theme-switching');
                this.fadeTimer = null;
            }, window.APPEARANCE_FADE_MS);
        },

        // Class string for one option button. Returned from a method rather
        // than composed in the directive, so the markup stays within what the
        // @alpinejs/csp build allows (no expressions in attributes).
        optionClass(value) {
            return this.theme === value
                ? 'dls-appearance-option is-active'
                : 'dls-appearance-option';
        },

        // aria-pressed wants the string 'true'/'false'.
        optionPressed(value) {
            return this.theme === value ? 'true' : 'false';
        },

        // True for the mode in effect. Drives which icon the corner
        // placement's collapsed trigger shows — a method rather than an
        // expression in the attribute, for the same reason optionClass() is
        // one.
        isCurrent(value) {
            return this.theme === value;
        },

        // ---------------------------------------------------------------
        // Corner placement (partials/appearance-float.blade.php)
        //
        // Below 768px the control is one trigger that opens the three
        // options; from 768px up the options are always visible and the
        // trigger is display:none. Only the open state lives here — the
        // media query in style.scss decides what `is-open` means — so a
        // `true` left over from before a resize cannot show a collapsed
        // control on a desktop width, and nothing writes an inline
        // `display` that the breakpoint would be unable to undo.
        // ---------------------------------------------------------------
        floatOpen: false,

        floatOpenClass() {
            return this.floatOpen ? 'is-open' : '';
        },

        // aria-expanded wants the string 'true'/'false'.
        floatExpanded() {
            return this.floatOpen ? 'true' : 'false';
        },

        toggleFloat() {
            this.floatOpen = !this.floatOpen;
        },

        closeFloat() {
            this.floatOpen = false;
        },

        // Called by both switchers.
        setTheme(value) {
            if (value !== '0' && value !== '1' && value !== '2') {
                return;
            }

            this.theme = value;

            try {
                window.localStorage.setItem(window.APPEARANCE_STORAGE_KEY, value);
            } catch (e) {
                // Storage unavailable: the choice still applies to this page.
            }

            // Collapse the corner placement after a pick. On a phone it
            // covers part of the page while open, and the choice has been
            // made; above the breakpoint the stylesheet keeps the options
            // visible regardless, so this is a no-op there.
            this.floatOpen = false;

            this.beginFade();
            this.applyTheme();
        },

        init() {
            this.theme = this.resolveInitialTheme();
            this.applyTheme();

            // Follow the OS only while on auto. The listener stays attached for
            // the life of the page because the visitor can switch back to auto.
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
                if (this.theme === '0') {
                    this.beginFade();
                    this.applyTheme();
                }
            });
        }
    }
};


/**
 * How far the page has to be scrolled before back-to-top appears, in pixels.
 *
 * Below this the control would point at a destination already on screen, and
 * a page shorter than the threshold never shows it at all.
 */
const BACK_TO_TOP_AFTER = 300;

/**
 * Back to the top of the page.
 *
 * Registered on `alpine:init` rather than at module scope: this file is
 * loaded before core's bundle, which is what defines and starts Alpine, so
 * `window.Alpine` does not exist yet when this module is evaluated.
 *
 * Registered through `Alpine.data()` and referenced by name from the markup,
 * which is what the `@alpinejs/csp` build requires — there is no `x-data`
 * object literal to evaluate.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('backToTop', () => ({
        shown: false,

        init() {
            this.sync();
            window.addEventListener('scroll', () => this.sync(), { passive: true });
        },

        sync() {
            this.shown = window.scrollY > BACK_TO_TOP_AFTER;
        },

        toTop() {
            // `scroll-smooth` on <html> would animate this anyway, so ask
            // explicitly and make the exception explicit with it: a visitor
            // who has asked for reduced motion gets the jump, not the ride.
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
        },
    }));
});

/**
 * Delay before a desktop dropdown closes once the pointer leaves it, so a
 * pointer that crosses the gap between trigger and panel does not close it.
 */
const DROPDOWN_CLOSE_DELAY = 150;

/**
 * Space kept between a dropdown panel and the edge of the viewport, in pixels.
 */
const DROPDOWN_EDGE_MARGIN = 8;

/**
 * Room reserved around the desktop navigation before the header falls back to
 * the hamburger menu, in pixels.
 */
const HEADER_NAV_PADDING = 64;

/**
 * Components for the strict Alpine build (#166).
 *
 * The `@alpinejs/csp` build resolves a name only in Alpine's own scope and
 * parses no methods or arrow functions inside an `x-data` literal, so each
 * component is registered here and referenced by name from the markup.
 * Registered on `alpine:init` for the same reason as `backToTop` above.
 */
document.addEventListener('alpine:init', () => {
    // `x-data="appearanceTheme('0', false)"` on <html>. The window factory
    // stays for anything else that calls it.
    window.Alpine.data('appearanceTheme', (defaultValue, toggleEnabled = false) =>
        window.appearanceTheme(defaultValue, toggleEnabled));

    // The site header: the mobile menu, and the switch to the hamburger
    // when the desktop navigation does not fit.
    window.Alpine.data('siteHeader', () => ({
        mobileMenuOpen: false,
        forceHamburger: false,
        resizeObserver: null,
        debounceTimer: null,

        init() {
            this.$nextTick(() => {
                const nav = this.$refs.desktopNav;
                const container = this.$refs.navContainer;
                if (!nav || !container) return;
                this.checkOverflow(nav, container);
                this.resizeObserver = new ResizeObserver(() => {
                    clearTimeout(this.debounceTimer);
                    this.debounceTimer = setTimeout(() => {
                        this.checkOverflow(nav, container);
                    }, 100);
                });
                this.resizeObserver.observe(container);
            });
        },

        checkOverflow(nav, container) {
            const wasHidden = nav.offsetParent === null;
            if (wasHidden) {
                nav.style.position = 'absolute';
                nav.style.visibility = 'hidden';
                nav.style.display = 'flex';
            }
            const logo = this.$refs.logo;
            const extras = this.$refs.navExtras;
            const logoWidth = logo ? logo.offsetWidth : 0;
            const extrasWidth = extras ? extras.offsetWidth : 0;
            const available = container.offsetWidth - logoWidth - extrasWidth - HEADER_NAV_PADDING;
            this.forceHamburger = nav.scrollWidth > available;
            if (wasHidden) {
                nav.style.position = '';
                nav.style.visibility = '';
                nav.style.display = '';
            }
        },

        toggleMobileMenu() {
            this.mobileMenuOpen = ! this.mobileMenuOpen;
        },

        closeMobileMenu() {
            this.mobileMenuOpen = false;
        },

        // The desktop navigation and its extras give way to the hamburger.
        hiddenWhenHamburger() {
            return this.forceHamburger ? '!hidden' : '';
        },

        // The hamburger button shows on desktop too once the navigation
        // does not fit.
        shownWhenHamburger() {
            return this.forceHamburger ? '!flex' : '';
        },

        // The drawer and its backdrop are mobile-only unless the hamburger
        // has taken over on desktop.
        drawerClasses() {
            return this.forceHamburger ? '' : 'lg:hidden';
        },

        destroy() {
            if (this.resizeObserver) this.resizeObserver.disconnect();
            clearTimeout(this.debounceTimer);
        },
    }));

    // One desktop dropdown: opens on hover or focus, closes a moment after
    // the pointer leaves, and keeps its panel inside the viewport.
    window.Alpine.data('headerDropdown', () => ({
        open: false,
        timer: null,

        init() {
            this.$watch('open', (value) => {
                if (value) this.$nextTick(() => this.fitPanel());
            });
        },

        show() {
            clearTimeout(this.timer);
            this.open = true;
        },

        hideSoon() {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => {
                this.open = false;
            }, DROPDOWN_CLOSE_DELAY);
        },

        hide() {
            this.open = false;
        },

        toggle() {
            this.open = ! this.open;
        },

        chevronClasses() {
            return this.open ? 'rotate-180' : '';
        },

        // Keyboard users tabbing out of the panel close it.
        hideIfFocusLeft() {
            const panel = this.$refs.panel;
            if (panel && !panel.contains(document.activeElement)) this.open = false;
        },

        refit() {
            if (this.open) this.fitPanel();
        },

        fitPanel() {
            const panel = this.$refs.panel;
            if (!panel) return;
            // Default: aligned to the right edge of the trigger.
            panel.style.right = '0';
            panel.style.left = 'auto';
            const rect = panel.getBoundingClientRect();
            const viewportWidth = window.innerWidth;
            if (rect.left < DROPDOWN_EDGE_MARGIN) {
                // Overflows on the left: a negative right offset moves it right.
                panel.style.right = `${-(DROPDOWN_EDGE_MARGIN - rect.left)}px`;
            } else if (rect.right > viewportWidth - DROPDOWN_EDGE_MARGIN) {
                // Overflows on the right: a positive right offset moves it left.
                panel.style.right = `${rect.right - (viewportWidth - DROPDOWN_EDGE_MARGIN)}px`;
            }
        },
    }));

    // One group of the mobile drawer, at either level: expands and
    // collapses its children.
    window.Alpine.data('drawerAccordion', () => ({
        expanded: false,

        toggle() {
            this.expanded = ! this.expanded;
        },

        chevronClasses() {
            return this.expanded ? 'rotate-180' : '';
        },
    }));

    // The hero's background video: shown only once playback has started,
    // so a browser that refuses autoplay keeps the still background.
    window.Alpine.data('heroVideo', () => ({
        videoPlaying: false,

        play() {
            const video = this.$refs.heroVideo;
            if (!video) return;
            video.play()
                .then(() => {
                    this.videoPlaying = true;
                })
                .catch(() => {});
        },
    }));
});

/**
 * 外部リンクに target="_blank" を自動追加
 */
function initExternalLinks() {
    const links = document.querySelectorAll('a[href^="http"]');

    links.forEach(link => {
        const url = new URL(link.href);

        // 外部リンクの場合
        if (url.hostname !== window.location.hostname) {
            link.setAttribute('target', '_blank');
            link.setAttribute('rel', 'noopener noreferrer');
        }
    });
}

/**
 * 画像の遅延読み込み
 */
function initLazyLoading() {
    if ('loading' in HTMLImageElement.prototype) {
        // ネイティブ lazy loading をサポート
        const images = document.querySelectorAll('img[data-src]');
        images.forEach(img => {
            img.src = img.dataset.src;
            img.removeAttribute('data-src');
        });
    } else {
        // Intersection Observer でフォールバック
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.removeAttribute('data-src');
                    observer.unobserve(img);
                }
            });
        });

        const images = document.querySelectorAll('img[data-src]');
        images.forEach(img => imageObserver.observe(img));
    }
}

/**
 * ページ読み込み時の初期化
 */
document.addEventListener('DOMContentLoaded', () => {
    initExternalLinks();
    initLazyLoading();

    console.log('Dixlase Default Theme Loaded');
});

// Alpine.js はコア側で既に起動済みのため、ここでは起動しない
// （common/js/app.js で Alpine.start() が呼ばれている）

// Sentinel marker for theme update verification. The sandbox greps for this
// string in the built resources/assets/js/app.js to confirm that a theme
// update actually replaces the built front-end assets, not just theme.json
// and the source tree.
//
// v0.1.4 (the baseline) ships no marker at all, so the assertion pair is
// "absent before the update, present after it" — and rolling back restores
// the v0.1.4 build, which makes the marker disappear again rather than
// revert to an older value. Harmless in production.
window.DixlaseOnePage = window.DixlaseOnePage || {};
window.DixlaseOnePage.buildMarker = 'DIXLASE_ONEPAGE_BUILD_MARKER:0.1.5';
