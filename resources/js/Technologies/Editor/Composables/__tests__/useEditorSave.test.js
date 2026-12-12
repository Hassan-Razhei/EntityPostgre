import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import { useEditorSave } from '../useEditorSave'

const { storeMock } = vi.hoisted(() => ({
    storeMock: {
        hasUnsavedChanges: false,
        isSaving: false,
        currentContentNode: { id: '11111111-1111-4111-8111-111111111111' },
        currentEntity: { slug: 'book-one' },
        save: vi.fn(),
    },
}))

vi.mock('@/Technologies/Store/EditorStore', () => ({
    useEditorStore: () => storeMock,
}))

let wrapper
let editorSave

const mountEditorSave = (options = {}) => {
    wrapper = mount({
        setup() {
            editorSave = useEditorSave(options)

            return () => null
        },
    })
}

beforeEach(() => {
    vi.useFakeTimers()

    storeMock.hasUnsavedChanges = false
    storeMock.isSaving = false
    storeMock.currentContentNode = { id: '11111111-1111-4111-8111-111111111111' }
    storeMock.currentEntity = { slug: 'book-one' }
    storeMock.save.mockReset()
    storeMock.save.mockResolvedValue(true)

    mountEditorSave()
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

    it('starts auto-save on mount when autoStart is enabled', () => {
        wrapper.unmount()

        mountEditorSave({ autoStart: true })
        storeMock.hasUnsavedChanges = true
        vi.advanceTimersByTime(30000)

        expect(storeMock.save).toHaveBeenCalledTimes(1)
        expect(storeMock.save).toHaveBeenCalledWith({ mode: 'autosave', silent: true })
    })

    it('does not auto-save while a save is already in progress', () => {
        storeMock.hasUnsavedChanges = true
        storeMock.isSaving = true

        editorSave.startAutoSave()
        vi.advanceTimersByTime(30000)

        expect(storeMock.save).not.toHaveBeenCalled()
    })

    it('does not auto-save before a document is loaded', () => {
        storeMock.hasUnsavedChanges = true
        storeMock.currentContentNode = null

        editorSave.startAutoSave()
        vi.advanceTimersByTime(30000)

        expect(storeMock.save).not.toHaveBeenCalled()

        storeMock.currentContentNode = { id: '11111111-1111-4111-8111-111111111111' }
        storeMock.currentEntity = null
        vi.advanceTimersByTime(30000)

        expect(storeMock.save).not.toHaveBeenCalled()
    })

    it('does not auto-save an ephemeral node', () => {
        storeMock.hasUnsavedChanges = true
        storeMock.currentContentNode = { id: 'seg-1700000000000', isEphemeral: true }

        editorSave.startAutoSave()
        vi.advanceTimersByTime(30000)

        expect(storeMock.save).not.toHaveBeenCalled()
    })

    it('does not auto-save a node whose id is not a lockable UUID', () => {
        storeMock.hasUnsavedChanges = true
        storeMock.currentContentNode = { id: 'chapter-one' }

        editorSave.startAutoSave()
        vi.advanceTimersByTime(30000)

        expect(storeMock.save).not.toHaveBeenCalled()
    })

    it('stops the auto-save interval', () => {
        storeMock.hasUnsavedChanges = true

        editorSave.startAutoSave()
        editorSave.stopAutoSave()
        vi.advanceTimersByTime(30000)

        expect(storeMock.save).not.toHaveBeenCalled()
    })
})
