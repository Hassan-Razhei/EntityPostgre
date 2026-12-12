import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { defineComponent, ref } from 'vue'
import { createPinia, setActivePinia } from 'pinia'
import { router, usePage } from '@inertiajs/vue3'
import ReaderClient from '../ReaderClient.vue'
import { useReaderStore } from '../Core/ReaderStore'
import { useMediaStore } from '@/Technologies/Store/MediaStore'

const NODE_ONE = '11111111-1111-4111-8111-111111111111'
const NODE_TWO = '22222222-2222-4222-8222-222222222222'
const OTHER_NODE = '33333333-3333-4333-8333-333333333333'

const playerSeek = vi.fn()
const inertiaGet = vi.fn()
const searchResult = ref({ id: NODE_TWO, timestamp: 33 })

const PlayerClientStub = defineComponent({
    name: 'PlayerClient',
    emits: ['timeupdate', 'navigate', 'deleted'],
    setup(_, { expose }) {
        expose({ seek: playerSeek })

        return {}
    },
    template: `
        <div data-test="player-client">
            <button data-test="player-time" @click="$emit('timeupdate', 12.5)">time</button>
            <button data-test="player-time-object" @click="$emit('timeupdate', { currentTime: 18 })">time-object</button>
            <button data-test="player-navigate" @click="$emit('navigate', '${NODE_TWO}')">navigate</button>
            <button data-test="player-deleted" @click="$emit('deleted')">deleted</button>
        </div>
    `,
})

const MediaSyncStub = defineComponent({
    name: 'MediaSync',
    props: ['currentTime'],
    emits: ['seek', 'scroll'],
    template: `
        <div data-test="media-sync">
            <div id="media-sync-viewport"></div>
            <span data-test="media-time">{{ currentTime }}</span>
            <button data-test="media-seek" @click="$emit('seek', 77)">seek</button>
        </div>
    `,
})

const ContentViewStub = defineComponent({
    name: 'ContentView',
    props: ['content', 'html'],
    template: '<div data-test="content-view"><slot /></div>',
})

const TableOfContentsStub = defineComponent({
    name: 'TableOfContents',
    emits: ['close'],
    template: '<div data-test="toc"><button data-test="toc-close" @click="$emit(\'close\')">close</button></div>',
})

const SearchPanelStub = defineComponent({
    name: 'SearchPanel',
    emits: ['close', 'select'],
    setup() {
        return { result: searchResult }
    },
    template: `
        <div data-test="search-panel">
            <button data-test="search-select" @click="$emit('select', result)">select</button>
            <button data-test="search-close" @click="$emit('close')">close</button>
        </div>
    `,
})

const ReadingControlsStub = defineComponent({
    name: 'ReadingControls',
    props: ['isOpen'],
    emits: ['close'],
    template: '<div data-test="reading-controls">{{ isOpen ? "open" : "closed" }}</div>',
})

const baseProps = (overrides = {}) => ({
    type: 'audio',
    entity: { id: 'entity-1', slug: 'audio-one', title: 'Audio One' },
    content: { type: 'doc', content: [] },
    html_content: '<p>text</p>',
    isFullView: false,
    activeChildId: NODE_ONE,
    activeSlug: 'node-one',
    hierarchy: [
        { id: NODE_ONE, slug: 'node-one', title: 'One', start_time: 10, end_time: 20 },
        { id: NODE_TWO, slug: 'node-two', title: 'Two', start_time: 30, end_time: 40 },
    ],
    readingPosition: null,
    title: 'Audio One',
    siblings_content: [],
    ...overrides,
})

let pinia
let originalScrollTo
let originalRaf
let originalCancelRaf
const wrappers = []

const mountReader = (props = {}) => {
    const wrapper = mount(ReaderClient, {
        attachTo: document.body,
        props: { ...baseProps(), ...props },
        global: {
            plugins: [pinia],
            mocks: { $inertia: { get: inertiaGet } },
            stubs: {
                PlayerClient: PlayerClientStub,
                MediaSync: MediaSyncStub,
                ContentView: ContentViewStub,
                TableOfContents: TableOfContentsStub,
                SearchPanel: SearchPanelStub,
                ReadingControls: ReadingControlsStub,
                ProgressBar: true,
            },
        },
    })

    wrappers.push(wrapper)

    return wrapper
}

