import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useTiptapStore } from '../Core/TiptapStore'

const chain = () => {
    const api = {
        focus: vi.fn(() => api),
        setPoetry: vi.fn(() => api),
        setQuranicVerse: vi.fn(() => api),
        run: vi.fn(),
    }

    return api
}

describe('Heritage commands', () => {
    beforeEach(() => {
        setActivePinia(createPinia())
    })

    it('executes the real poetry command with attributes', () => {
        const store = useTiptapStore()
        const editorChain = chain()
        store.setEditor({ chain: () => editorChain })

        store.executeCommand('insertHeritagePoetry', { sadr: 'الصدر', ajuz: 'العجز' })

        expect(editorChain.setPoetry).toHaveBeenCalledWith({ sadr: 'الصدر', ajuz: 'العجز' })
        expect(editorChain.run).toHaveBeenCalled()
    })

    it('executes the Quran command with attributes', () => {
        const store = useTiptapStore()
        const editorChain = chain()
        store.setEditor({ chain: () => editorChain })

        store.executeCommand('insertQuranicVerse', { text: 'آية', surah: 'الفاتحة', ayah: '1' })

        expect(editorChain.setQuranicVerse).toHaveBeenCalledWith({ text: 'آية', surah: 'الفاتحة', ayah: '1' })
        expect(editorChain.run).toHaveBeenCalled()
    })
})
