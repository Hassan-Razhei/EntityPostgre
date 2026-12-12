<?php

namespace Tests\Unit\Factories;

use App\Models\Activity;
use App\Models\Audio;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Comment;
use App\Models\Manuscript;
use App\Models\Note;
use App\Models\Series;
use App\Models\Tag;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FactoryGenerationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_generate_media_entities()
    {
        $video = Video::factory()->create();
        $this->assertNotNull($video->id);
        $this->assertNotNull($video->title);
        $this->assertNotNull($video->format);

        $audio = Audio::factory()->create();
        $this->assertNotNull($audio->id);
        $this->assertNotNull($audio->format);
        $this->assertNotNull($audio->bitrate);

        $manuscript = Manuscript::factory()->create();
        $this->assertNotNull($manuscript->id);
        $this->assertNotNull($manuscript->manuscript_century);
    }

    #[Test]
    public function it_can_generate_grouping_entities()
    {
        $collection = Collection::factory()->create();
        $this->assertNotNull($collection->id);
        $this->assertNotNull($collection->name);
        $this->assertNotNull($collection->user_id);

        $series = Series::factory()->create();
        $this->assertNotNull($series->id);
        $this->assertNotNull($series->title);
    }

    #[Test]
    public function it_can_generate_polymorphic_relations_and_interactions()
    {
        $tag = Tag::factory()->create();
        $this->assertNotNull($tag->id);
        $this->assertNotNull($tag->slug);

        $category = Category::factory()->create();
        $this->assertNotNull($category->id);

        $activity = Activity::factory()->create();
        $this->assertNotNull($activity->id);
        $this->assertNotNull($activity->entity_id);
        $this->assertNotNull($activity->user_id);

        $comment = Comment::factory()->create();
        $this->assertNotNull($comment->id);
        $this->assertNotNull($comment->entity_id);
        $this->assertNotNull($comment->user_id);

        $note = Note::factory()->create();
        $this->assertNotNull($note->id);
        $this->assertNotNull($note->entity_id);
        $this->assertNotNull($note->user_id);
    }
}
