import { describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import ScientificGroup from '../ScientificGroup.vue'
import ToolbarButton from '../../Components/ToolbarButton.vue'

const { isActive, executeCommand } = vi.hoisted(() => ({
    isActive: vi.fn(() => true),
    executeCommand: vi.fn(),
}))

vi.mock('@/Technologies/Editor/Core/TiptapStore', () => ({
    useTiptapStore: () => ({
        isActive,
        executeCommand,
    }),
}))

describe('ScientificGroup', () => {
    it('passes the active toolbar prop and forwards the footnote type', async () => {
        const wrapper = mount(ScientificGroup)
        const button = wrapper.findComponent(ToolbarButton)

        expect(button.props('active')).toBe(true)

        await button.trigger('click')

        expect(executeCommand).toHaveBeenCalledWith('insertFootnote', { type: 'comment' })
    })
})
