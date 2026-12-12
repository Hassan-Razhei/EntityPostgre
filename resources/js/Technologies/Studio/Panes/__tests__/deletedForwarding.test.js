import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import ReferencePane from '../ReferencePane.vue'
import EditorPane from '../EditorPane.vue'
import EditorClient from '../../../Editor/EditorClient.vue'

const DELETED_SEGMENT = { id: 'seg-1', slug: 'seg-1', title: 'مقطع' }

describe('Studio pane deleted forwarding', () => {
    it('forwards deleted from PlayerClient through ReferencePane', () => {
        const wrapper = mount(ReferencePane, {
            props: {
                type: 'video',
                entity: { id: 'entity-1', slug: 'clip', title: 'clip' },
            },
            global: {
                stubs: {
                    ManuscriptClient: { name: 'ManuscriptClient', template: '<div />' },
                    PlayerClient: { name: 'PlayerClient', template: '<div />' },
                },
            },
        })

        wrapper.findComponent({ name: 'PlayerClient' }).vm.$emit('deleted', DELETED_SEGMENT)

        expect(wrapper.emitted('deleted')).toHaveLength(1)
        expect(wrapper.emitted('deleted')[0][0]).toEqual(DELETED_SEGMENT)
    })

    it('forwards deleted from EditorClient through EditorPane', () => {
        const wrapper = mount(EditorPane, {
            global: {
                stubs: {
                    EditorClient: { name: 'EditorClient', template: '<div />' },
                },
            },
        })

        wrapper.findComponent({ name: 'EditorClient' }).vm.$emit('deleted', DELETED_SEGMENT)

        expect(wrapper.emitted('deleted')).toHaveLength(1)
        expect(wrapper.emitted('deleted')[0][0]).toEqual(DELETED_SEGMENT)
    })

    it('forwards deleted from ReferencePane through EditorClient', () => {
        const pinia = createPinia()
        setActivePinia(pinia)

        const wrapper = mount(EditorClient, {
            props: {
                type: 'video',
                mediaEntity: { id: 'entity-1', slug: 'clip', title: 'clip' },
            },
            global: {
                plugins: [pinia],
                stubs: {
                    ReferencePane: { name: 'ReferencePane', template: '<div />' },
                    TiptapEditor: { name: 'TiptapEditor', template: '<div />' },
                    EditorToolbar: { name: 'EditorToolbar', template: '<div />' },
                    FootnoteEditor: { name: 'FootnoteEditor', template: '<div />' },
                },
            },
        })

        wrapper.findComponent({ name: 'ReferencePane' }).vm.$emit('deleted', DELETED_SEGMENT)

        expect(wrapper.emitted('deleted')).toHaveLength(1)
        expect(wrapper.emitted('deleted')[0][0]).toEqual(DELETED_SEGMENT)

        wrapper.unmount()
    })
})
