import { afterEach, beforeEach, describe, expect, it } from 'vitest'
import { nextTick } from 'vue'
import { mount } from '@vue/test-utils'
import SplitPane from '../SplitPane.vue'

const mountPane = () => mount(SplitPane, {
    props: {
        persistenceKey: null,
    },
    slots: {
        'pane-1': '<div>one</div>',
        'pane-2': '<div>two</div>',
    },
})

const startResize = async (wrapper) => {
    await wrapper.find('.cursor-col-resize').trigger('mousedown')
    await nextTick()
}

const dispatchMouseMove = (clientX = 640, clientY = 120) => {
    window.dispatchEvent(new MouseEvent('mousemove', { clientX, clientY }))
}

describe('SplitPane resize cleanup', () => {
    beforeEach(() => {
        document.body.style.cursor = ''
        document.body.style.userSelect = ''
    })

    afterEach(() => {
        document.body.style.cursor = ''
        document.body.style.userSelect = ''
    })

    it('stops applying resize moves after the pane is unmounted', async () => {
        const wrapper = mountPane()

        await startResize(wrapper)

        const vm = wrapper.vm
        const percentBeforeUnmount = vm.splitPercent

        expect(vm.isResizing).toBe(true)
        expect(document.body.style.cursor).toBe('col-resize')

        wrapper.unmount()
        dispatchMouseMove()

        expect(vm.splitPercent).toBe(percentBeforeUnmount)
        expect(document.body.style.cursor).toBe('')
        expect(document.body.style.userSelect).toBe('')
    })

    it('stops resizing when the window loses focus', async () => {
        const wrapper = mountPane()

        await startResize(wrapper)

        const percentBeforeBlur = wrapper.vm.splitPercent

        window.dispatchEvent(new Event('blur'))
        await nextTick()

        expect(wrapper.vm.isResizing).toBe(false)
        expect(document.body.style.cursor).toBe('')
        expect(document.body.style.userSelect).toBe('')

        dispatchMouseMove(720, 140)

        expect(wrapper.vm.splitPercent).toBe(percentBeforeBlur)

        wrapper.unmount()
    })
})
