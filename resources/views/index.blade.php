{{--
This file is part of Dixlase OnePage.

Copyright (C) 2026 exc-D inc. and Dixlase contributors
https://exc-d.com

Dixlase OnePage is dual-licensed. You may use this file under either:

  (a) the GNU General Public License version 3, as published
      by the Free Software Foundation; or

  (b) a commercial license agreement obtained from exc-D inc.

Unless you have entered into a commercial license agreement, this
file is governed by the GPL terms below.

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, version 3 of the License.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program. If not, see <https://www.gnu.org/licenses/>.
--}}

@extends('themes::layouts.app')

{{-- The body a plugin supplies, when the theme setting names one.

     Resolved here rather than inside @section('content') so the title and the
     provider's own assets can be pushed from the top level of the file, the
     way the custom CSS / JS below already are. Null means "render core's
     front page content exactly as before" and covers every failure: nothing
     chosen, a core without the contract, a plugin that is gone, disabled, no
     longer resolves the id, or threw. A missing plugin must never blank the
     front page. --}}
@php($frontPageBody = dls_onepage_front_page_body(DLS_ONEPAGE_FRONT_PAGE_SURFACE_FRONT))
@php($hasProviderBody = $frontPageBody !== null && ! $frontPageBody->isEmpty())

@if($hasProviderBody && $frontPageBody->title)
{{-- Core's @pageTitle directive renders the whole <title> from this section,
     so the provider names the page and the theme never concatenates the site
     name by hand. --}}
@section('title', $frontPageBody->title)
@endif

{{-- The provider's own stylesheets and scripts. A body that brings its own
     layout — a listing, a card grid — generally brings assets with it, and
     dropping them would render it unstyled. The theme's stacks are where they
     belong; it does not inline them or guess at an order. --}}
@if($hasProviderBody && $frontPageBody->styleUrls !== [])
@push('styles')
@foreach($frontPageBody->styleUrls as $styleUrl)
<link rel="stylesheet" href="{{ $styleUrl }}">
@endforeach
@endpush
@endif

@if($hasProviderBody && $frontPageBody->scriptUrls !== [])
@push('scripts')
@foreach($frontPageBody->scriptUrls as $scriptUrl)
<script @cspNonce src="{{ $scriptUrl }}"></script>
@endforeach
@endpush
@endif

{{-- $frontPageBody->description is deliberately not emitted. This theme has
     nowhere to put a meta description: it emits none of its own, that being
     the SEO extension's territory through $seoHeadMeta, and a second
     description tag is not an override. Tracked separately rather than
     silently dropped. --}}

@if(!empty($hasCustomCss))
@push('styles')
<link rel="stylesheet" href="{{ route('front.custom-style') }}?v={{ $customAssetVersion }}">
@endpush
@endif

@if(!empty($hasCustomJs))
@push('scripts')
<script @cspNonce src="{{ route('front.custom-script') }}?v={{ $customAssetVersion }}"></script>
@endpush
@endif

@section('content')
{{-- Hero Section. Skipped entirely when the theme setting says so, and
     gated here rather than inside the partial: a site that overrides
     partials/hero.blade.php under `custom/` replaces it wholesale, and a
     check living in there would be lost with it. --}}
@if(dls_onepage_hero_enabled())
@include('themes::partials.hero')
@endif

{{-- Front Page Body — a plugin's, or core's front page content.

     `pb-16` is shared by both, for the body → next section separation. The
     top padding is not, and that is the fix for #214.

     Core's content gets `pt-28`, which mirrors the inquiry section below, so
     the hero → body transition gets the same breathing room as the body →
     inquiry transition — the operator's reference for "the spacing feels
     right there" (2026-09-18). Markdown or HTML an operator wrote starts at
     its first element and has no space of its own, so without this it would
     begin right under the hero.

     A provider's body gets none. It brings its own layout, and its own
     spacing with it: the blog's listing, for one, opens with a padding of
     its own, so `pt-28` landed on top of it and the gap came to over 200px
     while the settings preview — which never had the class — showed about
     96px. The preview was the one that read correctly, so the live page
     follows it rather than the other way round.

     What differs inside is the wrapper, and it is the one visible difference
     between the two kinds of body. Core's content is Markdown or HTML an
     operator wrote, so it gets `max-w-4xl` and the `prose` typographic
     styles. A provider's body brings its own layout — a listing with a
     sidebar, a grid of cards — which does not fit a narrow single column and
     must not have `prose` applied over it. It gets the container width and
     nothing else. --}}
