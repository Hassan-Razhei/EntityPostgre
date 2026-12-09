<?php

use App\Ai\Agents\StudioEditorAgent;
use App\Ai\Tools\UpdateEntityStatusTool;
use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\Book;
use App\Models\ContentNode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Approvals\Decision;
use Laravel\Ai\Approvals\Decisions;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Tools\Request;

uses(RefreshDatabase::class);

test('studio agent pauses for human approval on manually edited node, snapshots version, updates on approve, and logs audit trail', function () {
    $editor = User::factory()->create(['role' => UserRole::EDITOR]);
    $book = Book::factory()->create(['title' => 'الرسالة المحققة', 'status' => 'draft']);

    $node = ContentNode::create([
        'entity_type' => $book->getMorphClass(),
        'entity_id' => $book->id,
        'title' => 'باب الإجماع',
        'content' => '<p>النص الأصلي المحقق يدوياً</p>',
        'is_manually_edited' => true,
    ]);

    StudioEditorAgent::fake([
        new ToolCall('call-update-1', 'UpdateContentNodeTool', [
            'node_id' => $node->id,
            'content_html' => '<p>النص المنقح بعد موافقة المحقق</p>',
            'reason' => 'تجويد الصياغة الإملائية',
        ]),
        'تم تحديث باب الإجماع وحفظ النسخة الاحتياطية.',
    ]);

    // 1) المحاولة الأولى: يتوقف الوكيل بانتظار موافقة الإنسان ولا يُعدّل النص
    $paused = (new StudioEditorAgent($editor, $book))
        ->forUser($editor)
        ->prompt('حسّن صياغة باب الإجماع');

    expect($paused->hasPendingApprovals())->toBeTrue()
        ->and($paused->pendingApprovals)->toHaveCount(1)
        ->and($paused->pendingApprovals->first()->reason)->toContain('is_manually_edited=true');

    $node->refresh();
    expect($node->plain_text)->toBe('النص الأصلي المحقق يدوياً')
        ->and($node->versions)->toBeNull();

    // 2) استئناف التنفيذ بعد موافقة المحرر
    $resumed = (new StudioEditorAgent($editor, $book))
        ->continue($paused->conversationId, as: $editor)
        ->prompt(Decisions::from(['call-update-1' => Decision::approve()]));

    expect($resumed->hasPendingApprovals())->toBeFalse()
        ->and((string) $resumed)->toBe('تم تحديث باب الإجماع وحفظ النسخة الاحتياطية.');

    $node->refresh();
    expect($node->plain_text)->toBe('النص المنقح بعد موافقة المحقق')
        ->and($node->last_editor_id)->toBe($editor->id)
        ->and($node->versions)->toHaveCount(1);

    // التحقق من تسجيل سجل التدقيق في جدول activities
    $audit = Activity::where('entity_id', $book->id)
        ->where('activity_type', 'ai_node_updated')
        ->first();

    expect($audit)->not->toBeNull()
        ->and($audit->user_id)->toBe($editor->id)
        ->and($audit->changes['before']['was_manually_edited'])->toBeTrue()
        ->and($audit->changes['node_id'])->toBe($node->id);
});

test('rejecting approval leaves content node unchanged', function () {
    $editor = User::factory()->create(['role' => UserRole::EDITOR]);
    $book = Book::factory()->create(['status' => 'draft']);
    $node = ContentNode::create([
        'entity_type' => $book->getMorphClass(),
        'entity_id' => $book->id,
        'title' => 'باب القياس',
        'content' => '<p>متن ثابت لا يتغير عند الرفض</p>',
        'is_manually_edited' => true,
    ]);

    StudioEditorAgent::fake([
        new ToolCall('call-reject-1', 'UpdateContentNodeTool', [
            'node_id' => $node->id,
            'content_html' => '<p>محاولة مرفوضة</p>',
        ]),
        'تم إلغاء التعديل بناءً على قرارك.',
    ]);

    $paused = (new StudioEditorAgent($editor, $book))
        ->forUser($editor)
        ->prompt('عدّل باب القياس');

    $resumed = (new StudioEditorAgent($editor, $book))
        ->continue($paused->conversationId, as: $editor)
        ->prompt(Decisions::from(['call-reject-1' => Decision::reject('رفض المحقق التغيير')]));

    expect((string) $resumed)->toBe('تم إلغاء التعديل بناءً على قرارك.');

    $node->refresh();
    expect($node->plain_text)->toBe('متن ثابت لا يتغير عند الرفض')
        ->and(Activity::where('activity_type', 'ai_node_updated')->count())->toBe(0);
});

