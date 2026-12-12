import { afterEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import { nextTick, ref } from 'vue'
import { TIME_UPDATE_INTERVAL_MS, useMedia } from '../Composables/useMedia'

const TRACKED_EVENTS = ['play', 'pause', 'waiting', 'playing', 'timeupdate', 'loadedmetadata', 'ended', 'progress']

const createFakeMediaElement = (overrides = {}) => {
    const listeners = new Map()

    const element = {
        currentTime: 0,
        duration: 120,
        paused: true,
        volume: 1,
        muted: false,
        playbackRate: 1,
        readyState: 4,
        seekable: { length: 1, start: () => 0, end: () => 120 },
        buffered: { length: 0 },
        play: vi.fn(),
        pause: vi.fn(),
        addEventListener: vi.fn((event, handler) => {
            if (!listeners.has(event)) {
                listeners.set(event, new Set())
            }

            listeners.get(event).add(handler)
        }),
        removeEventListener: vi.fn((event, handler) => {
            listeners.get(event)?.delete(handler)
        }),
        dispatch: (event, payload) => {
            Array.from(listeners.get(event) ?? []).forEach((handler) => handler(payload))
        },
        listenerCount: (event) => listeners.get(event)?.size ?? 0,
    }

    return Object.assign(element, overrides)
}

const mountMedia = async (element, emit = vi.fn()) => {
    const mediaRef = ref(null)
    let api = null

    const wrapper = mount({
        setup() {
            api = useMedia(mediaRef, emit)

            return () => null
        },
    })

    mediaRef.value = element
    await nextTick()

    return { wrapper, api, emit, mediaRef }
}

const timeUpdateCalls = (emit) => emit.mock.calls.filter(([event]) => event === 'timeupdate')

afterEach(() => {
    vi.restoreAllMocks()
    vi.useRealTimers()
})

describe('useMedia timeupdate throttling', () => {
    it('emits and updates currentTime at most once per 250ms of rapid timeupdates', async () => {
        expect(TIME_UPDATE_INTERVAL_MS).toBe(250)

        const element = createFakeMediaElement({ currentTime: 10 })
        const emit = vi.fn()
        const { wrapper, api } = await mountMedia(element, emit)

        const nowSpy = vi.spyOn(Date, 'now').mockReturnValue(1000)

        element.dispatch('timeupdate')

        expect(timeUpdateCalls(emit)).toHaveLength(1)
        expect(emit).toHaveBeenCalledWith('timeupdate', { currentTime: 10, duration: 120 })
        expect(api.currentTime.value).toBe(10)

        element.currentTime = 11
        nowSpy.mockReturnValue(1100)
        element.dispatch('timeupdate')

        expect(timeUpdateCalls(emit)).toHaveLength(1)
        expect(api.currentTime.value).toBe(10)

        nowSpy.mockReturnValue(1300)
        element.dispatch('timeupdate')

        expect(timeUpdateCalls(emit)).toHaveLength(2)
        expect(emit).toHaveBeenLastCalledWith('timeupdate', { currentTime: 11, duration: 120 })
        expect(api.currentTime.value).toBe(11)

        nowSpy.mockRestore()
        wrapper.unmount()
    })
})

describe('useMedia seek fallback safety', () => {
    const mountSeekableMedia = async (overrides = {}) => {
        const element = createFakeMediaElement({
            readyState: 2,
            seekable: { length: 1, start: () => 50, end: () => 100 },
            ...overrides,
        })

        return { element, ...(await mountMedia(element)) }
    }

    it('does not let a stale fallback timer override a newer seek', async () => {
        vi.useFakeTimers()

        const { wrapper, api, element } = await mountSeekableMedia()

        api.seek(10)

        expect(vi.getTimerCount()).toBeGreaterThanOrEqual(1)

        api.seek(80)

        expect(element.currentTime).toBe(80)
        expect(vi.getTimerCount()).toBe(0)

        await vi.advanceTimersByTimeAsync(600)

        expect(element.currentTime).toBe(80)
        expect(vi.getTimerCount()).toBe(0)

        wrapper.unmount()
        vi.useRealTimers()
    })

    it('cancels the fallback timer when a progress event makes the target seekable', async () => {
        vi.useFakeTimers()

        const { wrapper, api, element } = await mountSeekableMedia()

        api.seek(10)

        expect(vi.getTimerCount()).toBeGreaterThanOrEqual(1)

        element.seekable = { length: 1, start: () => 0, end: () => 120 }
        element.dispatch('progress')

        expect(element.currentTime).toBe(10)
        expect(vi.getTimerCount()).toBe(0)

        await vi.advanceTimersByTimeAsync(600)

        expect(element.currentTime).toBe(10)

        wrapper.unmount()
        vi.useRealTimers()
    })
})

describe('useMedia cleanup', () => {
    it('removes every media listener on unmount', async () => {
        const element = createFakeMediaElement()
        const { wrapper } = await mountMedia(element)

        TRACKED_EVENTS.forEach((event) => {
            expect(element.listenerCount(event)).toBeGreaterThan(0)
        })

        wrapper.unmount()

        TRACKED_EVENTS.forEach((event) => {
            expect(element.removeEventListener).toHaveBeenCalledWith(event, expect.any(Function))
            expect(element.listenerCount(event)).toBe(0)
        })
    })

    it('clears a pending seek fallback timer on unmount', async () => {
        vi.useFakeTimers()

        const element = createFakeMediaElement({
            readyState: 2,
            seekable: { length: 1, start: () => 50, end: () => 100 },
        })
        const { wrapper, api } = await mountMedia(element)

        api.seek(10)

        expect(vi.getTimerCount()).toBeGreaterThanOrEqual(1)

        wrapper.unmount()

        expect(vi.getTimerCount()).toBe(0)

        vi.useRealTimers()
    })
})
