import { beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import EditorToolbar from '../UI/Toolbar/EditorToolbar.vue'

const groupStubs = {
    FormattingGroup: true,
    HistoryGroup: true,
    StructureGroup: true,
    ListGroup: true,
    TextAlignGroup: true,
    BlockGroup: true,
    InsertGroup: true,
    HeritageGroup: true,
    ScientificGroup: true,
    ToolbarDivider: true,
}

describe('EditorToolbar save surface', () => {
    beforeEach(() => {
        setActivePinia(createPinia())
    })

    it('emits a save command from a visible save control', async () => {
        const wrapper = mount(EditorToolbar, {
            global: { stubs: groupStubs },
        })

        const saveButton = wrapper.find('[data-test="toolbar-save"]')

        expect(saveButton.exists()).toBe(true)

        await saveButton.trigger('click')

        expect(wrapper.emitted('command')).toBeTruthy()
        expect(wrapper.emitted('command')[0][0]).toMatchObject({ command: 'save' })
    })

    it('emits a pin command from a visible pin control', async () => {
        const wrapper = mount(EditorToolbar, {
            global: { stubs: groupStubs },
        })

        const pinButton = wrapper.find('[data-test="toolbar-pin"]')

        expect(pinButton.exists()).toBe(true)

        await pinButton.trigger('click')

        const events = wrapper.emitted('command') || []
        expect(events.some(([payload]) => payload.command === 'togglePin' && payload.value === true)).toBe(true)
    })
})
