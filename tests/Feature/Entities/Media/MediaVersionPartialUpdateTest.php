<?php

namespace Tests\Feature\Entities\Media;

use App\Models\Audio;
use App\Models\Manuscript;
use App\Models\Publisher;
use App\Models\Version;
use App\Services\MediaManagerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MediaVersionPartialUpdateTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function mediaEntityProvider(): array
    {
        return [
            'manuscript' => [Manuscript::class, 'manuscript', 'pdf'],
            'audio' => [Audio::class, 'audio', 'mp3'],
        ];
    }

    #[Test]
    #[DataProvider('mediaEntityProvider')]
    public function partial_metadata_update_preserves_existing_version_fields(string $modelClass, string $type, string $format): void
    {
        [$entity, $version, $publisher, $filePath] = $this->createEntityWithVersion($modelClass, $type, $format);

        $updated = app(MediaManagerService::class)->updateMedia($entity, [
            'title' => 'Updated '.$type.' title',
            'type' => $type,
        ]);

        $this->assertSame('Updated '.$type.' title', $updated->fresh()->title);
        $this->assertVersionFields($version->fresh(), $publisher, $filePath, $format);
    }

    #[Test]
    #[DataProvider('mediaEntityProvider')]
    public function partial_version_update_changes_only_the_sent_version_field(string $modelClass, string $type, string $format): void
    {
        [$entity, $version, $publisher, $filePath] = $this->createEntityWithVersion($modelClass, $type, $format);

        app(MediaManagerService::class)->updateMedia($entity, [
            'isbn' => '978-1-222222-22-2',
            'type' => $type,
        ]);

        $version->refresh();

        $this->assertSame('978-1-222222-22-2', $version->isbn);
        $this->assertSame($filePath, $version->file_path);
        $this->assertSame($publisher->id, $version->publisher_id);
        $this->assertSame($format, $version->format);
        $this->assertSame(123456, $version->file_size);
    }

    /**
     * @param  class-string<Manuscript|Audio>  $modelClass
     * @return array{Manuscript|Audio, Version, Publisher, string}
     */
    private function createEntityWithVersion(string $modelClass, string $type, string $format): array
    {
        $entity = $modelClass::factory()->create([
            'title' => 'Original '.$type.' title',
        ]);

        $publisher = Publisher::factory()->create([
            'name' => 'دار '.$type,
        ]);

        $filePath = 'media/'.$type.'/original.'.$format;

        $version = Version::factory()->create([
            'versionable_type' => $type,
            'versionable_id' => $entity->id,
            'publisher_id' => $publisher->id,
            'title' => 'Original version',
            'file_path' => $filePath,
            'isbn' => '978-1-111111-11-1',
            'format' => $format,
            'file_size_bytes' => 123456,
        ]);

        return [$entity, $version, $publisher, $filePath];
    }

    private function assertVersionFields(Version $version, Publisher $publisher, string $filePath, string $format): void
    {
        $this->assertSame($filePath, $version->file_path);
        $this->assertSame($publisher->id, $version->publisher_id);
        $this->assertSame('978-1-111111-11-1', $version->isbn);
        $this->assertSame($format, $version->format);
        $this->assertSame(123456, $version->file_size);
    }
}
