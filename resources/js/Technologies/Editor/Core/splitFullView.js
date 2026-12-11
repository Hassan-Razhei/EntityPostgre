/**
 * Split a Tiptap full-view document into server segments.
 *
 * Supports:
 * - heading markers (`structure-marker` + data-id),
 * - paragraph markers (`structure-marker-text` + data-id),
 * - legacy paragraph headings carrying a `segmentLink` mark.
 */
export function splitFullViewSegments(doc) {
    const segments = []
    let currentSegment = null

    const nodes = []

    if (doc?.forEach) {
        doc.forEach((node) => nodes.push(node))
    } else if (Array.isArray(doc?.content)) {
        nodes.push(...doc.content)
    }

    for (const node of nodes) {
        const attrs = node.attrs || {}
        const classList = String(attrs.class || '')
        const childMarks = []

        node.content?.forEach?.((child) => {
            child.marks?.forEach?.((mark) => childMarks.push(mark))
        })

        const legacyMark = childMarks.find((mark) => mark.type?.name === 'segmentLink')
            || node.marks?.find?.((mark) => mark.type?.name === 'segmentLink')

        const isHeadingMarker = node.type?.name === 'heading'
            && Boolean(attrs['data-id'])
            && (attrs['data-segment-link'] === 'true' || classList.includes('structure-marker'))

        const isParagraphMarker = node.type?.name === 'paragraph'
            && Boolean(attrs['data-id'])
            && classList.includes('structure-marker-text')

        const isLegacyMarker = node.type?.name === 'paragraph'
            && Boolean(legacyMark?.attrs?.segmentId || legacyMark?.attrs?.id)

        if (isHeadingMarker || isParagraphMarker || isLegacyMarker) {
            const id = attrs['data-id'] || legacyMark?.attrs?.segmentId || legacyMark?.attrs?.id

            if (!id) {
                continue
            }

            currentSegment = {
                id,
                title: String(node.textContent || '').trim().replace(/:$/, ''),
                nodes: [],
            }
            segments.push(currentSegment)

            continue
        }

        if (currentSegment) {
            currentSegment.nodes.push(node)
        }
    }

    return segments
}
