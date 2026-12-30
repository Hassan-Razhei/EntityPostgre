import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import { nextTick } from 'vue'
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

describe('PlayerHeader title and copy symbols', () => {
    it('prefers a non-empty subtitle over the title and falls back when it is blank', async () => {
        const wrapper = mountHeader({ title: 'العنوان الأصلي', subtitle: '  العنوان الفرعي  ' })

        expect(wrapper.find('.track-title').text()).toBe('العنوان الفرعي')

        await wrapper.setProps({ subtitle: '   ' })
        expect(wrapper.find('.track-title').text()).toBe('العنوان الأصلي')

        await wrapper.setProps({ subtitle: null })
        expect(wrapper.find('.track-title').text()).toBe('العنوان الأصلي')
    })

    it('shows the current copy symbol badge when no recordings are provided', () => {
        const wrapper = mountHeader({ title: 'تسجيل', copySymbol: '  CP-1  ' })

        expect(wrapper.find('.copy-symbol').text()).toBe('CP-1')
        expect(wrapper.find('.copy-symbol').classes().join(' ')).toContain('lime')
    })

    it('hides the copy symbol badge when the symbol is missing or blank', async () => {
        const wrapper = mountHeader({ title: 'تسجيل', copySymbol: '   ' })

        expect(wrapper.find('.copy-symbol').exists()).toBe(false)
        expect(wrapper.find('.recording-chip').exists()).toBe(false)

        await wrapper.setProps({ copySymbol: 'CP-2' })
        expect(wrapper.find('.copy-symbol').text()).toBe('CP-2')
    })

    it('groups multiple recordings in a dropdown and emits the selected recording', async () => {
        const recordings = [
            { id: 'rec-1', title: 'التسجيل الأول', subtitle: 'الجزء الأول', copy_symbol: 'A1' },
            { id: 'rec-2', title: 'التسجيل الثاني', subtitle: null, copy_symbol: 'A2' },
            { id: 'rec-3', title: 'بدون رمز', copy_symbol: '' },
        ]

        const wrapper = mountHeader({
            title: 'تسجيل',
            copySymbol: 'FALLBACK',
            eventRecordings: recordings,
            activeRecordingId: 'rec-1',
        })

        expect(wrapper.find('.recording-chip').exists()).toBe(false)
        expect(wrapper.find('.copy-symbol').exists()).toBe(false)
        expect(wrapper.find('.recordings-menu').exists()).toBe(false)

        const trigger = wrapper.find('.copy-symbol-trigger')
        expect(trigger.exists()).toBe(true)
        expect(trigger.text()).toContain('A1')
        expect(trigger.classes().join(' ')).toContain('lime')
        expect(trigger.attributes('aria-expanded')).toBe('false')

        await trigger.trigger('click')

        expect(wrapper.find('.recordings-menu').exists()).toBe(true)
        expect(wrapper.find('.copy-symbol-trigger').attributes('aria-expanded')).toBe('true')
        const options = wrapper.findAll('.recording-option')
        expect(options.map((option) => option.find('.recording-symbol').text())).toEqual(['A1', 'A2'])
        expect(options[0].attributes('aria-checked')).toBe('true')
        expect(options[0].classes().join(' ')).toContain('lime')
        expect(options[1].attributes('aria-checked')).toBe('false')
        expect(options[1].classes().join(' ')).not.toContain('lime')
        expect(options[0].attributes('title')).toBe('الجزء الأول')
        expect(options[1].attributes('title')).toBe('التسجيل الثاني')

        await options[1].trigger('click')

        expect(wrapper.emitted('select-recording')).toHaveLength(1)
        expect(wrapper.emitted('select-recording')[0][0]).toEqual(recordings[1])
        expect(wrapper.find('.recordings-menu').exists()).toBe(false)
    })

    it('uses a static badge when only one recording has a copy symbol', () => {
        const recordings = [
            { id: 'rec-1', title: 'التسجيل الوحيد', copy_symbol: 'A1' },
        ]

        const wrapper = mountHeader({
            title: 'تسجيل',
            eventRecordings: recordings,
            activeRecordingId: 'rec-1',
        })

        expect(wrapper.find('.copy-symbol-trigger').exists()).toBe(false)
        expect(wrapper.find('.copy-symbol').text()).toBe('A1')
        expect(wrapper.find('.copy-symbol').classes().join(' ')).toContain('lime')
    })

    it('marquees overflowing header text and keeps fitting text static', async () => {
        const wrapper = mountHeader({
            title: 'العنوان الأصلي',
            subtitle: 'عنوان فرعي طويل جداً يحتاج إلى حركة مستمرة داخل الترويسة',
        })

        const viewport = wrapper.find('.marquee-container').element
        const span = wrapper.find('.track-title-text').element
        Object.defineProperty(viewport, 'clientWidth', { value: 100, configurable: true })
        Object.defineProperty(span, 'scrollWidth', { value: 320, configurable: true })
        window.dispatchEvent(new Event('resize'))
        await nextTick()
        await nextTick()

        expect(wrapper.find('.track-title').classes()).toContain('animate-marquee')
        expect(wrapper.findAll('.track-title-text')).toHaveLength(2)
        expect(wrapper.find('.track-title').attributes('style')).toContain('--marquee-duration')

        Object.defineProperty(wrapper.find('.track-title-text').element, 'scrollWidth', {
            value: 80,
            configurable: true,
        })
        window.dispatchEvent(new Event('resize'))
        await nextTick()
        await nextTick()

        expect(wrapper.find('.track-title').classes()).not.toContain('animate-marquee')
        expect(wrapper.findAll('.track-title-text')).toHaveLength(1)
    })

    it('shows the actual format label instead of a hard-coded MP3, and hides it when empty', async () => {
        const wrapper = mountHeader({ title: 'فيديو', formatLabel: 'mp4' })

        expect(wrapper.find('.file-info').text()).toBe('mp4')
        expect(wrapper.text()).not.toContain('MP3')

        await wrapper.setProps({ formatLabel: null })
        expect(wrapper.find('.file-info').exists()).toBe(false)
    })
})
