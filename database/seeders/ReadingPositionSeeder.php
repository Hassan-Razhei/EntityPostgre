<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\ReadingPosition;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * بذر مواضع القراءة (شاشة «متابعة القراءة»).
 * حتمي: بذرة عشوائية ثابتة + مفتاح تكرار (user/entity) فلا تراكم.
 */
class ReadingPositionSeeder extends Seeder
{
    private const RANDOM_SEED = 20261130;

    private const USERS = 20;

    private const POSITIONS_PER_USER = 3;

    public function run(): void
    {
        mt_srand(self::RANDOM_SEED);

        $users = User::query()->orderBy('id')->limit(self::USERS)->get();
        $books = Book::query()->orderBy('id')->limit(200)->get();

        if ($users->isEmpty() || $books->isEmpty()) {
            $this->command?->warn('تعذّر بذر مواضع القراءة: لا مستخدمين أو كتب.');

            return;
        }

        $created = 0;
        $bookCount = $books->count();

        foreach ($users as $userIndex => $user) {
            // اختيار حتمي بالفهرس: يضمن تكرارية تامة بلا اعتماد على مولّد عشوائي
            for ($k = 0; $k < self::POSITIONS_PER_USER; $k++) {
                $book = $books[($userIndex * 7 + $k * 3) % $bookCount];

                ReadingPosition::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'entity_type' => $book->getMorphClass(),
                        'entity_id' => $book->id,
                    ],
                    [
                        'node_slug' => 'chapter-'.mt_rand(1, 20),
                        'scroll_offset' => mt_rand(0, 5000),
                        'timestamp' => mt_rand(0, 7200),
                        'progress_percentage' => mt_rand(0, 10000) / 100,
                        'last_read_at' => now()->subDays(mt_rand(0, 30)),
                    ]
                );

                $created++;
            }
        }

        $this->command?->info("Seeded {$created} reading positions for {$users->count()} users.");
    }
}
