import { describe, expect, it } from 'vitest'
import { useManuscript } from '../useManuscript'

describe('useManuscript', () => {
    const { parseFilename, calculateResize } = useManuscript()

    it('parses clean file names safely', () => {
        expect(parseFilename('/media/ms/page-1.jpg')).toBe('page-1')
        expect(parseFilename('https://example.com/a/b.pdf')).toBe('b')
        expect(parseFilename(null)).toBe('N/A')
        expect(parseFilename('')).toBe('N/A')
        expect(parseFilename('/no-file/')).toBe('N/A')
    })

    it('calculates RTL resize deltas with a minimum width', () => {
        expect(calculateResize(-10, 1000, 50, 50)).toEqual({
            newCurrent: 51,
            newNext: 49,
        })

        expect(calculateResize(500, 1000, 50, 50)).toBeNull()
        expect(calculateResize(-500, 1000, 50, 50)).toBeNull()
    })
})
