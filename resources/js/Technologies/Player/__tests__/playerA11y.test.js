import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import PlayerHeader from '../UI/PlayerHeader.vue'

const mountHeader = (props = {}) => mount(PlayerHeader, {
    props: {
        title: 'اختبار',
        isDocked: false,
        isIntegrated: false,
        isCollapsed: false,
        sizeMode: 'standard',
        ...props,
    },
    global: {
        stubs: {
            PlayerMenu: true,
        },
    },
})

describe('PlayerHeader accessibility', () => {
    it('exposes accessible names for window controls', () => {
        const wrapper = mountHeader()

        expect(wrapper.find('[aria-label="إغلاق المشغّل"]').exists()).toBe(true)
        expect(wrapper.find('[aria-label="تثبيت أو تعويم المشغّل"]').exists()).toBe(true)
        expect(wrapper.find('[aria-label="تصغير المشغّل"]').exists()).toBe(true)
    })

    it('exposes pressed state for the pin and collapse toggles', () => {
        const wrapper = mountHeader({ isDocked: true, isCollapsed: true })

        expect(wrapper.find('[aria-label="تثبيت أو تعويم المشغّل"]').attributes('aria-pressed')).toBe('true')
        expect(wrapper.find('[aria-label="تصغير المشغّل"]').attributes('aria-pressed')).toBe('true')
    })
})
