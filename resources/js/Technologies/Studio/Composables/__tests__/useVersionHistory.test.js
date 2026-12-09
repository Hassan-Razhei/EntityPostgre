import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import { nextTick, ref } from 'vue'
import axios from 'axios'
import { useStudioLock } from '../useStudioLock'
import { useVersionHistory } from '../useVersionHistory'

const { routeMock } = vi.hoisted(() => ({
    routeMock: vi.fn((name, parameters = {}) => {
        if (name === 'studio.versions.show') {
            return `/studio/${parameters.type}/${parameters.slug}/${parameters.childId}/versions/${parameters.versionNumber}`
        }

        if (name === 'studio.versions.restore') {
            return `/studio/${parameters.type}/${parameters.slug}/${parameters.childId}/versions/${parameters.versionNumber}/restore`
        }

        return `/${name}`
    }),
}))

vi.mock('axios', () => ({
    default: {
        get: vi.fn(),
        post: vi.fn(),
    },
}))

vi.mock('ziggy-js', () => ({
    route: routeMock,
    default: routeMock,
}))

vi.mock('../useStudioLock', () => ({
    useStudioLock: vi.fn(),
}))

const NODE_ID = '11111111-1111-4111-8111-111111111111'
const OTHER_NODE_ID = '22222222-2222-4222-8222-222222222222'
const LOCK_TOKEN = '64-character-lock-token'

const PREVIEW_PAYLOAD = {
    version_number: 2,
    created_at: '2026-12-07T12:00:00+00:00',
    change_summary: 'تصحيح سقط',
    title: 'فصل سجل النسخ',
    content_html: '<p>النسخة الثانية</p>',
    content_json: { type: 'doc', content: [] },
    plain_text: 'النسخة الثانية',
    word_count: 2,
    char_count: 13,
    content_hash: 'preview-hash',
}

const RESTORE_PAYLOAD = {
    message: 'تم استرجاع النسخة بنجاح',
    restored_content: '<p>النسخة الثانية</p>',
    version_number: 2,
}

const CONFLICT_PAYLOAD = {
    message: 'القفل محجوز لمستخدم آخر',
    code: 'lock_conflict',
    locked_by: '33333333-3333-4333-8333-333333333333',
    expires_at: '2026-12-07T12:00:45+00:00',
}

let wrapper
let history
let lockState

const mountHistory = (nodeId = NODE_ID) => {
    wrapper = mount({
        setup() {
            history = useVersionHistory({
                type: 'manuscript',
                slug: 'book-one',
                nodeId,
            })

            return () => null
        },
    })
}

beforeEach(() => {
    lockState = {
        isLocked: ref(false),
        nodeId: ref(null),
        lockToken: ref(null),
        setConflict: vi.fn(),
    }

    useStudioLock.mockReturnValue(lockState)

    axios.get.mockReset()
    axios.post.mockReset()
    routeMock.mockClear()
})

afterEach(() => {
    wrapper?.unmount()
    wrapper = null
    history = null
})

describe('useVersionHistory', () => {
    it('loads a version preview through the stable route without duplicating the request', async () => {
        axios.get.mockResolvedValueOnce({ data: PREVIEW_PAYLOAD })

        mountHistory()

        await expect(history.loadPreview(2)).resolves.toEqual(PREVIEW_PAYLOAD)
        await expect(history.loadPreview(2)).resolves.toEqual(PREVIEW_PAYLOAD)

        expect(routeMock).toHaveBeenCalledWith('studio.versions.show', {
            type: 'manuscript',
            slug: 'book-one',
            childId: NODE_ID,
            versionNumber: 2,
        })
        expect(axios.get).toHaveBeenCalledTimes(1)
        expect(axios.get).toHaveBeenCalledWith(
            `/studio/manuscript/book-one/${NODE_ID}/versions/2`,
        )
        expect(history.selectedVersion.value).toBe(2)
        expect(history.preview.value).toEqual(PREVIEW_PAYLOAD)
        expect(history.isLoadingPreview.value).toBe(false)
    })

    it('refuses to restore without an active matching lock and sends no request', async () => {
        mountHistory()

        await expect(history.restore(2)).resolves.toBe(false)

        expect(axios.post).not.toHaveBeenCalled()
        expect(history.error.value).toBe('لا يوجد قفل نشط لهذه العقدة.')

        lockState.isLocked.value = true
        lockState.nodeId.value = OTHER_NODE_ID

        await expect(history.restore(2)).resolves.toBe(false)

        expect(axios.post).not.toHaveBeenCalled()
        expect(history.error.value).toBe('لا يوجد قفل نشط لهذه العقدة.')
    })

    it('restores with the active lock token and returns the response payload', async () => {
        lockState.isLocked.value = true
        lockState.nodeId.value = NODE_ID
        lockState.lockToken.value = LOCK_TOKEN
        axios.post.mockResolvedValueOnce({ data: RESTORE_PAYLOAD })

        mountHistory()

        await expect(history.restore(2)).resolves.toEqual(RESTORE_PAYLOAD)

        expect(routeMock).toHaveBeenCalledWith('studio.versions.restore', {
            type: 'manuscript',
            slug: 'book-one',
            childId: NODE_ID,
            versionNumber: 2,
        })
        expect(axios.post).toHaveBeenCalledTimes(1)
        expect(axios.post).toHaveBeenCalledWith(
            `/studio/manuscript/book-one/${NODE_ID}/versions/2/restore`,
            { lock_token: LOCK_TOKEN },
        )
        expect(history.isRestoring.value).toBe(false)
    })

    it('records the conflict in the shared lock state on a 423 response', async () => {
        lockState.isLocked.value = true
        lockState.nodeId.value = NODE_ID
        lockState.lockToken.value = LOCK_TOKEN
        axios.post.mockRejectedValueOnce({
            response: {
                status: 423,
                data: CONFLICT_PAYLOAD,
            },
        })

        mountHistory()

        await expect(history.restore(2)).resolves.toBe(false)

        expect(lockState.setConflict).toHaveBeenCalledTimes(1)
        expect(lockState.setConflict).toHaveBeenCalledWith(CONFLICT_PAYLOAD)
        expect(history.error.value).toBe(CONFLICT_PAYLOAD.message)
        expect(history.isRestoring.value).toBe(false)
    })

    it('clears the selected version and preview when the node changes', async () => {
        const nodeId = ref(NODE_ID)
        axios.get.mockResolvedValueOnce({ data: PREVIEW_PAYLOAD })

        wrapper = mount({
            setup() {
                history = useVersionHistory({
                    type: 'manuscript',
                    slug: 'book-one',
                    nodeId,
                })

                return () => null
            },
        })

        await history.loadPreview(2)

        expect(history.preview.value).toEqual(PREVIEW_PAYLOAD)

        nodeId.value = OTHER_NODE_ID
        await nextTick()

        expect(history.selectedVersion.value).toBeNull()
        expect(history.preview.value).toBeNull()
        expect(history.error.value).toBeNull()
    })
})
