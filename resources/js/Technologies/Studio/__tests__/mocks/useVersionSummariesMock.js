import { ref } from 'vue'
import { vi } from 'vitest'

export const versions = ref([])
export const count = ref(0)
export const isLoading = ref(false)
export const error = ref(null)
export const load = vi.fn(async () => {})

export function useVersionSummaries() {
    return {
        versions,
        count,
        isLoading,
        error,
        load,
    }
}
