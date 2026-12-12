import { beforeAll, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import PlayerPlaylist from '../UI/PlayerPlaylist.vue'

beforeAll(() => {
    Element.prototype.scrollIntoView = vi.fn()
})

describe('PlayerPlaylist accessibility', () => {
    it('labels the segment and window controls', () => {
        const wrapper = mount(PlayerPlaylist, {
            props: {
                title: 'اختبار',
                segments: [],
                activeSlug: 'seg-1',
                currentTime: 0,
                duration: 100,
            },
        })

        expect(wrapper.find('[aria-label="إضافة مقطع"]').exists()).toBe(true)
        expect(wrapper.find('[aria-label="تعديل عنوان المقطع"]').exists()).toBe(true)
        expect(wrapper.find('[aria-label="حذف المقطع"]').exists()).toBe(true)
        expect(wrapper.find('[aria-label="إغلاق قائمة الفصول"]').exists()).toBe(true)
    })

    it('hides segment management when canManageSegments is false', () => {
        const wrapper = mount(PlayerPlaylist, {
            props: {
                title: 'اختبار',
                segments: [],
                activeSlug: 'seg-1',
                currentTime: 0,
                duration: 100,
                canManageSegments: false,
            },
        })

        expect(wrapper.find('[aria-label="إضافة مقطع"]').exists()).toBe(false)
        expect(wrapper.find('[aria-label="تعديل عنوان المقطع"]').exists()).toBe(false)
        expect(wrapper.find('[aria-label="حذف المقطع"]').exists()).toBe(false)
        expect(wrapper.find('[aria-label="إغلاق قائمة الفصول"]').exists()).toBe(true)
    })

    it('labels the add-segment form controls', async () => {
        const wrapper = mount(PlayerPlaylist, {
            props: {
                title: 'اختبار',
                segments: [],
                activeSlug: 'seg-1',
                currentTime: 0,
                duration: 100,
            },
        })

        await wrapper.find('[aria-label="إضافة مقطع"]').trigger('click')

        expect(wrapper.find('[aria-label="عنوان المقطع"]').exists()).toBe(true)
        expect(wrapper.find('[aria-label="وقت المقطع"]').exists()).toBe(true)
        expect(wrapper.find('[aria-label="حفظ المقطع"]').exists()).toBe(true)
    })
})
