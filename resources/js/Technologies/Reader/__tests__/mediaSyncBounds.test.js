import { describe, expect, it } from 'vitest'
import {
    isTimeInSegment,
    resolveSegmentBounds,
    segmentProgressPercent,
} from '../mediaSyncBounds'

const hierarchy = [
    { id: 'a', start_time: 0 },
    { id: 'b', start_time: 10, end_time: 20 },
    { id: 'c', start_time: 20 },
]

describe('Reader media sync bounds', () => {
    it('falls back to the next segment start when end_time is missing', () => {
        const segments = resolveSegmentBounds(hierarchy)

        expect(segments[0].end_time).toBe(10)
        expect(segments[1].end_time).toBe(20)
        expect(segments[2].end_time).toBeNull()
    })

    it('selects the correct segment for a playback time', () => {
        const segments = resolveSegmentBounds(hierarchy)

        expect(segments.findIndex((node) => isTimeInSegment(5, node))).toBe(0)
        expect(segments.findIndex((node) => isTimeInSegment(15, node))).toBe(1)
        expect(segments.findIndex((node) => isTimeInSegment(25, node))).toBe(2)
    })

    it('returns a clamped progress and null for open-ended segments', () => {
        const segments = resolveSegmentBounds(hierarchy)

        expect(segmentProgressPercent(5, segments[0])).toBe(50)
        expect(segmentProgressPercent(25, segments[1])).toBe(100)
        expect(segmentProgressPercent(25, segments[2])).toBeNull()
    })
})
