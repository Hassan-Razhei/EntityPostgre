import { beforeAll, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import MediaSync from '../UI/MediaSync.vue'

beforeAll(() => {
    Element.prototype.scrollIntoView = vi.fn()
})

const hierarchy = [
    { id: 'a', slug: 'a', title: 'First', start_time: 0, end_time: 10, content: '<p>First</p>' },
    { id: 'b', slug: 'b', title: 'Second', start_time: 10, content: '<p>Second</p>' },
]

const mountSync = (currentTime = 5) => {
    const store = { navigate: vi.fn() }

    const wrapper = mount(MediaSync, {
        props: { currentTime, hierarchy, activeSlug: 'a' },
        global: {
            provide: {
                readerStore: store,
                themeClasses: { accent: 'text-blue-600' },
            },
        },
    })

    return { wrapper, store }
}

describe('Reader MediaSync', () => {
    it('renders segments and highlights the active time range', () => {
        const { wrapper } = mountSync(5)

        expect(wrapper.text()).toContain('First')
        expect(wrapper.text()).toContain('Second')
        expect(wrapper.text()).toContain('00:00 - 00:10')
        expect(wrapper.text()).toContain('00:10 - —')
        expect(wrapper.find('[style*="width: 50%"]').exists()).toBe(true)
    })

    it('navigates and seeks when a segment is clicked', async () => {
        const { wrapper, store } = mountSync(5)
        const segments = wrapper.findAll('[class*="cursor-pointer"]')

        await segments[1].trigger('click')

        expect(store.navigate).toHaveBeenCalledWith('b')
        expect(wrapper.emitted('seek')?.[0]).toEqual([10])
    })

    it('advances the active segment with the playback time', async () => {
        const { wrapper } = mountSync(5)

        await wrapper.setProps({ currentTime: 12 })

        const active = wrapper.findAll('[class*="cursor-pointer"]')[1]
        expect(active.classes().join(' ')).toContain('bg-blue-500/10')
    })
})
