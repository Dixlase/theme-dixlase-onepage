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
    // Copyright の `© <year>` は描画時に毎回現在の年で前置するので、
    // 保存値はそれ以降の編集可能サフィックスだけを期待する。古い
    // 保存値に `© 2026 ` 形式の prefix が残っていても二重表示にならない
    // よう、念のためここで剥がしてから前置し直す。
    $copyrightSuffix = $themeSettings->footer_copyright ?? config('app.name', 'Dixlase') . ' and Dixlase contributors';
    $copyrightSuffix = preg_replace('/^\s*©\s*\d{4}\s+/u', '', $copyrightSuffix);
    $footerCopyright = '© ' . date('Y') . ' ' . $copyrightSuffix;
    // SNSリンクはServiceProviderで自動生成される
    $snsLinks = $themeSettings->snsLinks ?? [];
@endphp

<footer class="bg-gray-100 dark:bg-gray-950 pt-16 pb-8">
    <div class="container mx-auto px-4">
        <div class="flex flex-col items-center text-center pb-8 space-y-6">
            {{-- Footer Menu (メニュープラグインから) --}}
            @if(!empty($footerMenuItems))
                @php
                    $hasHierarchy = collect($footerMenuItems)->contains(fn ($item) => !empty($item['children']));
                @endphp

                @if($hasHierarchy)
                    {{-- カラムグループ型: 階層メニューがある場合 --}}
                    <nav class="w-full">
                        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-8 text-left">
                            @foreach($footerMenuItems as $item)
                                @if(!empty($item['children']))
                                    <div class="space-y-3">
                                        {{-- グループ見出し --}}
                                        @if(($item['source_type'] ?? '') === 'menu_group')
                                            <h3 class="text-sm font-semibold text-gray-900 dark:text-white uppercase tracking-wider">
                                                {{ $item['label'] ?? '' }}
                                            </h3>
                                        @else
                                            <h3 class="text-sm font-semibold uppercase tracking-wider">
                                                <a href="{{ $item['url'] ?? '#' }}" target="{{ $item['target'] ?? '_self' }}" class="text-gray-900 dark:text-white hover:text-purple-600 dark:hover:text-purple-500 transition-colors">
                                                    {{ $item['label'] ?? '' }}
                                                </a>
                                            </h3>
                                        @endif
                                        {{-- 子リンク --}}
                                        <ul class="space-y-2">
                                            @foreach($item['children'] as $child)
                                                <li>
                                                    <a href="{{ $child['url'] ?? '#' }}" target="{{ $child['target'] ?? '_self' }}" class="text-sm text-gray-600 dark:text-gray-400 hover:text-purple-600 dark:hover:text-purple-500 transition-colors">
                                                        {{ $child['label'] ?? '' }}
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @else
                                    {{-- 単体リンク --}}
                                    <div class="space-y-3">
                                        <h3 class="text-sm font-semibold uppercase tracking-wider">
                                            <a href="{{ $item['url'] ?? '#' }}" target="{{ $item['target'] ?? '_self' }}" class="text-gray-900 dark:text-white hover:text-purple-600 dark:hover:text-purple-500 transition-colors">
                                                {{ $item['label'] ?? '' }}
                                            </a>
                                        </h3>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </nav>
                @else
                    {{-- フラット型: 階層なしの場合は横並び --}}
                    <nav>
                        <ul class="flex flex-wrap justify-center gap-x-6 gap-y-2">
                            @foreach($footerMenuItems as $item)
                                <li>
                                    <a href="{{ $item['url'] ?? '#' }}" target="{{ $item['target'] ?? '_self' }}" class="text-gray-600 dark:text-gray-400 hover:text-purple-600 dark:hover:text-purple-500 transition-colors text-sm">
                                        {{ $item['label'] ?? '' }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                @endif
            @endif

            {{-- SNS Links

                 Sized to satisfy every published brand guideline at once
                 (dimensions live in `.sns-list` in front/scss/style.scss):
                 32px line-art glyph / 28px filled marks, 44px tap target,
                 20px box gap (= 32px glyph-to-glyph clear space).

                 `solid` flags marks that are a filled shape (circle, badge,
                 tab) and therefore get the 28px visual correction. The
                 container shapes are part of the mark itself (Facebook
                 circle, Pinterest circle, YouTube tab) and must not be
                 stripped.

                 The catalogue and the order both come from helpers, so this
                 and the settings form cannot disagree about either — they
                 used to hold a list each, and had already drifted on the
                 first three. The order is the one the operator arranged
                 (#116); with nothing saved it is the catalogue's own, which
                 is what this list used to be. --}}
            @php
                // The catalogue in the order the operator arranged, built up
                // front rather than looked up inside the loop: the loop then
                // keeps exactly the shape it had, and the parenthesised short
                // form of the php directive is avoided inside it. That form
                // stops Blade compiling a `custom/` fork of this file
                // outright — everything after it is emitted raw and the page
                // 500s — and a construct that works here but not in the
                // override is a trap for whoever keeps the two in step. Do
                // not write the directive's name anywhere in this file as
                // prose either: Blade compiles directives before it strips
                // comments, so even a mention inside one breaks the file.
                // The helpers are loaded by the theme's service provider. An
                // error page can render this footer where that provider has
                // not run (#128); it then shows no social links rather than
                // failing.
                $snsHelpers = function_exists('dls_onepage_sns_services') && function_exists('dls_onepage_sns_order');
                $snsBrands = $snsHelpers ? dls_onepage_sns_services() : [];
                $snsOrdered = [];
                foreach ($snsHelpers ? dls_onepage_sns_order() : [] as $snsKey) {
                    $snsOrdered[$snsKey] = $snsBrands[$snsKey];
                }
            @endphp
            @if(array_filter($snsLinks))
                <nav aria-label="{{ __('themes::theme.footer.sns_nav_label') }}">
                    <ul class="sns-list">
                        @foreach($snsOrdered as $key => $brand)
                            @if(!empty($snsLinks[$key]))
                                <li>
                                    <a href="{{ $snsLinks[$key] }}" target="_blank" rel="noopener noreferrer"
                                       class="sns-link{{ $brand['solid'] ? ' is-solid' : '' }}"
                                       data-sns="{{ $key }}"
                                       aria-label="{{ $brand['label'] }}">
                                        <i class="fa-brands {{ $brand['icon'] }}" aria-hidden="true"></i>
                                    </a>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </nav>
            @endif

            {{-- Appearance switcher. Sits directly above the site name, at the
                 end of the footer's utility cluster (menu + SNS), where a site
                 that also renders a language switcher puts it next to this.
                 The footer is reachable on every breakpoint, so there is no
                 separate mobile copy.

                 Rendered when the operator switched this placement on
                 (`appearance_toggle_footer`); the one fixed in the corner is
                 independent and is included from layouts/app.blade.php. --}}
            @if ((string) ($themeSettings->appearance_toggle_footer ?? '0') === '1')
                <div class="flex justify-center">
                    @include('themes::partials.appearance-toggle', ['variant' => 'footer'])
                </div>
            @endif

            {{-- Site Name --}}
            <h2 class="font-heading-footer text-2xl font-bold text-gray-900 dark:text-white">
                {{ config('app.name', 'Dixlase') }}
            </h2>

            {{-- Platform + theme attribution.

                 Layout mirrors Core's <x-brand-attribution> on admin
                 auth screens: small Dixlase brand mark on top, Powered
                 by line below. <x-brand-logo> is a Core @api component
                 (SVG that inherits currentColor). `.footer-brand-mark`
                 (front/scss/style.scss) sizes the drawn monogram to the
                 same 32px as the SNS icons and gives it the same black /
                 white colour, so the attribution row reads as part of
                 the icon cluster. It is placed in the footer (not the
                 header) so it can't be mistaken for the site's own
                 logo. `and` (rather than
                 the earlier `·`) reads naturally in a Powered-by line
                 that names two co-attribution targets. --}}
            {{-- `gap-6` matches the column's `space-y-6` above, so the mark
                 sits the same 24px from the site name and from the
                 Powered-by line (the SVG's own padding is symmetric). --}}
            <div class="flex flex-col items-center gap-6">
                <x-brand-logo class="footer-brand-mark" :aria-label="''" />
                <p class="text-gray-600 dark:text-gray-400">Powered by Dixlase and DixlaseOnePage</p>
            </div>
        </div>

    </div>

    {{-- Copyright — border-t spans the full window width. Placed outside
         the `.container` wrapper above so the rule isn't constrained by
         the container's max-width. `border-gray-200` (light) /
         `border-gray-800` (dark) keeps the line as a quiet separator,
         not a heavy rule. --}}
    <div class="border-t border-gray-200 dark:border-gray-800">
        <div class="container mx-auto px-4 pt-8 flex justify-center">
            <p class="text-gray-600 dark:text-gray-400 text-sm mb-4 md:mb-0"{{ function_exists('dls_onepage_edit_mark') ? dls_onepage_edit_mark('footer_copyright') : '' }}>
                {{ $footerCopyright }}
            </p>
        </div>
    </div>
</footer>
