import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useTiptapStore } from '../TiptapStore'

const makeEditor = () => {
    const handlers = {}
    const undo = vi.fn(() => true)
    const redo = vi.fn(() => false)

    return {
        handlers,
        editor: {
            on: vi.fn((event, handler) => {
                handlers[event] = handler
            }),
            off: vi.fn(),
            isActive: vi.fn(() => true),
            can: () => ({ undo, redo }),
        },
        undo,
        redo,
    }
}

describe('TiptapStore toolbar reactivity', () => {
    beforeEach(() => {
        setActivePinia(createPinia())
    })

    it('tracks editor transactions and selection updates', () => {
        const store = useTiptapStore()
        const { editor, handlers, undo, redo } = makeEditor()

        store.setEditor(editor)

        expect(editor.on).toHaveBeenCalledWith('transaction', expect.any(Function))
        expect(editor.on).toHaveBeenCalledWith('selectionUpdate', expect.any(Function))

        handlers.transaction()
        handlers.selectionUpdate()

        expect(store.revision).toBe(2)
        expect(store.isActive('bold')).toBe(true)
        expect(store.canUndo).toBe(true)
        expect(store.canRedo).toBe(false)
        expect(undo).toHaveBeenCalled()
        expect(redo).toHaveBeenCalled()
    })

    it('detaches listeners from the previous editor', () => {
        const store = useTiptapStore()
        const first = makeEditor()
        const second = makeEditor()

        store.setEditor(first.editor)
        store.setEditor(second.editor)

        expect(first.editor.off).toHaveBeenCalledWith('transaction', expect.any(Function))
        expect(first.editor.off).toHaveBeenCalledWith('selectionUpdate', expect.any(Function))
    })
})
