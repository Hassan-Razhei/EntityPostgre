import { describe, expect, it, vi } from 'vitest'
import { createRafCoalescer } from '../rafCoalesce'

describe('createRafCoalescer', () => {
    it('runs once per frame with the latest arguments and cancels pending work', () => {
        let scheduled = null
        const request = vi.fn((fn) => {
            scheduled = fn
            return 7
        })
        const cancel = vi.fn()
        const callback = vi.fn()

        const coalescer = createRafCoalescer(callback, { request, cancel })

        coalescer.schedule(1)
        coalescer.schedule(2)

        expect(request).toHaveBeenCalledTimes(1)
        expect(callback).not.toHaveBeenCalled()

        scheduled()

        expect(callback).toHaveBeenCalledTimes(1)
        expect(callback).toHaveBeenCalledWith(2)

        coalescer.schedule(3)
        coalescer.cancel()

        expect(cancel).toHaveBeenCalledWith(7)
        expect(callback).toHaveBeenCalledTimes(1)
    })
})
