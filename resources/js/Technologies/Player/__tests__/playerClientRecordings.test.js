import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { nextTick } from 'vue'
import { createPinia, setActivePinia } from 'pinia'
import { router } from '@inertiajs/vue3'
import PlayerClient from '../PlayerClient.vue'
import { useMediaStore } from '@/Technologies/Store/MediaStore'

vi.mock('axios', () => ({
    default: {
        get: vi.fn(),
        post: vi.fn(),
        put: vi.fn(),
        delete: vi.fn(),
    },
}))

const SIBLING = {
    id: 'sibling-1',
    slug: 'sibling-recording',
    title: 'Sibling Recording',
    subtitle: 'Sibling Subtitle',
    format: 'wav',
    copy_symbol: 'A2',
    file_path: 'audio/sibling.wav',
    cover_path: 'covers/sibling.jpg',
    cover_url: '/media/covers/sibling.jpg',
    children: [
        { id: 'sib-seg-1', slug: 'sib-seg-1', title: 'Sib Seg', file_path: 'audio/sib-seg.wav', start_time: 0, end_time: 15 },
    ],
    versions: [],
}

const MEDIA = {
    id: 'main-1',
    slug: 'main-recording',
    title: 'Main Recording',
    subtitle: 'Main Subtitle',
    format: 'mp3',
    copy_symbol: 'A1',
    file_path: 'audio/main.mp3',
    cover_path: 'covers/main.jpg',
    cover_url: '/media/covers/main.jpg',
    children: [
        { id: 'seg-1', slug: 'seg-1', title: 'Segment One', file_path: 'audio/seg-1.mp3', start_time: 0, end_time: 30 },
    ],
    versions: [],
    siblings: [SIBLING],
}

const DraggableMediaPlayerStub = {
    name: 'DraggableMediaPlayer',
    props: [
        'src',
        'title',
        'subtitle',
        'type',
        'poster',
        'segments',
        'isDocked',
        'isIntegrated',
        'isStudioContext',
        'canManageSegments',
        'copySymbol',
        'eventRecordings',
        'activeRecordingId',
        'formatLabel',
    ],
    emits: ['close', 'toggle-dock', 'segment-change', 'timeupdate', 'add-segment', 'delete-segment', 'update-segment', 'navigate-full', 'select-recording'],
    template: '<div data-test="media-player" />',
}

const wrappers = []

const mountPlayer = (props = {}) => {
    const wrapper = mount(PlayerClient, {
        props: {
            media: MEDIA,
            type: 'audio',
            ...props,
        },
        global: {
            plugins: [createPinia()],
            stubs: {
                DraggableMediaPlayer: DraggableMediaPlayerStub,
            },
        },
    })
    wrappers.push(wrapper)

    return wrapper
}

beforeEach(() => {
    setActivePinia(createPinia())
    vi.mocked(router.visit).mockClear()
})

afterEach(() => {
    while (wrappers.length) {
        wrappers.pop()?.unmount()
    }
    vi.restoreAllMocks()
})

describe('PlayerClient recording header and in-place switching', () => {
    it('passes title, subtitle, copy symbol, format and recordings to the player', () => {
        const wrapper = mountPlayer()
        const player = wrapper.findComponent({ name: 'DraggableMediaPlayer' })

        expect(player.props('title')).toBe('Main Recording')
        expect(player.props('subtitle')).toBe('Main Subtitle')
        expect(player.props('copySymbol')).toBe('A1')
        expect(player.props('formatLabel')).toBe('MP3')
        expect(player.props('activeRecordingId')).toBe('main-1')
        expect(player.props('src')).toBe('/stream/audio/audio/main.mp3')
        expect(player.props('eventRecordings')).toHaveLength(2)
        expect(player.props('eventRecordings').map((recording) => recording.copy_symbol)).toEqual(['A1', 'A2'])
    })

    it('switches the active recording inside the same player without navigating', async () => {
        const wrapper = mountPlayer()
        const player = wrapper.findComponent({ name: 'DraggableMediaPlayer' })

        player.vm.$emit('select-recording', SIBLING)
        await nextTick()
        await flushPromises()

        expect(wrapper.findComponent({ name: 'DraggableMediaPlayer' }).props('title')).toBe('Sibling Recording')
        expect(wrapper.findComponent({ name: 'DraggableMediaPlayer' }).props('subtitle')).toBe('Sibling Subtitle')
        expect(wrapper.findComponent({ name: 'DraggableMediaPlayer' }).props('copySymbol')).toBe('A2')
        expect(wrapper.findComponent({ name: 'DraggableMediaPlayer' }).props('formatLabel')).toBe('WAV')
        expect(wrapper.findComponent({ name: 'DraggableMediaPlayer' }).props('activeRecordingId')).toBe('sibling-1')
        expect(wrapper.findComponent({ name: 'DraggableMediaPlayer' }).props('src')).toBe('/stream/audio/audio/sibling.wav')
        expect(wrapper.findComponent({ name: 'DraggableMediaPlayer' }).props('poster')).toBe('/media/covers/sibling.jpg')
        expect(wrapper.findComponent({ name: 'DraggableMediaPlayer' }).props('segments').map((segment) => segment.id)).toEqual(['sib-seg-1'])
        expect(router.visit).not.toHaveBeenCalled()

        const mediaStore = useMediaStore()
        expect(mediaStore.currentMedia.id).toBe('sibling-1')
        expect(mediaStore.segments.map((segment) => segment.id)).toEqual(['sib-seg-1'])
    })

    it('resets the active recording when the media prop changes from the host page', async () => {
        const wrapper = mountPlayer()
        const nextMedia = {
            ...MEDIA,
            id: 'other-1',
            slug: 'other-recording',
            title: 'Other Recording',
            subtitle: null,
            format: 'mp4',
            copy_symbol: 'B1',
            file_path: 'audio/other.mp3',
            children: [],
            siblings: [],
        }

        await wrapper.setProps({ media: nextMedia })
        await nextTick()

        expect(wrapper.findComponent({ name: 'DraggableMediaPlayer' }).props('title')).toBe('Other Recording')
        expect(wrapper.findComponent({ name: 'DraggableMediaPlayer' }).props('subtitle')).toBeNull()
        expect(wrapper.findComponent({ name: 'DraggableMediaPlayer' }).props('copySymbol')).toBe('B1')
        expect(wrapper.findComponent({ name: 'DraggableMediaPlayer' }).props('activeRecordingId')).toBe('other-1')
        expect(wrapper.findComponent({ name: 'DraggableMediaPlayer' }).props('eventRecordings')).toHaveLength(1)
    })
})
