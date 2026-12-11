<?php

namespace Tests\Feature\Console;

use App\Console\Commands\SyncManuscriptPages;
use ReflectionMethod;
use Tests\TestCase;

class SyncManuscriptAttrsTest extends TestCase
{
    public function test_generated_segment_links_match_the_editor_schema(): void
    {
        $command = app(SyncManuscriptPages::class);
        $method = new ReflectionMethod($command, 'generateJsonContent');
        $method->setAccessible(true);

        $json = $method->invoke($command, 'صفحة 1', 'نص الصفحة', 'node-uuid-1', 'page', 12.5);

        $attrs = $json['content'][0]['content'][0]['marks'][0]['attrs'];

        $this->assertSame('node-uuid-1', $attrs['segmentId']);
        $this->assertSame(12.5, $attrs['startTime']);
        $this->assertSame('صفحة 1', $attrs['title']);
        $this->assertArrayNotHasKey('link', $attrs);
        $this->assertArrayNotHasKey('json', $attrs);
    }
}
