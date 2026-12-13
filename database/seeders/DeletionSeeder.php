<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Deletion;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * بذر سجلات الحذف الأرشيفي لعناصر موجودة، مع fallback للمصانع عند فراغ الجداول.
 */
class DeletionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::query()->limit(10)->get();

        if ($users->isEmpty()) {
            $users = User::factory()->count(3)->create();
        }

        $books = Book::query()->inRandomOrder()->limit(20)->get();

        if ($books->isEmpty()) {
            $books = Book::factory()->count(5)->create();
        }

        $created = 0;

        foreach ($books as $book) {
            $alreadySeeded = Deletion::query()
                ->where('entity_type', 'book')
                ->where('entity_id', (string) $book->id)
                ->exists();

            if ($alreadySeeded) {
                continue;
            }

            Deletion::factory()->create([
                'entity_type' => 'book',
                'entity_id' => (string) $book->id,
                'user_id' => $users->random()->id,
                'reason' => 'بذر تجريبي: حذف أرشيفي لكتاب ضمن بيانات العرض',
                'snapshot_data' => [
                    'title' => $book->title,
                    'slug' => $book->slug,
                    'seeded' => true,
                ],
            ]);

            $created++;
        }

        $this->command?->info("Seeded {$created} archived deletions.");
    }
}
