<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\Activity;
use App\Models\Audio;
use App\Models\Book;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Comment;
use App\Models\Manuscript;
use App\Models\Note;
use App\Models\Series;
use App\Models\Tag;
use App\Models\Video;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // حساب الإدارة الأول: يجب أن يكون super_admin صراحةً،
        // وإلا أخذ الافتراضي guest فحُجب عن لوحة التحكم بـ403.
        $admin = User::firstOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'Admin User',
                'password' => \Illuminate\Support\Facades\Hash::make('password'),
            ]
        );
        $admin->role = \App\Enums\UserRole::SUPER_ADMIN;
        $admin->is_active = true;
        $admin->save();

        User::factory(10)->create();

        $this->call([
            UserSeeder::class,
            LanguageSeeder::class,
            QuranSeeder::class,
            ActivitySeeder::class,
            AudioSeeder::class,
            BookSeeder::class,
            CategorySeeder::class,
            CollectionSeeder::class,
            CommentSeeder::class,
            ManuscriptSeeder::class,
            NoteSeeder::class,
            SeriesSeeder::class,
            TagSeeder::class,
            VideoSeeder::class,
            BookEcosystemSeeder::class,
            BookContentSeeder::class,
            MatnNodeSeeder::class,
            EntityRelationsSeeder::class,
            AiUsageLogSeeder::class,
            ReadingPositionSeeder::class,
            KnowledgeLinkSeeder::class,
            ContentChunkSeeder::class,
            AgentConversationSeeder::class,
        ]);
    }
}
