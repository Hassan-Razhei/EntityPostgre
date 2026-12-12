import { describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import ProgressBar from '../UI/ProgressBar.vue'

const mountBar = (scrollProgress = 42) => mount(ProgressBar, {
    global: {
        provide: {
            readerStore: { scrollProgress },
            themeClasses: { accent: 'text-blue-600' },
        },
    },
})

describe('Reader ProgressBar', () => {
    it('renders the current progress and accent width', () => {
        const wrapper = mountBar(42)
        const root = wrapper.find('[role="progressbar"]')

        expect(root.attributes('aria-valuenow')).toBe('42')
        expect(wrapper.find('[style*="width: 42%"]').exists()).toBe(true)
        expect(wrapper.html()).toContain('bg-blue-600')
    })

    it('handles progress clicks', async () => {
        const logSpy = vi.spyOn(console, 'log').mockImplementation(() => {})
        const wrapper = mountBar(10)
        const root = wrapper.find('[role="progressbar"]')

        Object.defineProperty(root.element, 'offsetWidth', { value: 200, configurable: true })

        await root.trigger('click', { offsetX: 50 })

        expect(logSpy).toHaveBeenCalledWith(expect.stringContaining('Jump to'))
        logSpy.mockRestore()
    })
})
