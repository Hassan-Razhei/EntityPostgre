export const MAX_SEARCH_HIGHLIGHT_QUERY_LENGTH = 120

export function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    })[character])
}

export function escapeRegExp(value) {
    return String(value ?? '').replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
}

/**
 * Escape the snippet, cap the query, and highlight matches with a safe <mark>.
 * The query is never interpolated into the HTML and never used as a raw RegExp.
 */
export function highlightSnippet(snippet, query, markClass = '') {
    const safeSnippet = escapeHtml(snippet)
    const safeQuery = String(query ?? '').trim().slice(0, MAX_SEARCH_HIGHLIGHT_QUERY_LENGTH)

    if (!safeQuery) {
        return safeSnippet
    }

    const pattern = new RegExp(escapeRegExp(safeQuery), 'gi')

    return safeSnippet.replace(
        pattern,
        (match) => `<mark class="px-0.5 rounded ${markClass}">${match}</mark>`,
    )
}
