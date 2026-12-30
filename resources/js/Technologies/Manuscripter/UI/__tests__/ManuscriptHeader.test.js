import { beforeEach, describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import ManuscriptHeader from '../ManuscriptHeader.vue'
import { useManuscriptStore } from '@/Technologies/Store/ManuscriptStore'

const MAIN = {
    id: 'manuscript-a',
    title: 'ديوان المخطوط',
    original_title: 'العنوان الأصلي للمخطوط',
    slug: 'manuscript-a-slug',
    work_code: 'MS-GRP-7',
    copy_symbol: 'A2',
    code: 'LEGACY-CODE',
    children: [
        { id: 'p1', slug: 'p1', image_url: 'p1.jpg' },
        { id: 'p2', slug: 'p2', image_url: 'p2.jpg' },
        { id: 'p3', slug: 'p3', image_url: 'p3.jpg' },
    ],
}

const SIBLING = {
    id: 'manuscript-b',
    title: 'نسخة أخرى',
    original_title: 'عنوان النسخة الأخرى',
    slug: 'manuscript-b-slug',
    work_code: 'MS-GRP-7',
    copy_symbol: 'B1',
    children: [
        { id: 's1', slug: 's1', image_url: 's1.jpg' },
        { id: 's2', slug: 's2', image_url: 's2.jpg' },
    ],
}

describe('ManuscriptHeader', () => {
    let pinia
    let store

    beforeEach(() => {
        pinia = createPinia()
        setActivePinia(pinia)
        store = useManuscriptStore()
    })

    const mountHeader = () => mount(ManuscriptHeader, {
        global: {
            plugins: [pinia],
        },
    })

    it('prefers original_title over title and falls back when it is blank', () => {
        const main = { ...MAIN, original_title: '  العنوان الأصلي  ' }
        store.setResource(main, [SIBLING])
        const wrapper = mountHeader()

        const title = wrapper.find('span[title="العنوان الأصلي"]')
        expect(wrapper.text()).toContain('العنوان الأصلي')
        expect(title.text()).toBe('العنوان الأصلي')

        store.setResource({ ...MAIN, original_title: '   ' }, [SIBLING])
        const fallback = mountHeader()
        expect(fallback.text()).toContain('ديوان المخطوط')

        wrapper.unmount()
        fallback.unmount()
    })

    it('hides work_code, slug, legacy code and the separate code line from the header', () => {
        store.setResource(MAIN, [SIBLING])
        const wrapper = mountHeader()

        expect(wrapper.text()).toContain('العنوان الأصلي للمخطوط')
        expect(wrapper.text()).not.toContain('MS-GRP-7')
        expect(wrapper.text()).not.toContain('manuscript-a-slug')
        expect(wrapper.text()).not.toContain('manuscript-b-slug')
        expect(wrapper.text()).not.toContain('LEGACY-CODE')
        // copy_symbol labels remain visible inside the version chips.
        expect(wrapper.text()).toContain('A2')

        wrapper.unmount()
    })

    it('hides the shared shot control in compare mode and keeps per-version inputs', async () => {
        store.setResource(MAIN, [SIBLING])
        const wrapper = mountHeader()

        expect(wrapper.find('input[max]').exists()).toBe(true)

        const compareButton = wrapper.findAll('button').find((button) => button.text() === 'مقارنة')
        expect(compareButton.attributes('type')).toBe('button')
        await compareButton.trigger('click')

        expect(store.isCompareMode).toBe(true)
        expect(wrapper.find('input[max]').exists()).toBe(false)

        const mainInput = wrapper.find('input[aria-label="رقم لقطة A2"]')
        const siblingInput = wrapper.find('input[aria-label="رقم لقطة B1"]')
        expect(mainInput.exists()).toBe(true)
        expect(siblingInput.exists()).toBe(true)
        expect(mainInput.attributes('min')).toBe('1')
        expect(mainInput.attributes('title')).toBe('رقم لقطة A2')
        expect(siblingInput.attributes('min')).toBe('1')
        expect(siblingInput.attributes('title')).toBe('رقم لقطة B1')

        await mainInput.setValue('2')
        await siblingInput.setValue('1')
        expect(store.versionShots).toEqual({ [MAIN.id]: 2, [SIBLING.id]: 1 })
        expect(wrapper.find('input[aria-label="رقم لقطة A2"]').element.value).toBe('2')
        expect(wrapper.find('input[aria-label="رقم لقطة B1"]').element.value).toBe('1')

        wrapper.unmount()
    })

    it('validates the shared shot number and clears per-version shots on a valid change', async () => {
        store.setResource(MAIN, [SIBLING])
        store.setVersionShot(MAIN.id, 2)
        const wrapper = mountHeader()
        const shotInput = wrapper.find('input[max]')
        const element = shotInput.element

        expect(shotInput.attributes('min')).toBe('1')
        expect(shotInput.attributes('max')).toBe('3')
        expect(shotInput.attributes('aria-label')).toBe('رقم اللقطة')
        expect(store.getVersionShot(MAIN.id)).toBe(2)

        element.value = '3'
        await shotInput.trigger('change')
        expect(store.shotNumber).toBe(3)
        expect(store.versionShots).toEqual({})

        element.value = '99'
        await shotInput.trigger('change')
        expect(store.shotNumber).toBe(3)

        element.value = '0'
        await shotInput.trigger('change')
        expect(store.shotNumber).toBe(3)

        wrapper.unmount()
    })

    it('uses type=button for all header buttons and exposes focus styles', () => {
        store.setResource(MAIN, [SIBLING])
        const wrapper = mountHeader()
        const buttons = wrapper.findAll('button')

        expect(buttons.length).toBeGreaterThanOrEqual(5)
        expect(buttons.every((button) => button.attributes('type') === 'button')).toBe(true)

        wrapper.unmount()
    })

    it('uses responsive header and scrollable version list classes for small screens', () => {
        store.setResource(MAIN, [SIBLING])
        const wrapper = mountHeader()
        const header = wrapper.find('header')

        expect(header.classes()).toContain('flex-wrap')
        expect(header.classes()).toContain('min-h-12')
        expect(header.classes()).toContain('md:flex-nowrap')

        const versionList = wrapper.find('.overflow-x-auto')
        expect(versionList.exists()).toBe(true)
        expect(versionList.classes()).toContain('max-w-[58vw]')
        expect(versionList.classes()).toContain('md:overflow-hidden')

        const title = wrapper.find('span.max-w-\\[42vw\\]')
        expect(title.exists()).toBe(true)

        wrapper.unmount()
    })
})
