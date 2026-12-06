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
 * The hero's background image and video can be shown at their own
 * brightness instead of under the translucent layer (#167).
 *
 * The layer stays on unless the setting is turned off, so a site that has
 * never touched it keeps the look it always had.
 */
class HeroBackgroundDimTest extends TestCase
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
     * @param  array<string, string>  $values
     */
    private function previewing(array $values): void
    {
        $this->app->instance(DixlaseOnePageServiceProvider::PREVIEW_SETTINGS, $values);
    }

    public function test_a_site_that_has_never_set_it_keeps_the_layer(): void
    {
        $this->assertTrue(dls_onepage_hero_background_dimmed());
    }

    public function test_turning_it_off_removes_the_layer(): void
    {
        $this->previewing(['hero_background_dim' => '0']);

        $this->assertFalse(dls_onepage_hero_background_dimmed());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function valuesThatKeepTheLayer(): array
    {
        return [
            'on' => ['1'],
            'empty' => [''],
            'a value that never existed' => ['wat'],
        ];
    }

    #[DataProvider('valuesThatKeepTheLayer')]
    public function test_anything_but_off_keeps_the_layer(string $stored): void
    {
        $this->previewing(['hero_background_dim' => $stored]);

        $this->assertTrue(
            dls_onepage_hero_background_dimmed(),
            'Only an explicit "0" turns the layer off; anything else keeps the look '
            .'every site had before the setting existed.'
        );
    }

    public function test_the_hero_leaves_the_layer_out_only_when_it_is_off(): void
    {
        $hero = (string) file_get_contents(dirname(__DIR__, 2).'/resources/views/partials/hero.blade.php');

        $this->assertSame(
            2,
            substr_count($hero, "@if(\$heroBackgroundDimmed)\n                <div class=\"absolute inset-0 bg-white/60 dark:bg-gray-950/70\"></div>"),
            'Both the image and the video overlay have to follow the setting.'
        );
    }
}
