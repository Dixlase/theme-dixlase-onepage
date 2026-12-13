<?php

/**
 * This file is part of the Dixlase OnePage theme.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 */

namespace Themes\DixlaseOnePage\Tests\Unit;

use App\Enums\ContentEditorType;
use App\Models\FrontPage;
use App\Services\ContentPreviewService;
use ReflectionClass;
use Tests\TestCase;
use Themes\DixlaseOnePage\App\Http\Controllers\Admin\Settings\AdminThemeSettingsController;

/**
 * The settings preview renders a Markdown front page the way the public page
 * does, through core's content renderer (#187).
 */
class PreviewMarkdownRenderingTest extends TestCase
{
    private const MARKDOWN = "[click](javascript:alert(1))\n\nIntro line {.lead}";

    public function test_the_preview_drops_javascript_links(): void
    {
        $html = $this->renderPreview(self::MARKDOWN);

        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringContainsString('click', $html);
    }

    public function test_the_preview_matches_the_public_page(): void
    {
        $public = app(ContentPreviewService::class)->render(self::MARKDOWN, ContentEditorType::MARKDOWN);

        $this->assertSame($public, $this->renderPreview(self::MARKDOWN));
        $this->assertStringContainsString('class="lead"', $public);
    }

    private function renderPreview(string $markdown): string
    {
        $frontPage = new FrontPage();
        $frontPage->editor_type = ContentEditorType::MARKDOWN;

        $class = new ReflectionClass(AdminThemeSettingsController::class);
        $controller = $class->newInstanceWithoutConstructor();
        $method = $class->getMethod('renderFrontContent');

        return (string) $method->invoke($controller, $frontPage, $markdown);
    }
}
