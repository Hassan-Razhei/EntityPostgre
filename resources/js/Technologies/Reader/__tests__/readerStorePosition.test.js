import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import axios from 'axios'
import { useReaderStore } from '../Core/ReaderStore'

vi.mock('axios', () => ({
    default: { post: vi.fn() },
}))

vi.mock('ziggy-js', () => ({
    route: (name) => `http://localhost/${name}`,
    default: (name) => `http://localhost/${name}`,
}))

describe('ReaderStore reading position', () => {
    beforeEach(() => {
        setActivePinia(createPinia())
        axios.post.mockReset()
    })

    it('saves the entity type, node slug, and integer offset', async () => {
        const store = useReaderStore()
        store.entity = { id: 'entity-1' }
        store.type = 'book'
        store.currentNode = { slug: 'node-1' }

        axios.post.mockResolvedValueOnce({ data: { message: 'ok' } })

        await store.savePosition('node-1', 123.6)

        expect(axios.post).toHaveBeenCalledWith('http://localhost/reader.save-position', {
            entity_id: 'entity-1',
            entity_type: 'book',
            node_slug: 'node-1',
            scroll_offset: 124,
            timestamp: null,
        })
    })

    it('does nothing without an entity', async () => {
        const store = useReaderStore()

        await store.savePosition('node-1', 100)

        expect(axios.post).not.toHaveBeenCalled()
    })
})
