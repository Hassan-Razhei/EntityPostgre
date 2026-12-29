import { beforeEach, describe, expect, it } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useManuscriptStore } from '../ManuscriptStore'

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
    'a-page-4',
])

const SIBLING_A = makeManuscript('sibling-a', 'A-2', [
    'sibling-page-1',
    'sibling-page-2',
])

const ENTITY_B = makeManuscript('manuscript-b', 'B-1', [
    'b-page-1',
    'b-page-2',
    'b-page-3',
])

const fillEntityAState = (store) => {
    store.setResource(ENTITY_A, [SIBLING_A])
    store.setCompareMode(true)
    store.viewMode = 'grid'
    store.shotNumber = 4
    store.versionShots = {
        [ENTITY_A.id]: 3,
        [SIBLING_A.id]: 2,
    }
    store.zoomLevel = 2.5
    store.isPanning = true
}

describe('ManuscriptStore entity state', () => {
    beforeEach(() => {
        setActivePinia(createPinia())
    })

    it('resets navigation and view state when switching manuscripts', () => {
        const store = useManuscriptStore()

        fillEntityAState(store)

        expect(store.selectedVersionIds).toEqual([ENTITY_A.id, SIBLING_A.id])
        expect(store.isCompareMode).toBe(true)
        expect(store.panelWidths).toEqual([50, 50])

        store.setResource(ENTITY_B, [], ENTITY_B.children[0].slug)

        expect(store.manuscript).toEqual(ENTITY_B)
        expect(store.siblings).toEqual([])
        expect(store.shotNumber).toBe(1)
        expect(store.versionShots).toEqual({})
        expect(store.viewMode).toBe('list')
        expect(store.isCompareMode).toBe(false)
        expect(store.selectedVersionIds).toEqual([ENTITY_B.id])
        expect(store.panelWidths).toEqual([])
        expect(store.activeSlug).toBe(ENTITY_B.children[0].slug)
        expect(store.zoomLevel).toBe(1.0)
        expect(store.isPanning).toBe(false)
    })

    it('displays only the new manuscript after switching', () => {
        const store = useManuscriptStore()

        fillEntityAState(store)
        store.setResource(ENTITY_B, [])

        expect(store.displayedVersions).toHaveLength(1)
        expect(store.displayedVersions[0].id).toBe(ENTITY_B.id)
        expect(store.displayedVersions[0].manuscript).toEqual(ENTITY_B)
        expect(store.displayedVersions[0].pages).toEqual(ENTITY_B.children)
        expect(store.totalPages).toBe(ENTITY_B.children.length)
    })

    it('reset clears all per-entity state but keeps windowWidth', () => {
        const store = useManuscriptStore()

        fillEntityAState(store)
        store.windowWidth = 1440

        store.reset()

        expect(store.manuscript).toBeNull()
        expect(store.siblings).toEqual([])
        expect(store.shotNumber).toBe(1)
        expect(store.versionShots).toEqual({})
        expect(store.activeSlug).toBeNull()
        expect(store.viewMode).toBe('list')
        expect(store.isCompareMode).toBe(false)
        expect(store.selectedVersionIds).toEqual([])
        expect(store.panelWidths).toEqual([])
        expect(store.zoomLevel).toBe(1.0)
        expect(store.isPanning).toBe(false)
        expect(store.windowWidth).toBe(1440)
    })

    it('keeps the first-load defaults when a manuscript is set', () => {
        const store = useManuscriptStore()

        store.setResource(ENTITY_B, [])

        expect(store.shotNumber).toBe(1)
        expect(store.versionShots).toEqual({})
        expect(store.activeSlug).toBeNull()
        expect(store.viewMode).toBe('list')
        expect(store.isCompareMode).toBe(false)
        expect(store.selectedVersionIds).toEqual([ENTITY_B.id])
        expect(store.panelWidths).toEqual([])
        expect(store.zoomLevel).toBe(1.0)
        expect(store.isPanning).toBe(false)
    })

    it('still jumps to the page matching the initial slug', () => {
        const store = useManuscriptStore()

        store.setResource(ENTITY_B, [], ENTITY_B.children[2].slug)

        expect(store.activeSlug).toBe(ENTITY_B.children[2].slug)
        expect(store.shotNumber).toBe(3)
    })

    it('jumps to the page matching the initial child id', () => {
        const store = useManuscriptStore()

        store.setResource(ENTITY_B, [], ENTITY_B.children[2].id)

        expect(store.activeSlug).toBe(ENTITY_B.children[2].slug)
        expect(store.shotNumber).toBe(3)
    })

    it('names versions from copy_symbol and work_code instead of legacy code', () => {
        const store = useManuscriptStore()
        const main = {
            id: 'copy-main',
            title: 'الأصل',
            work_code: 'GRP-1',
            copy_symbol: 'A',
            code: 'OLD-MAIN',
            children: [],
        }
        const sibling = {
            id: 'copy-sibling',
            title: 'نسخة أخرى',
            work_code: 'GRP-1',
            copy_symbol: 'B',
            code: 'OLD-SIBLING',
            children: [],
        }
        const fallback = {
            id: 'copy-fallback',
            title: 'نسخة بلا رمز نسخة',
            work_code: 'GRP-2',
            code: 'OLD-FALLBACK',
            children: [],
        }

        store.setResource(main, [sibling, fallback])

        expect(store.allVersions.map(version => version.name)).toEqual(['A', 'B', 'GRP-2'])
    })
})
