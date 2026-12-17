<?php

/**
 * This file is part of the Dixlase OnePage theme.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 */

namespace Themes\DixlaseOnePage\Tests\Unit;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\View;
use Tests\TestCase;
use Themes\DixlaseOnePage\App\Providers\DixlaseOnePageServiceProvider;

/**
 * Clicking a part of the theme settings preview takes the operator to its
 * setting (#186).
 *
 * The frame is the theme's own partials, so what tells that render apart
 * from the live page is a container binding, and nothing else: with it, the
 * editable parts carry the name of their setting; without it the markup is
 * byte for byte what it was before this existed. These tests hold both ends
 * of that, and hold the map in the settings screen in step with the markers
 * in the partials -- a marker whose field the listener does not know would
 * be a part that highlights on hover and then does nothing.
 */
class PreviewEditMarksTest extends TestCase
{
    /** The views that may carry a marker, relative to the theme root. */
    private const MARKED_VIEWS = [
        'resources/views/partials/header.blade.php',
        'resources/views/partials/footer.blade.php',
        'resources/views/partials/hero.blade.php',
        'resources/views/partials/hero/text-block.blade.php',
        'resources/views/admin/preview-frame.blade.php',
    ];

    private const FRAME = 'resources/views/admin/preview-frame.blade.php';

    private const SETTINGS_PREVIEW = 'resources/views/admin/settings/themes/partials/preview.blade.php';

    private const SIDEBAR = 'resources/views/admin/settings/themes/partials/sidebar.blade.php';

    private const PREVIEW_LAYOUT = 'resources/views/layouts/preview.blade.php';

    protected function setUp(): void
    {
        parent::setUp();

        require_once __DIR__.'/../../app/Helpers/DixlaseOnePageHelpers.php';

        // Theme migrations are not picked up by core's plugin migration
        // discovery, so the settings table is created here (same reason as
        // HeroTextColorTest).
        Artisan::call('migrate', [
            '--path' => 'themes/DixlaseOnePage/database/migrations',
            '--realpath' => false,
            '--force' => true,
        ]);

        $this->app->register(DixlaseOnePageServiceProvider::class);

        // Point `themes::` at this theme rather than at whichever theme the
        // test database calls active -- core resolves that namespace from the
        // active theme row, and these tests are about this theme's views.
        View::addNamespace('themes', dirname(__DIR__, 2).'/resources/views');
    }

    protected function tearDown(): void
    {
        $this->app->forgetInstance(DixlaseOnePageServiceProvider::PREVIEW_EDIT_MARKS);

        parent::tearDown();
    }

    /** Render as the theme settings preview does. */
    private function previewing(): void
    {
        $this->app->instance(DixlaseOnePageServiceProvider::PREVIEW_EDIT_MARKS, true);
    }

