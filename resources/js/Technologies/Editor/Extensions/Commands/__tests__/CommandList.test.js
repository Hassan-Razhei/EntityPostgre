import { describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import CommandList from '../CommandList.vue'

const makeItems = () => [
    { title: 'First', command: vi.fn() },
    { title: 'Second', command: vi.fn() },
]

describe('CommandList', () => {
    it('selects an item by click', async () => {
        const items = makeItems()
        const command = vi.fn()
        const wrapper = mount(CommandList, { props: { items, command } })

        await wrapper.findAll('button')[1].trigger('click')

        expect(command).toHaveBeenCalledWith(items[1])
    })

    it('supports keyboard navigation and enter', () => {
        const items = makeItems()
        const command = vi.fn()
        const wrapper = mount(CommandList, { props: { items, command } })

        expect(wrapper.vm.onKeyDown({ event: { key: 'ArrowDown' } })).toBe(true)
        expect(wrapper.vm.onKeyDown({ event: { key: 'Enter' } })).toBe(true)
        expect(command).toHaveBeenCalledWith(items[1])

        expect(wrapper.vm.onKeyDown({ event: { key: 'ArrowUp' } })).toBe(true)
        expect(wrapper.vm.onKeyDown({ event: { key: 'Escape' } })).toBe(false)
    })
})
