import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { effectScope } from 'vue'
import axios from 'axios'
import { resolveStudioLockNodeId, isStudioLockableNodeId, useStudioLock } from '../useStudioLock'

const { routeMock } = vi.hoisted(() => ({
    routeMock: vi.fn((name, parameter) => {
        if (name === 'api.studio.locks.heartbeat') {
            return `/api/studio/locks/${parameter}/heartbeat`
        }

        if (name === 'api.studio.locks.release') {
            return `/api/studio/locks/${parameter}`
        }

        return '/api/studio/locks'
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

const NODE_ID = '11111111-1111-4111-8111-111111111111'
const EXPIRES_AT = '2026-12-07T12:00:45+00:00'
const REFRESHED_EXPIRES_AT = '2026-12-07T12:01:15+00:00'

const CONFLICT_DATA = {
    message: 'القفل محجوز لمستخدم آخر',
    code: 'lock_conflict',
    locked_by: '22222222-2222-4222-8222-222222222222',
    expires_at: '2026-12-07T12:00:45+00:00',
}

const lockPayload = (overrides = {}) => ({
    lock_token: 'token-1',
    expires_at: EXPIRES_AT,
    heartbeat_interval: 30,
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
    routeMock.mockClear()

    lock = useStudioLock()
    lock.reset()
})

afterEach(() => {
    lock.reset()

    if (global.fetch !== originalFetch) {
        global.fetch = originalFetch
    }

    vi.useRealTimers()
})

describe('useStudioLock', () => {
    it('acquires a lock and stores the returned token, expiry, and heartbeat interval', async () => {
        axios.post.mockResolvedValueOnce({ data: lockPayload() })

        await lock.acquire(NODE_ID)

        expect(routeMock).toHaveBeenCalledWith('api.studio.locks.acquire')
        expect(axios.post).toHaveBeenCalledTimes(1)
        expect(axios.post).toHaveBeenCalledWith('/api/studio/locks', { node_id: NODE_ID })
        expect(lock.status.value).toBe('locked')
        expect(lock.lockToken.value).toBe('token-1')
        expect(lock.expiresAt.value).toBe(EXPIRES_AT)
        expect(lock.heartbeatInterval.value).toBe(30)
        expect(lock.nodeId.value).toBe(NODE_ID)
        expect(lock.conflict.value).toBeNull()
        expect(lock.isLocked.value).toBe(true)
    })

    it('sends a heartbeat after 30 seconds and refreshes the expiry', async () => {
        axios.post.mockResolvedValueOnce({ data: lockPayload() })

        await lock.acquire(NODE_ID)

        await vi.advanceTimersByTimeAsync(29_999)
        expect(axios.post).toHaveBeenCalledTimes(1)

        axios.post.mockResolvedValueOnce({
            data: lockPayload({ expires_at: REFRESHED_EXPIRES_AT }),
        })

        await vi.advanceTimersByTimeAsync(1)

        expect(routeMock).toHaveBeenCalledWith('api.studio.locks.heartbeat', NODE_ID)
        expect(axios.post).toHaveBeenCalledTimes(2)
        expect(axios.post).toHaveBeenLastCalledWith(
            `/api/studio/locks/${NODE_ID}/heartbeat`,
            { lock_token: 'token-1' },
        )
        expect(lock.expiresAt.value).toBe(REFRESHED_EXPIRES_AT)
        expect(lock.status.value).toBe('locked')
    })

    it('releases the lock, resets the state, and stops the heartbeat timer', async () => {
        axios.post.mockResolvedValueOnce({ data: lockPayload() })
        axios.delete.mockResolvedValueOnce({ status: 204 })

        await lock.acquire(NODE_ID)
        await lock.release()

        expect(routeMock).toHaveBeenCalledWith('api.studio.locks.release', NODE_ID)
        expect(axios.delete).toHaveBeenCalledTimes(1)
        expect(axios.delete).toHaveBeenCalledWith(
            `/api/studio/locks/${NODE_ID}`,
            expect.objectContaining({
                data: { lock_token: 'token-1' },
                timeout: 1500,
            }),
        )
        expect(lock.status.value).toBe('idle')
        expect(lock.lockToken.value).toBeNull()
        expect(lock.expiresAt.value).toBeNull()
        expect(lock.nodeId.value).toBeNull()

        await vi.advanceTimersByTimeAsync(60_000)

        expect(axios.post).toHaveBeenCalledTimes(1)
    })

    it('resolves false and surfaces the message when the release request fails', async () => {
        axios.post.mockResolvedValueOnce({ data: lockPayload() })
        axios.delete.mockRejectedValueOnce({
            response: {
                status: 500,
                data: { message: 'خطأ في الخادم' },
            },
        })

        await lock.acquire(NODE_ID)

        await expect(lock.release()).resolves.toBe(false)

        expect(lock.status.value).toBe('idle')
        expect(lock.lockToken.value).toBeNull()
        expect(lock.expiresAt.value).toBeNull()
        expect(lock.nodeId.value).toBeNull()
        expect(lock.errorMessage.value).toBe('خطأ في الخادم')
    })

    it('releases with keepalive fetch during teardown instead of axios', async () => {
        const fetchMock = vi.fn().mockResolvedValue({ ok: true, status: 204 })
        global.fetch = fetchMock

        axios.post.mockResolvedValueOnce({ data: lockPayload() })

        await lock.acquire(NODE_ID)

        await expect(lock.release({ keepalive: true })).resolves.toBe(true)

        expect(fetchMock).toHaveBeenCalledTimes(1)
        expect(fetchMock).toHaveBeenCalledWith(
            `/api/studio/locks/${NODE_ID}`,
            expect.objectContaining({
                method: 'DELETE',
                credentials: 'same-origin',
                keepalive: true,
                body: JSON.stringify({ lock_token: 'token-1' }),
            }),
        )
        expect(axios.delete).not.toHaveBeenCalled()
        expect(lock.status.value).toBe('idle')
        expect(lock.lockToken.value).toBeNull()
    })

    it('waits for the release request to settle before resolving', async () => {
        let resolveDelete
        const deletePromise = new Promise((resolve) => {
            resolveDelete = resolve
        })

        axios.post.mockResolvedValueOnce({ data: lockPayload() })
        axios.delete.mockReturnValueOnce(deletePromise)

        await lock.acquire(NODE_ID)

        let releaseSettled = false
        const releasePromise = lock.release().then((released) => {
            releaseSettled = true

            return released
        })

        await Promise.resolve()

        expect(releaseSettled).toBe(false)
        expect(lock.status.value).toBe('idle')

        resolveDelete({ status: 204 })

        await expect(releasePromise).resolves.toBe(true)
        expect(releaseSettled).toBe(true)
    })

    it('records a conflict on a 423 acquire response without starting a heartbeat', async () => {
        axios.post.mockRejectedValueOnce(conflictResponse())

        await lock.acquire(NODE_ID)

        expect(lock.status.value).toBe('conflict')
        expect(lock.isLocked.value).toBe(false)
        expect(lock.lockToken.value).toBeNull()
        expect(lock.conflict.value).toEqual(CONFLICT_DATA)
        expect(lock.nodeId.value).toBe(NODE_ID)

        await vi.advanceTimersByTimeAsync(60_000)

        expect(axios.post).toHaveBeenCalledTimes(1)
    })

    it('surfaces a generic acquire failure as an error state without throwing', async () => {
        axios.post.mockRejectedValueOnce({
            response: {
                status: 500,
                data: { message: 'خطأ في الخادم' },
            },
        })

        await expect(lock.acquire(NODE_ID)).resolves.toBeUndefined()

        expect(lock.status.value).toBe('error')
        expect(lock.errorMessage.value).toBe('خطأ في الخادم')
        expect(lock.lockToken.value).toBeNull()

        await vi.advanceTimersByTimeAsync(60_000)

        expect(axios.post).toHaveBeenCalledTimes(1)
    })

    it('records a conflict and stops the timer when a heartbeat returns 423', async () => {
        axios.post.mockResolvedValueOnce({ data: lockPayload() })

        await lock.acquire(NODE_ID)

        axios.post.mockRejectedValueOnce(conflictResponse())

        await vi.advanceTimersByTimeAsync(30_000)

        expect(axios.post).toHaveBeenCalledTimes(2)
        expect(lock.status.value).toBe('conflict')
        expect(lock.lockToken.value).toBeNull()
        expect(lock.conflict.value).toEqual(CONFLICT_DATA)

        await vi.advanceTimersByTimeAsync(60_000)

        expect(axios.post).toHaveBeenCalledTimes(2)
    })

    it('stops the heartbeat when the last consumer scope is disposed', async () => {
        const scope = effectScope()

        scope.run(() => useStudioLock())

        axios.post.mockResolvedValueOnce({ data: lockPayload() })

        await lock.acquire(NODE_ID)

        scope.stop()

        axios.post.mockResolvedValueOnce({ data: lockPayload() })

        await vi.advanceTimersByTimeAsync(60_000)

        expect(axios.post).toHaveBeenCalledTimes(1)
    })

    it('shares the lock state between consumers', async () => {
        const secondConsumer = useStudioLock()

        axios.post.mockResolvedValueOnce({ data: lockPayload() })

        await lock.acquire(NODE_ID)

        expect(secondConsumer.status.value).toBe('locked')
        expect(secondConsumer.lockToken.value).toBe('token-1')
        expect(secondConsumer.nodeId.value).toBe(NODE_ID)
    })
})

describe('resolveStudioLockNodeId', () => {
    it('returns null in full view even when a node is loaded', () => {
        expect(resolveStudioLockNodeId({
            isFullView: true,
            currentContentNodeId: NODE_ID,
            contentNodeId: NODE_ID,
            legacyContentNodeId: NODE_ID,
            activeChildId: NODE_ID,
        })).toBeNull()
    })

    it('prefers the currently loaded node UUID over the props', () => {
        expect(resolveStudioLockNodeId({
            isFullView: false,
            currentContentNodeId: NODE_ID,
            contentNodeId: '33333333-3333-4333-8333-333333333333',
            legacyContentNodeId: '44444444-4444-4444-8444-444444444444',
            activeChildId: 'chapter-one',
        })).toBe(NODE_ID)
    })

    it('returns null for the aggregate full document identifier', () => {
        expect(resolveStudioLockNodeId({
            isFullView: false,
            currentContentNodeId: 'full',
        })).toBeNull()

        expect(resolveStudioLockNodeId({
            isFullView: false,
            contentNodeId: 'full',
        })).toBeNull()
    })

    it('returns null for identifiers that are not valid UUIDs', () => {
        expect(resolveStudioLockNodeId({
            isFullView: false,
            contentNodeId: 'chapter-one',
        })).toBeNull()

        expect(resolveStudioLockNodeId({
            isFullView: false,
            currentContentNodeId: '123',
        })).toBeNull()

        expect(resolveStudioLockNodeId({
            isFullView: false,
            activeChildId: '11111111-1111-1111-1111-11111111111',
        })).toBeNull()
    })

    it('falls back to content props when no document is loaded', () => {
        expect(resolveStudioLockNodeId({
            isFullView: false,
            contentNodeId: NODE_ID,
        })).toBe(NODE_ID)

        expect(resolveStudioLockNodeId({
            isFullView: false,
            legacyContentNodeId: '55555555-5555-4555-8555-555555555555',
        })).toBe('55555555-5555-4555-8555-555555555555')

        expect(resolveStudioLockNodeId({
            isFullView: false,
            activeChildId: '66666666-6666-4666-8666-666666666666',
        })).toBe('66666666-6666-4666-8666-666666666666')
    })
})

describe('isStudioLockableNodeId', () => {
    it.each([
        ['uuid', NODE_ID, NODE_ID, true],
        ['slug', 'chapter-one', null, false],
        ['temp', 'seg-1700000000000', null, false],
        ['full', 'full', null, false],
    ])('classifies %s ids consistently across both helpers', (_label, id, expectedNodeId, expectedLockable) => {
        expect(resolveStudioLockNodeId({ currentContentNodeId: id })).toBe(expectedNodeId)
        expect(isStudioLockableNodeId(id)).toBe(expectedLockable)
    })

    it('rejects non-string identifiers', () => {
        for (const value of [null, undefined, 42, {}, []]) {
            expect(isStudioLockableNodeId(value)).toBe(false)
        }
    })
})
