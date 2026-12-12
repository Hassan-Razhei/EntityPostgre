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

    public function test_inline_styles_are_limited_to_safe_properties(): void
    {
        $html = '<p style="text-align: center; color: red; background-image: url(javascript:alert(1)); position: fixed; font-size: 14px">Text</p>';

        $clean = $this->sanitizer->sanitize($html);

        $this->assertStringContainsString('text-align: center', $clean);
        $this->assertStringContainsString('color: red', $clean);
        $this->assertStringContainsString('font-size: 14px', $clean);
        $this->assertStringNotContainsString('background-image', $clean);
        $this->assertStringNotContainsString('position', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
    }

    public function test_editor_data_attributes_and_html5_markup_are_preserved(): void
    {
        $html = '<h2 class="structure-marker" data-id="node-1" data-content-hash="abc" data-segment-link="true">العنوان</h2>'
            .'<p>نص عربي <mark>تمييز</mark></p>'
            .'<figure><img src="https://example.com/a.png" alt="a"><figcaption>وصف</figcaption></figure>';

        $clean = $this->sanitizer->sanitize($html);

        $this->assertStringContainsString('data-id="node-1"', $clean);
        $this->assertStringContainsString('data-content-hash="abc"', $clean);
        $this->assertStringContainsString('data-segment-link="true"', $clean);
        $this->assertStringContainsString('<mark>تمييز</mark>', $clean);
        $this->assertStringContainsString('<figure>', $clean);
        $this->assertStringContainsString('<figcaption>وصف</figcaption>', $clean);
        $this->assertStringContainsString('نص عربي', $clean);
    }

    public function test_link_targets_and_safe_schemes_are_preserved(): void
    {
        $html = '<a href="https://example.com" target="_blank" rel="opener">good</a>'
            .'<a href="mailto:a@example.com">mail</a>'
            .'<a href="tel:+123">tel</a>'
            .'<a href="javascript:alert(1)">bad</a>';

        $clean = $this->sanitizer->sanitize($html);

        $this->assertStringContainsString('href="https://example.com"', $clean);
        $this->assertStringContainsString('target="_blank"', $clean);
        $this->assertStringContainsString('mailto:', $clean);
        $this->assertStringContainsString('tel:', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('opener', $clean);
    }

    public function test_image_data_urls_are_rejected(): void
    {
        $clean = $this->sanitizer->sanitize('<img src="data:image/png;base64,AAAA" alt="x">');

        $this->assertStringNotContainsString('data:', $clean);
        $this->assertStringContainsString('alt="x"', $clean);
    }

    public function test_comments_are_removed(): void
    {
        $clean = $this->sanitizer->sanitize('<p>Text<!-- secret --></p>');

        $this->assertStringContainsString('Text', $clean);
        $this->assertStringNotContainsString('secret', $clean);
    }
}
