<?php

namespace Tests\Feature\Entities\Common;

use App\Models\Manuscript;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EntityLifecycleObserverTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function manuscript_without_work_code_keeps_it_null_and_gets_unique_slug(): void
    {
        $first = Manuscript::create(['title' => 'Observer Test Manuscript']);
        $second = Manuscript::create(['title' => 'Observer Test Manuscript']);

        $this->assertNull($first->work_code);
        $this->assertNull($second->work_code);
        $this->assertDatabaseHas('manuscripts', [
            'id' => $first->id,
            'work_code' => null,
        ]);
        $this->assertNotEmpty($first->slug);
        $this->assertNotEmpty($second->slug);
        $this->assertNotSame($first->slug, $second->slug);
    }

    #[Test]
    public function manuscript_with_explicit_work_code_persists_it(): void
    {
        $manuscript = Manuscript::create([
            'title' => 'Explicit Work Code Manuscript',
            'work_code' => 'WK-EXPLICIT-01',
            'copy_symbol' => 'CP-EXPLICIT-01',
        ]);

        $this->assertSame('WK-EXPLICIT-01', $manuscript->work_code);
        $this->assertSame('CP-EXPLICIT-01', $manuscript->copy_symbol);
        $this->assertDatabaseHas('manuscripts', [
            'id' => $manuscript->id,
            'work_code' => 'WK-EXPLICIT-01',
            'copy_symbol' => 'CP-EXPLICIT-01',
        ]);
        $this->assertNotEmpty($manuscript->slug);
    }
}
