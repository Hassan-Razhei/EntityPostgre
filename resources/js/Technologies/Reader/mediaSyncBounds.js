/**
 * Resolve segment bounds without requiring an explicit end_time.
 * A missing end falls back to the next segment's start; the last segment
 * without an end is treated as open-ended.
 */
export function resolveSegmentBounds(hierarchy = []) {
    return hierarchy.map((node, index) => {
        const start = Number(node.start_time)
        const nextStart = Number(hierarchy[index + 1]?.start_time)
        const explicitEnd = Number(node.end_time)

        const end = Number.isFinite(explicitEnd)
            ? explicitEnd
            : (Number.isFinite(nextStart) && nextStart > start ? nextStart : null)

        return {
            ...node,
            start_time: Number.isFinite(start) ? start : 0,
            end_time: end,
        }
    })
}

export function isTimeInSegment(time, node) {
    const start = Number(node.start_time) || 0

    return time >= start && (node.end_time === null || time <= node.end_time)
}

export function segmentProgressPercent(time, node) {
    if (node.end_time === null || node.end_time <= node.start_time) {
        return null
    }

    const percent = ((time - node.start_time) / (node.end_time - node.start_time)) * 100

    return Math.min(100, Math.max(0, percent))
}