    private function read(string $relative): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2).'/'.$relative);
    }

    /** @return array<string, string> the hero text block's required data */
    private function heroTextBlockData(): array
    {
        return [
            'heroMainTitle' => 'Main title',
            'heroSubTitle' => 'Sub title',
            'heroButtonEnabled' => true,
            'heroButtonText' => 'Go',
            'heroButtonLink' => '/go',
            'heroButtonTarget' => '_self',
            'heroButtonSecondaryEnabled' => false,
            'heroButtonSecondaryText' => '',
            'heroButtonSecondaryLink' => '',
            'heroButtonSecondaryTarget' => '_self',
            'primaryColor' => '#2563eb',
        ];
    }

    public function test_nothing_is_marked_unless_the_render_is_the_preview(): void
    {
        $this->assertFalse(dls_onepage_preview_editing());
        $this->assertSame('', (string) dls_onepage_edit_mark('hero_main_title'));
    }

    public function test_the_mark_names_the_setting_in_the_preview(): void
    {
        $this->previewing();

        $this->assertTrue(dls_onepage_preview_editing());

        $mark = (string) dls_onepage_edit_mark('hero_main_title');

        $this->assertStringContainsString('data-dls-edit="hero_main_title"', $mark);
        $this->assertStringContainsString('title="', $mark);
    }

    public function test_the_setting_name_is_escaped(): void
    {
        $this->previewing();

        $this->assertStringContainsString(
            'data-dls-edit="a&quot;b"',
            (string) dls_onepage_edit_mark('a"b'),
            'A field name is written into an attribute and has to be escaped there.'
        );
    }

    public function test_the_hero_text_carries_no_marker_on_the_live_page(): void
    {
        $markup = (string) view('themes::partials.hero.text-block', $this->heroTextBlockData())->render();

        $this->assertStringNotContainsString('data-dls-edit', $markup);
    }

    public function test_the_hero_text_is_marked_in_the_preview(): void
    {
        $this->previewing();

        $markup = (string) view('themes::partials.hero.text-block', $this->heroTextBlockData())->render();

        $this->assertStringContainsString('data-dls-edit="hero_main_title"', $markup);
        $this->assertStringContainsString('data-dls-edit="hero_sub_title"', $markup);
    }

    public function test_the_hero_buttons_are_marked_with_their_label(): void
    {
        // A click goes to the label, not the URL (#193). Both inputs sit in
        // the same section, which the listener opens, so the operator sees
        // the URL too -- and the wording is what a click on a button means.
        $this->previewing();

        $data = $this->heroTextBlockData();
        $data['heroButtonSecondaryEnabled'] = true;
        $data['heroButtonSecondaryText'] = 'More';
        $data['heroButtonSecondaryLink'] = '/more';

        $markup = (string) view('themes::partials.hero.text-block', $data)->render();

        $this->assertStringContainsString('data-dls-edit="hero_button_text"', $markup);
        $this->assertStringContainsString('data-dls-edit="hero_button_secondary_text"', $markup);

        $this->assertStringNotContainsString(
            'data-dls-edit="hero_button_link"',
            $markup,
            'The URL is reached through the section the label opens, not by its own marker.'
        );
    }

    public function test_the_hero_buttons_carry_no_marker_on_the_live_page(): void
    {
        $data = $this->heroTextBlockData();
        $data['heroButtonSecondaryEnabled'] = true;
        $data['heroButtonSecondaryText'] = 'More';

        $markup = (string) view('themes::partials.hero.text-block', $data)->render();

        $this->assertStringNotContainsString('data-dls-edit', $markup);
    }

    /**
     * Core can render the theme's error pages from its views alone, where the
     * service provider that loads the helpers has not run. The header and the
     * footer are on every error page, so a bare call there is a 500.
     */
    public function test_the_header_and_footer_do_not_need_the_helper(): void
    {
        foreach (['header', 'footer'] as $partial) {
            $source = $this->read("resources/views/partials/{$partial}.blade.php");

            $calls = preg_match_all("/dls_onepage_edit_mark\('/", $source);
            $guarded = preg_match_all(
                "/function_exists\('dls_onepage_edit_mark'\) \? dls_onepage_edit_mark\('/",
                $source,
            );

            $this->assertGreaterThan(0, $calls, $partial);
            $this->assertSame($calls, $guarded, $partial);
        }
    }

    /** The preview layout is shared with previews that plugins render. */
    public function test_the_preview_layout_does_not_need_the_helper(): void
    {
        $source = $this->read(self::PREVIEW_LAYOUT);

        $calls = preg_match_all('/dls_onepage_preview_editing\(\)/', $source);
        $guarded = preg_match_all(
            "/function_exists\('dls_onepage_preview_editing'\) && dls_onepage_preview_editing\(\)/",
            $source,
        );

        $this->assertGreaterThan(0, $calls);
        $this->assertSame($calls, $guarded);
    }

    public function test_every_marked_part_is_a_field_the_settings_screen_knows(): void
    {
        $marked = [];

        foreach (self::MARKED_VIEWS as $view) {
            preg_match_all(
                "/dls_onepage_edit_mark\('([a-z0-9_]+)'\)/",
                $this->read($view),
                $matches
            );
            $marked = array_merge($marked, $matches[1]);
        }

        $marked = array_values(array_unique($marked));

        $this->assertNotEmpty($marked, 'No view carries a marker any more.');

        $known = $this->editTargets();

        foreach ($marked as $field) {
            $this->assertArrayHasKey(
                $field,
                $known,
                "The preview marks {$field} but the settings screen has no entry for it."
            );
        }

        foreach (array_keys($known) as $field) {
            $this->assertContains(
                $field,
                $marked,
                "The settings screen expects {$field} from the preview but no view marks it."
            );
        }
    }

    public function test_every_field_the_screen_opens_can_be_found_on_the_page(): void
    {
        $sidebar = $this->read(self::SIDEBAR);

        foreach ($this->editTargets() as $field => $target) {
            if ($target['kind'] === 'field') {
                $this->assertStringContainsString(
                    'id="'.$target['value'].'"',
                    $sidebar,
                    "Clicking {$field} focuses #{$target['value']}, which the sidebar does not have."
                );

                continue;
            }

            // A media id: the picker's hidden input takes its id from the
            // field name, which is what the picker is opened with.
            $this->assertStringContainsString(
                'name="'.$field.'"',
                $sidebar,
                "Clicking {$field} opens its media picker, which the sidebar does not have."
            );
        }
    }

    public function test_the_frame_posts_the_clicked_field_to_its_own_origin(): void
    {
        $frame = $this->read(self::FRAME);

        $this->assertStringContainsString("type: 'dixlase-preview-edit'", $frame);
        $this->assertStringContainsString('window.location.origin', $frame);
    }

    public function test_the_frame_cancels_the_click(): void
    {
        // The header logo sits inside a link to the home page: letting the
        // click through would navigate the frame away from the preview.
        $this->assertStringContainsString('event.preventDefault();', $this->read(self::FRAME));
    }

    public function test_the_settings_screen_checks_where_the_message_came_from(): void
    {
        $partial = $this->read(self::SETTINGS_PREVIEW);

        $this->assertStringContainsString('event.origin !== window.location.origin', $partial);
        $this->assertStringContainsString('event.source !== frame.contentWindow', $partial);
    }

    public function test_the_click_listener_and_the_styling_are_preview_only(): void
    {
        $this->assertStringContainsString(
            'dls_onepage_preview_editing()',
            $this->read(self::FRAME),
            'The in-frame listener has to be pushed only for the settings preview.'
        );

        $this->assertStringContainsString(
            'dls_onepage_preview_editing()',
            $this->read(self::PREVIEW_LAYOUT),
            'The hover styling has to be emitted only for the settings preview.'
        );
    }

    /**
     * The settings screen's field map, read out of the script that holds it.
     *
     * @return array<string, array{kind: string, value: string}>
     */
    private function editTargets(): array
    {
        $partial = $this->read(self::SETTINGS_PREVIEW);

        $this->assertSame(
            1,
            preg_match('/var EDIT_TARGETS = \{(.*?)\};/s', $partial, $block),
            'The settings screen no longer declares EDIT_TARGETS.'
        );

        preg_match_all(
            "/([a-z0-9_]+):\s*\{\s*(picker|field):\s*'([^']+)'/",
            $block[1],
            $entries,
            PREG_SET_ORDER
        );

        $targets = [];

        foreach ($entries as $entry) {
            $targets[$entry[1]] = ['kind' => $entry[2], 'value' => $entry[3]];
        }

        $this->assertNotEmpty($targets, 'EDIT_TARGETS is empty.');

        return $targets;
    }
}