test('update entity status tool blocks regular editor from publishing and allows chief editor with audit log', function () {
    $editor = User::factory()->create(['role' => UserRole::EDITOR]);
    $chief = User::factory()->create(['role' => UserRole::CHIEF_EDITOR]);
    $book = Book::factory()->create(['slug' => 'status-book', 'status' => 'revised']);

    $denied = json_decode((string) (new UpdateEntityStatusTool($editor))->handle(
        new Request([
            'entity_type' => 'book',
            'entity_slug' => 'status-book',
            'status' => 'published',
        ])
    ), true);

    expect($denied)->toHaveKey('error');
    expect($book->fresh()->status)->toBe('revised');

    $allowed = json_decode((string) (new UpdateEntityStatusTool($chief))->handle(
        new Request([
            'entity_type' => 'book',
            'entity_slug' => 'status-book',
            'status' => 'published',
            'reason' => 'اعتماد رئيس التحرير',
        ])
    ), true);

    expect($allowed['new_status'])->toBe('published');
    expect($book->fresh()->status)->toBe('published');
    expect(Activity::where('entity_id', $book->id)->where('activity_type', 'ai_entity_status_changed')->count())->toBe(1);
});

test('http approval resume endpoint streams resumed turn and enforces ownership', function () {
    $editor = User::factory()->create(['role' => UserRole::EDITOR]);
    $otherEditor = User::factory()->create(['role' => UserRole::EDITOR]);
    $book = Book::factory()->create(['status' => 'draft']);
    $node = ContentNode::create([
        'entity_type' => $book->getMorphClass(),
        'entity_id' => $book->id,
        'title' => 'فصل البث والموافقة',
        'content' => '<p>نص قبل الموافقة</p>',
    ]);

    StudioEditorAgent::fake([
        new ToolCall('call-sse-1', 'UpdateContentNodeTool', [
            'node_id' => $node->id,
            'content_html' => '<p>نص بعد موافقة البث</p>',
        ]),
        'تم تطبيق التعديل عبر البث المباشر.',
    ]);

    // 1) بدء المحادثة عبر SSE واستلام طلب الموافقة
    $firstSse = $this->actingAs($editor)->post('/api/ai/stream', [
        'prompt' => 'حدّث الفصل',
        'entity_type' => 'book',
        'entity_slug' => $book->slug,
        'agent_mode' => 'studio',
    ]);

    $firstBody = $firstSse->streamedContent();
    expect($firstBody)->toContain('"type":"tool_approval_request"')
        ->and($firstBody)->toContain('call-sse-1');

    preg_match('/"conversation_id":"([^"]+)"/', $firstBody, $matches);
    $conversationId = $matches[1] ?? null;
    expect($conversationId)->not->toBeNull();

    // 2) منع محرر آخر من الموافقة على محادثة لا يملكها
    $this->actingAs($otherEditor)->postJson('/api/ai/approvals/resume', [
        'conversation_id' => $conversationId,
        'decisions' => ['call-sse-1' => ['approved' => true]],
    ])->assertStatus(403);

    // 3) استئناف المالك بالموافقة عبر SSE وتسجيل القرار
    $resumeSse = $this->actingAs($editor)->post('/api/ai/approvals/resume', [
        'conversation_id' => $conversationId,
        'decisions' => [
            'call-sse-1' => ['approved' => true, 'reason' => 'موافق'],
        ],
    ]);

    $resumeSse->assertStatus(200);
    $resumeBody = $resumeSse->streamedContent();
    preg_match_all('/^data: (\{.*\})$/m', $resumeBody, $jsonLines);
    $reassembled = collect($jsonLines[1] ?? [])
        ->map(fn ($line) => json_decode($line, true))
        ->where('type', 'text_delta')
        ->pluck('delta')
        ->implode('');
    expect($resumeBody)->toContain('"type":"text_delta"')
        ->and($reassembled)->toBe('تم تطبيق التعديل عبر البث المباشر.')
        ->and($node->fresh()->plain_text)->toBe('نص بعد موافقة البث')
        ->and(Activity::where('activity_type', 'ai_approval_decision')->count())->toBe(1)
        ->and(Activity::where('activity_type', 'ai_node_updated')->count())->toBe(1);
});
