{{--
    Hero text block (title + sub-title + 2 buttons), shared between
    "with foreground image" and "without foreground image" branches
    of partials/hero.blade.php. Pulled out so the parent can decide
    layout (flex column with image-fills-rest vs. centred block)
    without duplicating ~30 lines of markup.
--}}
{{-- `text-wrap: balance` via inline style: Tailwind v4 doesn't emit
     the `text-balance` utility in our dev pipeline, so we apply
     the CSS property directly. It tells the browser to redistribute
     glyphs across wrapped lines so the visible break falls at a
     punctuation pause (e.g. ja: "、" "。") rather than mid-phrase
     greedy wrapping. --}}
{{-- The colour classes are the theme's own unless the operator chose
     colours of their own, in which case the parent hands down a class it
     defines in a nonce'd <style> block and the Tailwind colour utilities
     are left off entirely -- so nothing competes for the declaration, and
     a site in default mode renders exactly the markup it always did (#169). --}}
<h1 class="font-heading-hero text-2xl md:text-6xl lg:text-6xl font-bold mb-4 md:mb-6 leading-tight {{ ($heroMainTitleColorClass ?? '') ?: 'text-gray-900 dark:text-white' }} whitespace-pre-line"
    style="text-wrap: balance;"{{ dls_onepage_edit_mark('hero_main_title') }}>
    {{ $heroMainTitle }}
</h1>

@if($heroSubTitle)
    <p class="text-base md:text-lg {{ ($heroSubTitleColorClass ?? '') ?: 'text-gray-600 dark:text-gray-300' }} mb-6 md:mb-8 max-w-2xl mx-auto whitespace-pre-line"
       style="text-wrap: balance;"{{ dls_onepage_edit_mark('hero_sub_title') }}>
        {{ $heroSubTitle }}
    </p>
@endif

{{-- `items-center` prevents the mobile flex-col from stretching the
     buttons to full container width — they stay at content width and
     read as CTAs rather than blocks that visually outweigh the
     foreground image below. Desktop (sm:flex-row) still centres them
     horizontally within the row via `justify-center`. --}}
<div class="flex flex-col sm:flex-row items-center justify-center gap-4">
    {{-- In the theme settings preview a click goes to the button's label
         rather than its URL (#193): opening the section reveals both
         inputs, and the wording is what an operator clicking a button is
         after. The mark is empty everywhere else, so the public page is
         unchanged. The frame's listener cancels the click, which these
         two need more than any other marked part -- they are links. --}}
    @if($heroButtonEnabled && $heroButtonText)
        <a href="{{ $heroButtonLink }}"
           target="{{ $heroButtonTarget }}"
           @if($heroButtonTarget === '_blank') rel="noopener noreferrer" @endif
           class="inline-flex items-center justify-center gap-2 h-11 rounded-xl text-white px-8 py-6 transition-opacity hover:opacity-90"
           style="background-color: {{ $primaryColor }}"{{ dls_onepage_edit_mark('hero_button_text') }}>
            {{ $heroButtonText }}
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ml-2 h-5 w-5">
                <path d="M5 12h14"></path>
                <path d="m12 5 7 7-7 7"></path>
            </svg>
        </a>
    @endif

    @if($heroButtonSecondaryEnabled && $heroButtonSecondaryText)
        {{-- Secondary button: a clearly translucent glass surface sits
             on the primary-coloured radial gradient. Background /
             hover-background are defined in `style.scss` under
             `.hero-btn-secondary` because Tailwind's scanner in this
             dev pipeline doesn't emit the mid-range opacity steps we
             need (`/30` / `/10`) — keeping it in SCSS makes the
             recipe explicit and stable. No border: the translucent
             fill against the gradient is enough separation, and the
             borderless treatment reads cleaner (operator preference,
             2026-09-18). --}}
        <a href="{{ $heroButtonSecondaryLink }}"
           target="{{ $heroButtonSecondaryTarget }}"
           @if($heroButtonSecondaryTarget === '_blank') rel="noopener noreferrer" @endif
           class="hero-btn-secondary inline-flex items-center justify-center gap-2 h-11 rounded-xl px-8 backdrop-blur-sm text-gray-700 dark:text-white py-6 transition-colors"{{ dls_onepage_edit_mark('hero_button_secondary_text') }}>
            {{ $heroButtonSecondaryText }}
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ml-2 h-5 w-5">
                <path d="M7 7h10v10"></path>
                <path d="M7 17 17 7"></path>
            </svg>
        </a>
    @endif
</div>
