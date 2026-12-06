{{--
This file is part of Dixlase OnePage.

Copyright (C) 2026 exc-D inc. and Dixlase contributors
https://exc-d.com

Dixlase OnePage is dual-licensed. You may use this file under either:

  (a) the GNU General Public License version 3 or later, as published
      by the Free Software Foundation; or

  (b) a commercial license agreement obtained from exc-D inc.

Unless you have entered into a commercial license agreement, this
file is governed by the GPL terms below.

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program. If not, see <https://www.gnu.org/licenses/>.
--}}

@php
    // テーマ設定はServiceProviderから自動的に渡される
    // The 4 hero text fields go through the multilingual lookup chain
    // (current locale → site default → primary) via
    // dls_onepage_localized_setting(). The other fields are
    // non-translatable (URLs, booleans, media paths, colour) and read
    // straight from the primary $themeSettings object.
    $heroMainTitle = dls_onepage_localized_setting('hero_main_title') ?? 'Welcome to ' . config('app.name', 'Dixlase');
    $heroSubTitle = dls_onepage_localized_setting('hero_sub_title') ?? 'Modern CMS Platform for Building Amazing Websites';
    $heroButtonText = dls_onepage_localized_setting('hero_button_text') ?? 'Get Started';
    $heroButtonLink = $themeSettings->hero_button_link ?? '#';
    $heroButtonEnabled = ($themeSettings->hero_button_enabled ?? '1') === '1';
    $heroButtonTarget = in_array($themeSettings->hero_button_target ?? '_self', ['_self', '_blank'], true)
        ? ($themeSettings->hero_button_target ?? '_self')
        : '_self';
    $heroButtonSecondaryText = dls_onepage_localized_setting('hero_button_secondary_text');
    $heroButtonSecondaryLink = $themeSettings->hero_button_secondary_link ?? null;
    $heroButtonSecondaryEnabled = ($themeSettings->hero_button_secondary_enabled ?? '1') === '1';
    // The translucent layer over the background image or video (#167)
    $heroBackgroundDimmed = dls_onepage_hero_background_dimmed();
    // The operator's own colours for the title and the sub-title, or null
    // each when the theme's colours are to stay (#169). Resolved here rather
    // than in the text-block partial so the <style> block below and the
    // classes on the elements cannot disagree about which mode is on.
    $heroMainTitleColor = dls_onepage_hero_text_color('hero_main_title');
    $heroSubTitleColor = dls_onepage_hero_text_color('hero_sub_title');
    $heroButtonSecondaryTarget = in_array($themeSettings->hero_button_secondary_target ?? '_self', ['_self', '_blank'], true)
        ? ($themeSettings->hero_button_secondary_target ?? '_self')
        : '_self';
    $heroBackgroundPath = $themeSettings->heroBackgroundPath ?? null;
    $heroVideoPath = $themeSettings->heroBackgroundVideoPath ?? null;
    $heroForegroundPath = $themeSettings->heroForegroundPath ?? null;
    $primaryColor = $themeSettings->primary_color ?? '#3b82f6';

    // Hero background-fill resolver (see plumbing in SP / Request /
    // Controller / Seeder). Four knobs:
    //   mode    = 'primary' | 'custom'  (color source)
    //   shape   = 'radial' | 'linear-vertical' | 'solid'
    //   color1  = hero_gradient_color   (custom mode's start / centre color)
    //   color2  = hero_gradient_color_2 (custom mode's end / outside color;
    //                                    ignored when shape='solid')
    //
    // For mode='primary', color1 = --color-primary and color2 auto-picks
    // the page body colour per appearance mode so the hero fills blend
    // seamlessly into the surrounding page. The two-per-mode background
    // strings are emitted as `.hero-bg-fill{}` + `.dark .hero-bg-fill{}`
    // rules in a per-render inline style block below so the .dark class
    // toggle (from layouts/app.blade.php's appearanceTheme() Alpine data)
    // just works without any Alpine binding on the div itself.
    //
    // Legacy value 'none' from the pre-restructure era migrates to
    // shape='solid' + mode='primary' — a site that had "no gradient"
    // now shows a plain primary-color fill (accepted design change,
    // documented on the settings UI).
    $heroGradientMode = $themeSettings->hero_gradient_mode ?? 'primary';
    $heroGradientShape = $themeSettings->hero_gradient_shape ?? 'radial';
    if ($heroGradientMode === 'none') {
        $heroGradientMode = 'primary';
        $heroGradientShape = 'solid';
    }

    // Endpoint colors for mode='primary'. Match the body bg tokens
    // (bg-gray-100 light / bg-gray-950 dark) so the hero fills read as
    // a continuation of the page rather than a boxed panel.
    $heroPrimaryEndpointLight = '#f3f4f6'; // Tailwind gray-100 = body bg (light)
    $heroPrimaryEndpointDark  = '#030712'; // Tailwind gray-950 = body bg (dark)

    // Custom mode has per-appearance color pairs since operators
    // routinely want a different hero tint in dark mode than in light
    // (e.g. navy-to-white in light + navy-to-navy in dark). The _dark
    // fields fall back to the light values when empty for backward
    // compatibility with sites saved before the per-mode split landed.
    // `?? ''` before `?:` so an undefined property (e.g. right after
    // updating from a version that predates these fields, if the SP
    // defaults-merge somehow did not run) becomes an empty string
    // rather than triggering a PHP 8 "Undefined property" warning
    // that production error handling escalates to a 500. Empty
    // string then falls back to the light value via the `?:` step,
    // matching the original design intent.
    $heroCustomColor1Light = $themeSettings->hero_gradient_color ?? '#3b82f6';
    $heroCustomColor2Light = $themeSettings->hero_gradient_color_2 ?? '#ffffff';
    $heroCustomColor1Dark  = ($themeSettings->hero_gradient_color_dark ?? '') ?: $heroCustomColor1Light;
    $heroCustomColor2Dark  = ($themeSettings->hero_gradient_color_2_dark ?? '') ?: $heroCustomColor2Light;

    if ($heroGradientMode === 'custom') {
        $heroC1Light = $heroCustomColor1Light;
        $heroC2Light = $heroCustomColor2Light;
        $heroC1Dark  = $heroCustomColor1Dark;
        $heroC2Dark  = $heroCustomColor2Dark;
    } else {
        // primary mode: color1 = --color-primary in both modes,
        // color2 auto-picks the body bg per appearance.
        $heroC1Light = $primaryColor;
        $heroC2Light = $heroPrimaryEndpointLight;
        $heroC1Dark  = $primaryColor;
        $heroC2Dark  = $heroPrimaryEndpointDark;
    }

    // Build the two background strings (light + dark).
    $heroBgBuilder = function (string $shape, string $c1, string $c2): string {
        return match ($shape) {
            'solid' => $c1,
            'linear-vertical' => "linear-gradient(to bottom, {$c1} 0%, {$c2} 100%)",
            default => "radial-gradient(circle clamp(500px, 100vw, 2400px) at 50% 50%, {$c1} 0%, {$c2} 65%)",
        };
    };
    $heroBgLight = $heroBgBuilder($heroGradientShape, $heroC1Light, $heroC2Light);
    $heroBgDark  = $heroBgBuilder($heroGradientShape, $heroC1Dark, $heroC2Dark);

    // How tall the hero is, from the `hero_height` setting. Full screen
    // keeps an exact `h-[…]` (not `min-h-…`) so the hero is pinned to one
    // viewport height — combined with the flex-1 image layout below, this
    // keeps "text + image" inside one screen even on very short viewports
    // (the image area shrinks to fit the remainder) — and subtracts the
    // ~48px (Tailwind `top-12` = 3rem) the admin bar takes at the top when
    // a member is signed in. A custom height is a minimum carried as a
    // declaration instead; see the helpers for why both differ.
    $heroHeight = dls_onepage_hero_height_class();
    $heroHeightStyle = dls_onepage_hero_height_style();

    // Without a foreground image the hero is a centred text block.
    // With one, we lay out as: text on top (natural height), image
    // area underneath taking the remaining viewport space — see the
    // `flex-1 min-h-0` block below.
    // Foreground-image branch: vh-based padding so the spacing scales
    // with viewport height instead of breakpoint. Tailwind v4's
    // arbitrary-value scanner in this dev pipeline doesn't generate
    // `pt-[3vh]` / `pb-[3vh]` (it does generate `max-h-[55vh]` —
    // utility-specific quirk), so we apply the padding via inline
    // `style="…"` below on the section. The class string here keeps
    // only the flex-alignment utility.
    //
    // Top padding has to clear the fixed theme header (`h-14` = 56 px
    // = 3.5 rem) that sits on top of the hero — otherwise the title
    // tucks under the header. `calc(3.5rem + 3vh)` gives header
    // offset + the same 3vh visual breathing room we want lower
    // viewports to scale with.
    $heroVerticalAlign = $heroForegroundPath ? 'justify-start' : 'justify-center';
    $heroSectionStyle = $heroForegroundPath ? 'padding-top: calc(3.5rem + 3vh); padding-bottom: 3vh;' : '';
    $heroSectionStyle = trim($heroHeightStyle.' '.$heroSectionStyle);
