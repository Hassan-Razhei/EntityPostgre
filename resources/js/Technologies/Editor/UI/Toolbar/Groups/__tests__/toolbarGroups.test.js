import { beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import ToolbarButton from '../../Components/ToolbarButton.vue'
import FormattingGroup from '../FormattingGroup.vue'
import StructureGroup from '../StructureGroup.vue'
import InsertGroup from '../InsertGroup.vue'
import BlockGroup from '../BlockGroup.vue'
import TextAlignGroup from '../TextAlignGroup.vue'
import HeritageGroup from '../HeritageGroup.vue'

const { executeCommand, isActive } = vi.hoisted(() => ({
    executeCommand: vi.fn(),
    isActive: vi.fn(() => false),
}))

vi.mock('@/Technologies/Editor/Core/TiptapStore', () => ({
    useTiptapStore: () => ({
        executeCommand,
        isActive,
    }),
}))

describe('Editor toolbar groups', () => {
    beforeEach(() => {
        executeCommand.mockClear()
        isActive.mockClear()
    })

    it('wires formatting buttons to their commands', async () => {
        const wrapper = mount(FormattingGroup)
        const buttons = wrapper.findAllComponents(ToolbarButton)

        for (const button of buttons) {
            await button.trigger('click')
        }

        expect(executeCommand).toHaveBeenCalled()
        expect(executeCommand.mock.calls.some(([command]) => command === 'bold')).toBe(true)
        expect(executeCommand.mock.calls.some(([command]) => command === 'heading')).toBe(true)
    })

    it('wires block and alignment commands', async () => {
        const block = mount(BlockGroup)
        for (const button of block.findAllComponents(ToolbarButton)) {
            await button.trigger('click')
        }

        const align = mount(TextAlignGroup)
        for (const button of align.findAllComponents(ToolbarButton)) {
            await button.trigger('click')
        }

        expect(executeCommand).toHaveBeenCalled()
        expect(executeCommand.mock.calls.some(([command]) => command === 'textAlign')).toBe(true)
    })

    it('opens the structure menu and wires heading commands', async () => {
        const wrapper = mount(StructureGroup, { attachTo: document.body })

        await wrapper.findComponent(ToolbarButton).trigger('click')

        const buttons = wrapper.findAll('button')
        for (const button of buttons) {
            await button.trigger('click')
        }

        expect(executeCommand.mock.calls.some(([command]) => command === 'setParagraph')).toBe(true)
        wrapper.unmount()
    })

    it('collects link/image input and inserts tables', async () => {
        const wrapper = mount(InsertGroup)
        const buttons = wrapper.findAllComponents(ToolbarButton)

        await buttons[0].trigger('click')
        await wrapper.find('input').setValue('https://example.com')
        await wrapper.findAll('button').find((button) => button.text() === '✓').trigger('click')
        // Re-open for image.
        await buttons[1].trigger('click')
        await wrapper.find('input').setValue('https://example.com/a.png')
        await wrapper.findAll('button').find((button) => button.text() === '✓').trigger('click')
        await buttons[2].trigger('click')

        expect(executeCommand).toHaveBeenCalledWith('setLink', 'https://example.com')
        expect(executeCommand).toHaveBeenCalledWith('setImage', 'https://example.com/a.png')
        expect(executeCommand).toHaveBeenCalledWith('insertTable')
    })

    it('wires heritage insertion commands', async () => {
        const wrapper = mount(HeritageGroup)

        for (const button of wrapper.findAllComponents(ToolbarButton)) {
            await button.trigger('click')
        }

        expect(executeCommand).toHaveBeenCalledWith('insertHeritagePoetry')
        expect(executeCommand).toHaveBeenCalledWith('insertQuranicVerse')
        expect(executeCommand).toHaveBeenCalledWith('insertFootnote')
    })
})
