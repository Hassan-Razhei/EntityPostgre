/**
 * Props refreshed after a media segment is deleted in the Studio host.
 *
 * A deletion must not navigate to the Studio full view or to another route:
 * the page stays in context and reloads only the data that can change.
 */
export const STUDIO_MEDIA_DELETED_PROPS = [
    'entity',
    'editorContent',
    'fullContent',
    'hierarchy',
    'contentNode',
    'contentVersions',
    'contentVersionsCount',
    '_legacy',
]

export function reloadAfterMediaDeletion(router) {
    router.reload({ only: STUDIO_MEDIA_DELETED_PROPS })
}
