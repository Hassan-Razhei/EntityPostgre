import { describe, expect, it } from 'vitest'
import {
    FOOTNOTE_LABELS,
    FOOTNOTE_TYPES,
    normalizeFootnoteType,
} from '../footnoteTypes'

describe('footnote type vocabulary', () => {
    it('normalizes legacy values to the current vocabulary', () => {
        expect(normalizeFootnoteType('normal')).toBe(FOOTNOTE_TYPES.COMMENT)
        expect(normalizeFootnoteType('scholarly')).toBe(FOOTNOTE_TYPES.TAHQIQ)
        expect(normalizeFootnoteType('sharh')).toBe(FOOTNOTE_TYPES.SHARH)
        expect(normalizeFootnoteType('unknown')).toBe(FOOTNOTE_TYPES.COMMENT)
    })

    it('has a label for every current type', () => {
        Object.values(FOOTNOTE_TYPES).forEach((type) => {
            expect(FOOTNOTE_LABELS[type]).toBeTruthy()
        })
    })
})
