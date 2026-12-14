<?php

/**
 * This file is part of Dixlase OnePage.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * Dixlase OnePage is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU General Public License version 3 or later, as published
 *       by the Free Software Foundation; or
 *
 *   (b) a commercial license agreement obtained from exc-D inc.
 *
 * Unless you have entered into a commercial license agreement, this
 * file is governed by the GPL terms below.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

use Themes\DixlaseOnePage\App\Models\ThemeSetting;

if (! function_exists('dls_onepage_primary_setting')) {
    /**
     * The primary-locale value of a theme setting.
     *
     * Normally the stored one. While the theme settings screen is
     * previewing values the operator has not saved, the posted value stands
     * in for it, so typing in the form is reflected in the preview.
     *
     * Deliberately the *primary* value and nothing more: a translation for
     * the locale being previewed still wins, exactly as it does on the live
     * page. Editing the primary field of a setting that the viewed locale
     * translates changes neither, which is the truth about that page.
     *
     * A lookup that fails (the settings table missing or unreachable) reads
     * as "not set", as dls_onepage_localized_setting() already treats it:
     * every caller has a default for null, so the page renders without the
     * value instead of failing.
     */
    function dls_onepage_primary_setting(string $key): ?string
    {
        $override = \Themes\DixlaseOnePage\App\Providers\DixlaseOnePageServiceProvider::PREVIEW_SETTINGS;

        if (app()->bound($override)) {
            $values = (array) app($override);
            if (array_key_exists($key, $values)) {
                return $values[$key] === null ? null : (string) $values[$key];
            }
        }

        try {
            $stored = ThemeSetting::getValue($key);
        } catch (\Throwable) {
            return null;
        }

        return $stored === null ? null : (string) $stored;
    }
}

if (! function_exists('dls_onepage_localized_setting')) {
    /**
     * Read a translatable DixlaseOnePage theme setting in the current locale.
     *
     * Lookup chain:
     *
     *   1. The bound `SingletonTranslationResolver` for the current
     *      locale (anchored on
     *      `(translatable_type='dixlase-onepage:settings', translatable_id=1)`)
     *   2. Same resolver for the site's default locale
     *   3. The primary value from `thm_dixlase_onepage_settings`
     *
     * On a single-language site steps 1 and 2 are skipped because no
     * resolver is bound, and the helper returns the primary value
     * directly.
     *
     * Intended fields: hero_main_title, hero_sub_title, hero_button_text,
     * hero_button_secondary_text. Callers outside this set get the
     * primary value via the same path.
     */
    function dls_onepage_localized_setting(string $key): ?string
    {
        try {
            // Step 0: when the current locale equals the provider's
            // primary locale (derived from the `default_locale` theme
            // setting, falling back to the site default when 'auto' or
            // unset), skip the resolver entirely — the primary IS the
            // value for that locale. This also avoids the empty-row
            // trap when the operator opens a primary-locale tab in the
            // central translation manager and saves it blank.
            try {
                $primaryLocale = (new \Themes\DixlaseOnePage\App\Multilingual\DixlaseOnePageSettingsProvider())->getPrimaryLocale();
            } catch (\Throwable) {
                $primaryLocale = null;
            }
            if ($primaryLocale !== null && $primaryLocale === app()->getLocale()) {
                $primary = dls_onepage_primary_setting($key);

                return $primary === null ? null : (string) $primary;
            }

            if (app()->bound(\App\Contracts\Multilingual\SingletonTranslationResolver::class)) {
                /** @var \App\Contracts\Multilingual\SingletonTranslationResolver $resolver */
                $resolver = app(\App\Contracts\Multilingual\SingletonTranslationResolver::class);

                // Treat an empty string the same as "no translation". The
                // central translation manager UI stores every field of a
                // locale row even when the operator leaves them blank, so
                // a brand-new locale tab saves `""` for each field on
                // first save. Without this guard, the helper would return
                // `""` and the blade would render an empty hero block
                // instead of falling back to the primary value.
                $value = $resolver->resolve('dixlase-onepage:settings', $key, app()->getLocale());
                if ($value !== null && $value !== '') {
                    return (string) $value;
                }

                try {
                    $siteDefault = \App\Helpers\LocaleHelper::getSiteDefaultLocale();
                } catch (\Throwable) {
                    $siteDefault = null;
                }

                if (is_string($siteDefault) && $siteDefault !== app()->getLocale()) {
                    $value = $resolver->resolve('dixlase-onepage:settings', $key, $siteDefault);
                    if ($value !== null && $value !== '') {
                        return (string) $value;
                    }
                }
            }

            $primary = dls_onepage_primary_setting($key);

            return $primary === null ? null : (string) $primary;
        } catch (\Throwable) {
            // Defensive: never let a translation lookup break the page.
            try {
                $primary = dls_onepage_primary_setting($key);

                return $primary === null ? null : (string) $primary;
            } catch (\Throwable) {
                return null;
            }
        }
    }
}

