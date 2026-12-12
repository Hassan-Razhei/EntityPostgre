import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia } from 'pinia'
import { router } from '@inertiajs/vue3'
import axios from 'axios'
import { route } from 'ziggy-js'
import { confirmAction } from '@/Technologies/Common/confirmDialog'
import PlayerClient from '../PlayerClient.vue'

vi.mock('@/Technologies/Common/confirmDialog', () => ({
    confirmAction: vi.fn(),
}))

vi.mock('axios', () => ({
    default: {
        get: vi.fn(),
        post: vi.fn(),
        put: vi.fn(),
        delete: vi.fn(),
    },
}))

const MEDIA = {
    id: 'entity-1',
    slug: 'clip',
    type: 'video',
    children: [
        { id: 'seg-1', slug: 'seg-1', title: 'a', file_path: 'a.mp4' },
    ],
}

const SEGMENT = MEDIA.children[0]

const mountPlayer = () => mount(PlayerClient, {
    props: {
        media: MEDIA,
        type: 'video',
    },
    global: {
        plugins: [createPinia()],
        stubs: {
            DraggableMediaPlayer: {
                name: 'DraggableMediaPlayer',
                template: '<div />',
            },
        },
    },
})

const emitDelete = async (wrapper) => {
    wrapper.findComponent({ name: 'DraggableMediaPlayer' }).vm.$emit('delete-segment', SEGMENT)
    await flushPromises()
}

describe('PlayerClient segment deletion', () => {
    beforeEach(() => {
        vi.clearAllMocks()
        confirmAction.mockResolvedValue(true)
        axios.delete.mockResolvedValue({ data: { success: true } })
    })

    afterEach(() => {
        vi.restoreAllMocks()
    })

    it('deletes the segment and emits deleted without visiting the Studio', async () => {
        const wrapper = mountPlayer()
        await emitDelete(wrapper)

        expect(axios.delete).toHaveBeenCalledWith(
            route('api.segments.destroy', 'seg-1'),
            {
                data: {
                    entity_id: 'entity-1',
                    entity_type: 'video',
                },
            }
        )
        expect(wrapper.emitted('deleted')).toHaveLength(1)
        expect(wrapper.emitted('deleted')[0][0]).toEqual(SEGMENT)
        expect(router.visit).not.toHaveBeenCalled()

        wrapper.unmount()
    })

    it('does nothing when the confirmation is cancelled', async () => {
        confirmAction.mockResolvedValueOnce(false)

        const wrapper = mountPlayer()
        await emitDelete(wrapper)

        expect(axios.delete).not.toHaveBeenCalled()
        expect(wrapper.emitted('deleted')).toBeUndefined()
        expect(router.visit).not.toHaveBeenCalled()

        wrapper.unmount()
    })
})
