import { beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import { nextTick } from 'vue'

vi.mock('../Core/useTheme', () => ({
    useTheme: () => ({
        themes: { light: {}, dark: {}, sepia: {} },
        setTheme: vi.fn(),
    }),
}))

import ReadingControls from '../UI/ReadingControls.vue'

const readerStore = () => ({
    theme: 'light',
    fontSize: 16,
    setFontSize: vi.fn(),
})

describe('ReadingControls accessibility', () => {
    let store

    beforeEach(() => {
        store = readerStore()
    })

    const mountControls = () => mount(ReadingControls, {
        props: { isOpen: true },
        attachTo: document.body,
        global: {
            provide: {
                readerStore: store,
                themeClasses: {
                    bg: 'bg-white',
                    text: 'text-black',
                    border: 'border-black',
                    accent: 'text-blue-500',
                },
            },
        },
    })

    it('exposes dialog semantics and an accessible close control', () => {
        const wrapper = mountControls()
        const dialog = wrapper.find('[role="dialog"]')

        expect(dialog.exists()).toBe(true)
        expect(dialog.attributes('aria-modal')).toBe('true')
        expect(wrapper.find('[aria-label="إغلاق إعدادات القراءة"]').exists()).toBe(true)
    })

    it('closes on Escape', async () => {
        const wrapper = mountControls()

        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))
        await nextTick()

        expect(wrapper.emitted('close')).toBeTruthy()
    })

    it('moves initial focus inside the dialog', async () => {
        const wrapper = mountControls()
        await nextTick()

        expect(document.activeElement?.closest('[role="dialog"]')).toBeTruthy()
    })
})
