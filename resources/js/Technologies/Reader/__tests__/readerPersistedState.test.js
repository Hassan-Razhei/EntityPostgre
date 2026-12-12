import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useReaderStore } from '../Core/ReaderStore'

vi.mock('axios', () => ({
    default: { post: vi.fn() },
}))

describe('ReaderStore persisted bookmarks', () => {
    beforeEach(() => {
        localStorage.clear()
        setActivePinia(createPinia())
    })

    it('starts with an empty list when stored JSON is malformed', () => {
        localStorage.setItem('reader_bookmarks', '{not-json')

        let store
        expect(() => {
            store = useReaderStore()
        }).not.toThrow()
        expect(store.bookmarks).toEqual([])
    })

    it('starts with an empty list when stored JSON is not an array', () => {
        localStorage.setItem('reader_bookmarks', '{"a":1}')

        expect(useReaderStore().bookmarks).toEqual([])
    })

    it('keeps only unique non-empty strings from the stored array', () => {
        localStorage.setItem('reader_bookmarks', '["a", 2, "", "a"]')

        expect(useReaderStore().bookmarks).toEqual(['a'])
    })

    it('keeps a valid stored bookmarks array', () => {
        localStorage.setItem('reader_bookmarks', '["introduction","chapter-1"]')

        expect(useReaderStore().bookmarks).toEqual(['introduction', 'chapter-1'])
    })
})
