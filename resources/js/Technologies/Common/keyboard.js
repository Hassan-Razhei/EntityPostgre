/**
 * Shared keyboard helpers for Technologies interactions.
 */

export function isEditableTarget(target) {
    if (!target) {
        return false
    }

    const tag = target.tagName?.toLowerCase()

    return tag === 'input'
        || tag === 'textarea'
        || tag === 'select'
        || target.isContentEditable === true
}

export function hasModifier(event) {
    return Boolean(event?.ctrlKey || event?.metaKey || event?.altKey)
}
