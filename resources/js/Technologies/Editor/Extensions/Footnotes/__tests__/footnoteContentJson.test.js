import { describe, expect, it } from 'vitest'
import { ScientificFootnote, parseFootnoteContentJson } from '../FootnoteExtension'

describe('parseFootnoteContentJson', () => {
    it('returns null for malformed JSON', () => {
        expect(parseFootnoteContentJson('{bad')).toBeNull()
    })

    it('returns null for empty or missing content', () => {
        expect(parseFootnoteContentJson('')).toBeNull()
        expect(parseFootnoteContentJson(null)).toBeNull()
        expect(parseFootnoteContentJson(undefined)).toBeNull()
    })

    it('returns null for JSON null', () => {
        expect(parseFootnoteContentJson('null')).toBeNull()
    })

    it('returns null for primitive JSON values', () => {
        expect(parseFootnoteContentJson('"text"')).toBeNull()
        expect(parseFootnoteContentJson('42')).toBeNull()
    })

    it('returns parsed objects', () => {
        expect(parseFootnoteContentJson('{"type":"doc"}')).toEqual({ type: 'doc' })
    })

    it('returns parsed arrays', () => {
        expect(parseFootnoteContentJson('[1]')).toEqual([1])
    })
})

describe('scientific footnote content_json parseHTML', () => {
    const contentJsonAttribute = () => ScientificFootnote.config.addAttributes().content_json

    it('returns null for malformed data-content-json', () => {
        expect(contentJsonAttribute().parseHTML({ getAttribute: () => '{bad' })).toBeNull()
    })

    it('returns parsed data-content-json', () => {
        expect(contentJsonAttribute().parseHTML({ getAttribute: () => '{"type":"doc"}' })).toEqual({ type: 'doc' })
    })
})
