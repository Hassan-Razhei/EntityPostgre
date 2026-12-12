import { beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import { nextTick } from 'vue'
import TableOfContents from '../UI/TableOfContents.vue'

const hierarchy = () => [
    { _id: '1', title: 'مقدمة', parent_id: null },
    { _id: '2', title: 'باب', parent_id: '1' },
    { _id: '3', title: 'خاتمة', parent_id: null },
]

describe('TableOfContents hierarchy handling', () => {
    let store

    beforeEach(() => {
        store = {
            hierarchy: hierarchy(),
            activeChildId: null,
            navigate: vi.fn(),
        }
    })

    const mountToc = () => mount(TableOfContents, {
        global: {
            provide: {
                readerStore: store,
                themeClasses: { sidebar: '', border: '' },
            },
        },
    })

    it('does not mutate the store hierarchy nodes', () => {
        const wrapper = mountToc()

        expect(Object.prototype.hasOwnProperty.call(store.hierarchy[0], 'children')).toBe(false)
        expect(Object.prototype.hasOwnProperty.call(store.hierarchy[1], 'children')).toBe(false)

        wrapper.unmount()
    })

    it('reveals every node after expand all', async () => {
        const wrapper = mountToc()

        await wrapper.find('[aria-label="توسيع الكل"]').trigger('click')
        await nextTick()

        expect(wrapper.text()).toContain('مقدمة')
        expect(wrapper.text()).toContain('باب')
        expect(wrapper.text()).toContain('خاتمة')

        wrapper.unmount()
    })

    it('keeps matched nodes and their ancestors visible while searching', async () => {
        const wrapper = mountToc()

        await wrapper.find('input').setValue('ب')
        await nextTick()

        expect(wrapper.text()).toContain('باب')
        expect(wrapper.text()).toContain('مقدمة')
        expect(wrapper.text()).not.toContain('خاتمة')

        wrapper.unmount()
    })

    it('navigates to the clicked node', async () => {
        const wrapper = mountToc()

        await wrapper.find('#toc-node-1').trigger('click')

        expect(store.navigate).toHaveBeenCalledWith('1')

        wrapper.unmount()
    })
})