if (! function_exists('dls_onepage_appearance_options')) {
    /**
     * The appearance switcher's three modes, in display order.
     *
     * Single source of truth for the stored value, the label and the icon
     * of each mode. Both placements read it: the option group rendered by
     * `partials/appearance-toggle.blade.php`, and the collapsed trigger of
     * the corner placement, which needs the icons on their own so it can
     * show the mode in effect.
     *
     * Keys are the stored values, matching `appearance_mode` and the
     * `dls-appearance-mode` localStorage entry ('0' auto / '1' light /
     * '2' dark). Labels resolve at call time so they follow the request's
     * locale.
     *
     * @return array<string, array{label: string, icon: string}>
     */
    function dls_onepage_appearance_options(): array
    {
        return [
            '0' => ['label' => __('themes::theme.appearance.auto'),  'icon' => 'fa-circle-half-stroke'],
            '1' => ['label' => __('themes::theme.appearance.light'), 'icon' => 'fa-sun'],
            '2' => ['label' => __('themes::theme.appearance.dark'),  'icon' => 'fa-moon'],
        ];
    }
}

/*
 * The narrowest and widest custom hero height, as a percentage of the window.
 *
 * Below the floor the height stops deciding the hero's size — the text inside
 * runs to roughly 260-340px on a desktop, taller than that on most screens, so
 * the slider would appear to do nothing. Above the ceiling it is not
 * meaningfully different from the full-screen mode, which additionally
 * subtracts the admin bar and pins an exact height; the gap is what makes the
 * two modes mean different things.
 *
 * Enforced twice: on the slider, and in UpdateThemeSettingsRequest. The
 * slider's bounds are a convenience, not a guarantee.
 */
if (! defined('DLS_ONEPAGE_HERO_HEIGHT_MIN')) {
    define('DLS_ONEPAGE_HERO_HEIGHT_MIN', 20);
}

if (! defined('DLS_ONEPAGE_HERO_HEIGHT_MAX')) {
    define('DLS_ONEPAGE_HERO_HEIGHT_MAX', 90);
}

/** The custom height a site gets before it has moved the slider. */
if (! defined('DLS_ONEPAGE_HERO_HEIGHT_DEFAULT')) {
    define('DLS_ONEPAGE_HERO_HEIGHT_DEFAULT', 55);
}

if (! function_exists('dls_onepage_hero_mode')) {
    /**
     * The hero height mode: 'none', 'custom' or 'full'.
     *
     * Anything unrecognised reads as 'full', which is both the default and
     * what every site had before this setting existed.
     */
    function dls_onepage_hero_mode(): string
    {
        $mode = (string) (dls_onepage_primary_setting('hero_height') ?? 'full');

        return in_array($mode, ['none', 'custom', 'full'], true) ? $mode : 'full';
    }
}

if (! function_exists('dls_onepage_hero_enabled')) {
    /**
     * Whether the page renders a hero at all.
     *
     * Read by the two views that include the hero partial rather than by the
     * partial itself, on purpose: a site that overrides
     * `partials/hero.blade.php` under `custom/` replaces it wholesale, and a
     * check living inside the partial would be lost with it. Gating the
     * include means "no hero" works even where the partial has been forked.
     */
    function dls_onepage_hero_enabled(): bool
    {
        return dls_onepage_hero_mode() !== 'none';
    }
}

if (! function_exists('dls_onepage_hero_background_dimmed')) {
    /**
     * Whether the hero lays its translucent layer over the background image
     * or video (#167).
     *
     * On unless the setting is exactly '0', so a site that has never set it
     * keeps the look it always had.
     */
    function dls_onepage_hero_background_dimmed(): bool
    {
        return (string) (dls_onepage_primary_setting('hero_background_dim') ?? '1') !== '0';
    }
}

