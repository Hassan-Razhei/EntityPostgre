import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import Sandbox from '../Sandbox.vue'
import { useEditorStore } from '@/Technologies/Store/EditorStore'

vi.mock('../EditorClient.vue', () => ({
    default: {
        name: 'EditorClient',
        template: '<div data-test="editor-client" />',
    },
}))

let consoleLogSpy

const mountSandbox = () => {
    const pinia = createPinia()
    setActivePinia(pinia)

    const store = useEditorStore()
    store.setEditor({
        getJSON: () => ({ type: 'doc', content: [{ type: 'paragraph' }] }),
    })

    return mount(Sandbox, {
        global: {
            plugins: [pinia],
        },
    })
}

beforeEach(() => {
    consoleLogSpy = vi.spyOn(console, 'log').mockImplementation(() => {})
})

afterEach(() => {
    consoleLogSpy.mockRestore()
    vi.unstubAllEnvs()
})

describe('Editor Sandbox mock save', () => {
    it('prints the editor JSON in development', async () => {
        vi.stubEnv('DEV', true)
        const wrapper = mountSandbox()

        await wrapper.find('[dusk="sandbox-mock-save"]').trigger('click')

        expect(consoleLogSpy).toHaveBeenCalledWith('--- Editor JSON Output ---')
        expect(consoleLogSpy).toHaveBeenCalledWith(expect.stringContaining('"type": "doc"'))
        expect(wrapper.text()).toContain('تم طباعة الـ JSON')
    })

    it('does not print the editor JSON outside development', async () => {
        vi.stubEnv('DEV', false)
        const wrapper = mountSandbox()

        await wrapper.find('[dusk="sandbox-mock-save"]').trigger('click')

        expect(consoleLogSpy).not.toHaveBeenCalled()
        expect(wrapper.text()).toContain('بيئة التطوير فقط')
    })
})
