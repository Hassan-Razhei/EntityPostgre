import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import { nextTick, ref } from 'vue'
import axios from 'axios'
import { useVersionSummaries } from '../useVersionSummaries'

const { routeMock } = vi.hoisted(() => ({
    routeMock: vi.fn((name, parameters = {}) => {
        if (name === 'studio.versions.index') {
            return `/studio/${parameters.type}/${parameters.slug}/${parameters.childId}/versions`
        }

        return `/${name}`
    }),
}))

vi.mock('axios', () => ({
    default: {
        get: vi.fn(),
    },
}))

vi.mock('ziggy-js', () => ({
    route: routeMock,
    default: routeMock,
}))

const NODE_ID = '11111111-1111-4111-8111-111111111111'
const OTHER_NODE_ID = '22222222-2222-4222-8222-222222222222'

const VERSIONS = [
    {
        version_number: 2,
        created_at: '2026-12-07T12:00:00+00:00',
        change_summary: 'تصحيح سقط',
        title: 'فصل',
        word_count: 12,
        char_count: 48,
        content_hash: 'hash-2',
    },
]

let wrapper
let summaries

const mountSummaries = (options = {}) => {
    const nodeId = options.nodeId === undefined ? NODE_ID : options.nodeId

    wrapper = mount({
        setup() {
            summaries = useVersionSummaries({
                type: 'book',
                slug: 'book-one',
                nodeId,
                initialVersions: options.initialVersions ?? [],
                initialCount: options.initialCount ?? 0,
            })

            return () => null
        },
    })
}

beforeEach(() => {
    axios.get.mockReset()
    routeMock.mockClear()
})

afterEach(() => {
    wrapper?.unmount()
    wrapper = null
    summaries = null
})

describe('useVersionSummaries', () => {
    it('loads the lightweight summaries from the dedicated endpoint', async () => {
        axios.get.mockResolvedValueOnce({
            data: { contentVersions: VERSIONS, contentVersionsCount: 12 },
        })

        mountSummaries()

        await expect(summaries.load()).resolves.toBe(true)

        expect(routeMock).toHaveBeenCalledWith('studio.versions.index', {
            type: 'book',
            slug: 'book-one',
            childId: NODE_ID,
        })
        expect(axios.get).toHaveBeenCalledWith(
            `/studio/book/book-one/${NODE_ID}/versions`,
        )
        expect(summaries.versions.value).toEqual(VERSIONS)
        expect(summaries.count.value).toBe(12)
        expect(summaries.isLoading.value).toBe(false)
    })

    it('does not request summaries when there is no current node', async () => {
        mountSummaries({ nodeId: null })

        await expect(summaries.load()).resolves.toBe(false)

        expect(axios.get).not.toHaveBeenCalled()
    })

    it('records a load error and returns false', async () => {
        axios.get.mockRejectedValueOnce({
            response: {
                data: { message: 'تعذر تحميل السجل' },
            },
        })

        mountSummaries()

        await expect(summaries.load()).resolves.toBe(false)

        expect(summaries.error.value).toBe('تعذر تحميل السجل')
        expect(summaries.isLoading.value).toBe(false)
    })

    it('resets the summaries when the node changes', async () => {
        const nodeId = ref(NODE_ID)
        axios.get.mockResolvedValueOnce({
            data: { contentVersions: VERSIONS, contentVersionsCount: 12 },
        })

        wrapper = mount({
            setup() {
                summaries = useVersionSummaries({
                    type: 'book',
                    slug: 'book-one',
                    nodeId,
                })

                return () => null
            },
        })

        await summaries.load()

        expect(summaries.versions.value).toEqual(VERSIONS)

        nodeId.value = OTHER_NODE_ID
        await nextTick()

        expect(summaries.versions.value).toEqual([])
        expect(summaries.count.value).toBe(0)
        expect(summaries.error.value).toBeNull()
    })

    it('syncs the summaries when the page props are refreshed', async () => {
        const initialVersions = ref([])
        const initialCount = ref(0)

        wrapper = mount({
            setup() {
                summaries = useVersionSummaries({
                    type: 'book',
                    slug: 'book-one',
                    nodeId: NODE_ID,
                    initialVersions,
                    initialCount,
                })

                return () => null
            },
        })

        initialVersions.value = VERSIONS
        initialCount.value = 12
        await nextTick()

        expect(summaries.versions.value).toEqual(VERSIONS)
        expect(summaries.count.value).toBe(12)
    })
})
