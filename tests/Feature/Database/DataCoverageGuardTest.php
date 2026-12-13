<?php

namespace Tests\Feature\Database;

use App\Models\Deletion;
use Database\Seeders\DeletionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionClass;
use Tests\TestCase;

/**
 * حارس تغطية البيانات: يمنع إضافة موديل بلا factory أو seeder غير مسجّل.
 */
class DataCoverageGuardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Seeders مستثناة من التسجيل مع سبب موثق.
     *
     * @var array<string, string>
     */
    private const SEEDERS_EXEMPT_FROM_REGISTRATION = [
        'SeedRealisticData' => 'Legacy unused seeder; active implementation is App\\Console\\Commands\\SeedRealisticData.',
    ];

    /**
     * موديلات وقت التشغيل المستثناة من شرط وجود factory مع سبب موثق.
     *
     * @var array<string, string>
     */
    private const MODELS_EXEMPT_FROM_FACTORY = [];

    public function test_every_concrete_model_has_a_factory(): void
    {
        $missing = [];

        foreach (glob(app_path('Models/*.php')) ?: [] as $file) {
            $class = 'App\\Models\\'.basename($file, '.php');

            if (! class_exists($class)) {
                continue;
            }

            $reflection = new ReflectionClass($class);

            if ($reflection->isAbstract() || $reflection->isInterface() || $reflection->isTrait()) {
                continue;
            }

            if (array_key_exists($class, self::MODELS_EXEMPT_FROM_FACTORY)) {
                continue;
            }

            $factory = database_path('factories/'.$reflection->getShortName().'Factory.php');

            if (! is_file($factory)) {
                $missing[] = $class;
            }
        }

        $this->assertSame(
            [],
            $missing,
            'موديلات ملموسة بلا factories: '.implode(', ', $missing),
        );
    }

    public function test_every_seeder_is_registered_in_database_seeder(): void
    {
        $registrar = (string) file_get_contents(database_path('seeders/DatabaseSeeder.php'));
        $missing = [];

        foreach (glob(database_path('seeders/*.php')) ?: [] as $file) {
            $seeder = basename($file, '.php');

            if ($seeder === 'DatabaseSeeder') {
                continue;
            }

            if (array_key_exists($seeder, self::SEEDERS_EXEMPT_FROM_REGISTRATION)) {
                continue;
            }

            if (! str_contains($registrar, $seeder.'::class')) {
                $missing[] = $seeder;
            }
        }

        $this->assertSame(
            [],
            $missing,
            'Seeders غير مسجلة في DatabaseSeeder: '.implode(', ', $missing),
        );
    }

    public function test_deletion_seeder_creates_archived_deletions(): void
    {
        $this->seed(DeletionSeeder::class);

        $this->assertGreaterThan(0, Deletion::query()->count());
    }
}
