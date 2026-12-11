<?php

namespace Tests\Feature\Security;

use App\Services\Content\HtmlSanitizer;
use Tests\TestCase;

class HtmlSanitizationTest extends TestCase
{
    private HtmlSanitizer $sanitizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sanitizer = app(HtmlSanitizer::class);
    }

    public function test_script_and_event_handlers_are_removed(): void
    {
        $html = '<p onclick="alert(1)">Hello<script>alert(1)</script></p>';

        $clean = $this->sanitizer->sanitize($html);

        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringContainsString('Hello', $clean);
    }

    public function test_dangerous_urls_and_embeds_are_removed(): void
    {
        $html = '<a href="javascript:alert(1)">x</a><iframe src="https://evil.test"></iframe><img src=x onerror=alert(1)>';

        $clean = $this->sanitizer->sanitize($html);

        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
    }

    public function test_safe_editor_markup_is_preserved(): void
    {
        $html = '<h2 class="structure-marker" data-id="node-1" data-type="chapter">Title</h2>'
            .'<p><strong>bold</strong> <em>italic</em></p>'
            .'<table><tbody><tr><td>cell</td></tr></tbody></table>';

        $clean = $this->sanitizer->sanitize($html);

        $this->assertStringContainsString('structure-marker', $clean);
        $this->assertStringContainsString('data-id="node-1"', $clean);
        $this->assertStringContainsString('<strong>bold</strong>', $clean);
        $this->assertStringContainsString('<em>italic</em>', $clean);
        $this->assertStringContainsString('<table>', $clean);
    }
}
