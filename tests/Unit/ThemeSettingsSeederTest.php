<?php

/**
 * This file is part of the Dixlase OnePage theme.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 */

namespace Themes\DixlaseOnePage\Tests\Unit;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;
use Themes\DixlaseOnePage\App\Models\ThemeSetting;
use Themes\DixlaseOnePage\Database\Seeders\DatabaseSeeder;
use Themes\DixlaseOnePage\Database\Seeders\ThemeSettingsSeeder;

/**
 * The theme's seeders run again whenever the theme is reinstalled with
 * --force, and when the admin screen installs an uninstalled copy. A second
 * run must fill in only what is missing and leave every saved value alone
 * (#218).
 */
class ThemeSettingsSeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Theme migrations are not picked up by core's plugin migration
        // discovery, so the settings table is created here.
        Artisan::call('migrate', [
            '--path' => 'themes/DixlaseOnePage/database/migrations',
            '--realpath' => false,
            '--force' => true,
        ]);
    }

    public function test_a_fresh_table_gets_every_default(): void
    {
        $this->seed(ThemeSettingsSeeder::class);

        $this->assertSame('#3b82f6', ThemeSetting::where('name', 'primary_color')->value('value'));
        $this->assertSame('auto', ThemeSetting::where('name', 'default_locale')->value('value'));
        $this->assertSame('noto-sans-jp', ThemeSetting::where('name', 'heading_font_family')->value('value'));
    }

    public function test_running_again_keeps_saved_values(): void
    {
        $this->seed(ThemeSettingsSeeder::class);

        ThemeSetting::setValue('hero_main_title', 'My own title');
        ThemeSetting::setValue('primary_color', '#ff0000');
        ThemeSetting::setValue('header_logo_id', '42');
        $rows = ThemeSetting::count();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame('My own title', ThemeSetting::getValue('hero_main_title'));
        $this->assertSame('#ff0000', ThemeSetting::where('name', 'primary_color')->value('value'));
        $this->assertSame('42', ThemeSetting::where('name', 'header_logo_id')->value('value'));
        $this->assertSame($rows, ThemeSetting::count(), 'A second run must not add duplicate rows.');
    }

    public function test_a_newly_declared_default_is_added_without_touching_the_rest(): void
    {
        $this->seed(ThemeSettingsSeeder::class);

        // An install from before a setting existed: the row is missing.
        ThemeSetting::where('name', 'heading_font_tracking_content')->delete();
        ThemeSetting::setValue('accent_color', '#123456');

        $this->seed(ThemeSettingsSeeder::class);

        $this->assertSame('0', ThemeSetting::where('name', 'heading_font_tracking_content')->value('value'));
        $this->assertSame('#123456', ThemeSetting::where('name', 'accent_color')->value('value'));
    }
}
