<?php

namespace Tests\Feature\Entities\Common;

use App\Models\Manuscript;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UnifiedEditorSiblingsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function studio_show_groups_manuscript_siblings_by_exact_work_code(): void
    {
        $user = User::factory()->editor()->create();

        $main = Manuscript::factory()->create([
            'title' => 'Studio Main Manuscript',
            'slug' => 'studio-main-manuscript',
            'work_code' => 'WK-STUDIO-1',
            'copy_symbol' => 'CP-STUDIO-MAIN',
        ]);

        $sibling = Manuscript::factory()->create([
            'title' => 'Studio Sibling Manuscript',
            'slug' => 'studio-sibling-manuscript',
            'work_code' => 'WK-STUDIO-1',
            'copy_symbol' => 'CP-STUDIO-SIB',
        ]);

        // Shares the textual prefix with WK-STUDIO-1 but is a different work_code.
        Manuscript::factory()->create([
            'title' => 'Studio Prefixed Manuscript',
            'slug' => 'studio-prefixed-manuscript',
            'work_code' => 'WK-STUDIO-10',
            'copy_symbol' => 'CP-STUDIO-OTHER',
        ]);

        $response = $this->actingAs($user)->get(route('studio.show', [
            'type' => 'manuscript',
            'slug' => $main->slug,
        ]));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Technologies/Studio/StudioLayout', false)
            ->where('entity.id', $main->id)
            ->has('entity.siblings', 1)
            ->where('entity.siblings.0.id', $sibling->id)
            ->where('entity.siblings.0.slug', 'studio-sibling-manuscript')
            ->where('entity.siblings.0.work_code', 'WK-STUDIO-1')
            ->where('entity.siblings.0.copy_symbol', 'CP-STUDIO-SIB')
        );
    }
}
