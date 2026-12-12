import { describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import { ref } from 'vue'
import StudioLockStatus from '../StudioLockStatus.vue'

const { lockState, acquire } = vi.hoisted(() => ({
    acquire: vi.fn(),
    lockState: {
        status: { value: 'locked' },
        conflict: { value: null },
        expiresAt: { value: '2026-12-12T10:00:00+00:00' },
        errorMessage: { value: '' },
        nodeId: { value: '11111111-1111-4111-8111-111111111111' },
    },
}))

vi.mock('@/Technologies/Studio/Composables/useStudioLock', () => ({
    useStudioLock: () => ({
        ...lockState,
        acquire,
    }),
}))

const setState = (state) => {
    Object.entries(state).forEach(([key, value]) => {
        lockState[key] = ref(value)
    })
}

describe('StudioLockStatus', () => {
    it('renders the locked state', () => {
        setState({
            status: 'locked',
            conflict: null,
            expiresAt: '2026-12-12T10:00:00+00:00',
            errorMessage: '',
            nodeId: '11111111-1111-4111-8111-111111111111',
        })

        const wrapper = mount(StudioLockStatus)

        expect(wrapper.find('[dusk="studio-lock-active"]').exists()).toBe(true)
        expect(wrapper.text()).toContain('القفل نشط')
    })

    it('renders a conflict and retries acquisition', async () => {
        setState({
            status: 'conflict',
            conflict: { locked_by: 'other-user', expires_at: '2026-12-12T10:00:00+00:00' },
            expiresAt: null,
            errorMessage: '',
            nodeId: '11111111-1111-4111-8111-111111111111',
        })

        const wrapper = mount(StudioLockStatus)

        expect(wrapper.find('[dusk="studio-lock-conflict"]').exists()).toBe(true)
        expect(wrapper.text()).toContain('other-user')

        await wrapper.find('[dusk="studio-lock-retry"]').trigger('click')

        expect(acquire).toHaveBeenCalledWith('11111111-1111-4111-8111-111111111111')
    })

    it('renders an error with its message', () => {
        setState({
            status: 'error',
            conflict: null,
            expiresAt: null,
            errorMessage: 'تعذر الاتصال',
            nodeId: null,
        })

        const wrapper = mount(StudioLockStatus)

        expect(wrapper.find('[dusk="studio-lock-error"]').exists()).toBe(true)
        expect(wrapper.text()).toContain('تعذر الاتصال')
    })
})
