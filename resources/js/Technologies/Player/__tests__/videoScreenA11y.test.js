import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import VideoScreen from '../UI/VideoScreen.vue'

const baseProps = {
    title: 'عنوان الوسائط',
    src: '/media/sample.mp4',
    poster: '',
    isPlaying: false,
    currentTime: 0,
    duration: 100,
}

describe('VideoScreen accessibility', () => {
    it('labels the video and the clickable stage', () => {
        const wrapper = mount(VideoScreen, {
            props: { ...baseProps, type: 'video' },
        })

        expect(wrapper.find('video').attributes('aria-label')).toBe('عنوان الوسائط')
        expect(wrapper.find('[role="button"]').attributes('aria-label')).toBe('تشغيل')
    })

    it('labels the audio element', () => {
        const wrapper = mount(VideoScreen, {
            props: { ...baseProps, type: 'audio' },
        })

        expect(wrapper.find('audio').attributes('aria-label')).toBe('عنوان الوسائط')
    })

    it('renders a captions track only when a source is provided', () => {
        const withoutCaptions = mount(VideoScreen, {
            props: { ...baseProps, type: 'video' },
        })
        const withCaptions = mount(VideoScreen, {
            props: { ...baseProps, type: 'video', captionsSrc: '/captions.vtt' },
        })

        expect(withoutCaptions.find('track').exists()).toBe(false)
        expect(withCaptions.find('track').exists()).toBe(true)
        expect(withCaptions.find('track').attributes('kind')).toBe('captions')
    })
})
