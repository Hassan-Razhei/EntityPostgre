import { describe, expect, it } from 'vitest'
import { DEMO_MEDIA_SOURCES, buildPlayerSource } from '../playerSource'

const isExternal = (src) => /^https?:\/\//.test(src || '')

describe('buildPlayerSource', () => {
    it('reports unavailable instead of a sample when there is no media', () => {
        const result = buildPlayerSource()

        expect(result).toEqual({ src: null, isDemo: false, unavailable: true })
        expect(isExternal(result.src)).toBe(false)
    })

    it('reports unavailable for media without any file path', () => {
        const result = buildPlayerSource({
            media: { id: 'entity-1', slug: 'clip', children: [] },
            type: 'video',
        })

        expect(result.src).toBeNull()
        expect(result.unavailable).toBe(true)
        expect(result.isDemo).toBe(false)
    })

    it('builds the video stream path from the main file', () => {
        const result = buildPlayerSource({
            media: { id: 'entity-1', file_path: 'main.mp4' },
            type: 'video',
        })

        expect(result).toEqual({
            src: '/stream/videos/main.mp4',
            isDemo: false,
            unavailable: false,
        })
    })

    it('builds the audio stream path from the first version', () => {
        const result = buildPlayerSource({
            media: { id: 'entity-1', versions: [{ file_path: 'main.mp3' }] },
            type: 'audio',
        })

        expect(result).toEqual({
            src: '/stream/audio/main.mp3',
            isDemo: false,
            unavailable: false,
        })
    })

    it('prefers the active segment by id over the main file', () => {
        const result = buildPlayerSource({
            media: { id: 'entity-1', file_path: 'main.mp4' },
            type: 'video',
            activeChildId: 'seg-1',
            segments: [
                { id: 'seg-1', slug: 'seg-1', file_path: 'segment.mp4' },
                { id: 'seg-2', slug: 'seg-2', file_path: 'other.mp4' },
            ],
        })

        expect(result.src).toBe('/stream/videos/segment.mp4')
        expect(result.unavailable).toBe(false)
    })

    it('prefers the active segment by slug', () => {
        const result = buildPlayerSource({
            media: { id: 'entity-1', file_path: 'main.mp4' },
            type: 'audio',
            activeChildId: 'intro',
            segments: [{ slug: 'intro', file_path: 'intro.mp3' }],
        })

        expect(result.src).toBe('/stream/audio/intro.mp3')
    })

    it('falls back to the main file when the active segment has no file path', () => {
        const result = buildPlayerSource({
            media: { id: 'entity-1', file_path: 'main.mp4' },
            type: 'video',
            activeChildId: 'seg-1',
            segments: [{ id: 'seg-1', slug: 'seg-1' }],
        })

        expect(result.src).toBe('/stream/videos/main.mp4')
    })

    it('never returns an external URL when demo is false or omitted', () => {
        expect(buildPlayerSource({ demo: false }).src).toBeNull()
        expect(buildPlayerSource({ demo: false, type: 'audio' }).src).toBeNull()
        expect(buildPlayerSource().src).toBeNull()
    })

    it('returns the video demo source only when demo is true', () => {
        const result = buildPlayerSource({ type: 'video', demo: true })

        expect(result).toEqual({
            src: DEMO_MEDIA_SOURCES.video,
            isDemo: true,
            unavailable: false,
        })
    })

    it('returns the audio demo source only when demo is true', () => {
        const result = buildPlayerSource({ type: 'audio', demo: true })

        expect(result).toEqual({
            src: DEMO_MEDIA_SOURCES.audio,
            isDemo: true,
            unavailable: false,
        })
    })
})
