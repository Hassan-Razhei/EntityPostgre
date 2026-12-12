import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import StudioAddButton from '../StudioAddButton.vue'

const { insertNodeMock } = vi.hoisted(() => ({
    insertNodeMock: vi.fn(),
}))

vi.mock('../../Composables/useStudioContentProcess', async (importOriginal) => {
    const actual = await importOriginal()

    return {
        ...actual,
        useStudioContentProcess: () => ({
            ...actual.useStudioContentProcess(),
            insertNode: insertNodeMock,
        }),
    }
})

let wrapper

const mountButton = (overrides = {}) => {
    const pinia = createPinia()
    setActivePinia(pinia)

    wrapper = mount(StudioAddButton, {
        props: {
            type: 'audio',
            slug: 'clip',
            visualMap: {
                segment: { label: 'مقطع', tag: 'h4', behavior: 'marker' },
            },
            contextData: { currentTime: 0, currentFolio: 0, lastMarker: 0 },
            ...overrides,
        },
        global: {
            plugins: [pinia],
        },
    })

    return wrapper
}

const openForm = async () => {
    await wrapper.find('[dusk="studio-add-button"]').trigger('click')
    await wrapper.find('[dusk="type-option-segment"]').trigger('click')
    await wrapper.find('[dusk="node-title-input"]').setValue('مقطع جديد')
}

beforeEach(() => {
    insertNodeMock.mockReset()
})

afterEach(() => {
    wrapper?.unmount()
    wrapper = null
})

describe('StudioAddButton insert flow', () => {
    it('keeps the dropdown open and shows an inline error when insertion fails', async () => {
        insertNodeMock.mockResolvedValueOnce({ ok: false, message: 'فشل تجريبي' })

        mountButton()
        await openForm()
        await wrapper.find('[dusk="studio-add-submit"]').trigger('click')
        await flushPromises()

        expect(insertNodeMock).toHaveBeenCalledWith('segment', 'مقطع جديد', 0)
        expect(wrapper.find('[role="alert"]').text()).toContain('فشل تجريبي')
        expect(wrapper.find('[dusk="studio-add-dropdown"]').exists()).toBe(true)
        expect(wrapper.emitted('insert-node')).toBeUndefined()
    })

    it('closes the dropdown and emits the payload after a successful insert', async () => {
        insertNodeMock.mockResolvedValueOnce({ ok: true, segment: { slug: 'seg-1' } })

        mountButton()
        await openForm()
        await wrapper.find('[dusk="studio-add-submit"]').trigger('click')
        await flushPromises()

        expect(wrapper.find('[dusk="studio-add-dropdown"]').exists()).toBe(false)
        expect(wrapper.emitted('insert-node')).toEqual([[
            { type: 'segment', title: 'مقطع جديد', time: 0 },
        ]])
    })

    it('clears a previous error when the dropdown is reopened', async () => {
        insertNodeMock.mockResolvedValueOnce({ ok: false, message: 'فشل تجريبي' })

        mountButton()
        await openForm()
        await wrapper.find('[dusk="studio-add-submit"]').trigger('click')
        await flushPromises()

        expect(wrapper.find('[role="alert"]').exists()).toBe(true)

        await wrapper.find('[dusk="studio-add-button"]').trigger('click')
        await wrapper.find('[dusk="studio-add-button"]').trigger('click')

        expect(wrapper.find('[role="alert"]').exists()).toBe(false)
    })

    it('disables the submit button while the insert request is pending', async () => {
        let resolveInsert
        insertNodeMock.mockReturnValueOnce(new Promise((resolve) => {
            resolveInsert = resolve
        }))

        mountButton()
        await openForm()

        await wrapper.find('[dusk="studio-add-submit"]').trigger('click')

        expect(wrapper.find('[dusk="studio-add-submit"]').attributes('disabled')).toBeDefined()

        resolveInsert({ ok: true, segment: {} })
        await flushPromises()

        expect(wrapper.find('[dusk="studio-add-dropdown"]').exists()).toBe(false)
    })
})
