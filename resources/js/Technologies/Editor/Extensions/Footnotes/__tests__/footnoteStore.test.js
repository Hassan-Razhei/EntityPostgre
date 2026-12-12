import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useFootnoteStore } from '../FootnoteStore'

const makeEditor = () => {
    const chain = {
        focus: vi.fn().mockReturnThis(),
        setTextSelection: vi.fn().mockReturnThis(),
        extendMarkRange: vi.fn().mockReturnThis(),
        updateAttributes: vi.fn().mockReturnThis(),
        run: vi.fn().mockReturnThis(),
    }

    return {
        editor: {
            state: { selection: { from: 2, to: 4 } },
            chain: () => chain,
        },
        chain,
    }
}

describe('FootnoteStore', () => {
    beforeEach(() => {
        setActivePinia(createPinia())
    })

    it('opens and closes the editor for a footnote', () => {
        const store = useFootnoteStore()
        const { editor } = makeEditor()

        store.openEditor(editor, 'f1', 'sharh', { type: 'doc' })

        expect(store.isOpen).toBe(true)
        expect(store.activeFootnoteId).toBe('f1')
        expect(store.activeFootnoteType).toBe('sharh')
        expect(store.activeFootnoteContent).toEqual({ type: 'doc' })

        store.closeEditor()

        expect(store.isOpen).toBe(false)
        expect(store.activeFootnoteId).toBeNull()
    })

    it('saves the body and preview through the editor chain', () => {
        const store = useFootnoteStore()
        const { editor, chain } = makeEditor()

        store.openEditor(editor, 'f1', 'comment', null)
        store.saveFootnote({
            type: 'doc',
            content: [{ type: 'text', text: 'A long footnote body' }],
        }, 'tahqiq')

        expect(chain.setTextSelection).toHaveBeenCalledWith({ from: 2, to: 4 })
        expect(chain.extendMarkRange).toHaveBeenCalledWith('scientificFootnote')
        expect(chain.updateAttributes).toHaveBeenCalledWith(
            'scientificFootnote',
            expect.objectContaining({
                id: 'f1',
                type: 'tahqiq',
                preview: 'A long footnote body ',
            }),
        )
        expect(store.isOpen).toBe(false)
    })

    it('does nothing when saving without an open footnote', () => {
        const store = useFootnoteStore()
        const { chain } = makeEditor()

        store.saveFootnote({ type: 'doc' }, 'comment')

        expect(chain.updateAttributes).not.toHaveBeenCalled()
    })
})
