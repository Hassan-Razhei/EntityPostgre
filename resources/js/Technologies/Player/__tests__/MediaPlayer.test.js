import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { defineComponent, nextTick } from 'vue'
import { createPinia, setActivePinia } from 'pinia'
import MediaPlayer from '../MediaPlayer.vue'
import { useMediaStore } from '@/Technologies/Store/MediaStore'
import { useEditorStore } from '@/Technologies/Store/EditorStore'
import { mediaActions, mediaState } from './mocks/useMediaMock'

vi.mock('../Composables/useMedia', () => import('./mocks/useMediaMock'))

const SEGMENT_ONE = { slug: 'segment-one', title: 'One', start: 10, end: 20 }
const SEGMENT_TWO = { slug: 'segment-two', title: 'Two', start: 30, end: 40 }

const PlayerHeaderStub = defineComponent({
    name: 'PlayerHeader',
    props: [
        'title', 'subtitle', 'copySymbol', 'eventRecordings', 'activeRecordingId', 'formatLabel',
        'isDocked', 'isIntegrated', 'isCollapsed', 'sizeMode',
    ],
    emits: ['start-drag', 'toggle-dock', 'cycle-size', 'toggle-collapse', 'close', 'select-recording'],
    template: `
        <div data-test="player-header">
            <button data-test="header-dock" @click="$emit('toggle-dock')">dock</button>
            <button data-test="header-close" @click="$emit('close')">close</button>
            <button data-test="header-drag" @click="$emit('start-drag', { target: { closest: () => null } })">drag</button>
            <button data-test="header-drag-control" @click="$emit('start-drag', { target: { closest: () => ({}) } })">drag-control</button>
            <button data-test="header-select-recording" @click="$emit('select-recording', { id: 'rec-2', copy_symbol: 'A2' })">select</button>
        </div>
    `,
})

const PlayerControlsStub = defineComponent({
    name: 'PlayerControls',
    props: [
        'isPlaying', 'currentTime', 'duration', 'volume', 'playbackRate',
        'loopRange', 'segments', 'activeSegmentSlug', 'isPlaylistOpen',
        'isOpen', 'isCollapsed',
    ],
    emits: [
        'toggle-play', 'seek', 'update:volume', 'set-playback-rate',
        'toggle-loop', 'toggle-playlist', 'toggle-fullscreen',
        'add-segment', 'delete-segment', 'segment-change',
    ],
    template: `
        <div data-test="player-controls">
            <button data-test="controls-play" @click="$emit('toggle-play')">play</button>
            <button data-test="controls-seek" @click="$emit('seek', 12)">seek</button>
            <button data-test="controls-add" @click="$emit('add-segment')">add</button>
            <button data-test="controls-delete" @click="$emit('delete-segment', '${SEGMENT_TWO.slug}')">delete</button>
            <button data-test="controls-select" @click="$emit('segment-change', { slug: '${SEGMENT_ONE.slug}', start: 10 })">select</button>
        </div>
    `,
})

const VideoScreenStub = defineComponent({
    name: 'VideoScreen',
    props: ['src', 'poster', 'type', 'isPlaying', 'title', 'currentTime', 'duration'],
    emits: ['click'],
    template: '<div data-test="video-screen" @click="$emit(\'click\')">video</div>',
})

const PlayerPlaylistStub = defineComponent({
    name: 'PlayerPlaylist',
    props: [
        'title', 'segments', 'activeSlug', 'currentTime', 'duration',
        'canManageSegments',
    ],
    emits: ['close', 'select', 'add', 'commit-add', 'delete', 'update', 'navigate-full'],
    template: `
        <div data-test="player-playlist">
            <button data-test="playlist-commit" @click="$emit('commit-add', { title: 'New', start: 50 })">commit</button>
        </div>
    `,
})

const ResizeHandlesStub = defineComponent({
    name: 'ResizeHandles',
    emits: ['start-resize'],
    template: '<div data-test="resize-handles" />',
})

const wrappers = []

