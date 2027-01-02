<?php

/**
 * This file is part of Dixlase OnePage.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 *
 * Dixlase OnePage is dual-licensed. You may use this file under either:
 *
 *   (a) the GNU General Public License version 3, as published
 *       by the Free Software Foundation; or
 *
 *   (b) a commercial license agreement obtained from exc-D inc.
 *
 * Unless you have entered into a commercial license agreement, this
 * file is governed by the GPL terms below.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, version 3 of the License.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

namespace Themes\DixlaseOnePage\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Themes\DixlaseOnePage\App\Models\ThemeSetting;

class ThemeSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = [
            // Header & Favicon
            'header_logo_id' => null,
            'header_logo_dark_id' => null,
            'favicon_id' => null,

            // Hero Section
            'hero_background_image_id' => null,
            'hero_foreground_image_id' => null,
            'hero_main_title' => 'Welcome to '.config('app.name', 'Dixlase'),
            'hero_sub_title' => 'Modern CMS Platform for Building Amazing Websites',
            'hero_button_text' => 'Get Started',
            'hero_button_link' => '#',
            'hero_button_enabled' => '1',
            'hero_button_target' => '_self',
            'hero_button_secondary_text' => 'Learn More',
            'hero_button_secondary_link' => '#features',
            'hero_button_secondary_enabled' => '1',
            'hero_background_dim' => '1',
            'hero_button_secondary_target' => '_self',
            'hero_gradient_mode' => 'primary',
            'hero_gradient_color' => '#3b82f6',
            'hero_gradient_color_2' => '#ffffff',
            'hero_gradient_color_dark' => null,
            'hero_gradient_color_2_dark' => null,
            'hero_gradient_shape' => 'radial',
            // Hero text colours (#169). 'default' keeps the theme's classes;
            // the hex values are the theme's own colours, so switching to
            // custom opens on what the operator already sees.
            'hero_main_title_color_mode' => 'default',
            'hero_main_title_color' => '#111827',
            'hero_main_title_color_dark' => null,
            'hero_sub_title_color_mode' => 'default',
            'hero_sub_title_color' => '#4b5563',
            'hero_sub_title_color_dark' => null,

            // Footer
            'footer_description' => 'Powered by Dixlase',
            'footer_links' => json_encode([]),
            // `© <year>` is rendered automatically by the front (current
            // year); persist only the editable suffix. `and Dixlase
            // contributors` matches the Dixlase-brand attribution
            // pattern used on admin surfaces.
            'footer_copyright' => config('app.name', 'Dixlase').' and Dixlase contributors',

            // SNS Links
            'footer_sns_instagram' => null,
            'footer_sns_x' => null,
            'footer_sns_facebook' => null,
            'footer_sns_tiktok' => null,
            'footer_sns_bluesky' => null,
            'footer_sns_threads' => null,
            'footer_sns_linkedin' => null,
            'footer_sns_youtube' => null,
            'footer_sns_pinterest' => null,
            'footer_sns_discord' => null,
            'footer_sns_github' => null,

            // Colors
            'primary_color' => '#3b82f6',
            'secondary_color' => '#6b7280',
            'accent_color' => '#10b981',

            // Multilingual: locale the primary settings are authored in.
            // 'auto' resolves to the site default at runtime.
            'default_locale' => 'auto',

            // Heading font family. See UpdateThemeSettingsRequest for the value set.
            'heading_font_family' => 'noto-sans-jp',
            // Per-region apply toggles (default: apply everywhere).
            'heading_font_apply_header' => '1',
            'heading_font_apply_hero' => '1',
            'heading_font_apply_footer' => '1',
            'heading_font_apply_content' => '1',
            // Per-region tracking (letter-spacing) in em, default 0 (no tracking).
            'heading_font_tracking_header' => '0',
            'heading_font_tracking_hero' => '0',
            'heading_font_tracking_footer' => '0',
            'heading_font_tracking_content' => '0',
        ];

        // Only names that are not stored yet are written. The seeder runs
        // again whenever the theme is reinstalled with --force (and when the
        // admin screen installs an uninstalled copy), so overwriting here
        // would put every saved setting back to its default (#218). A name
        // declared after the site was installed is still added.
        $existing = ThemeSetting::query()
            ->whereIn('name', array_keys($settings))
            ->pluck('name')
            ->all();
        $missing = array_diff_key($settings, array_flip($existing));

        foreach ($missing as $name => $value) {
            ThemeSetting::create(['name' => $name, 'value' => $value]);
            // getValue() may have cached the caller's fallback for a name
            // that had no row; drop it so the new default is read.
            Cache::forget(ThemeSetting::CACHE_PREFIX.$name);
        }

        $this->command?->info(sprintf('Theme settings: %d default(s) added, %d kept as saved.', count($missing), count($existing)));
    }
}
