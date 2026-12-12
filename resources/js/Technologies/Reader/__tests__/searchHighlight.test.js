import { describe, expect, it } from 'vitest'
import {
    MAX_SEARCH_HIGHLIGHT_QUERY_LENGTH,
    escapeHtml,
    escapeRegExp,
    highlightSnippet,
} from '../searchHighlight'

describe('Reader search highlighting', () => {
    it('escapes HTML before adding mark markup', () => {
        const result = highlightSnippet('<img onerror="alert(1)">text', 'text')

        expect(result).toContain('&lt;img')
        expect(result).not.toContain('<img')
        expect(result).toContain('<mark')
    })

    it('escapes regular-expression metacharacters', () => {
        expect(escapeRegExp('a(b)[c]\\d')).toBe('a\\(b\\)\\[c\\]\\\\d')
        expect(() => highlightSnippet('a (b) [c]', '(')).not.toThrow()
        expect(highlightSnippet('a (b) [c]', '(')).toContain('<mark')
    })

    it('caps long queries before building the RegExp', () => {
        const longQuery = '('.repeat(MAX_SEARCH_HIGHLIGHT_QUERY_LENGTH + 50)

        expect(() => highlightSnippet('some text', longQuery)).not.toThrow()
    })

    it('returns escaped text for an empty query', () => {
        expect(highlightSnippet('<b>text</b>', '')).toBe('&lt;b&gt;text&lt;/b&gt;')
        expect(escapeHtml('"quoted"')).toBe('&quot;quoted&quot;')
    })
})