@endphp

<section class="relative {{ $heroHeight }} flex flex-col {{ $heroVerticalAlign }} overflow-hidden bg-gray-100 dark:bg-gray-950"
    @if($heroSectionStyle) style="{{ $heroSectionStyle }}" @endif
    @if($heroVideoPath)
        x-data="{ videoPlaying: false }"
    @endif
>
    {{-- The hero text colours (#169). A nonce'd <style> block rather than a
         `style="color: …"` attribute: `style-src 'unsafe-inline'` is on its
         way out, and each text carries two colours that have to follow the
         `.dark` class without an Alpine binding on the element -- the same
         reason the background fill below uses one. This block sits outside
         the background branches because the text is coloured whether or not
         the hero has an image, a video or a fill. In default mode nothing is
         emitted at all. --}}
    @if($heroMainTitleColor || $heroSubTitleColor)
        <style @cspNonce>
            @if($heroMainTitleColor)
                .hero-title-custom { color: {{ $heroMainTitleColor['light'] }}; }
                .dark .hero-title-custom { color: {{ $heroMainTitleColor['dark'] }}; }
            @endif
            @if($heroSubTitleColor)
                .hero-subtitle-custom { color: {{ $heroSubTitleColor['light'] }}; }
                .dark .hero-subtitle-custom { color: {{ $heroSubTitleColor['dark'] }}; }
            @endif
        </style>
    @endif

    {{-- 背景動画（設定時のみ） --}}
    @if($heroVideoPath)
        <div class="absolute inset-0 z-0" x-show="videoPlaying" x-cloak>
            <video
                class="w-full h-full object-cover"
                autoplay muted loop playsinline
                x-ref="heroVideo"
                x-init="$refs.heroVideo.play().then(() => { videoPlaying = true }).catch(() => {})"
            >
                <source src="{{ asset('storage/' . $heroVideoPath) }}" type="video/mp4">
            </video>
            @if($heroBackgroundDimmed)
                <div class="absolute inset-0 bg-white/60 dark:bg-gray-950/70"></div>
            @endif
        </div>
    @endif

    {{-- 背景画像も動画も無いときの装飾: ヒーロー中央に 1 つの
         オーソドックスな放射グラデーション。形状は `circle` 固定で
         常に正円。半径は `clamp(500px, 100vw, 2400px)` でビューポート
         幅に応じてスケール — モバイルでは 500px、Desktop 1280px で
         1280px、Wide 1920px で 1920px、超ワイドでは 2400px に頭打ち。
         ユーザ操作対象ではないので `pointer-events-none`。
         8 桁 HEX 末尾 `80` = α 50%。 --}}
    {{-- Background fill: rendered whenever neither a hero background
         image nor a background video is set. Uses a class + per-render
         <style> block (below) instead of inline style so the .dark
         class toggle switches the fill without any Alpine binding on
         the div. --}}
    @if(empty($heroBackgroundPath) && empty($heroVideoPath))
        <style @cspNonce>
            .hero-bg-fill { background: {!! $heroBgLight !!}; }
            .dark .hero-bg-fill { background: {!! $heroBgDark !!}; }
        </style>
        <div class="hero-bg-fill absolute inset-0 z-0 pointer-events-none"></div>
    @endif

    {{-- 背景画像（動画未設定 or 動画再生不可時のフォールバック） --}}
    @if($heroBackgroundPath)
        <div class="absolute inset-0 z-0"
            @if($heroVideoPath) x-show="!videoPlaying" @endif
        >
            <img src="{{ asset('storage/' . $heroBackgroundPath) }}" alt="" class="w-full h-full object-cover">
            @if($heroBackgroundDimmed)
                <div class="absolute inset-0 bg-white/60 dark:bg-gray-950/70"></div>
            @endif
        </div>
    @endif

    {{-- コンテンツ。
         前景画像があるときは flex-col のメイン軸を利用した「上=テキスト
         (自然高さ)、下=画像 (残り全部)」レイアウト。画像エリアが
         `flex-1 min-h-0` で section の残りスペースを吸収し、画像自身は
         `max-w-full max-h-full object-contain` で親に合わせて
         アスペクト比保持で縮む。viewport が短くても画像が押し出される
         ことがなく、常に "text + 画像 = 1 ビューポート" を保つ。
         前景画像が無いときは従来通り `py-20` + section 側の
         `justify-center` でテキストを中央寄せ。 --}}
    @if($heroForegroundPath)
        <div class="container mx-auto px-4 relative z-10 flex flex-col flex-1 min-h-0 w-full">
            <div class="max-w-4xl mx-auto text-center flex-shrink-0">
                @include('themes::partials.hero.text-block', [
                    'heroMainTitle' => $heroMainTitle,
                    'heroSubTitle' => $heroSubTitle,
                    'heroButtonEnabled' => $heroButtonEnabled,
                    'heroButtonText' => $heroButtonText,
                    'heroButtonLink' => $heroButtonLink,
                    'heroButtonTarget' => $heroButtonTarget,
                    'heroButtonSecondaryEnabled' => $heroButtonSecondaryEnabled,
                    'heroButtonSecondaryText' => $heroButtonSecondaryText,
                    'heroButtonSecondaryLink' => $heroButtonSecondaryLink,
                    'heroButtonSecondaryTarget' => $heroButtonSecondaryTarget,
                    'primaryColor' => $primaryColor,
                    'heroMainTitleColorClass' => $heroMainTitleColor ? 'hero-title-custom' : '',
                    'heroSubTitleColorClass' => $heroSubTitleColor ? 'hero-subtitle-custom' : '',
                ])
            </div>
            <div class="max-w-[1488px] mx-auto flex-1 min-h-0 flex items-center justify-center w-full"
                 style="margin-top: 2vh;">
                <img src="{{ asset('storage/' . $heroForegroundPath) }}"
                     alt=""
                     class="max-w-full max-h-full w-auto h-auto object-contain rounded-2xl shadow-2xl">
            </div>
        </div>
    @else
        <div class="container mx-auto px-4 py-20 relative z-10">
            <div class="max-w-4xl mx-auto text-center">
                @include('themes::partials.hero.text-block', [
                    'heroMainTitle' => $heroMainTitle,
                    'heroSubTitle' => $heroSubTitle,
                    'heroButtonEnabled' => $heroButtonEnabled,
                    'heroButtonText' => $heroButtonText,
                    'heroButtonLink' => $heroButtonLink,
                    'heroButtonTarget' => $heroButtonTarget,
                    'heroButtonSecondaryEnabled' => $heroButtonSecondaryEnabled,
                    'heroButtonSecondaryText' => $heroButtonSecondaryText,
                    'heroButtonSecondaryLink' => $heroButtonSecondaryLink,
                    'heroButtonSecondaryTarget' => $heroButtonSecondaryTarget,
                    'primaryColor' => $primaryColor,
                    'heroMainTitleColorClass' => $heroMainTitleColor ? 'hero-title-custom' : '',
                    'heroSubTitleColorClass' => $heroSubTitleColor ? 'hero-subtitle-custom' : '',
                ])
            </div>
        </div>
    @endif
</section>
