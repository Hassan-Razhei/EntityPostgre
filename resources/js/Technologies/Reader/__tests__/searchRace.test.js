import { beforeEach, describe, expect, it, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import axios from 'axios'
import SearchPanel from '../UI/SearchPanel.vue'

vi.mock('axios', () => ({
    default: { get: vi.fn() },
}))

const deferred = () => {
    let resolve
    const promise = new Promise((res) => {
        resolve = res
    })

    return { promise, resolve }
}

describe('SearchPanel race handling', () => {
    let store

    beforeEach(() => {
        vi.useFakeTimers()
        axios.get.mockReset()
        store = {
            type: 'book',
            entity: { slug: 'book-one' },
            activeChildId: null,
            setSearchResults: vi.fn(),
        }
    })

    const mountPanel = () => mount(SearchPanel, {
        global: {
            provide: {
                readerStore: store,
                themeClasses: { sidebar: '', border: '' },
            },
        },
    })

    it('ignores an older response that arrives after a newer one', async () => {
        const first = deferred()
        const second = deferred()
        axios.get
            .mockImplementationOnce(() => first.promise)
            .mockImplementationOnce(() => second.promise)

        const wrapper = mountPanel()
        const input = wrapper.find('input')

        await input.setValue('first')
        vi.advanceTimersByTime(500)
        await flushPromises()

        await input.setValue('second')
        vi.advanceTimersByTime(500)
        await flushPromises()

        second.resolve({ data: { results: [{ id: '2', title: 'النتيجة الثانية', snippet: 'النتيجة الثانية' }] } })
        await flushPromises()

        first.resolve({ data: { results: [{ id: '1', title: 'النتيجة الأولى', snippet: 'النتيجة الأولى' }] } })
        await flushPromises()

        expect(wrapper.text()).toContain('النتيجة الثانية')
        expect(wrapper.text()).not.toContain('النتيجة الأولى')

        wrapper.unmount()
        vi.useRealTimers()
    })
})
