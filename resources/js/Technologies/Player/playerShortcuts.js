import { hasModifier, isEditableTarget } from '@/Technologies/Common/keyboard'

/**
 * Map a Player keydown event to an action. Hidden/collapsed players ignore keys.
 */
export function getPlayerShortcut(event, { isOpen = false, isCollapsed = false } = {}) {
    if (!isOpen || isCollapsed || !event || isEditableTarget(event.target) || hasModifier(event)) {
        return null
    }

    switch (event.key?.toLowerCase()) {
        case ' ':
            return 'toggle-play'
        case 'arrowright':
            return 'seek-forward'
        case 'arrowleft':
            return 'seek-backward'
        case 'm':
            return 'toggle-mute'
        case 'f':
            return 'toggle-fullscreen'
        default:
            return null
    }
}

/**
 * Volume arrows belong to PlayerControls; they must respect editable targets too.
 */
export function getPlayerVolumeShortcut(event, { isOpen = false, isCollapsed = false } = {}) {
    if (!isOpen || isCollapsed || !event || isEditableTarget(event.target) || hasModifier(event)) {
        return null
    }

    if (event.key === 'ArrowUp') {
        return 'volume-up'
    }

    if (event.key === 'ArrowDown') {
        return 'volume-down'
    }

    return null
}
