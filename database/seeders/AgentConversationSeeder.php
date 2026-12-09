<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Laravel\Ai\Enums\MessageStatus;
use Laravel\Ai\Models\Conversation;
use Laravel\Ai\Models\ConversationMessage;

/**
 * بذر محادثات المساعد الذكي ورسائلها (يتوافق مع جداول الباكيج + node_slug).
 * حتمي وبلا تراكم: مفتاح تكرار (participant + title).
 */
class AgentConversationSeeder extends Seeder
{
    private const RANDOM_SEED = 20261130;

    private const PROMPTS = [
        'اشرح لي منهج المؤلف في هذا الفصل.',
        'لخّص أهم المسائل التي تناولها الباب الأول.',
        'ما الفرق بين الطبعتين في هذه الجزئية؟',
        'اقترح عناوين فرعية لهذا المبحث.',
        'استخرج الفوائد الحديثية من النص.',
    ];

    private const ANSWERS = [
        'اعتمد المؤلف منهج الاستقراء ثم الترجيح، وبدأ بتعريف المصطلح قبل تفصيل مسائله.',
        'تناول الباب ثلاثة محاور: الأول في التعريف، والثاني في الأدلة، والثالث في التطبيقات.',
        'الفارق الأساسي في ترتيب المسائل وزيادة بعض الفروع، أما الأصل فمتحد.',
        'يمكن تقسيمه إلى: تمهيد، وأربعة مطالب، وخاتمة تجمع النتائج.',
        'أبرز الفوائد: تصحيح بعض الأسانيد، وتنبيه على علل وردت في الطرق الأخرى.',
    ];

    public function run(): void
    {
        mt_srand(self::RANDOM_SEED);

        $users = User::query()->orderBy('id')->limit(15)->get();
        $books = Book::query()->orderBy('id')->limit(50)->get();

        if ($users->isEmpty() || $books->isEmpty()) {
            $this->command?->warn('تعذّر بذر المحادثات: لا مستخدمين أو كتب.');

            return;
        }

        $conversations = 0;
        $messages = 0;

        foreach ($users as $userIndex => $user) {
            for ($c = 1; $c <= 2; $c++) {
                $book = $books[($userIndex * 3 + $c) % $books->count()];
                $title = 'محادثة '.$c.' — '.mb_substr((string) $book->title, 0, 40);

                $conversation = Conversation::query()->firstOrCreate(
                    [
                        'participant_type' => $user->getMorphClass(),
                        'participant_id' => $user->getKey(),
                        'title' => $title,
                    ],
                    [
                        'id' => (string) Str::uuid7(),
                        'entity_type' => 'book',
                        'entity_id' => $book->getKey(),
                        'node_slug' => 'chapter-'.(($userIndex + $c) % 5 + 1),
                    ]
                );

                $conversations++;

                if ($conversation->messages()->exists()) {
                    continue;
                }

                $turns = mt_rand(2, 3);

                for ($t = 0; $t < $turns; $t++) {
                    $prompt = self::PROMPTS[($userIndex + $c + $t) % count(self::PROMPTS)];
                    $answer = self::ANSWERS[($userIndex + $c + $t) % count(self::ANSWERS)];

                    $this->storeMessage($conversation, 'user', $prompt);
                    $this->storeMessage($conversation, 'assistant', $answer, [
                        'input_tokens' => mt_rand(200, 1500),
                        'output_tokens' => mt_rand(80, 600),
                    ]);
                    $messages += 2;
                }
            }
        }

        $this->command?->info("Seeded {$conversations} conversations and {$messages} messages.");
    }

    private function storeMessage(Conversation $conversation, string $role, string $content, ?array $usage = null): void
    {
        ConversationMessage::query()->create([
            'id' => (string) Str::uuid7(),
            'conversation_id' => $conversation->getKey(),
            'participant_type' => $conversation->participant_type,
            'participant_id' => $conversation->participant_id,
            'agent' => 'App\\Ai\\Agents\\ArchiveResearchAgent',
            'role' => $role,
            'content' => $content,
            'attachments' => [],
            'steps' => [],
            'usage' => $usage ?? [],
            'meta' => [],
            'status' => MessageStatus::Completed,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
