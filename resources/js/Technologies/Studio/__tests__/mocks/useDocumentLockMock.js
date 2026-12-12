import { ref } from 'vue'
import { vi } from 'vitest'

export const lockToken = ref(null)
export const isLocked = ref(false)

export const acquire = vi.fn(async () => {
    lockToken.value = 'document-token'
    isLocked.value = true
})

export const release = vi.fn(async () => {
    lockToken.value = null
    isLocked.value = false

    return true
})

export const stopHeartbeat = vi.fn()

export function useDocumentLock() {
    return {
        acquire,
        release,
        stopHeartbeat,
        isLocked,
        lockToken,
    }
}
