import { describe, expect, it } from 'vitest'
import { canUseReaderSearch } from '../readerAuth'

describe('Reader search authorization', () => {
    it('allows authenticated users only', () => {
        expect(canUseReaderSearch(null)).toBe(false)
        expect(canUseReaderSearch(undefined)).toBe(false)
        expect(canUseReaderSearch({ id: 'user-1' })).toBe(true)
    })
})
