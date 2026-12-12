import { describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import { ref } from 'vue'
import DocumentLockStatus from '../DocumentLockStatus.vue'

const { lockState, acquire } = vi.hoisted(() => ({
    acquire: vi.fn(),
    lockState: {
        status: { value: 'locked' },
        conflict: { value: null },
        expiresAt: { value: '2026-12-12T10:00:00+00:00' },
        errorMessage: { value: '' },
        entityType: { value: 'book' },
        entityId: { value: '11111111-1111-4111-8111-111111111111' },
    },
}))

vi.mock('@/Technologies/Common/documentLock', () => ({
    useDocumentLock: () => ({
        ...lockState,
        acquire,
    }),
}))

const setState = (state) => {
    Object.entries(state).forEach(([key, value]) => {
        lockState[key] = ref(value)
    })
}

describe('DocumentLockStatus', () => {
    it('renders the active document lock state', () => {
        setState({
            status: 'locked',
            conflict: null,
            expiresAt: '2026-12-12T10:00:00+00:00',
            errorMessage: '',
            entityType: 'book',
            entityId: '11111111-1111-4111-8111-111111111111',
        })

        const wrapper = mount(DocumentLockStatus)

        expect(wrapper.find('[dusk="document-lock-active"]').exists()).toBe(true)
        expect(wrapper.text()).toContain('قفل المستند نشط')
    })

    it('renders a conflict and retries acquisition for the same document', async () => {
        setState({
            status: 'conflict',
            conflict: { locked_by: 'other-user', expires_at: '2026-12-12T10:00:00+00:00' },
            expiresAt: null,
            errorMessage: '',
            entityType: 'book',
            entityId: '11111111-1111-4111-8111-111111111111',
        })

        const wrapper = mount(DocumentLockStatus)

        expect(wrapper.find('[dusk="document-lock-conflict"]').exists()).toBe(true)
        expect(wrapper.text()).toContain('other-user')

        await wrapper.find('[dusk="document-lock-retry"]').trigger('click')

        expect(acquire).toHaveBeenCalledWith('book', '11111111-1111-4111-8111-111111111111')
    })

    it('renders an error with its message', () => {
        setState({
            status: 'error',
            conflict: null,
            expiresAt: null,
            errorMessage: 'تعذر الاتصال',
            entityType: 'book',
            entityId: '11111111-1111-4111-8111-111111111111',
        })

        const wrapper = mount(DocumentLockStatus)

        expect(wrapper.find('[dusk="document-lock-error"]').exists()).toBe(true)
        expect(wrapper.text()).toContain('تعذر الاتصال')
    })
})
