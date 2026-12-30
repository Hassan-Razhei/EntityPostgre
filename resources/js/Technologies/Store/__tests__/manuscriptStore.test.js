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

    it('prefers copy_symbol then original_title then catalog_number and work_code', () => {
        const store = useManuscriptStore()
        const main = {
            id: 'main',
            title: 'العنوان',
            original_title: '  الأصل  ',
            catalog_number: 'CAT-1',
            work_code: 'GRP-1',
            children: [],
        }
        const sibling = {
            id: 'sibling',
            title: 'نسخة',
            original_title: '  عنوان النسخة  ',
            catalog_number: 'CAT-2',
            work_code: 'GRP-1',
            children: [],
        }
        const catalogOnly = {
            id: 'catalog-only',
            title: 'نسخة ثالثة',
            catalog_number: 'CAT-3',
            work_code: 'GRP-1',
            children: [],
        }
        const symbol = {
            id: 'symbol',
            title: 'نسخة رابعة',
            original_title: 'عنوان',
            copy_symbol: '  C1  ',
            catalog_number: 'CAT-4',
            work_code: 'GRP-1',
            children: [],
        }

        store.setResource(main, [sibling, catalogOnly, symbol])

        expect(store.allVersions.map(version => version.name)).toEqual([
            'الأصل',
            'عنوان النسخة',
            'CAT-3',
            'C1',
        ])
    })

    it('disambiguates duplicate version labels with the title and then a counter', () => {
        const store = useManuscriptStore()
        const main = {
            id: 'main',
            title: 'نسخة أولى',
            copy_symbol: 'A',
            children: [],
        }
        const siblingWithDifferentTitle = {
            id: 'sibling-1',
            title: 'نسخة ثانية',
            copy_symbol: 'A',
            children: [],
        }
        const siblingSameTitle = {
            id: 'sibling-2',
            title: 'نسخة ثالثة',
            copy_symbol: 'B',
            children: [],
        }
        const siblingSameTitleAgain = {
            id: 'sibling-3',
            title: 'نسخة ثالثة',
            copy_symbol: 'B',
            children: [],
        }

        store.setResource(main, [siblingWithDifferentTitle, siblingSameTitle, siblingSameTitleAgain])

        expect(store.allVersions.map(version => version.name)).toEqual([
            'A (نسخة أولى)',
            'A (نسخة ثانية)',
            'B (نسخة ثالثة)',
            'B (نسخة ثالثة) #2',
        ])
    })

describe('manuscriptStore compare mode shots', () => {
    beforeEach(() => {
        setActivePinia(createPinia())
    })

    const makeVersion = (id, pageCount) => ({
        id,
        title: id,
        children: Array.from({ length: pageCount }, (_, index) => ({
            id: `${id}-page-${index + 1}`,
            slug: `${id}-slug-${index + 1}`,
        })),
    })

    it('initializes a shot per selected version, preserving saved shots and clamping to each copy page count', () => {
        const store = useManuscriptStore()
        const main = makeVersion('main', 4)
        const siblingShort = makeVersion('short', 2)
        const siblingLong = makeVersion('long', 5)

        store.setResource(main, [siblingShort, siblingLong])
        store.setShot(4)
        store.versionShots = { [siblingLong.id]: 1 }

        store.setCompareMode(true)

        expect(store.versionShots[main.id]).toBe(4)
        expect(store.versionShots[siblingShort.id]).toBe(2)
        expect(store.versionShots[siblingLong.id]).toBe(1)
    })

    it('initializes a version shot when it is added later in compare mode', () => {
        const store = useManuscriptStore()
        const main = makeVersion('main', 3)
        const siblingA = makeVersion('sibling-a', 2)
        const siblingB = makeVersion('sibling-b', 1)

        store.setResource(main, [siblingA, siblingB])
        store.setShot(3)
        store.setCompareMode(true)
        store.toggleVersionSelection(siblingB.id)

        expect(store.versionShots[siblingB.id]).toBe(1)
    })

    it('restores the kept version shot when leaving compare mode and clears compare shots', () => {
        const store = useManuscriptStore()
        const main = makeVersion('main', 4)
        const sibling = makeVersion('sibling', 3)

        store.setResource(main, [sibling])
        store.setShot(2)
        store.setCompareMode(true)
        store.setVersionShot(main.id, 1)
        store.setVersionShot(sibling.id, 3)

        store.toggleVersionSelection(main.id)
        expect(store.selectedVersionIds).toEqual([sibling.id])

        store.setCompareMode(false)

        expect(store.isCompareMode).toBe(false)
        expect(store.selectedVersionIds).toEqual([sibling.id])
        expect(store.shotNumber).toBe(3)
        expect(store.versionShots).toEqual({})
    })

    it('clamps the fallback shot to the kept version pages when leaving compare without a stored shot', () => {
        const store = useManuscriptStore()
        const main = makeVersion('main', 4)
        const sibling = makeVersion('sibling', 2)

        store.setResource(main, [sibling])
        store.setShot(4)
        store.setCompareMode(true)
        store.selectedVersionIds = [sibling.id]
        store.versionShots = {}

        store.setCompareMode(false)

        expect(store.selectedVersionIds).toEqual([sibling.id])
        expect(store.shotNumber).toBe(2)
    })
})
})
