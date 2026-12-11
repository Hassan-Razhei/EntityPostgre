import { describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import SegmentsEditor from '../SegmentsEditor.vue'

describe('SegmentsEditor accessible feedback', () => {
    it('shows an inline alert instead of window.alert for validation', async () => {
        const alertSpy = vi.spyOn(window, 'alert').mockImplementation(() => {})

        const wrapper = mount(SegmentsEditor, {
            props: { currentTime: 0, duration: 100, initialSegments: [] },
        })

        await wrapper.find('[aria-label="إضافة مقطع"]').trigger('click')

        expect(wrapper.find('[role="alert"]').exists()).toBe(true)
        expect(wrapper.find('[role="alert"]').text()).toContain('عنوان')
        expect(alertSpy).not.toHaveBeenCalled()

        alertSpy.mockRestore()
    })

    it('uses an inline confirmation dialog for delete', async () => {
        const wrapper = mount(SegmentsEditor, {
            props: {
                currentTime: 0,
                duration: 100,
                initialSegments: [{ start: 0, end: 5, label: 'مقطع', color: '#3b82f6', text: '' }],
            },
        })

        await wrapper.find('[aria-label="حذف المقطع"]').trigger('click')

        expect(wrapper.find('[role="alertdialog"]').exists()).toBe(true)

        const deleteButton = wrapper.findAll('button').find((button) => button.text() === 'حذف')
        await deleteButton.trigger('click')

        expect(wrapper.emitted('update:segments')).toBeTruthy()
        expect(wrapper.emitted('update:segments')[0][0]).toHaveLength(0)
    })
})