if (! function_exists('dls_onepage_hex_setting')) {
    /**
     * Read a theme setting that has to be a 6-digit hex colour, or null.
     *
     * The shape is checked on read, not only on save. A value that reaches a
     * stylesheet cannot be trusted to the form that normally writes it: the
     * row may have been written by hand, by a seeder, or by a release that
     * predates the validation rule.
     */
    function dls_onepage_hex_setting(string $key): ?string
    {
        $value = (string) dls_onepage_primary_setting($key);

        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1 ? $value : null;
    }
}

if (! function_exists('dls_onepage_hero_text_color')) {
    /**
     * The colours the operator chose for one of the hero texts, or null when
     * the theme's own colour classes are to stay (#169).
     *
     * `$setting` is the text's setting prefix -- 'hero_main_title' or
     * 'hero_sub_title'. The return is
     * `['light' => '#rrggbb', 'dark' => '#rrggbb']`, the dark value falling
     * back to the light one when it was left empty, which is the rule the
     * hero gradient's dark colour already follows.
     *
     * Null whenever the mode is not exactly 'custom' or the light value is
     * not a hex colour, so the default is what a site gets from anything
     * unexpected -- and what every site that has never touched these keys
     * gets, byte for byte.
     */
    function dls_onepage_hero_text_color(string $setting): ?array
    {
        if ((string) dls_onepage_primary_setting($setting.'_color_mode') !== 'custom') {
            return null;
        }

        $light = dls_onepage_hex_setting($setting.'_color');

        if ($light === null) {
            return null;
        }

        return [
            'light' => $light,
            'dark' => dls_onepage_hex_setting($setting.'_color_dark') ?? $light,
        ];
    }
}

if (! function_exists('dls_onepage_hero_custom_height')) {
    /**
     * The stored custom height, clamped to the bounds above.
     *
     * Clamped on read as well as on save, so a row written before the bounds
     * existed — or written by hand — cannot produce a hero taller than the
     * window.
     */
    function dls_onepage_hero_custom_height(): int
    {
        $stored = dls_onepage_primary_setting('hero_height_custom');

        $value = is_numeric($stored) ? (int) $stored : DLS_ONEPAGE_HERO_HEIGHT_DEFAULT;

        return max(DLS_ONEPAGE_HERO_HEIGHT_MIN, min(DLS_ONEPAGE_HERO_HEIGHT_MAX, $value));
    }
}

if (! function_exists('dls_onepage_hero_height_class')) {
    /**
     * The Tailwind class that gives the hero section its height.
     *
     * Full screen keeps an exact height and subtracts the admin bar when one
     * is shown: that mode means "one viewport", and the arithmetic is what
     * makes it exactly that. The comment in partials/hero.blade.php explains
     * why exact rather than minimum — the flex layout below absorbs the
     * remainder, which is what keeps text and image inside the screen
     * together.
     *
     * Empty for a custom height, which is a declaration rather than a class;
     * see dls_onepage_hero_height_style().
     */
    function dls_onepage_hero_height_class(): string
    {
        if (dls_onepage_hero_mode() === 'custom') {
            return '';
        }

        $hasAdminBar = app(\App\Services\Auth\SignedInMemberResolver::class)->check();

        return $hasAdminBar ? 'h-[calc(100vh-3rem)]' : 'h-screen';
    }
}

if (! function_exists('dls_onepage_hero_height_style')) {
    /**
     * The inline height declaration for a custom hero, or an empty string.
     *
     * A declaration rather than a Tailwind class on purpose. `min-h-[55vh]`
     * assembled from a stored number is invisible to Tailwind's scanner —
     * it reads source files, not the values a site happens to hold — so the
     * utility would simply not be in the emitted CSS and the hero would have
     * no height at all. Safelisting all 15 steps would work and would put 15
     * unused rules in every site's stylesheet. The value is data, so it goes
     * where data goes.
     *
     * A *minimum*, not an exact height. The exact height the full-screen
     * mode uses exists to pin the hero to one viewport; there is no single
     * screen to stay inside here, and the section is `overflow-hidden`, so
     * an exact 30% would cut a two-line title off on a laptop. As a minimum,
     * the chosen height is what nearly every screen shows and a short one
     * grows to fit rather than clipping. The admin bar is not subtracted for
     * the same reason — this mode is not trying to fill the screen.
     */
    function dls_onepage_hero_height_style(): string
    {
        if (dls_onepage_hero_mode() !== 'custom') {
            return '';
        }

        return 'min-height: '.dls_onepage_hero_custom_height().'vh;';
    }
}

