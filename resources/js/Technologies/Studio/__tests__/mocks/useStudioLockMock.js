import { ref } from 'vue'
import { vi } from 'vitest'
import { isStudioLockableNodeId } from '@/Technologies/Common/studioLock'

export const nodeId = ref(null)
export const isLocked = ref(false)

export const acquire = vi.fn(async (id) => {
    nodeId.value = id
    isLocked.value = true
})

export const release = vi.fn(async () => {
    nodeId.value = null
    isLocked.value = false

    return true
})

export const stopHeartbeat = vi.fn()

export function resolveStudioLockNodeId({
    isFullView = false,
    currentContentNodeId = null,
    contentNodeId = null,
    legacyContentNodeId = null,
    activeChildId = null,
} = {}) {
    if (isFullView) {
        return null
    }

    const candidate = currentContentNodeId || contentNodeId || legacyContentNodeId || activeChildId

    return isStudioLockableNodeId(candidate) ? candidate : null
}

export function useStudioLock() {
    return {
        acquire,
        release,
        stopHeartbeat,
        nodeId,
        isLocked,
    }
}
