import { hasModifier, isEditableTarget } from '@/Technologies/Common/keyboard'

/**
 * Map a Reader keydown event to an action, respecting RTL and editable targets.
 */
export function getReaderShortcut(event, { rtl = true } = {}) {
    if (!event || isEditableTarget(event.target)) {
        return null
    }

    if ((event.ctrlKey || event.metaKey) && event.key === ',') {
        return 'toggle-settings'
    }

    if (hasModifier(event)) {
        return null
    }

    switch (event.key) {
        case 'ArrowRight':
            return rtl ? 'previous' : 'next'
        case 'ArrowLeft':
            return rtl ? 'next' : 'previous'
        case 'f':
        case 'F':
            return 'toggle-fullscreen'
        case 't':
        case 'T':
            return 'toggle-toc'
        case '/':
            return 'toggle-search'
        default:
            return null
    }
}
