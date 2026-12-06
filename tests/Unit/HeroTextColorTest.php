<?php

/**
 * This file is part of the Dixlase OnePage theme.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 */

namespace Themes\DixlaseOnePage\Tests\Unit;

use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Themes\DixlaseOnePage\App\Providers\DixlaseOnePageServiceProvider;

/**
 * The operator can give the hero title and sub-title colours of their own,
 * one per appearance mode (#169).
 *
 * The theme's colours stay unless a text is explicitly switched to custom
 * with a colour that is a 6-digit hex, so a site that has never touched these
 * settings renders the markup it always did.
 */
class HeroTextColorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        require_once __DIR__.'/../../app/Helpers/DixlaseOnePageHelpers.php';

        // Theme migrations are not picked up by core's plugin migration
        // discovery, so the settings table is created here (same reason as
        // HeroHeightTest).
        Artisan::call('migrate', [
            '--path' => 'themes/DixlaseOnePage/database/migrations',
            '--realpath' => false,
            '--force' => true,
        ]);

        $this->app->register(DixlaseOnePageServiceProvider::class);
    }

    protected function tearDown(): void
    {
        $this->app->forgetInstance(DixlaseOnePageServiceProvider::PREVIEW_SETTINGS);

        parent::tearDown();
    }

    /**
     * Stand values in for the stored ones, the way the settings screen does
     * while previewing what the operator has not saved.
     *
     * @param  array<string, string|null>  $values
     */
    private function previewing(array $values): void
    {
        $this->app->instance(DixlaseOnePageServiceProvider::PREVIEW_SETTINGS, $values);
    }

    public function test_a_site_that_has_never_set_them_keeps_the_theme_colours(): void
    {
        $this->assertNull(dls_onepage_hero_text_color('hero_main_title'));
        $this->assertNull(dls_onepage_hero_text_color('hero_sub_title'));
    }

    public function test_custom_mode_gives_the_two_colours(): void
    {
        $this->previewing([
            'hero_main_title_color_mode' => 'custom',
            'hero_main_title_color' => '#ff0000',
            'hero_main_title_color_dark' => '#00ff00',
        ]);

        $this->assertSame(
            ['light' => '#ff0000', 'dark' => '#00ff00'],
            dls_onepage_hero_text_color('hero_main_title')
        );
    }

    public function test_an_empty_dark_colour_falls_back_to_the_light_one(): void
    {
        $this->previewing([
            'hero_sub_title_color_mode' => 'custom',
            'hero_sub_title_color' => '#123456',
            'hero_sub_title_color_dark' => '',
        ]);

        $this->assertSame(
            ['light' => '#123456', 'dark' => '#123456'],
            dls_onepage_hero_text_color('hero_sub_title'),
            'Leaving dark empty is how an operator says "the same colour in both modes", '
            .'the way the hero gradient already reads it.'
        );
    }

    public function test_the_two_texts_are_set_independently(): void
    {
        $this->previewing([
            'hero_main_title_color_mode' => 'custom',
            'hero_main_title_color' => '#abcdef',
            'hero_sub_title_color_mode' => 'default',
            'hero_sub_title_color' => '#fedcba',
        ]);

        $this->assertSame(['light' => '#abcdef', 'dark' => '#abcdef'], dls_onepage_hero_text_color('hero_main_title'));
        $this->assertNull(
            dls_onepage_hero_text_color('hero_sub_title'),
            'A colour stored against a text left on the theme colour is not read.'
        );
    }

    /**
     * @return array<string, array{0: string|null}>
     */
    public static function valuesThatAreNotAColour(): array
    {
        return [
            'empty' => [''],
            'unset' => [null],
            'three digits' => ['#abc'],
            'eight digits' => ['#aabbccdd'],
            'no hash' => ['aabbcc'],
            'a named colour' => ['red'],
            'a CSS declaration' => ['#fff; background: url(//example.test/x)'],
            'a closing tag' => ['#fff</style>'],
        ];
    }

    /**
     * The values reach a <style> block, so anything that is not exactly a
     * 6-digit hex has to resolve to "use the theme colour" rather than be
     * written out. The form validates the same shape on save; this is what
     * guards a row written by hand or by an older release.
     */
    #[DataProvider('valuesThatAreNotAColour')]
    public function test_a_value_that_is_not_a_colour_keeps_the_theme_colours(?string $stored): void
    {
        $this->previewing([
            'hero_main_title_color_mode' => 'custom',
            'hero_main_title_color' => $stored,
        ]);

        $this->assertNull(dls_onepage_hero_text_color('hero_main_title'));
    }

    public function test_an_unusable_dark_colour_falls_back_instead_of_disabling_the_light_one(): void
    {
        $this->previewing([
            'hero_main_title_color_mode' => 'custom',
            'hero_main_title_color' => '#111111',
            'hero_main_title_color_dark' => 'rgb(0,0,0)',
        ]);

        $this->assertSame(
            ['light' => '#111111', 'dark' => '#111111'],
            dls_onepage_hero_text_color('hero_main_title'),
            'A dark value that cannot be used is treated as unset, not as a reason to '
            .'drop the light colour the operator did choose.'
        );
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function modesThatAreNotCustom(): array
    {
        return [
            'default' => ['default'],
            'empty' => [''],
            'a value that never existed' => ['wat'],
            'a near miss' => ['Custom'],
        ];
    }

    #[DataProvider('modesThatAreNotCustom')]
    public function test_only_the_exact_custom_mode_moves_the_colour(string $mode): void
    {
        $this->previewing([
            'hero_main_title_color_mode' => $mode,
            'hero_main_title_color' => '#ff0000',
        ]);

        $this->assertNull(dls_onepage_hero_text_color('hero_main_title'));
    }

    public function test_the_default_markup_is_unchanged(): void
    {
        $textBlock = (string) file_get_contents(
            dirname(__DIR__, 2).'/resources/views/partials/hero/text-block.blade.php'
        );

        $this->assertStringContainsString(
            "{{ (\$heroMainTitleColorClass ?? '') ?: 'text-gray-900 dark:text-white' }}",
            $textBlock,
            'With no class handed down, the title keeps the colour utilities it always had.'
        );
        $this->assertStringContainsString(
            "{{ (\$heroSubTitleColorClass ?? '') ?: 'text-gray-600 dark:text-gray-300' }}",
            $textBlock,
            'Same for the sub-title.'
        );
    }

    public function test_the_colours_are_emitted_in_a_nonced_style_block_not_an_attribute(): void
    {
        $hero = (string) file_get_contents(
            dirname(__DIR__, 2).'/resources/views/partials/hero.blade.php'
        );

        // The comments are stripped first: the one above the block quotes the
        // attribute form the block exists to avoid, and an assertion that
        // cannot tell prose from markup would read that as the defect.
        $markup = (string) preg_replace('/\{\{--.*?--\}\}/s', '', $hero);

        $this->assertStringContainsString('<style @cspNonce>', $hero);
        $this->assertStringContainsString(
            ".dark .hero-title-custom { color: {{ \$heroMainTitleColor['dark'] }}; }",
            $hero,
            'The dark colour switches with the .dark class, with no Alpine binding on the element.'
        );
        $this->assertStringNotContainsString(
            'style="color:',
            $markup,
            'style-src \'unsafe-inline\' is on its way out, so no colour goes in a style attribute.'
        );
    }
}
