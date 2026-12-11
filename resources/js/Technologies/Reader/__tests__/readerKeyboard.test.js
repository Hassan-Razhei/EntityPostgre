import { describe, expect, it } from 'vitest'
import { getReaderShortcut } from '../readerShortcuts'

const event = (key, overrides = {}) => ({
    key,
    target: { tagName: 'BODY', isContentEditable: false },
    ctrlKey: false,
    metaKey: false,
    altKey: false,
    ...overrides,
})

describe('Reader shortcuts', () => {
    it('ignores shortcuts while typing in editable targets', () => {
        expect(getReaderShortcut(event('f', { target: { tagName: 'INPUT' } }))).toBeNull()
        expect(getReaderShortcut(event('t', { target: { tagName: 'TEXTAREA' } }))).toBeNull()
        expect(getReaderShortcut(event('/', { target: { tagName: 'DIV', isContentEditable: true } }))).toBeNull()
    })

    it('maps RTL arrows correctly', () => {
        expect(getReaderShortcut(event('ArrowRight'), { rtl: true })).toBe('previous')
        expect(getReaderShortcut(event('ArrowLeft'), { rtl: true })).toBe('next')
    })

    it('keeps LTR arrows unchanged', () => {
        expect(getReaderShortcut(event('ArrowRight'), { rtl: false })).toBe('next')
        expect(getReaderShortcut(event('ArrowLeft'), { rtl: false })).toBe('previous')
    })

    it('keeps the documented letter and settings shortcuts', () => {
        expect(getReaderShortcut(event('f'))).toBe('toggle-fullscreen')
        expect(getReaderShortcut(event('t'))).toBe('toggle-toc')
        expect(getReaderShortcut(event('/'))).toBe('toggle-search')
        expect(getReaderShortcut(event(',', { ctrlKey: true }))).toBe('toggle-settings')
    })

    it('ignores modified keys except Ctrl/Cmd+,', () => {
        expect(getReaderShortcut(event('f', { altKey: true }))).toBeNull()
        expect(getReaderShortcut(event('t', { metaKey: true }))).toBeNull()
    })
})