if (! function_exists('dls_onepage_sns_services')) {
    /**
     * Every social service the theme knows, keyed by its stored slug.
     *
     * One catalogue for the footer and for the settings form. They used to
     * hold a list each and had already drifted: the footer opened with
     * Facebook, X, Instagram and the settings form with Instagram, X,
     * Facebook, so the order an operator filled the fields in was not the
     * order a visitor saw.
     *
     * `solid` marks a mark that is a filled shape (circle, badge, tab) and so
     * takes the 28px visual correction rather than the 32px line-art size;
     * the container shapes are part of the mark and must not be stripped.
     * `prefix` is what the settings form shows before the username box.
     *
     * The order here is the display order a site gets before anyone drags
     * anything, and it is the footer's previous order on purpose — an
     * existing site's footer must not rearrange itself on upgrade.
     *
     * @return array<string, array{label: string, icon: string, solid: bool, prefix: string}>
     */
    function dls_onepage_sns_services(): array
    {
        return [
            'facebook' => ['label' => 'Facebook', 'icon' => 'fa-facebook', 'solid' => false, 'prefix' => 'facebook.com/'],
            'x' => ['label' => 'X (Twitter)', 'icon' => 'fa-x-twitter', 'solid' => false, 'prefix' => 'x.com/'],
            'instagram' => ['label' => 'Instagram', 'icon' => 'fa-instagram', 'solid' => false, 'prefix' => 'instagram.com/'],
            'tiktok' => ['label' => 'TikTok', 'icon' => 'fa-tiktok', 'solid' => false, 'prefix' => 'tiktok.com/@'],
            'bluesky' => ['label' => 'Bluesky', 'icon' => 'fa-bluesky', 'solid' => false, 'prefix' => 'bsky.app/profile/'],
            'threads' => ['label' => 'Threads', 'icon' => 'fa-threads', 'solid' => false, 'prefix' => 'threads.net/@'],
            'linkedin' => ['label' => 'LinkedIn', 'icon' => 'fa-linkedin', 'solid' => true, 'prefix' => 'linkedin.com/in/'],
            'youtube' => ['label' => 'YouTube', 'icon' => 'fa-youtube', 'solid' => true, 'prefix' => 'youtube.com/@'],
            'pinterest' => ['label' => 'Pinterest', 'icon' => 'fa-pinterest', 'solid' => true, 'prefix' => 'pinterest.com/'],
            'discord' => ['label' => 'Discord', 'icon' => 'fa-discord', 'solid' => false, 'prefix' => 'discord.gg/'],
            'github' => ['label' => 'GitHub', 'icon' => 'fa-github', 'solid' => true, 'prefix' => 'github.com/'],
        ];
    }
}

if (! function_exists('dls_onepage_sns_order')) {
    /**
     * The service slugs in the order the operator arranged them.
     *
     * Built from the stored order rather than trusted as it stands, because
     * the stored value outlives the catalogue. A slug that is no longer a
     * service is dropped, a repeated one counts once, and — the part that
     * matters — **a service the catalogue has gained since the operator last
     * saved is appended rather than lost**. A theme that adds a service must
     * not make it invisible to every site that had already saved an order.
     *
     * With nothing stored this is the catalogue's own order, so a site that
     * never touches the setting renders exactly as it did before it existed.
     *
     * @return array<int, string>
     */
    function dls_onepage_sns_order(): array
    {
        $services = dls_onepage_sns_services();
        $stored = (string) (dls_onepage_primary_setting('sns_links_order') ?? '');

        $ordered = [];
        foreach (explode(',', $stored) as $slug) {
            $slug = trim($slug);
            if ($slug !== '' && isset($services[$slug]) && ! in_array($slug, $ordered, true)) {
                $ordered[] = $slug;
            }
        }

        foreach (array_keys($services) as $slug) {
            if (! in_array($slug, $ordered, true)) {
                $ordered[] = $slug;
            }
        }

        return $ordered;
    }
}

