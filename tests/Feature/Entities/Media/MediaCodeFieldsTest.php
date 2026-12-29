<?php

namespace Tests\Feature\Entities\Media;

use App\Models\Audio;
use App\Models\Manuscript;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MediaCodeFieldsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->superAdmin()->create();
        $this->actingAs($this->user);
        Storage::fake('media');
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function mediaCodeEntityProvider(): array
    {
        return [
            'manuscript' => [Manuscript::class, 'manuscripts', 'work_code'],
            'audio' => [Audio::class, 'audios', 'event_code'],
            'video' => [Video::class, 'videos', 'event_code'],
        ];
    }

    // ==========================================
    // STORE BOUNDARIES
    // ==========================================

    #[Test]
    #[DataProvider('mediaCodeEntityProvider')]
    public function store_persists_code_fields_at_max_length(string $modelClass, string $routePrefix, string $codeField): void
    {
        $title = 'Max Length '.$routePrefix.' '.uniqid();
        $code = 'C'.str_repeat('X', 49);
        $symbol = 'S'.str_repeat('Y', 19);

        $response = $this->post(route("{$routePrefix}.store"), [
            'title' => $title,
            $codeField => $code,
            'copy_symbol' => $symbol,
        ]);

        $response->assertRedirect(route("{$routePrefix}.index"));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas((new $modelClass)->getTable(), [
            'title' => $title,
            $codeField => $code,
            'copy_symbol' => $symbol,
        ]);
    }

    #[Test]
    #[DataProvider('mediaCodeEntityProvider')]
    public function store_rejects_code_field_longer_than_50_characters(string $modelClass, string $routePrefix, string $codeField): void
    {
        $title = 'Too Long Code '.$routePrefix.' '.uniqid();

        $response = $this->post(route("{$routePrefix}.store"), [
            'title' => $title,
            $codeField => str_repeat('X', 51),
        ]);

        $response->assertSessionHasErrors([
            $codeField => $this->maxMessage($codeField, 50),
        ]);
        $this->assertDatabaseMissing((new $modelClass)->getTable(), ['title' => $title]);
    }

    #[Test]
    #[DataProvider('mediaCodeEntityProvider')]
    public function store_rejects_copy_symbol_longer_than_20_characters(string $modelClass, string $routePrefix, string $codeField): void
    {
        $title = 'Too Long Symbol '.$routePrefix.' '.uniqid();

        $response = $this->post(route("{$routePrefix}.store"), [
            'title' => $title,
            $codeField => 'VALID-CODE-001',
            'copy_symbol' => str_repeat('Y', 21),
        ]);

        $response->assertSessionHasErrors([
            'copy_symbol' => $this->maxMessage('copy_symbol', 20),
        ]);
        $this->assertDatabaseMissing((new $modelClass)->getTable(), ['title' => $title]);
    }

    // ==========================================
    // UPDATE BOUNDARIES
    // ==========================================

    #[Test]
    #[DataProvider('mediaCodeEntityProvider')]
    public function update_persists_code_fields_at_max_length(string $modelClass, string $routePrefix, string $codeField): void
    {
        $description = 'Keep this description';
        $model = $modelClass::factory()->create([
            'description' => $description,
        ]);
        $code = 'U'.str_repeat('X', 49);
        $symbol = 'T'.str_repeat('Y', 19);

        $response = $this->put(route("{$routePrefix}.update", $model), [
            'title' => $model->title,
            $codeField => $code,
            'copy_symbol' => $symbol,
        ]);

        $response->assertRedirect(route("{$routePrefix}.show", $model));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas($model->getTable(), [
            'id' => $model->id,
            'description' => $description,
            $codeField => $code,
            'copy_symbol' => $symbol,
        ]);
    }

    #[Test]
    #[DataProvider('mediaCodeEntityProvider')]
    public function update_rejects_code_field_longer_than_50_characters(string $modelClass, string $routePrefix, string $codeField): void
    {
        $initialCode = 'KEEP-'.$routePrefix;
        $model = $modelClass::factory()->create([
            $codeField => $initialCode,
            'copy_symbol' => 'KEEP-'.substr($routePrefix, 0, 8),
        ]);

        $response = $this->put(route("{$routePrefix}.update", $model), [
            'title' => $model->title,
            $codeField => str_repeat('X', 51),
        ]);

        $response->assertSessionHasErrors([
            $codeField => $this->maxMessage($codeField, 50),
        ]);
        $this->assertDatabaseHas($model->getTable(), [
            'id' => $model->id,
            $codeField => $initialCode,
        ]);
    }

    #[Test]
    #[DataProvider('mediaCodeEntityProvider')]
    public function update_rejects_copy_symbol_longer_than_20_characters(string $modelClass, string $routePrefix, string $codeField): void
    {
        $model = $modelClass::factory()->create([
            $codeField => 'KEEP-'.$routePrefix,
            'copy_symbol' => 'KEEP-'.substr($routePrefix, 0, 8),
        ]);

        $response = $this->put(route("{$routePrefix}.update", $model), [
            'title' => $model->title,
            'copy_symbol' => str_repeat('Y', 21),
        ]);

        $response->assertSessionHasErrors([
            'copy_symbol' => $this->maxMessage('copy_symbol', 20),
        ]);
        $this->assertDatabaseHas($model->getTable(), [
            'id' => $model->id,
            'copy_symbol' => 'KEEP-'.substr($routePrefix, 0, 8),
        ]);
    }

    // ==========================================
    // PARTIAL UPDATES
    // ==========================================

    #[Test]
    #[DataProvider('mediaCodeEntityProvider')]
    public function partial_update_of_copy_symbol_preserves_other_fields(string $modelClass, string $routePrefix, string $codeField): void
    {
        $originalTitle = 'Original '.$routePrefix.' title';
        $model = $modelClass::factory()->create([
            'title' => $originalTitle,
            'description' => 'Original description',
            $codeField => 'KEEP-'.$routePrefix,
            'copy_symbol' => 'CP-OLD-'.substr($routePrefix, 0, 6),
        ]);

        $response = $this->put(route("{$routePrefix}.update", $model), [
            'copy_symbol' => 'CP-NEW-'.substr($routePrefix, 0, 6),
        ]);

        $response->assertRedirect(route("{$routePrefix}.show", $model));
        $response->assertSessionHasNoErrors();

        $model->refresh();
        $this->assertSame('CP-NEW-'.substr($routePrefix, 0, 6), $model->copy_symbol);
        $this->assertSame($originalTitle, $model->title);
        $this->assertSame('Original description', $model->description);
        $this->assertSame('KEEP-'.$routePrefix, $model->{$codeField});
    }

    #[Test]
    #[DataProvider('mediaCodeEntityProvider')]
    public function partial_update_of_primary_code_field_preserves_other_fields_via_patch(string $modelClass, string $routePrefix, string $codeField): void
    {
        $originalTitle = 'Partial '.$routePrefix.' title';
        $model = $modelClass::factory()->create([
            'title' => $originalTitle,
            'description' => 'Partial description',
            $codeField => 'OLD-'.$routePrefix,
            'copy_symbol' => 'CP-KEEP-'.substr($routePrefix, 0, 5),
        ]);

        $response = $this->patch(route("{$routePrefix}.update", $model), [
            $codeField => 'NEW-'.$routePrefix,
        ]);

        $response->assertRedirect(route("{$routePrefix}.show", $model));
        $response->assertSessionHasNoErrors();

        $model->refresh();
        $this->assertSame('NEW-'.$routePrefix, $model->{$codeField});
        $this->assertSame($originalTitle, $model->title);
        $this->assertSame('Partial description', $model->description);
        $this->assertSame('CP-KEEP-'.substr($routePrefix, 0, 5), $model->copy_symbol);
    }

    // ==========================================
    // LEGACY code FIELD IGNORED
    // ==========================================

    #[Test]
    #[DataProvider('mediaCodeEntityProvider')]
    public function store_ignores_legacy_code_field(string $modelClass, string $routePrefix, string $codeField): void
    {
        $title = 'Legacy Code '.$routePrefix.' '.uniqid();

        $response = $this->post(route("{$routePrefix}.store"), [
            'title' => $title,
            'code' => 'LEGACY_CODE_001',
        ]);

        $response->assertRedirect(route("{$routePrefix}.index"));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas((new $modelClass)->getTable(), [
            'title' => $title,
            $codeField => null,
        ]);
    }

    #[Test]
    #[DataProvider('mediaCodeEntityProvider')]
    public function update_ignores_legacy_code_field(string $modelClass, string $routePrefix, string $codeField): void
    {
        $model = $modelClass::factory()->create([
            $codeField => 'KEEP-'.$routePrefix,
            'copy_symbol' => 'CP-KEEP-'.substr($routePrefix, 0, 5),
        ]);

        $response = $this->put(route("{$routePrefix}.update", $model), [
            'title' => $model->title,
            'code' => 'LEGACY_CODE_002',
        ]);

        $response->assertRedirect(route("{$routePrefix}.show", $model));
        $response->assertSessionHasNoErrors();

        $model->refresh();
        $this->assertSame('KEEP-'.$routePrefix, $model->{$codeField});
        $this->assertSame('CP-KEEP-'.substr($routePrefix, 0, 5), $model->copy_symbol);
    }

    private function maxMessage(string $field, int $max): string
    {
        return __('validation.max.string', [
            'attribute' => str_replace('_', ' ', $field),
            'max' => $max,
        ]);
    }
}
