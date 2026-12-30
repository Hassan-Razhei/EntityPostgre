import { beforeEach, describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { nextTick } from 'vue'
import ManuscriptClient from '../ManuscriptClient.vue'
import { useManuscriptStore } from '../../Store/ManuscriptStore'

const makeManuscript = (id, catalogNumber, pageSlugs) => ({
    id,
    catalog_number: catalogNumber,
    work_code: catalogNumber,
    children: pageSlugs.map((slug, index) => ({
        id: `${id}-page-${index + 1}`,
        slug,
        image_url: `${slug}.jpg`,
    })),
})

const ENTITY_A = makeManuscript('manuscript-a', 'A-1', [
    'a-page-1',
    'a-page-2',
    'a-page-3',
])

const SIBLING_A = makeManuscript('sibling-a', 'A-2', [
    'sibling-page-1',
    'sibling-page-2',
])

const ENTITY_B = makeManuscript('manuscript-b', 'B-1', [
    'b-page-1',
    'b-page-2',
])

const COMPONENT_STUBS = {
    ManuscriptHeader: true,
    ManuscriptFooter: true,
    DefaultView: true,
    GridView: true,
    SingleView: true,
    CompareView: true,
}

const mountClient = (pinia, props = {}) => mount(ManuscriptClient, {
    props: {
        manuscript: ENTITY_A,
        siblings: [SIBLING_A],
        activeChildId: null,
        ...props,
    },
    global: {
        plugins: [pinia],
        stubs: COMPONENT_STUBS,
    },
})

describe('ManuscriptClient entity switching', () => {
    let pinia
    let store

    beforeEach(() => {
        pinia = createPinia()
        setActivePinia(pinia)
        store = useManuscriptStore()
    })

    it('resets per-entity state when the manuscript id changes', async () => {
        const wrapper = mountClient(pinia)

        expect(store.manuscript).toEqual(ENTITY_A)

        store.setCompareMode(true)
        store.viewMode = 'grid'
        store.shotNumber = 3
        store.versionShots = { [ENTITY_A.id]: 2 }

        await wrapper.setProps({ manuscript: ENTITY_B, siblings: [] })
        await nextTick()

        expect(store.manuscript).toEqual(ENTITY_B)
        expect(store.siblings).toEqual([])
        expect(store.shotNumber).toBe(1)
        expect(store.versionShots).toEqual({})
        expect(store.viewMode).toBe('list')
        expect(store.isCompareMode).toBe(false)
        expect(store.selectedVersionIds).toEqual([ENTITY_B.id])
        expect(store.activeSlug).toBeNull()

        wrapper.unmount()
    })

    it('keeps the state when the manuscript prop changes but the id is unchanged', async () => {
        const wrapper = mountClient(pinia)

        store.shotNumber = 2

        await wrapper.setProps({
            manuscript: { ...ENTITY_A, catalog_number: 'A-1-updated' },
        })
        await nextTick()

        expect(store.shotNumber).toBe(2)
        expect(store.manuscript.catalog_number).toBe('A-1')

        wrapper.unmount()
    })

    it('updates only the main manuscript version shot when activeChildId changes in compare mode', async () => {
        const wrapper = mountClient(pinia)
        await nextTick()

        store.setCompareMode(true)
        store.setVersionShot(SIBLING_A.id, 1)
        await wrapper.setProps({ activeChildId: ENTITY_A.children[2].id })
        await nextTick()

        expect(store.isCompareMode).toBe(true)
        expect(store.versionShots[ENTITY_A.id]).toBe(3)
        expect(store.versionShots[SIBLING_A.id]).toBe(1)
        expect(wrapper.emitted('navigate')).toBeUndefined()

        wrapper.unmount()
    })

    it('does not emit navigate in compare mode when the main manuscript is not displayed', async () => {
        const siblingB = makeManuscript('sibling-b', 'A-3', ['b-page-1', 'b-page-2'])
        const wrapper = mountClient(pinia, { siblings: [SIBLING_A, siblingB] })
        await nextTick()

        store.setCompareMode(true)
        store.toggleVersionSelection(ENTITY_A.id)
        store.toggleVersionSelection(siblingB.id)
        expect(store.displayedVersions.map(v => v.id)).toEqual([SIBLING_A.id, siblingB.id])

        store.setShot(2)
        await nextTick()

        expect(wrapper.emitted('navigate')).toBeUndefined()

        wrapper.unmount()
    })

    it('derives version names from copy_symbol and work_code', async () => {
        const main = {
            ...makeManuscript('copy-main', null, ['main-page-1']),
            work_code: 'GRP-1',
            copy_symbol: 'A',
        }
        const sibling = {
            ...makeManuscript('copy-sibling', null, ['sibling-page-1']),
            work_code: 'GRP-1',
            copy_symbol: 'B',
        }

        const wrapper = mountClient(pinia, { manuscript: main, siblings: [sibling] })

        expect(store.allVersions.map(version => version.name)).toEqual(['A', 'B'])

        wrapper.unmount()
    })
})