const mountPlayer = (props = {}) => {
    const wrapper = mount(MediaPlayer, {
        attachTo: document.body,
        props: {
            src: '/media/audio.mp3',
            title: 'Audio',
            type: 'audio',
            poster: '',
            segments: [SEGMENT_ONE, SEGMENT_TWO],
            isDocked: false,
            isIntegrated: false,
            isStudioContext: false,
            canManageSegments: true,
            ...props,
        },
        global: {
            stubs: {
                Teleport: true,
                PlayerHeader: PlayerHeaderStub,
                PlayerControls: PlayerControlsStub,
                VideoScreen: VideoScreenStub,
                PlayerPlaylist: PlayerPlaylistStub,
                ResizeHandles: ResizeHandlesStub,
            },
        },
    })

    wrappers.push(wrapper)

    return wrapper
}

let originalRaf
let originalCancelRaf

beforeEach(() => {
    setActivePinia(createPinia())

    mediaState.isPlaying.value = false
    mediaState.currentTime.value = 0
    mediaState.duration.value = 0
    mediaState.volume.value = 1
    mediaState.playbackRate.value = 1
    mediaState.loopRange.value = null

    Object.values(mediaActions).forEach((action) => action.mockReset())
    mediaActions.formatTime.mockImplementation((value) => String(value))

    originalRaf = global.requestAnimationFrame
    originalCancelRaf = global.cancelAnimationFrame
    global.requestAnimationFrame = (callback) => {
        callback(0)

        return 1
    }
    global.cancelAnimationFrame = vi.fn()
})

afterEach(() => {
    wrappers.forEach((wrapper) => wrapper.unmount())
    wrappers.length = 0
    global.requestAnimationFrame = originalRaf
    global.cancelAnimationFrame = originalCancelRaf
    vi.restoreAllMocks()
    document.body.innerHTML = ''
})