@if($hasProviderBody)
<section class="front-page-body pb-16">
    <div class="container mx-auto px-4">
        {!! $frontPageBody->html() !!}
    </div>
</section>
@elseif(!empty($frontContent))
<section class="front-content pt-28 pb-16">
    <div class="container mx-auto px-4">
        <div class="max-w-4xl mx-auto prose prose-lg dark:prose-invert">
            @if($frontEditorType === 'blade')
                {!! shortcode_parse(\Illuminate\Support\Facades\Blade::render($frontContent)) !!}
            @elseif($frontEditorType === 'markdown')
                {{-- Core's content renderer, as the editor's preview and the
                     blog and the pages use: {#id} / {.class}, a single line
                     break as <br>. It runs shortcode_parse() itself. --}}
                {!! app(\App\Services\ContentPreviewService::class)->render($frontContent, \App\Enums\ContentEditorType::MARKDOWN) !!}
            @else
                {!! shortcode_parse($frontContent) !!}
            @endif
        </div>
    </div>
</section>
@endif

{{-- Contact Form Section --}}
@if(($themeSettings->show_inquiry_form ?? '0') === '1' && function_exists('dls_inquiry_section'))
    {!! dls_inquiry_section() !!}
@endif

{{-- 
<section class="py-24 bg-gradient-to-b from-[#0F1117] to-[#12141C]">
    <div class="container mx-auto px-4">

        <div id="features" class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-16">
            <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 hover:bg-white/10 transition-all duration-300 hover:shadow-xl hover:shadow-purple-500/5">
            <div class="text-center">
                <div class="bg-purple-500/20 rounded-lg w-12 h-12 flex items-center justify-center mb-5 text-purple-400 mx-auto">
                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
                <h3 class="text-xl font-semibold mb-3 text-white">
                    {{ __('Fast & Modern') }}
                </h3>
                <p class="text-gray-400">
                    {{ __('Built with modern technologies for optimal performance') }}
                </p>
            </div>
        </div>

        <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 hover:bg-white/10 transition-all duration-300 hover:shadow-xl hover:shadow-purple-500/5">
            <div class="text-center">
                <div class="bg-purple-500/20 rounded-lg w-12 h-12 flex items-center justify-center mb-5 text-purple-400 mx-auto">
                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                    </svg>
                </div>
                <h3 class="text-xl font-semibold mb-3 text-white">
                    {{ __('Customizable') }}
                </h3>
                <p class="text-gray-400">
                    {{ __('Easily customize with themes and plugins') }}
                </p>
            </div>
        </div>

        <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-xl p-6 hover:bg-white/10 transition-all duration-300 hover:shadow-xl hover:shadow-purple-500/5">
            <div class="text-center">
                <div class="bg-purple-500/20 rounded-lg w-12 h-12 flex items-center justify-center mb-5 text-purple-400 mx-auto">
                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                </div>
                <h3 class="text-xl font-semibold mb-3 text-white">
                    {{ __('Secure') }}
                </h3>
                <p class="text-gray-400">
                    {{ __('Built with security best practices in mind') }}
                </p>
            </div>
        </div>
    </div>

        <div class="bg-gradient-to-r from-blue-600 via-purple-600 to-pink-600 rounded-3xl p-12 md:p-16 text-center text-white shadow-2xl">
        <h2 class="text-3xl md:text-5xl font-bold mb-6">
            {{ __('Ready to Get Started?') }}
        </h2>
        <p class="text-xl md:text-2xl mb-10 text-white/90 max-w-2xl mx-auto">
            {{ __('Create your amazing website with Dixlase today') }}
        </p>
        <a href="/admin" class="inline-flex items-center px-10 py-5 bg-white text-blue-600 font-bold text-lg rounded-full hover:bg-gray-100 transform hover:scale-105 transition-all duration-300 shadow-xl">
            {{ __('Get Started Now') }}
            <svg class="w-6 h-6 ml-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
            </svg>
        </a>
        </div>
    </div>
</section>
--}}
@endsection
