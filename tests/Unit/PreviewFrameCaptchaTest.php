<?php

/**
 * This file is part of the Dixlase OnePage theme.
 *
 * Copyright (C) 2026 exc-D inc. and Dixlase contributors
 * https://exc-d.com
 */

namespace Themes\DixlaseOnePage\Tests\Unit;

use App\Helpers\CaptchaHelper;
use Illuminate\Support\Facades\Blade;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;
use Themes\DixlaseOnePage\App\Http\Controllers\Admin\Settings\AdminThemeSettingsController;

/**
 * The preview frame renders the theme's real partials, inquiry section
 * included, so it used to draw a live CAPTCHA widget. The view hid it with
 * `display: none`, which hides a widget that has already loaded — and
 * loading it is the whole cost: the provider's script, a third-party round
 * trip, and a font request core's `font-src` blocks. Each blocked load makes
 * the browser post a CSP violation report, and the frame re-renders on every
 * change the operator makes, so one open settings screen produced a sustained
 * stream of reports (#159; the receiving side was core #1138).
 *
 * Core offers a render-only opt-in for exactly this (#1128 / #1129): the
 * renderer calls CaptchaHelper::markPreviewRender() and `<x-captcha>` emits
 * nothing. Verification never reads that marker, so a form that really
 * submits is unaffected.
 *
 * Deleting the CSS means the theme now depends entirely on that opt-in, so
 * this pins both halves: every preview action declares the preview render,
 * and core still honours the declaration.
 */
class PreviewFrameCaptchaTest extends TestCase
{
    /** The view every preview action renders. */
    private const PREVIEW_VIEW = 'themes::admin.preview-frame';

    /** Relative to the theme root. */
    private const PREVIEW_VIEW_FILE = 'resources/views/admin/preview-frame.blade.php';

    /**
     * The source lines of one method, as written.
     */
    private function methodSource(ReflectionMethod $method): string
    {
        $lines = file($method->getFileName());

        return implode('', array_slice(
            $lines,
            $method->getStartLine() - 1,
            $method->getEndLine() - $method->getStartLine() + 1
        ));
    }

    /**
     * Every public action of the controller that renders the preview view.
     *
     * Discovered rather than listed, so an action added later is covered
     * without this file being touched — the same approach PreviewFrameCspTest
     * takes for the framing opt-in.
     *
     * @return array<int, ReflectionMethod>
     */
    private function previewActions(): array
    {
        $class = new ReflectionClass(AdminThemeSettingsController::class);

        $actions = array_values(array_filter(
            $class->getMethods(ReflectionMethod::IS_PUBLIC),
            fn (ReflectionMethod $m) => $m->getDeclaringClass()->getName() === AdminThemeSettingsController::class
                && str_contains($this->methodSource($m), self::PREVIEW_VIEW)
        ));

        $this->assertNotEmpty(
            $actions,
            'No action renders '.self::PREVIEW_VIEW.' any more, so this test is checking '
            .'nothing. Either the view was renamed or the preview moved; follow it.'
        );

        return $actions;
    }

    private function previewViewSource(): string
    {
        $path = dirname(__DIR__, 2).'/'.self::PREVIEW_VIEW_FILE;

        $this->assertFileExists($path);

        return (string) file_get_contents($path);
    }

    public function test_core_offers_the_preview_render_opt_in(): void
    {
        $this->assertTrue(
            method_exists(CaptchaHelper::class, 'markPreviewRender'),
            'CaptchaHelper::markPreviewRender() is missing, so this core predates the opt-in '
            .'(core 0.2.21, #1128 / #1129). theme.json pins `requires.dixlase` at >=0.2.21 for '
            .'this reason; without the method the preview draws a live CAPTCHA again and the '
            .'controller fatals.'
        );
    }

    public function test_every_preview_action_declares_a_preview_render(): void
    {
        foreach ($this->previewActions() as $action) {
            $this->assertStringContainsString(
                'declarePreviewRender()',
                $this->methodSource($action),
                "AdminThemeSettingsController::{$action->getName()}() renders "
                .self::PREVIEW_VIEW.' but does not call declarePreviewRender(). The frame then '
                .'loads the CAPTCHA provider on every re-render, and nothing reports it — the '
                .'preview still looks right, because the widget is the only thing that changes.'
            );
        }
    }

    public function test_the_helper_asks_core_to_suppress_the_widget(): void
    {
        $class = new ReflectionClass(AdminThemeSettingsController::class);

        $this->assertTrue(
            $class->hasMethod('declarePreviewRender'),
            'declarePreviewRender() is what the preview actions call; without it they cannot opt in.'
        );

        $this->assertStringContainsString(
            'markPreviewRender',
            $this->methodSource($class->getMethod('declarePreviewRender')),
            'declarePreviewRender() must call CaptchaHelper::markPreviewRender(). That is the '
            .'only thing core reads before deciding whether to emit the widget.'
        );
    }

    public function test_the_preview_view_hides_no_widget_with_css(): void
    {
        $source = $this->previewViewSource();

        foreach (['cf-turnstile', 'g-recaptcha', 'grecaptcha-badge', 'captcha-container', 'recaptcha-container'] as $selector) {
            $this->assertStringNotContainsString(
                $selector,
                $source,
                'The preview view names `'.$selector.'`, which means a CAPTCHA widget is being '
                .'hidden rather than not drawn. Hiding it leaves every cost in place — the '
                .'script, the third-party round trip and the blocked font request — and only '
                .'removes the evidence. Declare the preview render instead (#159).'
            );
        }
    }

    public function test_a_preview_render_emits_no_widget(): void
    {
        CaptchaHelper::markPreviewRender();

        $this->assertSame(
            '',
            trim($this->renderCaptcha()),
            "Core's <x-captcha> still emitted a widget after markPreviewRender(). The theme "
            .'deleted its CSS fallback, so this is the only thing stopping the preview from '
            .'loading the provider on every re-render.'
        );
    }

    public function test_an_ordinary_render_still_emits_the_widget(): void
    {
        $this->assertStringContainsString(
            'cf-turnstile',
            $this->renderCaptcha(),
            'Without markPreviewRender() the widget must still be drawn. If it is not, the '
            .'test above passes for the wrong reason and proves nothing about the opt-in.'
        );
    }

    /**
     * Core's CAPTCHA component, with a stand-in widget.
     *
     * `enabled` and `widget` are plain props, so nothing here reaches the
     * database or a provider.
     */
    private function renderCaptcha(): string
    {
        return Blade::render(
            '<x-captcha :enabled="$enabled" :widget="$widget" />',
            ['enabled' => true, 'widget' => '<div class="cf-turnstile"></div>']
        );
    }
}
