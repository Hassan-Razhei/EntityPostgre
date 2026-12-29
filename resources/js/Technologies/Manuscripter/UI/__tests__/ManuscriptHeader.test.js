import { beforeEach, describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import ManuscriptHeader from '../ManuscriptHeader.vue'
import { useManuscriptStore } from '@/Technologies/Store/ManuscriptStore'

describe('ManuscriptHeader', () => {
    let pinia
    let store

    beforeEach(() => {
        pinia = createPinia()
        setActivePinia(pinia)
        store = useManuscriptStore()
    })

    it('shows work_code and copy_symbol instead of legacy code', () => {
        store.setResource({
            id: 'manuscript-a',
            title: 'موطأ مالك',
            work_code: 'MS-GRP-7',
            copy_symbol: 'A2',
            code: 'LEGACY-CODE',
            children: [],
        }, [])

        const wrapper = mount(ManuscriptHeader, {
            global: {
                plugins: [pinia],
            },
        })

        expect(wrapper.text()).toContain('موطأ مالك')
        expect(wrapper.text()).toContain('MS-GRP-7')
        expect(wrapper.text()).toContain('A2')
        expect(wrapper.text()).not.toContain('LEGACY-CODE')

        wrapper.unmount()
    })
})
