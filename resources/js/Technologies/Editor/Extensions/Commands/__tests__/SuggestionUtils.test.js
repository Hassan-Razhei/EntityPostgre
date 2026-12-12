import { beforeEach, describe, expect, it, vi } from 'vitest'
import SuggestionUtils from '../SuggestionUtils'

const { rendererInstances, popupInstances, tippyMock, VueRendererMock } = vi.hoisted(() => {
    const rendererInstances = []
    const popupInstances = []

    class VueRendererMock {
        constructor(component, options) {
            this.component = component
            this.options = options
            this.element = document.createElement('div')
            this.updateProps = vi.fn()
            this.destroy = vi.fn()
            this.ref = {
                onKeyDown: vi.fn(() => true),
            }

            rendererInstances.push(this)
        }
    }

    const tippyMock = vi.fn(() => {
        const popup = {
            setProps: vi.fn(),
            hide: vi.fn(),
            destroy: vi.fn(),
        }

        popupInstances.push(popup)

        return [popup]
    })

    return {
        rendererInstances,
        popupInstances,
        tippyMock,
        VueRendererMock,
    }
})

vi.mock('@tiptap/vue-3', () => ({
    VueRenderer: VueRendererMock,
}))

vi.mock('tippy.js', () => ({
    default: tippyMock,
}))

vi.mock('../CommandList.vue', () => ({
    default: { name: 'CommandListMock', template: '<div />' },
}))

const clientRect = () => ({
    left: 0,
    top: 0,
    right: 120,
    bottom: 24,
    width: 120,
    height: 24,
})

const makeProps = (overrides = {}) => ({
    editor: {},
    clientRect: clientRect,
    event: { key: 'ArrowDown' },
    ...overrides,
})

describe('SuggestionUtils slash command popup lifecycle', () => {
    beforeEach(() => {
        rendererInstances.length = 0
        popupInstances.length = 0
        tippyMock.mockClear()
    })

    it('creates, updates and destroys the renderer and popup when a client rect exists', () => {
        const utils = SuggestionUtils.render()
        const startProps = makeProps()

        utils.onStart(startProps)

        expect(rendererInstances).toHaveLength(1)
        expect(tippyMock).toHaveBeenCalledTimes(1)

        const renderer = rendererInstances[0]
        const popup = popupInstances[0]

        expect(tippyMock.mock.calls[0][1].content).toBe(renderer.element)

        const updateProps = makeProps()

        utils.onUpdate(updateProps)

        expect(renderer.updateProps).toHaveBeenCalledWith(updateProps)
        expect(popup.setProps).toHaveBeenCalledWith({
            getReferenceClientRect: updateProps.clientRect,
        })

        expect(utils.onKeyDown(makeProps({ event: { key: 'ArrowDown' } }))).toBe(true)
        expect(renderer.ref.onKeyDown).toHaveBeenCalled()

        expect(utils.onKeyDown(makeProps({ event: { key: 'Escape' } }))).toBe(true)
        expect(popup.hide).toHaveBeenCalledTimes(1)

        utils.onExit()

        expect(popup.destroy).toHaveBeenCalledTimes(1)
        expect(renderer.destroy).toHaveBeenCalledTimes(1)

        utils.onExit()

        expect(popup.destroy).toHaveBeenCalledTimes(1)
        expect(renderer.destroy).toHaveBeenCalledTimes(1)
    })

    it('tears down the renderer and stays safe when no client rect exists', () => {
        const utils = SuggestionUtils.render()
        const startProps = makeProps({ clientRect: null })

        expect(() => utils.onStart(startProps)).not.toThrow()

        expect(rendererInstances).toHaveLength(1)
        expect(rendererInstances[0].destroy).toHaveBeenCalledTimes(1)
        expect(tippyMock).not.toHaveBeenCalled()

        expect(() => utils.onUpdate(startProps)).not.toThrow()
        expect(() => utils.onKeyDown(makeProps({ event: { key: 'ArrowDown' } }))).not.toThrow()
        expect(utils.onKeyDown(makeProps({ event: { key: 'Escape' } }))).toBe(true)
        expect(() => utils.onExit()).not.toThrow()

        expect(rendererInstances[0].destroy).toHaveBeenCalledTimes(1)
    })

    it('matches titles with tatweel and diacritics', () => {
        expect(SuggestionUtils.items({ query: 'عنوان' }).some((item) => item.title.includes('عـنوان'))).toBe(true)
        expect(SuggestionUtils.items({ query: 'عَنْوان' }).some((item) => item.title.includes('عـنوان'))).toBe(true)
        expect(SuggestionUtils.items({ query: 'اقتباس' }).some((item) => item.title.includes('اقـتباس'))).toBe(true)
    })
})