const setAuthenticated = (authenticated = true) => {
    vi.mocked(usePage).mockReturnValue({
        props: {
            auth: {
                user: authenticated ? { id: 1, name: 'Reader' } : null,
            },
        },
    })
}

beforeEach(() => {
    pinia = createPinia()
    setActivePinia(pinia)

    localStorage.clear()
    setAuthenticated(true)
    playerSeek.mockReset()
    inertiaGet.mockReset()
    searchResult.value = { id: NODE_TWO, timestamp: 33 }
    vi.mocked(router.reload).mockClear()
    vi.mocked(router.visit).mockClear()

    originalScrollTo = Element.prototype.scrollTo
    Element.prototype.scrollTo = vi.fn()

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
    Element.prototype.scrollTo = originalScrollTo
    global.requestAnimationFrame = originalRaf
    global.cancelAnimationFrame = originalCancelRaf
    vi.useRealTimers()
    vi.restoreAllMocks()
    document.body.innerHTML = ''
})

describe('ReaderClient', () => {
    it('initializes the reader, stops media reset, and renders the current node', async () => {
        const wrapper = mountReader()
        await flushPromises()

        const store = useReaderStore()
        const mediaStore = useMediaStore()

        expect(store.entity.slug).toBe('audio-one')
        expect(store.currentNode.id).toBe(NODE_ONE)
        expect(store.activeChildId).toBe(NODE_ONE)
        expect(mediaStore.isOpen).toBe(true)
        expect(wrapper.find('[data-test="media-sync"]').exists()).toBe(true)
        expect(wrapper.find('[data-test="player-client"]').exists()).toBe(true)
    })

    it('navigates with RTL keyboard shortcuts', async () => {
        const wrapper = mountReader({ activeChildId: NODE_TWO, activeSlug: 'node-two' })
        await flushPromises()
        const store = useReaderStore()
        const navigate = vi.spyOn(store, 'navigate').mockImplementation(() => {})

        window.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowRight' }))
        expect(navigate).toHaveBeenCalledWith(NODE_ONE)

        navigate.mockClear()
        window.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowLeft' }))
        expect(navigate).not.toHaveBeenCalled()
    })

    it('toggles fullscreen, TOC, search, and settings from the keyboard', async () => {
        const wrapper = mountReader()
        await flushPromises()
        const store = useReaderStore()

        window.dispatchEvent(new KeyboardEvent('keydown', { key: 'f' }))
        expect(store.isFullscreen).toBe(true)

        window.dispatchEvent(new KeyboardEvent('keydown', { key: 't' }))
        expect(store.isTocOpen).toBe(false)

        window.dispatchEvent(new KeyboardEvent('keydown', { key: '/' }))
        await flushPromises()
        expect(store.isSearchOpen).toBe(true)
        expect(wrapper.find('[data-test="search-panel"]').exists()).toBe(true)

        window.dispatchEvent(new KeyboardEvent('keydown', { key: ',', ctrlKey: true }))
        await flushPromises()
        expect(wrapper.find('[data-test="reading-controls"]').text()).toBe('open')
    })

    it('keeps search disabled for guests', async () => {
        setAuthenticated(false)
        const wrapper = mountReader()
        await flushPromises()
        const store = useReaderStore()

        expect(wrapper.find('[aria-label="البحث في الكيان"]').exists()).toBe(false)

        window.dispatchEvent(new KeyboardEvent('keydown', { key: '/' }))
        expect(store.isSearchOpen).toBe(false)
    })

    it('normalizes player timeupdate values for MediaSync', async () => {
        const wrapper = mountReader()
        await flushPromises()

        await wrapper.find('[data-test="player-time"]').trigger('click')
        await flushPromises()
        expect(wrapper.find('[data-test="media-time"]').text()).toBe('12.5')

        await wrapper.find('[data-test="player-time-object"]').trigger('click')
        await flushPromises()
        expect(wrapper.find('[data-test="media-time"]').text()).toBe('18')
    })

    it('delegates seeks to the player and handles search results', async () => {
        const wrapper = mountReader()
        await flushPromises()
        const store = useReaderStore()
        const navigate = vi.spyOn(store, 'navigate').mockImplementation(() => {})

        await wrapper.find('[data-test="media-seek"]').trigger('click')
        expect(playerSeek).toHaveBeenCalledWith(77)

        playerSeek.mockClear()
        searchResult.value = { id: NODE_TWO, timestamp: 33 }
        window.dispatchEvent(new KeyboardEvent('keydown', { key: '/' }))
        await flushPromises()
        await wrapper.find('[data-test="search-select"]').trigger('click')

        expect(navigate).toHaveBeenCalledWith(NODE_TWO)
        expect(playerSeek).toHaveBeenCalledWith(33)
    })

    it('does not seek a search result without a finite timestamp', async () => {
        const wrapper = mountReader()
        await flushPromises()
        const store = useReaderStore()
        const navigate = vi.spyOn(store, 'navigate').mockImplementation(() => {})
        playerSeek.mockClear()

        searchResult.value = { id: OTHER_NODE, timestamp: null }
        window.dispatchEvent(new KeyboardEvent('keydown', { key: '/' }))
        await flushPromises()
        await wrapper.find('[data-test="search-select"]').trigger('click')

        expect(navigate).toHaveBeenCalledWith(OTHER_NODE)
        expect(playerSeek).not.toHaveBeenCalled()
    })

    it('handles player navigation and playlist deletion', async () => {
        const wrapper = mountReader()
        await flushPromises()
        const store = useReaderStore()
        const navigate = vi.spyOn(store, 'navigate').mockImplementation(() => {})

        await wrapper.find('[data-test="player-navigate"]').trigger('click')
        expect(navigate).toHaveBeenCalledWith(NODE_TWO)

        await wrapper.find('[data-test="player-deleted"]').trigger('click')
        expect(router.reload).toHaveBeenCalledWith({
            only: [
                'entity',
                'hierarchy',
                'content',
                'html_content',
                'activeChildId',
                'activeSlug',
                'siblings_content',
            ],
        })
    })

    it('syncs active child changes into the reader store', async () => {
        const wrapper = mountReader()
        await flushPromises()
        const store = useReaderStore()

        await wrapper.setProps({ activeChildId: NODE_TWO })
        expect(store.activeChildId).toBe(NODE_TWO)
        expect(store.currentNode.id).toBe(NODE_TWO)
    })

    it('seeks to a slug start time only when outside its range', async () => {
        const wrapper = mountReader({ activeSlug: 'node-one' })
        await flushPromises()

        expect(playerSeek).toHaveBeenCalledWith(10)

        await wrapper.find('[data-test="player-time"]').trigger('click') // 12.5
        await flushPromises()
        playerSeek.mockClear()
        await wrapper.setProps({ activeSlug: 'node-two' }) // 12.5 is outside 30–40

        expect(playerSeek).toHaveBeenCalledWith(30)

        playerSeek.mockClear()
        await wrapper.setProps({ activeSlug: 'node-one' }) // 12.5 is inside 10–20
        expect(playerSeek).not.toHaveBeenCalled()
    })

    it('updates scroll progress and persists a debounced position for authenticated readers', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] })
        const wrapper = mountReader()
        await flushPromises()
        const store = useReaderStore()
        const savePosition = vi.spyOn(store, 'savePosition').mockResolvedValue()

        const viewport = wrapper.find('#reader-viewport').element
        Object.defineProperty(viewport, 'scrollHeight', { configurable: true, value: 1000 })
        Object.defineProperty(viewport, 'clientHeight', { configurable: true, value: 500 })
        Object.defineProperty(viewport, 'scrollTop', { configurable: true, value: 400 })

        await wrapper.find('#reader-viewport').trigger('scroll')
        await flushPromises()
        expect(store.scrollProgress).toBe(80)
        expect(wrapper.find('[aria-label="العودة إلى الأعلى"]').isVisible()).toBe(true)

        await vi.advanceTimersByTimeAsync(600)
        expect(savePosition).toHaveBeenCalledWith('node-one', 400)
    })

    it('does not persist positions for guests', async () => {
        setAuthenticated(false)
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] })
        const wrapper = mountReader()
        await flushPromises()
        const store = useReaderStore()
        const savePosition = vi.spyOn(store, 'savePosition').mockResolvedValue()

        const viewport = wrapper.find('#reader-viewport').element
        Object.defineProperty(viewport, 'scrollHeight', { configurable: true, value: 1000 })
        Object.defineProperty(viewport, 'clientHeight', { configurable: true, value: 500 })
        Object.defineProperty(viewport, 'scrollTop', { configurable: true, value: 400 })

        await wrapper.find('#reader-viewport').trigger('scroll')
        await vi.advanceTimersByTimeAsync(600)

        expect(savePosition).not.toHaveBeenCalled()
    })

    it('scrolls the media viewport to the top when present', async () => {
        const wrapper = mountReader()
        await flushPromises()

        const mediaViewport = wrapper.find('#media-sync-viewport').element
        mediaViewport.scrollTo = vi.fn()

        await wrapper.find('[aria-label="العودة إلى الأعلى"]').trigger('click')
        expect(mediaViewport.scrollTo).toHaveBeenCalledWith({ top: 0, behavior: 'smooth' })
    })

    it('falls back to the reader viewport for scroll-to-top', async () => {
        const wrapper = mountReader({ type: 'book' })
        await flushPromises()

        const viewport = wrapper.find('#reader-viewport').element
        viewport.scrollTo = vi.fn()

        await wrapper.find('[aria-label="العودة إلى الأعلى"]').trigger('click')
        expect(viewport.scrollTo).toHaveBeenCalledWith({ top: 0, behavior: 'smooth' })
    })

    it('renders the book content branch and the full-view badge', async () => {
        const wrapper = mountReader({ type: 'book', isFullView: true })
        await flushPromises()

        expect(wrapper.find('[data-test="content-view"]').exists()).toBe(true)
        expect(wrapper.find('[data-test="media-sync"]').exists()).toBe(false)
        expect(wrapper.text()).toContain('كامل المحتوى')
    })

    it('renders every manuscript sibling page', async () => {
        const wrapper = mountReader({
            type: 'manuscript',
            siblings_content: [
                { id: 'p1', slug: 'page-1', content: {}, html_content: '<p>one</p>' },
                { id: 'p2', slug: 'page-2', content: {}, html_content: '<p>two</p>' },
            ],
        })
        await flushPromises()

        expect(wrapper.findAll('[data-test="content-view"]')).toHaveLength(2)
    })

    it('toggles TOC, search, settings, and media visibility from the header', async () => {
        const wrapper = mountReader()
        await flushPromises()
        const store = useReaderStore()
        const mediaStore = useMediaStore()

        expect(wrapper.find('[data-test="toc"]').exists()).toBe(true)
        await wrapper.find('[data-test="toc-close"]').trigger('click')
        expect(store.isTocOpen).toBe(false)

        await wrapper.find('[aria-label="البحث في الكيان"]').trigger('click')
        expect(store.isSearchOpen).toBe(true)

        await wrapper.find('[aria-label="إعدادات القراءة"]').trigger('click')
        await flushPromises()
        expect(wrapper.find('[data-test="reading-controls"]').text()).toBe('open')

        await wrapper.find('[aria-label="وضع التركيز"]').trigger('click')
        expect(mediaStore.isOpen).toBe(false)
    })

    it('disables previous/next buttons at the hierarchy boundaries', async () => {
        const wrapper = mountReader({ activeChildId: NODE_ONE })
        await flushPromises()
        let buttons = wrapper.findAll('footer button')
        expect(buttons[0].attributes('disabled')).toBeDefined()
        expect(buttons[1].attributes('disabled')).toBeUndefined()

        await wrapper.setProps({ activeChildId: NODE_TWO })
        buttons = wrapper.findAll('footer button')
        expect(buttons[0].attributes('disabled')).toBeUndefined()
        expect(buttons[1].attributes('disabled')).toBeDefined()
    })

    it('cleans up the keyboard listener on unmount', async () => {
        const removeListener = vi.spyOn(window, 'removeEventListener')
        const wrapper = mountReader()
        await flushPromises()

        wrapper.unmount()

        expect(removeListener).toHaveBeenCalledWith('keydown', expect.any(Function))
    })
})
