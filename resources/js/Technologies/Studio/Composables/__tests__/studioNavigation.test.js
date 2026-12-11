import { describe, expect, it } from 'vitest'
import { STUDIO_VISIT_OPTIONS, studioVisitParams } from '../studioNavigation'

describe('studio navigation', () => {
    it('builds full-view params without childId', () => {
        expect(studioVisitParams('book', 'book-one')).toEqual({
            type: 'book',
            slug: 'book-one',
        })
    })

    it('builds node params with childId', () => {
        expect(studioVisitParams('audio', 'audio-one', 'node-1')).toEqual({
            type: 'audio',
            slug: 'audio-one',
            childId: 'node-1',
        })
    })

    it('preserves Inertia state and scroll', () => {
        expect(STUDIO_VISIT_OPTIONS).toEqual({
            preserveState: true,
            preserveScroll: true,
        })
    })
})
