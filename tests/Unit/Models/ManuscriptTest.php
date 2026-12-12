<?php

namespace Tests\Unit\Models;

use App\Models\Entity;
use App\Models\Manuscript;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ManuscriptTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function manuscript_extends_entity()
    {
        $manuscript = new Manuscript(['title' => 'Test Manuscript']);
        $this->assertInstanceOf(Entity::class, $manuscript);
    }

    #[Test]
    public function manuscript_has_historical_properties()
    {
        $manuscript = Manuscript::create([
            'title' => 'كتاب الطب النبوي',
            'manuscript_century' => '14',
            'pages' => 350,
        ]);

        $this->assertEquals('كتاب الطب النبوي', $manuscript->title);
        $this->assertEquals('كتاب-الطب-النبوي', $manuscript->slug); // تغيير التوقع
        $this->assertEquals('14', $manuscript->manuscript_century);
        $this->assertEquals(350, $manuscript->pages);
        $this->assertTrue($manuscript->isAncient());
        $this->assertFalse($manuscript->isModern());
    }

    #[Test]
    public function manuscript_calculates_age_correctly()
    {
        $manuscript = Manuscript::create([
            'title' => 'Old Book',
            'manuscript_century' => '10', // القرن 10 الميلادي
        ]);

        // العمر التقريبي = السنة الحالية - (900 + 1)
        $expectedAge = date('Y') - 901;
        $this->assertEquals($expectedAge, $manuscript->age);
    }
}
