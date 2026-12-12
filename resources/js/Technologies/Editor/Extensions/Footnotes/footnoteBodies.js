const FOOTNOTE_MARK_NAME = 'scientificFootnote'

const markName = (mark) => (typeof mark?.type === 'string' ? mark.type : mark?.type?.name)

const cloneNode = (node) => {
    if (!node || typeof node !== 'object') {
        return node
    }

    const copy = { ...node }

    if (Array.isArray(node.marks)) {
        copy.marks = node.marks.map((mark) => ({ ...mark, attrs: { ...(mark.attrs || {}) } }))
    }

    if (Array.isArray(node.content)) {
        copy.content = node.content.map(cloneNode)
    }

    return copy
}

const walkMarks = (node, visitor) => {
    if (!node || typeof node !== 'object') {
        return
    }

    if (Array.isArray(node.marks)) {
        node.marks.forEach((mark) => {
            if (markName(mark) === FOOTNOTE_MARK_NAME) {
                visitor(mark)
            }
        })
    }

    if (Array.isArray(node.content)) {
        node.content.forEach((child) => walkMarks(child, visitor))
    }
}

export function normalizeFootnoteBodies(raw) {
    if (!raw || typeof raw !== 'object' || Array.isArray(raw)) {
        return {}
    }

    return Object.fromEntries(
        Object.entries(raw)
            .filter(([id, value]) => id && value && typeof value === 'object')
            .map(([id, value]) => [id, {
                type: value.type || 'comment',
                preview: value.preview || '',
                content_json: value.content_json ?? null,
            }]),
    )
}

/**
 * Collect footnote bodies from a ProseMirror/Tiptap JSON document.
 */
export function extractFootnoteBodies(doc) {
    const footnotes = {}

    walkMarks(doc, (mark) => {
        const id = mark.attrs?.id
        if (!id || footnotes[id]) {
            return
        }

        footnotes[id] = {
            type: mark.attrs?.type || 'comment',
            preview: mark.attrs?.preview || '',
            content_json: mark.attrs?.content_json ?? null,
        }
    })

    return footnotes
}

/**
 * Clone a document and remove footnote bodies from its marks.
 */
export function stripFootnoteBodies(doc) {
    const clone = cloneNode(doc)

    walkMarks(clone, (mark) => {
        if (mark.attrs) {
            delete mark.attrs.content_json
        }
    })

    return clone
}

/**
 * Clone a document and restore footnote bodies from a metadata map.
 */
export function injectFootnoteBodies(doc, rawFootnotes) {
    const footnotes = normalizeFootnoteBodies(rawFootnotes)
    const clone = cloneNode(doc)

    walkMarks(clone, (mark) => {
        const id = mark.attrs?.id
        if (id && footnotes[id]) {
            mark.attrs = {
                ...mark.attrs,
                type: mark.attrs.type || footnotes[id].type,
                preview: mark.attrs.preview || footnotes[id].preview,
                content_json: footnotes[id].content_json ?? null,
            }
        }
    })

    return clone
}
