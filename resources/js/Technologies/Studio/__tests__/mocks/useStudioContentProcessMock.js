import { vi } from 'vitest'

export const insertNode = vi.fn(async () => ({ ok: true }))

export function useStudioContentProcess() {
    return { insertNode }
}