/**
 * The stored value that means "core's front page content" — the default, and
 * what every fallback lands on.
 *
 * It mirrors `App\Services\Front\FrontPageBodyResolver::BODY_CORE` and is
 * written out as a literal on purpose: the helpers below have to read the
 * setting on a core that predates the contract, where that class does not
 * exist. A unit test asserts the two agree wherever the class is present, so
 * the duplication cannot drift silently.
 */
if (! defined('DLS_ONEPAGE_FRONT_PAGE_BODY_CORE')) {
    define('DLS_ONEPAGE_FRONT_PAGE_BODY_CORE', 'core');
}

/**
 * Where a front page body is being rendered: the live page, or the theme
 * settings preview.
 *
 * Mirrors `FrontPageBodyProviderInterface::SURFACE_FRONT` / `SURFACE_PREVIEW`,
 * as literals and for the same reason as the constant above: the two views
 * that render the body name a surface, and naming a constant on an interface
 * that an older core does not ship is a fatal error at compile time, not a
 * graceful fallback. The same unit test pins them to core's values.
 */
if (! defined('DLS_ONEPAGE_FRONT_PAGE_SURFACE_FRONT')) {
    define('DLS_ONEPAGE_FRONT_PAGE_SURFACE_FRONT', 'front');
}

if (! defined('DLS_ONEPAGE_FRONT_PAGE_SURFACE_PREVIEW')) {
    define('DLS_ONEPAGE_FRONT_PAGE_SURFACE_PREVIEW', 'preview');
}

if (! function_exists('dls_onepage_front_page_body_choice')) {
    /**
     * The stored front page body choice.
     *
     * Either DLS_ONEPAGE_FRONT_PAGE_BODY_CORE or a provider choice as the
     * core resolver composes it. Nothing stored, or an empty row, reads as
     * core's front page content — what every site rendered before this
     * setting existed.
     *
     * Read through dls_onepage_primary_setting(), so the theme settings
     * preview reflects a choice the operator has not saved yet.
     */
    function dls_onepage_front_page_body_choice(): string
    {
        $stored = dls_onepage_primary_setting('front_page_body');

        return ($stored === null || $stored === '')
            ? DLS_ONEPAGE_FRONT_PAGE_BODY_CORE
            : $stored;
    }
}

if (! function_exists('dls_onepage_front_page_body_resolver')) {
    /**
     * Core's front page body resolver, or null where this core has none.
     *
     * The contract arrived in core 0.2.18 and `requires.dixlase` is not
     * enforced at install time (Dixlase/dixlase-core#473), so this theme can
     * be running on a core without it. Null here means every caller falls
     * back to core's front page content rather than fataling on a missing
     * class — the one failure mode that would take a front page down.
     */
    function dls_onepage_front_page_body_resolver(): ?\App\Services\Front\FrontPageBodyResolver
    {
        if (! class_exists(\App\Services\Front\FrontPageBodyResolver::class)) {
            return null;
        }

        try {
            return app(\App\Services\Front\FrontPageBodyResolver::class);
        } catch (\Throwable) {
            return null;
        }
    }
}

if (! function_exists('dls_onepage_front_page_body_groups')) {
    /**
     * The body choices on offer, grouped by the plugin that offers them, for
     * the chooser in the theme settings sidebar.
     *
     * Empty when no plugin provides a body, or when this core has no
     * resolver. The chooser then offers core's front page content alone,
     * which is the correct and complete set of choices for such a site.
     *
     * @return array<string, array{label: string, choices: array<string, string>}>
     */
    function dls_onepage_front_page_body_groups(): array
    {
        $resolver = dls_onepage_front_page_body_resolver();

        if ($resolver === null) {
            return [];
        }

        try {
            return $resolver->groupedBodies();
        } catch (\Throwable $e) {
            report($e);

            return [];
        }
    }
}

