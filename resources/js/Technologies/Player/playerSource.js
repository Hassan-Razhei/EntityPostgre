/**
 * Demo-only sample sources. They must never be used for real playback:
 * Playback falls back to an explicit "unavailable" state instead.
 */
export const DEMO_MEDIA_SOURCES = Object.freeze({
    video: 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4',
    audio: 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/TearsOfSteel.mp4',
})

const streamTypeFor = (type) => (type === 'audio' ? 'audio' : 'videos')

const streamUrlFor = (type, filePath) => `/stream/${streamTypeFor(type)}/${filePath}`

/**
 * Resolve the media source for PlayerClient.
 *
 * Priority: active segment, main media file, demo sample (only when explicitly
 * enabled), then an explicit unavailable result. External sample URLs are never
 * returned unless `demo === true`.
 *
 * @param {{ media?: Object, type?: string, activeChildId?: string|null, segments?: Array, demo?: boolean }} [options]
 * @returns {{ src: string|null, isDemo: boolean, unavailable: boolean }}
 */
export function buildPlayerSource({
    media,
    type = 'video',
    activeChildId = null,
    segments = [],
    demo = false,
} = {}) {
    if (activeChildId && segments?.length) {
        const activeSegment = segments.find(
            (segment) => (segment.id || segment.slug) === activeChildId
        )

        if (activeSegment?.file_path) {
            return {
                src: streamUrlFor(type, activeSegment.file_path),
                isDemo: false,
                unavailable: false,
            }
        }
    }

    const mainFile = media?.versions?.[0]?.file_path || media?.file_path

    if (mainFile) {
        return {
            src: streamUrlFor(type, mainFile),
            isDemo: false,
            unavailable: false,
        }
    }

    if (demo === true) {
        return {
            src: DEMO_MEDIA_SOURCES[type === 'audio' ? 'audio' : 'video'],
            isDemo: true,
            unavailable: false,
        }
    }

    return { src: null, isDemo: false, unavailable: true }
}
