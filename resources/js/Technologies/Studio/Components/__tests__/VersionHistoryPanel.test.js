import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { ref } from 'vue'
import axios from 'axios'
import { useStudioLock } from '../../Composables/useStudioLock'
import VersionHistoryPanel from '../VersionHistoryPanel.vue'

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

vi.mock('../../Composables/useStudioLock', () => ({
    useStudioLock: vi.fn(),
}))

const NODE_ID = '11111111-1111-4111-8111-111111111111'
const OTHER_NODE_ID = '22222222-2222-4222-8222-222222222222'
const LOCK_TOKEN = '64-character-lock-token'

const VERSIONS = [
    {
        version_number: 2,
        created_at: '2026-12-07T12:00:00+00:00',
        change_summary: 'تصحيح سقط',
        title: 'فصل سجل النسخ',
        word_count: 12,
        char_count: 48,
        content_hash: 'hash-2',
    },
    {
        version_number: 1,
        created_at: '2026-12-06T10:00:00+00:00',
        change_summary: null,
        title: 'فصل سجل النسخ',
        word_count: 10,
        char_count: 40,
        content_hash: 'hash-1',
    },
]

const PREVIEW_PAYLOAD = {
    version_number: 2,
    created_at: '2026-12-07T12:00:00+00:00',
    change_summary: 'تصحيح سقط',
    title: 'فصل سجل النسخ',
    content_html: '<p>نص آمن</p>',
    content_json: { type: 'doc', content: [] },
    plain_text: '<p>نص آمن</p>',
    word_count: 12,
    char_count: 48,
    content_hash: 'hash-2',
}

const RESTORE_PAYLOAD = {
    message: 'تم استرجاع النسخة بنجاح',
    restored_content: '<p>نص آمن</p>',
    version_number: 2,
}

let wrapper
let lockState

const mountPanel = (props = {}) => mount(VersionHistoryPanel, {
    props: {
        versions: VERSIONS,
        count: 12,
        type: 'manuscript',
        slug: 'book-one',
        nodeId: NODE_ID,
        disabled: false,
        ...props,
    },
})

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
})

describe('VersionHistoryPanel', () => {
    it('renders the version list and the total count', () => {
        wrapper = mountPanel()

        expect(wrapper.text()).toContain('سجل النسخ')
        expect(wrapper.text()).toContain('12 نسخة')
        expect(wrapper.findAll('.version-item')).toHaveLength(2)
        expect(wrapper.text()).toContain('النسخة #2')
        expect(wrapper.text()).toContain('تصحيح سقط')
        expect(wrapper.text()).toContain('12 كلمة')
        expect(wrapper.text()).toContain('بلا وصف تغيير')
    })

    it('renders the selected version plain text safely in a preview', async () => {
        axios.get.mockResolvedValueOnce({ data: PREVIEW_PAYLOAD })

        wrapper = mountPanel()

        await wrapper.find('[data-version-number="2"]').trigger('click')
        await flushPromises()

        expect(axios.get).toHaveBeenCalledWith(
            `/studio/manuscript/book-one/${NODE_ID}/versions/2`,
        )

        const preview = wrapper.find('pre')

        expect(preview.exists()).toBe(true)
        expect(preview.text()).toBe('<p>نص آمن</p>')
        expect(wrapper.text()).toContain('النسخة #2 — 12 كلمة')
    })

    it('disables the restore button when no lock matches the node', async () => {
        lockState.isLocked.value = true
        lockState.nodeId.value = OTHER_NODE_ID
        lockState.lockToken.value = LOCK_TOKEN
        axios.get.mockResolvedValueOnce({ data: PREVIEW_PAYLOAD })

        wrapper = mountPanel()

        await wrapper.find('[data-version-number="2"]').trigger('click')
        await flushPromises()

        const restoreButton = wrapper.find('.restore-button')

        expect(restoreButton.exists()).toBe(true)
        expect(restoreButton.attributes('disabled')).toBeDefined()
        expect(wrapper.text()).toContain('احجز القفل أولاً لتمكين الاسترجاع.')
    })

    it('emits restored after a successful restore', async () => {
        lockState.isLocked.value = true
        lockState.nodeId.value = NODE_ID
        lockState.lockToken.value = LOCK_TOKEN
        axios.get.mockResolvedValueOnce({ data: PREVIEW_PAYLOAD })
        axios.post.mockResolvedValueOnce({ data: RESTORE_PAYLOAD })

        wrapper = mountPanel()

        await wrapper.find('[data-version-number="2"]').trigger('click')
        await flushPromises()

        const restoreButton = wrapper.find('.restore-button')

        expect(restoreButton.attributes('disabled')).toBeUndefined()

        await restoreButton.trigger('click')
        await flushPromises()

        expect(axios.post).toHaveBeenCalledWith(
            `/studio/manuscript/book-one/${NODE_ID}/versions/2/restore`,
            { lock_token: LOCK_TOKEN },
        )
        expect(wrapper.emitted('restored')).toEqual([[{ versionNumber: 2 }]])
        expect(wrapper.emitted('close')).toHaveLength(1)
    })

    it('renders a summaries load error', () => {
        wrapper = mountPanel({ loadError: 'تعذر تحميل السجل' })

        expect(wrapper.text()).toContain('تعذر تحميل السجل')
    })
})
