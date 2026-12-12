import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import axios from 'axios'
import { useDocumentLock } from '../documentLock'

const { routeMock } = vi.hoisted(() => ({
    routeMock: vi.fn((name, parameter) => {
        if (name === 'api.document-locks.heartbeat') {
            return `/api/document-locks/${parameter.entityType}/${parameter.entityId}/heartbeat`
        }

        if (name === 'api.document-locks.release') {
            return `/api/document-locks/${parameter.entityType}/${parameter.entityId}`
        }

        return '/api/document-locks'
    }),
}))

vi.mock('axios', () => ({
    default: {
        post: vi.fn(),
        delete: vi.fn(),
    },
}))

vi.mock('ziggy-js', () => ({
    route: routeMock,
    default: routeMock,
}))

const ENTITY_ID = '11111111-1111-4111-8111-111111111111'
const EXPIRES_AT = '2026-12-12T12:00:45+00:00'
const REFRESHED_EXPIRES_AT = '2026-12-12T12:01:15+00:00'

const CONFLICT_DATA = {
    message: 'المستند محجوز لمستخدم آخر',
    code: 'lock_conflict',
    locked_by: '22222222-2222-4222-8222-222222222222',
    expires_at: EXPIRES_AT,
}

const lockPayload = (overrides = {}) => ({
    lock_token: 'token-1',
    expires_at: EXPIRES_AT,
    heartbeat_interval: 30,
    scope: 'document',
    entity_type: 'book',
    entity_id: ENTITY_ID,
    ...overrides,
})

const conflictResponse = () => ({
    response: {
        status: 423,
        data: { ...CONFLICT_DATA },
    },
})

let lock
const originalFetch = global.fetch

beforeEach(() => {
    vi.useFakeTimers()

    axios.post.mockReset()
    axios.delete.mockReset()
    axios.delete.mockResolvedValue({ status: 204 })
    routeMock.mockClear()

    lock = useDocumentLock()
    lock.reset()
})

afterEach(() => {
    lock.reset()

    if (global.fetch !== originalFetch) {
        global.fetch = originalFetch
    }

    vi.useRealTimers()
})

describe('useDocumentLock', () => {
    it('acquires a document lock and stores the returned state', async () => {
        axios.post.mockResolvedValueOnce({ data: lockPayload() })

        await lock.acquire('book', ENTITY_ID)

        expect(routeMock).toHaveBeenCalledWith('api.document-locks.acquire')
        expect(axios.post).toHaveBeenCalledWith('/api/document-locks', {
            entity_type: 'book',
            entity_id: ENTITY_ID,
        })
        expect(lock.status.value).toBe('locked')
        expect(lock.lockToken.value).toBe('token-1')
        expect(lock.expiresAt.value).toBe(EXPIRES_AT)
        expect(lock.heartbeatInterval.value).toBe(30)
        expect(lock.entityType.value).toBe('book')
        expect(lock.entityId.value).toBe(ENTITY_ID)
        expect(lock.isLocked.value).toBe(true)
    })

    it('sends a heartbeat after the server interval and refreshes the expiry', async () => {
        axios.post.mockResolvedValueOnce({ data: lockPayload() })

        await lock.acquire('book', ENTITY_ID)

        await vi.advanceTimersByTimeAsync(29_999)
        expect(axios.post).toHaveBeenCalledTimes(1)

        axios.post.mockResolvedValueOnce({
            data: lockPayload({ expires_at: REFRESHED_EXPIRES_AT }),
        })

        await vi.advanceTimersByTimeAsync(1)

        expect(routeMock).toHaveBeenCalledWith('api.document-locks.heartbeat', {
            entityType: 'book',
            entityId: ENTITY_ID,
        })
        expect(axios.post).toHaveBeenLastCalledWith(
            `/api/document-locks/book/${ENTITY_ID}/heartbeat`,
            { lock_token: 'token-1' },
        )
        expect(lock.expiresAt.value).toBe(REFRESHED_EXPIRES_AT)
        expect(lock.status.value).toBe('locked')
    })

    it('surfaces a conflict without keeping the heartbeat alive', async () => {
        axios.post.mockRejectedValueOnce(conflictResponse())

        await lock.acquire('book', ENTITY_ID)

        expect(lock.status.value).toBe('conflict')
        expect(lock.conflict.value).toEqual(CONFLICT_DATA)
        expect(lock.isLocked.value).toBe(false)
        expect(lock.hasConflict.value).toBe(true)
    })

    it('releases the lock with the stored scope and token', async () => {
        axios.post.mockResolvedValueOnce({ data: lockPayload() })
        axios.delete.mockResolvedValueOnce({ status: 204 })

        await lock.acquire('book', ENTITY_ID)
        await expect(lock.release()).resolves.toBe(true)

        expect(axios.delete).toHaveBeenCalledWith(
            `/api/document-locks/book/${ENTITY_ID}`,
            { data: { lock_token: 'token-1' }, timeout: 1500 },
        )
        expect(lock.status.value).toBe('idle')
        expect(lock.lockToken.value).toBeNull()
        expect(lock.entityId.value).toBeNull()
    })

    it('uses keepalive fetch during teardown', async () => {
        global.fetch = vi.fn().mockResolvedValue({ ok: true })

        axios.post.mockResolvedValueOnce({ data: lockPayload() })

        await lock.acquire('book', ENTITY_ID)
        await expect(lock.release({ keepalive: true })).resolves.toBe(true)

        expect(global.fetch).toHaveBeenCalledWith(
            `/api/document-locks/book/${ENTITY_ID}`,
            expect.objectContaining({
                method: 'DELETE',
                keepalive: true,
                body: JSON.stringify({ lock_token: 'token-1' }),
            }),
        )
        expect(axios.delete).not.toHaveBeenCalled()
    })

    it('releases a lease that resolves after a reset', async () => {
        let resolveAcquire

        axios.post.mockReturnValueOnce(new Promise((resolve) => {
            resolveAcquire = resolve
        }))

        const pending = lock.acquire('book', ENTITY_ID)
        lock.reset()
        resolveAcquire({ data: lockPayload() })

        await pending

        expect(axios.delete).toHaveBeenCalledWith(
            `/api/document-locks/book/${ENTITY_ID}`,
            { data: { lock_token: 'token-1' }, timeout: 1500 },
        )
        expect(lock.lockToken.value).toBeNull()
    })

    it('reset stops the heartbeat and clears every field', async () => {
        axios.post.mockResolvedValueOnce({ data: lockPayload() })

        await lock.acquire('book', ENTITY_ID)
        lock.reset()

        await vi.advanceTimersByTimeAsync(60_000)

        expect(axios.post).toHaveBeenCalledTimes(1)
        expect(lock.status.value).toBe('idle')
        expect(lock.lockToken.value).toBeNull()
        expect(lock.entityType.value).toBeNull()
    })
})
