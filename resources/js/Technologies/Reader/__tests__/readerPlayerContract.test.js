import { describe, expect, it } from 'vitest'
import { normalizeTimeUpdate } from '../readerContract'

describe('Reader/Player time contract', () => {
    it('keeps a numeric timeupdate value', () => {
        expect(normalizeTimeUpdate(12.5)).toBe(12.5)
    })

    it('normalizes the object payload emitted by PlayerClient', () => {
        expect(normalizeTimeUpdate({ currentTime: 42, duration: 120 })).toBe(42)
    })

    it('falls back to zero for invalid payloads', () => {
        expect(normalizeTimeUpdate(undefined)).toBe(0)
        expect(normalizeTimeUpdate(null)).toBe(0)
        expect(normalizeTimeUpdate({ currentTime: 'nope' })).toBe(0)
        expect(normalizeTimeUpdate(Number.NaN)).toBe(0)
        expect(normalizeTimeUpdate(Number.POSITIVE_INFINITY)).toBe(0)
    })
})
