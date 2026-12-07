<?php

namespace Tests\Browser\Studio;

use App\Enums\ContentNodeType;
use App\Enums\EntityType;
use Tests\DuskTestCase;

/**
 * Current ContentNodeType contract: row-level types per entity and their visual map.
 *
 * These assertions are pure enum checks and do not open a browser.
 */
class StudioContentStructureTest extends DuskTestCase
{
    /**
     * @test
     */
    public function it_returns_correct_allowed_types_for_books()
    {
        $expected = ['sub-book', 'volume', 'part', 'bab', 'chapter'];
        $actual = ContentNodeType::allowedValuesFor(EntityType::BOOK);

        $this->assertEquals($expected, $actual, 'Book should allow only row-level structural types');
        $this->assertNotContains('page', $actual);
        $this->assertNotContains('masalah', $actual);
        $this->assertNotContains('section', $actual);
    }

    /**
     * @test
     */
    public function it_returns_correct_allowed_types_for_manuscripts()
    {
        $expected = ['folio', 'page'];
        $actual = ContentNodeType::allowedValuesFor(EntityType::MANUSCRIPT);

        $this->assertEquals($expected, $actual, 'Manuscript rows are flat folio/page containers');
        $this->assertNotContains('chapter', $actual);
        $this->assertNotContains('masalah', $actual);
    }

    /**
     * @test
     */
    public function it_returns_correct_allowed_types_for_audio()
    {
        $expected = ['segment'];
        $actual = ContentNodeType::allowedValuesFor(EntityType::AUDIO);

        $this->assertEquals($expected, $actual, 'Audio rows are time segments only');
        $this->assertNotContains('track', $actual);
        $this->assertNotContains('marker', $actual);
    }

    /**
     * @test
     */
    public function it_returns_correct_allowed_types_for_video()
    {
        $expected = ['segment', 'scene'];
        $actual = ContentNodeType::allowedValuesFor(EntityType::VIDEO);

        $this->assertEquals($expected, $actual, 'Video rows are time segments and scenes');
        $this->assertNotContains('shot', $actual);
    }

    /**
     * @test
     */
    public function it_returns_correct_visual_map_for_book_types()
    {
        $visualMap = ContentNodeType::getVisualMap(EntityType::BOOK);

        $this->assertEquals('h1', $visualMap['sub-book']['tag']);
        $this->assertEquals('container', $visualMap['sub-book']['behavior']);

        $this->assertEquals('h2', $visualMap['volume']['tag']);
        $this->assertEquals('container', $visualMap['volume']['behavior']);

        $this->assertEquals('h2', $visualMap['part']['tag']);
        $this->assertEquals('container', $visualMap['part']['behavior']);

        $this->assertEquals('h3', $visualMap['bab']['tag']);
        $this->assertEquals('container', $visualMap['bab']['behavior']);

        $this->assertEquals('h4', $visualMap['chapter']['tag']);
        $this->assertEquals('container', $visualMap['chapter']['behavior']);

        $this->assertArrayNotHasKey('masalah', $visualMap);
        $this->assertArrayNotHasKey('section', $visualMap);
        $this->assertArrayNotHasKey('page', $visualMap);
    }

    /**
     * @test
     */
    public function it_returns_correct_visual_map_for_manuscript_markers()
    {
        $visualMap = ContentNodeType::getVisualMap(EntityType::MANUSCRIPT);

        $this->assertEquals('h4', $visualMap['folio']['tag']);
        $this->assertEquals('marker', $visualMap['folio']['behavior']);

        $this->assertEquals('h4', $visualMap['page']['tag']);
        $this->assertEquals('marker', $visualMap['page']['behavior']);

        $this->assertArrayNotHasKey('chapter', $visualMap);
        $this->assertCount(2, $visualMap);
    }

    /**
     * @test
     */
    public function it_returns_correct_visual_map_for_audio_types()
    {
        $visualMap = ContentNodeType::getVisualMap(EntityType::AUDIO);

        $this->assertEquals('h4', $visualMap['segment']['tag']);
        $this->assertEquals('marker', $visualMap['segment']['behavior']);

        $this->assertArrayNotHasKey('track', $visualMap);
        $this->assertArrayNotHasKey('marker', $visualMap);
        $this->assertCount(1, $visualMap);
    }

    /**
     * @test
     */
    public function it_returns_correct_visual_map_for_video_types()
    {
        $visualMap = ContentNodeType::getVisualMap(EntityType::VIDEO);

        $this->assertEquals('h4', $visualMap['segment']['tag']);
        $this->assertEquals('marker', $visualMap['segment']['behavior']);

        $this->assertEquals('h4', $visualMap['scene']['tag']);
        $this->assertEquals('marker', $visualMap['scene']['behavior']);

        $this->assertArrayNotHasKey('shot', $visualMap);
        $this->assertCount(2, $visualMap);
    }
}
