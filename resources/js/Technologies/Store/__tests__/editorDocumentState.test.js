import { beforeEach, describe, expect, it } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useEditorStore } from '../EditorStore'

const ENTITY = { id: 'entity-1', slug: 'book-one', children: [] }

describe('EditorStore document state', () => {
    beforeEach(() => {
        setActivePinia(createPinia())
    })

    it('clears the previous save status when a new document loads', () => {
        const store = useEditorStore()

        store.loadDocument(ENTITY, { id: 'node-a', title: 'A', content: '<p>A</p>' })
        store.lastSaveMessage = 'تم الحفظ'
        store.lastRevision = { version_number: 3 }
        store.lastRevisions = [{ version_number: 3 }]
        store.lastSaveIsError = true

        store.loadDocument(ENTITY, { id: 'node-b', title: 'B', content: '<p>B</p>' })

        expect(store.lastSaveMessage).toBeNull()
        expect(store.lastRevision).toBeNull()
        expect(store.lastRevisions).toEqual([])
        expect(store.lastSaveIsError).toBe(false)
    })
})