describe('MediaPlayer', () => {
    it('sizes audio and video players on mount only when floating', async () => {
        const mediaStore = useMediaStore()
        mediaStore.setDockMode(false, false)
        mediaStore.updateDimensions(500, 480)

        mountPlayer({ type: 'audio' })
        await flushPromises()
        expect(mediaStore.dimensions.height).toBe(240)

        mediaStore.updateDimensions(500, 240)
        mountPlayer({ type: 'video' })
        await flushPromises()
        expect(mediaStore.dimensions.height).toBe(480)

        mediaStore.updateDimensions(500, 480)
        mediaStore.setDockMode(false, true)
        mountPlayer({ type: 'audio' })
        await flushPromises()
        expect(mediaStore.dimensions.height).toBe(480)
    })

    it('syncs duration into the media store', async () => {
        const mediaStore = useMediaStore()
        mediaState.duration.value = 120
        mountPlayer()
        await flushPromises()

        expect(mediaStore.mediaDuration).toBe(120)
    })

    it('passes header metadata to PlayerHeader and relays recording selection', async () => {
        const recordings = [
            { id: 'rec-1', copy_symbol: 'A1', title: 'First' },
            { id: 'rec-2', copy_symbol: 'A2', title: 'Second' },
        ]
        const wrapper = mountPlayer({
            subtitle: 'Subtitle',
            copySymbol: 'A1',
            eventRecordings: recordings,
            activeRecordingId: 'rec-1',
            formatLabel: 'MP3',
        })
        await flushPromises()

        const header = wrapper.findComponent({ name: 'PlayerHeader' })
        expect(header.props('subtitle')).toBe('Subtitle')
        expect(header.props('copySymbol')).toBe('A1')
        expect(header.props('eventRecordings')).toEqual(recordings)
        expect(header.props('activeRecordingId')).toBe('rec-1')
        expect(header.props('formatLabel')).toBe('MP3')

        await wrapper.find('[data-test="header-select-recording"]').trigger('click')
        expect(wrapper.emitted('select-recording')).toHaveLength(1)
        expect(wrapper.emitted('select-recording')[0][0]).toMatchObject({ id: 'rec-2', copy_symbol: 'A2' })
    })

    it('resets time and resumes playback when the source changes while playing', async () => {
        mediaState.isPlaying.value = true
        mediaState.currentTime.value = 42
        mediaState.duration.value = 120
        const wrapper = mountPlayer({ src: '/stream/audio/one.mp3' })
        await flushPromises()
        mediaActions.play.mockClear()

        await wrapper.setProps({ src: '/stream/audio/two.mp3' })
        await flushPromises()

        expect(mediaState.currentTime.value).toBe(0)
        expect(mediaState.duration.value).toBe(0)
        expect(mediaActions.play).toHaveBeenCalledTimes(1)
    })

    it('delegates play and seek controls', async () => {
        const wrapper = mountPlayer()
        await flushPromises()

        await wrapper.find('[data-test="controls-play"]').trigger('click')
        await wrapper.find('[data-test="controls-seek"]').trigger('click')

        expect(mediaActions.togglePlay).toHaveBeenCalled()
        expect(mediaActions.seek).toHaveBeenCalledWith(12)
    })

    it('reacts to external seek requests', async () => {
        const mediaStore = useMediaStore()
        const wrapper = mountPlayer()
        await flushPromises()
        mediaActions.seek.mockClear()

        mediaStore.requestSeek(7)
        await nextTick()

        expect(mediaActions.seek).toHaveBeenCalledWith(7)
    })

    it('auto-tracks the active segment while playing', async () => {
        const mediaStore = useMediaStore()
        const editorStore = useEditorStore()
        mediaStore.activeSegmentSlug = SEGMENT_ONE.slug

        mountPlayer()
        await flushPromises()

        mediaState.isPlaying.value = true
        mediaState.currentTime.value = 35
        await nextTick()
        await flushPromises()

        expect(mediaStore.activeSegmentSlug).toBe(SEGMENT_TWO.slug)

        editorStore.currentContentNode = { id: 'full' }
        mediaStore.activeSegmentSlug = SEGMENT_ONE.slug
        mediaState.currentTime.value = 36
        await nextTick()
        expect(mediaStore.activeSegmentSlug).toBe(SEGMENT_ONE.slug)

        mediaState.isPlaying.value = false
        mediaState.currentTime.value = 35
        mediaStore.activeSegmentSlug = SEGMENT_ONE.slug
        await nextTick()
        expect(mediaStore.activeSegmentSlug).toBe(SEGMENT_ONE.slug)
    })

    it('selects segments and emits the change', async () => {
        const mediaStore = useMediaStore()
        const wrapper = mountPlayer()
        await flushPromises()

        await wrapper.find('[data-test="controls-select"]').trigger('click')

        expect(mediaActions.seek).toHaveBeenCalledWith(10)
        expect(mediaStore.activeSegmentSlug).toBe(SEGMENT_ONE.slug)
        expect(wrapper.emitted('segment-change')?.[0]?.[0]).toEqual({
            slug: SEGMENT_ONE.slug,
            start: 10,
        })
    })

    it('emits only known segments for deletion', async () => {
        const mediaStore = useMediaStore()
        mediaStore.segments = [SEGMENT_ONE, SEGMENT_TWO]
        const wrapper = mountPlayer()
        await flushPromises()

        await wrapper.find('[data-test="controls-delete"]').trigger('click')

        expect(wrapper.emitted('delete-segment')?.[0]?.[0]).toEqual(SEGMENT_TWO)
    })

    it('pauses for quick add and commits new segments', async () => {
        const mediaStore = useMediaStore()
        mediaStore.togglePlaylist()
        const addSegment = vi.spyOn(mediaStore, 'addSegment')
        const wrapper = mountPlayer()
        await flushPromises()

        await wrapper.find('[data-test="controls-add"]').trigger('click')
        expect(mediaActions.pause).toHaveBeenCalled()

        await wrapper.find('[data-test="playlist-commit"]').trigger('click')
        expect(addSegment).toHaveBeenCalledWith({ title: 'New', start: 50 })
        expect(wrapper.emitted('add-segment')?.[0]?.[0]).toEqual({ title: 'New', start: 50 })
    })

    it('toggles dock modes and emits the event', async () => {
        const mediaStore = useMediaStore()
        const setDockMode = vi.spyOn(mediaStore, 'setDockMode')
        const wrapper = mountPlayer()
        await flushPromises()

        mediaStore.setDockMode(false, false)
        await wrapper.find('[data-test="header-dock"]').trigger('click')
        expect(setDockMode).toHaveBeenCalledWith(false, true)
        expect(wrapper.emitted('toggle-dock')).toHaveLength(1)

        mediaStore.setDockMode(false, true)
        await wrapper.find('[data-test="header-dock"]').trigger('click')
        expect(setDockMode).toHaveBeenCalledWith(false, false)
    })

    it('pauses and emits close', async () => {
        const wrapper = mountPlayer()
        await flushPromises()

        await wrapper.find('[data-test="header-close"]').trigger('click')

        expect(mediaActions.pause).toHaveBeenCalled()
        expect(wrapper.emitted('close')).toHaveLength(1)
    })

    it('handles playback keyboard shortcuts when open', async () => {
        const mediaStore = useMediaStore()
        mediaStore.setOpen(true)
        mediaState.currentTime.value = 10
        mountPlayer()
        await flushPromises()

        window.dispatchEvent(new KeyboardEvent('keydown', { key: ' ' }))
        window.dispatchEvent(new KeyboardEvent('keydown', { key: 'm' }))
        window.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowRight' }))

        expect(mediaActions.togglePlay).toHaveBeenCalled()
        expect(mediaActions.toggleMute).toHaveBeenCalled()
        expect(mediaActions.seek).toHaveBeenCalledWith(20)
    })

    it('ignores shortcuts while typing and handles them on the page body', async () => {
        const mediaStore = useMediaStore()
        mediaStore.setOpen(true)
        mountPlayer()
        await flushPromises()
        mediaActions.togglePlay.mockClear()

        const input = document.createElement('input')
        document.body.appendChild(input)
        input.dispatchEvent(new KeyboardEvent('keydown', { key: ' ', bubbles: true }))
        expect(mediaActions.togglePlay).not.toHaveBeenCalled()

        window.dispatchEvent(new KeyboardEvent('keydown', { key: ' ' }))
        expect(mediaActions.togglePlay).toHaveBeenCalledTimes(1)
    })

    it('enters fullscreen and tolerates a missing window ref', async () => {
        const wrapper = mountPlayer()
        await flushPromises()

        const root = wrapper.find('.pot-window-v2').element
        root.requestFullscreen = vi.fn()
        window.dispatchEvent(new KeyboardEvent('keydown', { key: 'f' }))
        expect(root.requestFullscreen).toHaveBeenCalled()
    })

    it('starts dragging only outside controls and when floating', async () => {
        const mediaStore = useMediaStore()
        mediaStore.setDockMode(false, false)
        const startDrag = vi.spyOn(mediaStore, 'startDrag')
        const wrapper = mountPlayer()
        await flushPromises()

        await wrapper.find('[data-test="header-drag-control"]').trigger('click')
        expect(startDrag).not.toHaveBeenCalled()

        await wrapper.find('[data-test="header-drag"]').trigger('click')
        expect(startDrag).toHaveBeenCalled()
    })

    it('renders resize handles only for a floating, uncollapsed player', async () => {
        const mediaStore = useMediaStore()
        mediaStore.setDockMode(false, false)
        const wrapper = mountPlayer()
        await flushPromises()
        expect(wrapper.find('[data-test="resize-handles"]').exists()).toBe(true)

        mediaStore.toggleCollapse()
        await nextTick()
        expect(wrapper.find('[data-test="resize-handles"]').exists()).toBe(false)
    })

    it('exposes seek and cleans up listeners on unmount', async () => {
        const removeListener = vi.spyOn(window, 'removeEventListener')
        const wrapper = mountPlayer()
        await flushPromises()

        wrapper.vm.seek(9)
        expect(mediaActions.seek).toHaveBeenCalledWith(9)

        wrapper.unmount()
        expect(removeListener).toHaveBeenCalledWith('keydown', expect.any(Function))
    })
})
