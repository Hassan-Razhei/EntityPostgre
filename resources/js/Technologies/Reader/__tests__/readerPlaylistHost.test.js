import { describe, expect, it, vi } from 'vitest'
import {
    READER_PLAYLIST_RELOAD_PROPS,
    refreshReaderAfterPlaylistDeletion,
} from '../readerPlaylist'

describe('Reader playlist deletion host', () => {
    it('reloads only the Reader playlist props and never visits the Studio', () => {
        const router = { reload: vi.fn(), visit: vi.fn() }

        refreshReaderAfterPlaylistDeletion(router)

        expect(router.reload).toHaveBeenCalledWith({ only: READER_PLAYLIST_RELOAD_PROPS })
        expect(router.visit).not.toHaveBeenCalled()
    })

    it('covers the props the Reader playlist is rendered from', () => {
        expect(READER_PLAYLIST_RELOAD_PROPS).toEqual(expect.arrayContaining([
            'entity',
            'hierarchy',
            'content',
            'html_content',
            'activeChildId',
            'activeSlug',
            'siblings_content',
        ]))
    })
})
