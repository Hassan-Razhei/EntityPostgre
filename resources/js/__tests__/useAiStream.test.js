import { describe, it, expect, vi, beforeEach } from 'vitest';
import { useAiStream } from '@/Composables/useAiStream';

function makeChunkedStream(text, splitByteIndex) {
    const encoder = new TextEncoder();
    const bytes = encoder.encode(text);
    const part1 = bytes.slice(0, splitByteIndex);
    const part2 = bytes.slice(splitByteIndex);

    let index = 0;
    const chunks = [part1, part2];

    return {
        getReader() {
            return {
                async read() {
                    if (index >= chunks.length) {
                        return { done: true, value: undefined };
                    }
                    return { done: false, value: chunks[index++] };
                },
            };
        },
    };
}

describe('useAiStream composable', () => {
    beforeEach(() => {
        document.cookie = 'XSRF-TOKEN=test-token';
        vi.restoreAllMocks();
    });

    it('reassembles split UTF-8 Arabic text deltas, tool calls, approvals, and conversation_meta', async () => {
        const ssePayload = [
            'data: {"type":"tool_call","tool_id":"t1","tool_name":"SemanticArchiveSearchTool"}\n\n',
            'data: {"type":"tool_result","tool_id":"t1"}\n\n',
            'data: {"type":"text_delta","delta":"مرحباً بكم في الأرشيف "}\n\n',
            'data: {"type":"text_delta","delta":"التراثي العربي."}\n\n',
            'data: {"type":"tool_approval_request","approvals":[{"id":"call-1","tool":"UpdateContentNodeTool"}]}\n\n',
            'data: {"type":"conversation_meta","conversation_id":"019a0000-0000-7000-8000-000000000001"}\n\n',
            'data: {"type":"stream_end","usage":{"prompt_tokens":15,"completion_tokens":8}}\n\n',
            'data: [DONE]\n\n',
        ].join('');

        // تعمّد القطع في منتصف حرف عربي متعدد البايتات لاختبار TextDecoder streaming
        vi.stubGlobal('fetch', vi.fn(async () => ({
            ok: true,
            status: 200,
            body: makeChunkedStream(ssePayload, 118),
        })));

        const stream = useAiStream();
        const result = await stream.sendMessage({
            prompt: 'ابحث في الأرشيف',
            entityType: 'book',
            entitySlug: 'al-risala',
        });

        expect(result.error).toBeNull();
        expect(result.text).toBe('مرحباً بكم في الأرشيف التراثي العربي.');
        expect(result.conversationId).toBe('019a0000-0000-7000-8000-000000000001');
        expect(stream.activeTools.value).toHaveLength(1);
        expect(stream.activeTools.value[0].status).toBe('completed');
        expect(stream.pendingApprovals.value).toHaveLength(1);
        expect(stream.usage.value).toEqual({ prompt_tokens: 15, completion_tokens: 8 });
    });

    it('surfaces HTTP authorization errors cleanly', async () => {
        vi.stubGlobal('fetch', vi.fn(async () => ({
            ok: false,
            status: 403,
            text: async () => 'Forbidden',
        })));

        const stream = useAiStream();
        const result = await stream.sendMessage({ prompt: 'test' });

        expect(result.error).toBe('Forbidden');
        expect(stream.isStreaming.value).toBe(false);
    });
});
