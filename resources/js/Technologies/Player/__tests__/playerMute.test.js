import { describe, expect, it } from 'vitest'
import { ref } from 'vue'
import { useMedia } from '../Composables/useMedia'

const mediaElement = () => ({
    volume: 0.8,
    muted: false,
    duration: 120,
    readyState: 4,
    paused: true,
    seekable: { length: 0 },
    play: () => {},
    pause: () => {},
    addEventListener: () => {},
    removeEventListener: () => {},
})

describe('useMedia mute', () => {
    it('mutes and restores the real media element volume', () => {
        const element = mediaElement()
        const media = useMedia(ref(element))

        media.toggleMute()

        expect(element.muted).toBe(true)
        expect(element.volume).toBe(0)
        expect(media.volume.value).toBe(0)
        expect(media.isMuted.value).toBe(true)

        media.toggleMute()

        expect(element.muted).toBe(false)
        expect(element.volume).toBe(0.8)
        expect(media.volume.value).toBe(0.8)
        expect(media.isMuted.value).toBe(false)
    })
})
