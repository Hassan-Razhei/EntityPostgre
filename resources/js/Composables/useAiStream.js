import { ref } from 'vue';

function getXsrfToken() {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

export function useAiStream() {
    const isStreaming = ref(false);
    const streamingText = ref('');
    const conversationId = ref(null);
    const activeTools = ref([]);
    const pendingApprovals = ref([]);
    const usage = ref(null);
    const error = ref(null);

    let abortController = null;

    function resetTurnState() {
        streamingText.value = '';
        activeTools.value = [];
        pendingApprovals.value = [];
        error.value = null;
    }

    function stop() {
        if (abortController) {
            abortController.abort();
            abortController = null;
        }
        isStreaming.value = false;
    }

    async function consumeSse(endpoint, payload) {
        stop();
        resetTurnState();

        isStreaming.value = true;
        abortController = new AbortController();

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                signal: abortController.signal,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'text/event-stream',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-XSRF-TOKEN': getXsrfToken(),
                },
                body: JSON.stringify(payload),
            });

            if (!response.ok) {
                const text = await response.text();
                throw new Error(text || `HTTP ${response.status}`);
            }

            const reader = response.body.getReader();
            const decoder = new TextDecoder('utf-8');
            let buffer = '';

            while (true) {
                const { done, value } = await reader.read();
                if (done) break;

                buffer += decoder.decode(value, { stream: true });
                const frames = buffer.split('\n\n');
                buffer = frames.pop() ?? '';

                for (const frame of frames) {
                    const lines = frame.split('\n');
                    for (const line of lines) {
                        if (!line.startsWith('data: ')) continue;
                        const raw = line.slice(6).trim();
                        if (!raw || raw === '[DONE]') continue;

                        try {
                            handleEvent(JSON.parse(raw));
                        } catch {
                            // Ignore malformed lines
                        }
                    }
                }
            }
        } catch (err) {
            if (err.name !== 'AbortError') {
                error.value = err.message || 'حدث خطأ أثناء البث المباشر.';
            }
        } finally {
            isStreaming.value = false;
            abortController = null;
        }

        return {
            text: streamingText.value,
            conversationId: conversationId.value,
            pendingApprovals: pendingApprovals.value,
            usage: usage.value,
            error: error.value,
        };
    }

    function sendMessage({
        prompt,
        entityType = null,
        entitySlug = null,
        nodeSlug = null,
        studioMode = false,
        agentMode = 'research',
        endpoint = '/api/ai/stream',
    }) {
        return consumeSse(endpoint, {
            prompt,
            conversation_id: conversationId.value,
            entity_type: entityType,
            entity_slug: entitySlug,
            node_slug: nodeSlug,
            studio_mode: studioMode,
            agent_mode: agentMode,
        });
    }

    function resumeApprovals(decisions, {
        entityType = null,
        entitySlug = null,
        agentMode = 'studio',
        endpoint = '/api/ai/approvals/resume',
    } = {}) {
        return consumeSse(endpoint, {
            conversation_id: conversationId.value,
            decisions,
            entity_type: entityType,
            entity_slug: entitySlug,
            agent_mode: agentMode,
        });
    }

    function handleEvent(event) {
        switch (event.type) {
            case 'text_delta':
                streamingText.value += event.delta ?? '';
                break;
            case 'tool_call':
                activeTools.value.push({
                    id: event.tool_id,
                    name: event.tool_name,
                    status: 'running',
                });
                break;
            case 'tool_result':
                activeTools.value = activeTools.value.map((t) =>
                    t.id === event.tool_id ? { ...t, status: 'completed' } : t
                );
                break;
            case 'tool_approval_request':
                pendingApprovals.value = event.approvals ?? [];
                break;
            case 'stream_end':
                usage.value = event.usage ?? null;
                break;
            case 'conversation_meta':
                if (event.conversation_id) {
                    conversationId.value = event.conversation_id;
                }
                break;
            case 'error':
                error.value = event.message ?? 'خطأ من مزود الذكاء الاصطناعي.';
                break;
        }
    }

    return {
        isStreaming,
        streamingText,
        conversationId,
        activeTools,
        pendingApprovals,
        usage,
        error,
        sendMessage,
        resumeApprovals,
        stop,
    };
}
