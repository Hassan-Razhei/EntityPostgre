import { describe, expect, it } from 'vitest'
import { splitFullViewSegments } from '../Core/splitFullView'

const node = (type, attrs = {}, text = '', content = []) => ({
    type: { name: type },
    attrs,
    textContent: text,
    content,
    marks: [],
})

const doc = (nodes) => ({
    forEach: (callback) => nodes.forEach(callback),
})

describe('splitFullViewSegments', () => {
    it('splits heading structure markers', () => {
        const first = node('heading', { class: 'structure-marker', 'data-id': 'a', 'data-segment-link': 'true' }, 'المقطع الأول')
        const body = node('paragraph', {}, 'محتوى')
        const second = node('heading', { class: 'structure-marker', 'data-id': 'b' }, 'المقطع الثاني')

        const segments = splitFullViewSegments(doc([first, body, second]))

        expect(segments.map(s => s.id)).toEqual(['a', 'b'])
        expect(segments[0].nodes).toEqual([body])
        expect(segments[1].nodes).toEqual([])
    })

    it('splits paragraph markers', () => {
        const marker = node('paragraph', { class: 'structure-marker-text', 'data-id': 'p1' }, 'فقرة')
        const body = node('paragraph', {}, 'نص')

        const segments = splitFullViewSegments(doc([marker, body]))

        expect(segments).toHaveLength(1)
        expect(segments[0].id).toBe('p1')
        expect(segments[0].title).toBe('فقرة')
        expect(segments[0].nodes).toEqual([body])
    })

    it('keeps legacy segmentLink paragraph headings working', () => {
        const mark = { type: { name: 'segmentLink' }, attrs: { segmentId: 'legacy-1' } }
        const marker = node('paragraph', {}, 'قديم', [{ marks: [mark] }])
        const body = node('paragraph', {}, 'نص')

        const segments = splitFullViewSegments(doc([marker, body]))

        expect(segments[0].id).toBe('legacy-1')
        expect(segments[0].nodes).toEqual([body])
    })
})
