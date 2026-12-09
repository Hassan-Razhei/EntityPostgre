<?php

use App\Ai\Agents\ArchiveResearchAgent;
use Laravel\Ai\Prompts\AgentPrompt;

test('archive research agent responds using fake and records prompt', function () {
    ArchiveResearchAgent::fake([
        'هذا ملخص مبدئي للمسألة البحثية.',
    ]);

    $response = (new ArchiveResearchAgent(
        entityTitle: 'كتاب الطب النبوي',
        entityType: 'مخطوطة',
    ))->prompt('ما المنهج المتبع في فهرسة هذه المخطوطة؟');

    expect((string) $response)->toBe('هذا ملخص مبدئي للمسألة البحثية.');

    ArchiveResearchAgent::assertPrompted(function (AgentPrompt $prompt) {
        return $prompt->contains('فهرسة هذه المخطوطة');
    });
});
