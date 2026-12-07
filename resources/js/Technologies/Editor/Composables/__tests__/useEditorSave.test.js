import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import { useEditorSave } from '../useEditorSave'

const { storeMock } = vi.hoisted(() => ({
    storeMock: {
        hasUnsavedChanges: false,
        save: vi.fn(),
    },
}))

vi.mock('@/Technologies/Store/EditorStore', () => ({
    useEditorStore: () => storeMock,
}))

let wrapper
let editorSave

beforeEach(() => {
    vi.useFakeTimers()

    storeMock.hasUnsavedChanges = false
    storeMock.save.mockReset()
    storeMock.save.mockResolvedValue(true)

    wrapper = mount({
        setup() {
            editorSave = useEditorSave()

            return () => null
        },
    })
})

afterEach(() => {
    wrapper.unmount()
    editorSave = null
    vi.useRealTimers()
})

describe('useEditorSave save modes', () => {
    it('delegates manual saves as milestones', async () => {
        await expect(editorSave.save({ mode: 'milestone' })).resolves.toBe(true)

        expect(storeMock.save).toHaveBeenCalledTimes(1)
        expect(storeMock.save).toHaveBeenCalledWith({ mode: 'milestone' })
    })

    it('runs the auto-save interval as autosave when there are unsaved changes', () => {
        storeMock.hasUnsavedChanges = true

        editorSave.startAutoSave()
        vi.advanceTimersByTime(30000)

        expect(storeMock.save).toHaveBeenCalledTimes(1)
        expect(storeMock.save).toHaveBeenCalledWith({ mode: 'autosave', silent: true })
    })
})
