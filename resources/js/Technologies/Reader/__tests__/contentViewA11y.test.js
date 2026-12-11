import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import { nextTick } from 'vue'
import ContentView from '../UI/ContentView.vue'

describe('ContentView image accessibility', () => {
    it('adds an empty alt fallback to images without alt', async () => {
        const wrapper = mount(ContentView, {
            props: {
                html: '<p><img src="/sample.png"></p>',
                fontSize: 16,
            },
        })

        await nextTick()

        expect(wrapper.find('img').attributes('alt')).toBe('')
    })
})
