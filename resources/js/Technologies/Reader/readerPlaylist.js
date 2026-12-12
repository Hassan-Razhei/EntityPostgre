/**
 * Props the Reader needs from Inertia after a playlist deletion. Reloading only
 * these keeps the Reader on the current page instead of navigating to the Studio.
 */
export const READER_PLAYLIST_RELOAD_PROPS = [
    'entity',
    'hierarchy',
    'content',
    'html_content',
    'activeChildId',
    'activeSlug',
    'siblings_content',
]

export function refreshReaderAfterPlaylistDeletion(router) {
    if (!router || typeof router.reload !== 'function') {
        return
    }

    router.reload({ only: READER_PLAYLIST_RELOAD_PROPS })
}
