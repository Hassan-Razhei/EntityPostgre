import { beforeEach, describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import ManuscriptFooter from '../ManuscriptFooter.vue'
import { useManuscriptStore } from '@/Technologies/Store/ManuscriptStore'

const MAIN = {
    id: 'main',
    title: 'الأصل',
    copy_symbol: 'A1',
    children: [
        { id: 'm1', slug: 'm1', image_url: 'm1.jpg' },
        { id: 'm2', slug: 'm2', image_url: 'm2.jpg' },
        { id: 'm3', slug: 'm3', image_url: 'm3.jpg' },
    ],
}

const SIBLING = {
    id: 'sibling',
    title: 'نسخة',
    copy_symbol: 'A2',
    children: [
        { id: 's1', slug: 's1', image_url: 's1.jpg' },
        { id: 's2', slug: 's2', image_url: 's2.jpg' },
    ],
}

describe('ManuscriptFooter compare mode', () => {
    let pinia
    let store

    beforeEach(() => {
        pinia = createPinia()
        setActivePinia(pinia)
        store = useManuscriptStore()
        store.setResource(MAIN, [SIBLING])
    })

    const mountFooter = () => mount(ManuscriptFooter, {
        global: { plugins: [pinia] },
    })

    it('shows the filmstrip and global page indicator in single mode', () => {
        const wrapper = mountFooter()

        expect(wrapper.findAll('.filmstrip-item')).toHaveLength(3)
        expect(wrapper.find('.page-indicator').text()).toContain('#1')
        expect(wrapper.find('button[title="تكبير"]').exists()).toBe(true)

        wrapper.unmount()
    })

    it('hides the filmstrip and global page indicator in compare mode while keeping zoom controls', () => {
        store.setCompareMode(true)
        const wrapper = mountFooter()

        expect(wrapper.findAll('.filmstrip-item')).toHaveLength(0)
        expect(wrapper.find('.filmstrip').exists()).toBe(false)
        expect(wrapper.find('.page-indicator').exists()).toBe(false)
        expect(wrapper.find('button[title="تكبير"]').exists()).toBe(true)

        wrapper.unmount()
    })
})
