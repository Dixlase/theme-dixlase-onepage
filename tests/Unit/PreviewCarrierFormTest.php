<?php

/**
 * This file is part of the Dixlase OnePage theme.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 */

namespace Themes\DixlaseOnePage\Tests\Unit;

use Tests\TestCase;

/**
 * The theme settings preview re-renders by submitting a form into the
 * frame. The form has to stay in the document until that submission has
 * run: Chrome cancels a planned form navigation whose form is gone
 * ("Form submission canceled because the form is not connected", #182).
 */
class PreviewCarrierFormTest extends TestCase
{
    private const PARTIAL = 'resources/views/admin/settings/themes/partials/preview.blade.php';

    public function test_the_form_is_not_removed_right_after_it_is_submitted(): void
    {
        $partial = (string) file_get_contents(dirname(__DIR__, 2).'/'.self::PARTIAL);

        $this->assertStringContainsString('carrier.submit();', $partial);
        $this->assertDoesNotMatchRegularExpression(
            '/carrier\.submit\(\);\s*\S*remove/',
            $partial,
            'Removing the form in the same task as submit() cancels the preview render.'
        );
    }
}
