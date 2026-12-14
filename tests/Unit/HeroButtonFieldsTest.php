<?php

/**
 * This file is part of the Dixlase OnePage theme.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 */

namespace Themes\DixlaseOnePage\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The hero buttons' label and URL can be typed in the settings screen (#191).
 *
 * They are stored, validated, rendered and previewed, but between #80 and
 * #191 the only place they existed in the admin was a hidden input fed from
 * Alpine state: the value already stored kept being submitted unchanged, so
 * the section looked complete and the buttons simply could not be relabelled.
 * That is the failure this guards against coming back -- it is silent, and no
 * other test would notice it.
 *
 * Two shapes are asserted, because either one alone leaves the field broken:
 *
 * The visible input carries the **id** click-to-edit focuses (#186) and
 * **no name**. The hidden input in `settings.blade.php` is what posts the
 * value; a second input with the same name would post it twice, and which one
 * wins would then depend on document order.
 */
class HeroButtonFieldsTest extends TestCase
{
    private const SIDEBAR = 'resources/views/admin/settings/themes/partials/sidebar.blade.php';

    private const FORM = 'resources/views/admin/settings/themes/settings.blade.php';

    private const RULES = 'app/Http/Requests/UpdateThemeSettingsRequest.php';

    /**
     * Each field, with the Alpine property the form's hidden input reads.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function heroButtonFields(): array
    {
        return [
            'primary label' => ['hero_button_text', 'heroButtonText'],
            'primary URL' => ['hero_button_link', 'heroButtonLink'],
            'secondary label' => ['hero_button_secondary_text', 'heroButtonSecondaryText'],
            'secondary URL' => ['hero_button_secondary_link', 'heroButtonSecondaryLink'],
        ];
    }

    private function contents(string $relativePath): string
    {
        $path = dirname(__DIR__, 2).'/'.$relativePath;

        $this->assertFileExists($path);

        return (string) file_get_contents($path);
    }

    #[DataProvider('heroButtonFields')]
    public function test_the_field_has_an_input_in_the_sidebar(string $field, string $property): void
    {
        $sidebar = $this->contents(self::SIDEBAR);

        $this->assertStringContainsString(
            'id="'.$field.'"',
            $sidebar,
            "The sidebar has no input for {$field}, so the operator cannot type it."
        );

        $this->assertStringContainsString(
            'x-model="'.$property.'"',
            $sidebar,
            "The input for {$field} is not bound to {$property}, so what is typed never "
            .'reaches the hidden input that posts it, nor the preview.'
        );
    }

    #[DataProvider('heroButtonFields')]
    public function test_the_visible_input_does_not_post_the_value_a_second_time(string $field, string $property): void
    {
        $this->assertStringNotContainsString(
            'name="'.$field.'"',
            $this->contents(self::SIDEBAR),
            "The sidebar's input for {$field} must carry no name: the hidden input in the form "
            ."already posts it from {$property}, and two inputs with one name post the value twice."
        );
    }

    #[DataProvider('heroButtonFields')]
    public function test_the_form_still_posts_the_field(string $field, string $property): void
    {
        $this->assertStringContainsString(
            'name="'.$field.'" :value="'.$property.'"',
            $this->contents(self::FORM),
            "The form no longer posts {$field} from {$property}, so the value would be dropped "
            .'on save whatever the operator types.'
        );
    }

    #[DataProvider('heroButtonFields')]
    public function test_the_field_is_validated(string $field, string $property): void
    {
        $this->assertStringContainsString(
            "'".$field."'",
            $this->contents(self::RULES),
            "{$field} has no validation rule, so whatever {$property} holds would be stripped "
            .'from the request on save.'
        );
    }
}
