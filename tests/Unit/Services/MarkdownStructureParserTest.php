<?php

namespace Tests\Unit\Services;

use App\Enums\ContentNodeType;
use App\Enums\EditorNodeType;
use App\Enums\EntityType;
use App\Services\Book\MarkdownStructureParser;
use Tests\TestCase;

class MarkdownStructureParserTest extends TestCase
{
    /**
     * H1–H4 only produce database row nodes; H5–H8 never become rows.
     */
    public function test_parser_detects_heading_levels_accurately(): void
    {
        $markdown = "# Level 1\nContent 1\n## Level 2\nContent 2\n### Level 3\nContent 3\n#### Level 4\nContent 4\n##### Level 5\nContent 5\n###### Level 6\n####### Level 7\n######## Level 8";

        $parser = new MarkdownStructureParser;
        $structure = $parser->parse($markdown);

        $this->assertCount(4, $structure);
        $this->assertSame([
            ContentNodeType::SUB_BOOK->value,
            ContentNodeType::PART->value,
            ContentNodeType::BAB->value,
            ContentNodeType::CHAPTER->value,
        ], array_column($structure, 'type'));

        foreach ($structure as $node) {
            $this->assertContains($node['type'], ContentNodeType::allowedValuesFor(EntityType::BOOK));
        }
    }

    /**
     * H5–H8 are preserved as heading blocks inside the last H1–H4 node.
     */
    public function test_parser_keeps_h5_to_h8_as_heading_blocks_without_creating_rows(): void
    {
        $markdown = "# Book\n## Part\n### Bab\n#### Chapter\n##### Masalah-like heading\nbody 5\n###### Nested heading\n####### Deeper heading\n######## Deepest heading";

        $parser = new MarkdownStructureParser;
        $structure = $parser->parse($markdown);

        $this->assertCount(4, $structure);
        $this->assertNotContains(
            EditorNodeType::MASALAH->value,
            array_column($structure, 'type')
        );

        $blocks = $structure[3]['blocks'];
        $headingBlocks = array_values(array_filter(
            $blocks,
            fn (array $block): bool => $block['type'] === 'heading'
        ));

        $this->assertCount(4, $headingBlocks);
        $this->assertSame([5, 6, 7, 8], array_column(array_column($headingBlocks, 'attrs'), 'level'));
        $this->assertSame('Masalah-like heading', $headingBlocks[0]['content'][0]['text']);
        $this->assertSame('Deepest heading', $headingBlocks[3]['content'][0]['text']);

        // The paragraph after H5 still belongs to the same structural node.
        $this->assertSame('paragraph', $blocks[1]['type']);
        $this->assertSame('body 5', $blocks[1]['content'][0]['text']);
    }

    /**
     * Test that paragraphs are attached to the nearest preceding heading.
     */
    public function test_parser_attaches_paragraphs_to_correct_parent(): void
    {
        $markdown = "# Intro\nParagraph 1\nParagraph 2\n## Deep\nParagraph 3";

        $parser = new MarkdownStructureParser;
        $structure = $parser->parse($markdown);

        $this->assertCount(2, $structure[0]['blocks']); // Intro has 2 paragraphs
        $this->assertCount(1, $structure[1]['blocks']); // Deep has 1 paragraph
        $this->assertSame('Paragraph 1', $structure[0]['blocks'][0]['content'][0]['text']);
    }

    /**
     * Test semantic hierarchy based on depth.
     */
    public function test_parser_creates_semantic_hierarchy_by_depth(): void
    {
        $markdown = "# Parent\n## Child 1\n## Child 2\n### Grandchild";

        $parser = new MarkdownStructureParser;
        $hierarchy = $parser->buildHierarchy($markdown);

        $this->assertCount(1, $hierarchy); // One root H1
        $this->assertCount(2, $hierarchy[0]['children']); // Two H2 children
        $this->assertCount(1, $hierarchy[0]['children'][1]['children']); // Second H2 has one H3 child
    }

    /**
     * H5–H8 remain blocks, so the hierarchy never nests beyond H4.
     */
    public function test_parser_handles_ultra_deep_nesting_up_to_h8(): void
    {
        $markdown = "# H1\n## H2\n### H3\n#### H4\n##### H5\n###### H6\n####### H7\n######## H8";

        $parser = new MarkdownStructureParser;
        $hierarchy = $parser->buildHierarchy($markdown);

        $h4 = $hierarchy[0]['children'][0]['children'][0]['children'][0];

        $this->assertCount(1, $hierarchy);
        $this->assertSame(ContentNodeType::CHAPTER->value, $h4['type']);
        $this->assertSame([], $h4['children']);
        $this->assertSame([5, 6, 7, 8], array_column(
            array_column(
                array_values(array_filter($h4['blocks'], fn (array $block): bool => $block['type'] === 'heading')),
                'attrs'
            ),
            'level'
        ));
    }

    /**
     * Headings below the threshold before any structural row cannot create a row.
     */
    public function test_parser_ignores_h5_to_h8_before_any_structural_heading(): void
    {
        $markdown = "##### Orphan heading\nSome text\n######## Another orphan";

        $parser = new MarkdownStructureParser;
        $structure = $parser->parse($markdown);

        $this->assertSame([], $structure);
    }
}
