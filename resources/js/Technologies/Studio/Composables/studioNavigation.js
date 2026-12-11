export const STUDIO_VISIT_OPTIONS = {
    preserveState: true,
    preserveScroll: true,
}

export function studioVisitParams(type, slug, childId = null) {
    const params = { type, slug }

    if (childId) {
        params.childId = childId
    }

    return params
}
