import { ref } from 'vue'
import { vi } from 'vitest'

export const mediaState = {
    isPlaying: ref(false),
    currentTime: ref(0),
    duration: ref(0),
    volume: ref(1),
    playbackRate: ref(1),
    loopRange: ref(null),
}

export const mediaActions = {
    togglePlay: vi.fn(),
    play: vi.fn(),
    pause: vi.fn(),
    seek: vi.fn(),
    setVolume: vi.fn(),
    toggleMute: vi.fn(),
    setPlaybackRate: vi.fn(),
    toggleLoopPoint: vi.fn(),
    formatTime: vi.fn((value) => String(value)),
}

export function useMedia() {
    return {
        ...mediaState,
        ...mediaActions,
    }
}
