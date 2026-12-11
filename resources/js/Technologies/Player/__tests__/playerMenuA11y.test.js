import { beforeEach, describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import PlayerMenu from '../UI/PlayerMenu.vue'

describe('PlayerMenu accessibility', () => {
    beforeEach(() => {
        setActivePinia(createPinia())
    })

    it('exposes menu semantics and labelled menu items', () => {
        const wrapper = mount(PlayerMenu, {
            props: { isOpen: true },
        })

        expect(wrapper.find('[role="menu"]').exists()).toBe(true)
        expect(wrapper.findAll('[role="menuitem"]')).toHaveLength(2)
    })
})
