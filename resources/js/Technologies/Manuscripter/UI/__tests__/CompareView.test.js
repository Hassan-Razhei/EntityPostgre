import { beforeEach, describe, expect, it } from 'vitest'
import { nextTick } from 'vue'
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import CompareView from '../CompareView.vue'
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

describe('CompareView per-version shots', () => {
    let pinia
    let store

    beforeEach(() => {
        pinia = createPinia()
        setActivePinia(pinia)
        store = useManuscriptStore()
        store.setResource(MAIN, [SIBLING])
        store.setCompareMode(true)
    })

    const mountCompare = () => mount(CompareView, {
        global: { plugins: [pinia] },
    })

    const panels = (wrapper) => wrapper.findAll('#compare-container > div').filter((el) => el.attributes('style')?.includes('width'))

    it('renders each panel from its own version shot, badge and filename', () => {
        store.setVersionShot(MAIN.id, 2)
        store.setVersionShot(SIBLING.id, 1)

        const wrapper = mountCompare()
        const versionPanels = panels(wrapper)

        expect(versionPanels).toHaveLength(2)
        expect(versionPanels[0].text()).toContain('A1')
        expect(versionPanels[0].text()).toContain('لوحة 2')
        expect(versionPanels[0].find('img').attributes('src')).toBe('/media/m2.jpg')
        expect(versionPanels[1].text()).toContain('A2')
        expect(versionPanels[1].text()).toContain('لوحة 1')
        expect(versionPanels[1].find('img').attributes('src')).toBe('/media/s1.jpg')

        wrapper.unmount()
    })

    it('renders an independent page filmstrip and shot number inside each panel', async () => {
        store.setVersionShot(MAIN.id, 2)
        store.setVersionShot(SIBLING.id, 1)

        const wrapper = mountCompare()
        let versionPanels = panels(wrapper)

        const mainButtons = versionPanels[0].findAll('.panel-filmstrip-button')
        const siblingButtons = versionPanels[1].findAll('.panel-filmstrip-button')

        expect(mainButtons.map((button) => button.text())).toEqual(['1', '2', '3'])
        expect(siblingButtons.map((button) => button.text())).toEqual(['1', '2'])
        expect(mainButtons.every((button) => button.attributes('type') === 'button')).toBe(true)
        expect(mainButtons[1].classes()).toContain('bg-blue-600')
        expect(siblingButtons[0].classes()).toContain('bg-blue-600')
        expect(versionPanels[0].find('.panel-pages').classes()).toContain('shrink-0')
        expect(versionPanels[0].find('.panel-pages').classes()).not.toContain('min-w-0')
        expect(versionPanels[0].find('.panel-shot-number').text()).toBe('#2')
        expect(versionPanels[1].find('.panel-shot-number').text()).toBe('#1')

        await siblingButtons[1].trigger('click')
        await nextTick()

        versionPanels = panels(wrapper)
        expect(store.getVersionShot(SIBLING.id)).toBe(2)
        expect(store.getVersionShot(MAIN.id)).toBe(2)
        expect(versionPanels[0].find('.panel-shot-number').text()).toBe('#2')
        expect(versionPanels[1].find('.panel-shot-number').text()).toBe('#2')
        expect(versionPanels[0].find('img').attributes('src')).toBe('/media/m2.jpg')
        expect(versionPanels[1].find('img').attributes('src')).toBe('/media/s2.jpg')

        wrapper.unmount()
    })

    it('moves each panel shot with previous and next buttons independently', async () => {
        store.setVersionShot(MAIN.id, 2)
        store.setVersionShot(SIBLING.id, 1)

        const wrapper = mountCompare()
        let versionPanels = panels(wrapper)

        const mainPrev = versionPanels[0].find('.panel-prev-button')
        const mainNext = versionPanels[0].find('.panel-next-button')
        const siblingPrev = versionPanels[1].find('.panel-prev-button')
        const siblingNext = versionPanels[1].find('.panel-next-button')

        expect(mainPrev.exists()).toBe(true)
        expect(mainNext.exists()).toBe(true)
        expect(mainPrev.attributes('type')).toBe('button')
        expect(mainNext.attributes('type')).toBe('button')
        expect(mainPrev.attributes('aria-label')).toBe('اللقطة السابقة - A1')
        expect(mainNext.attributes('aria-label')).toBe('اللقطة التالية - A1')
        expect(mainPrev.attributes('disabled')).toBeUndefined()
        expect(mainNext.attributes('disabled')).toBeUndefined()
        expect(siblingPrev.attributes('disabled')).toBeDefined()
        expect(siblingNext.attributes('disabled')).toBeUndefined()

        await siblingNext.trigger('click')
        await nextTick()
        expect(store.getVersionShot(SIBLING.id)).toBe(2)
        expect(store.getVersionShot(MAIN.id)).toBe(2)

        versionPanels = panels(wrapper)
        expect(versionPanels[1].find('.panel-next-button').attributes('disabled')).toBeDefined()
        expect(versionPanels[1].find('.panel-prev-button').attributes('disabled')).toBeUndefined()

        await versionPanels[0].find('.panel-prev-button').trigger('click')
        await nextTick()
        expect(store.getVersionShot(MAIN.id)).toBe(1)
        expect(store.getVersionShot(SIBLING.id)).toBe(2)

        versionPanels = panels(wrapper)
        expect(versionPanels[0].find('.panel-prev-button').attributes('disabled')).toBeDefined()

        wrapper.unmount()
    })

    it('pins previous and next buttons outside the scrollable page strip', () => {
        store.setVersionShot(MAIN.id, 2)
        store.setVersionShot(SIBLING.id, 1)

        const wrapper = mountCompare()
        const panel = panels(wrapper)[0]
        const filmstrip = panel.find('.panel-filmstrip')
        const viewport = panel.find('.panel-pages-viewport')

        expect(filmstrip.classes()).not.toContain('overflow-x-auto')
        expect(viewport.exists()).toBe(true)
        expect(viewport.classes()).toContain('overflow-x-auto')
        expect(viewport.find('.panel-prev-button').exists()).toBe(false)
        expect(viewport.find('.panel-next-button').exists()).toBe(false)
        expect(viewport.find('.panel-pages').exists()).toBe(true)
        expect(panel.find('.panel-prev-button').element.parentElement).toBe(filmstrip.element)
        expect(panel.find('.panel-next-button').element.parentElement).toBe(filmstrip.element)

        wrapper.unmount()
    })

    it('falls back to equal widths when panel widths are not distributed', () => {
        store.panelWidths = []
        const wrapper = mountCompare()
        const versionPanels = panels(wrapper)

        expect(versionPanels).toHaveLength(2)
        expect(versionPanels[0].attributes('style')).toContain('width: 50%')
        expect(versionPanels[1].attributes('style')).toContain('width: 50%')

        wrapper.unmount()
    })

    it('shows a missing-image state when the version shot points to an unavailable page', () => {
        store.versionShots = { [MAIN.id]: 5, [SIBLING.id]: 1 }
        const wrapper = mountCompare()
        const versionPanels = panels(wrapper)

        expect(versionPanels[0].text()).toContain('لا توجد صورة')
        expect(versionPanels[0].find('img').exists()).toBe(false)
        expect(versionPanels[1].find('img').exists()).toBe(true)

        wrapper.unmount()
    })
})