if (! function_exists('dls_onepage_front_page_body')) {
    /**
     * The front page body a plugin supplies, or null to render core's front
     * page content as before.
     *
     * Null covers every way a choice can fail to produce a body, so the two
     * views that render the front page have one case to handle: nothing is
     * stored, this core has no resolver, the plugin named is gone or
     * disabled, it declined the id, or it threw.
     *
     * **A provider that throws is caught here.** The resolver answers null for
     * the failures it can see, but a third-party render is arbitrary code, and
     * an exception escaping it would blank the front page — the one outcome
     * this setting must not be able to cause. The exception is reported, so it
     * is not swallowed silently, and the page falls back.
     *
     * `showHeading` is false whenever the hero is enabled, because the hero
     * already carries the page heading and a body that printed its own would
     * give the page two `<h1>`s. With the hero off, the body is the top of the
     * page and prints its own.
     *
     * @param  string  $surface  DLS_ONEPAGE_FRONT_PAGE_SURFACE_FRONT or
                                 DLS_ONEPAGE_FRONT_PAGE_SURFACE_PREVIEW
     */
    function dls_onepage_front_page_body(
        string $surface = DLS_ONEPAGE_FRONT_PAGE_SURFACE_FRONT
    ): ?\App\DTO\Front\FrontPageBodyResult {
        $choice = dls_onepage_front_page_body_choice();

        if ($choice === DLS_ONEPAGE_FRONT_PAGE_BODY_CORE) {
            return null;
        }

        $resolver = dls_onepage_front_page_body_resolver();

        if ($resolver === null) {
            return null;
        }

        try {
            return $resolver->render($choice, new \App\DTO\Front\FrontPageBodyContext(
                surface: $surface,
                locale: app()->getLocale(),
                page: dls_onepage_front_page_body_page(),
                showHeading: ! dls_onepage_hero_enabled(),
                siteId: dls_onepage_current_site_id(),
            ));
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}

if (! function_exists('dls_onepage_front_page_body_page')) {
    /**
     * The page number a paginated body should render, from `?page=`.
     *
     * The front page is served at `/`, so a provider's own paginator produces
     * `/?page=2` with nothing to configure — decided with the maintainer
     * rather than giving the theme a path of its own. Anything below 1 reads
     * as the first page.
     */
    function dls_onepage_front_page_body_page(): int
    {
        try {
            $page = (int) request()->query('page', 1);
        } catch (\Throwable) {
            return 1;
        }

        return max(1, $page);
    }
}

if (! function_exists('dls_onepage_current_site_id')) {
    /**
     * The current site id, or null where there is no site context.
     *
     * Passed to a provider so a body can be resolved per site. Null rather
     * than a guess when the context cannot be resolved — in the admin
     * preview, or on a core without the service.
     */
    function dls_onepage_current_site_id(): ?int
    {
        if (! interface_exists(\App\Contracts\Site\SiteContextInterface::class)) {
            return null;
        }

        try {
            return app(\App\Contracts\Site\SiteContextInterface::class)->currentSiteId();
        } catch (\Throwable) {
            return null;
        }
    }
}

if (! function_exists('dls_onepage_preview_editing')) {
    /**
     * Whether this render is the theme settings preview.
     *
     * Only that screen marks the editable parts of the page with the name of
     * the setting behind them, so the operator can click one and be taken to
     * its field. The live page, and the front page editor's preview, bind
     * nothing and therefore carry no markers at all (#186).
     */
    function dls_onepage_preview_editing(): bool
    {
        return app()->bound(
            \Themes\DixlaseOnePage\App\Providers\DixlaseOnePageServiceProvider::PREVIEW_EDIT_MARKS
        );
    }
}

if (! function_exists('dls_onepage_edit_mark')) {
    /**
     * The marker attributes for an editable part of the preview, or nothing.
     *
     * Written into a tag as `<h1 ... {{ dls_onepage_edit_mark('hero_main_title') }}>`.
     * Returns an HtmlString so Blade's `{{ }}` emits the attributes rather
     * than escaping them; the field name is a literal at every call site and
     * is escaped here regardless.
     *
     * Outside the preview this is an empty string, so the public page's
     * markup is byte for byte what it was before this existed -- which is
     * what the tests assert.
     */
    function dls_onepage_edit_mark(string $field): \Illuminate\Support\HtmlString
    {
        if (! dls_onepage_preview_editing()) {
            return new \Illuminate\Support\HtmlString('');
        }

        return new \Illuminate\Support\HtmlString(sprintf(
            ' data-dls-edit="%s" title="%s"',
            e($field),
            e(__('themes::admin.settings.editor.click_to_edit'))
        ));
    }
}
