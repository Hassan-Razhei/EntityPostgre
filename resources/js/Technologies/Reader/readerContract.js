/**
 * Normalize a PlayerClient timeupdate payload to a finite number.
 *
 * PlayerClient emits `{ currentTime, duration }` from the media element,
 * while some hosts (legacy) emit a bare number. MediaSync expects a Number.
 */
export function normalizeTimeUpdate(payload) {
    const raw = typeof payload === 'number' ? payload : payload?.currentTime
    const value = Number(raw)

    return Number.isFinite(value) ? value : 0
}
