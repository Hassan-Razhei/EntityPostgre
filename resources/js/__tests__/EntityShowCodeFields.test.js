import { beforeEach, describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import * as inertia from '@inertiajs/vue3';
import ManuscriptShow from '../Pages/Manuscripts/Show.vue';
import AudioShow from '../Pages/Audios/Show.vue';
import VideoShow from '../Pages/Videos/Show.vue';

const layoutStub = {
    template: '<div><slot name="header" /><slot /></div>',
};

const mountShow = (component, props) => mount(component, {
    props,
    global: {
        stubs: {
            AuthenticatedLayout: layoutStub,
            Card: { template: '<div><slot /></div>' },
            Badge: { template: '<span><slot /></span>' },
            PrimaryButton: { template: '<button><slot /></button>' },
        },
    },
});

describe('Entity Show pages display work_code/event_code and copy_symbol', () => {
    beforeEach(() => {
        vi.mocked(inertia.usePage).mockReturnValue({
            props: {
                auth: {
                    user: {
                        id: 1,
                        name: 'المدير العام',
                        role: 'super_admin',
                        can: {
                            access_studio: true,
                            curate_metadata: true,
                        },
                    },
                },
            },
        });
    });

    it('renders manuscript work_code and copy_symbol with sibling copy symbols', () => {
        const wrapper = mountShow(ManuscriptShow, {
            manuscript: {
                id: 'ms-1',
                slug: 'sahih-bukhari',
                title: 'صحيح البخاري',
                formatted_serial_number: '#20101',
                work_code: 'MS_GROUP_01',
                copy_symbol: 'A2',
                authors: [],
                categories: [],
                tags: [],
                versions: [],
                created_at: '2026-01-01T00:00:00Z',
            },
            siblings: [
                {
                    id: 'ms-2',
                    slug: 'sahih-bukhari-copy-2',
                    title: 'نسخة أخرى',
                    work_code: 'MS_GROUP_01',
                    copy_symbol: 'B1',
                    catalog_number: 'MS-999',
                },
            ],
        });

        const text = wrapper.text();
        expect(text).toContain('رمز المصنف');
        expect(text).toContain('MS_GROUP_01');
        expect(text).toContain('رمز النسخة');
        expect(text).toContain('A2');
        expect(text).toContain('B1');
    });

    it('renders audio event_code and copy_symbol', () => {
        const wrapper = mountShow(AudioShow, {
            audio: {
                id: 'aud-1',
                slug: 'sharh-tawhid',
                title: 'شرح كتاب التوحيد',
                formatted_serial_number: '#30101',
                event_code: 'EVT_AUD_01',
                copy_symbol: 'T1',
                duration: 3600,
                authors: [],
                categories: [],
                tags: [],
                versions: [],
                created_at: '2026-01-01T00:00:00Z',
                updated_at: '2026-01-02T00:00:00Z',
            },
            siblings: [],
        });

        const text = wrapper.text();
        expect(text).toContain('رمز الحدث');
        expect(text).toContain('EVT_AUD_01');
        expect(text).toContain('رمز التسجيل');
        expect(text).toContain('T1');
    });

    it('renders video event_code and copy_symbol', () => {
        const wrapper = mountShow(VideoShow, {
            video: {
                id: 'vid-1',
                slug: 'manuscripts-seminar',
                title: 'ندوة فهارس المخطوطات',
                formatted_serial_number: '#40101',
                event_code: 'EVT_VID_01',
                copy_symbol: 'V1',
                duration: 120,
                authors: [],
                categories: [],
                tags: [],
                comments: [],
                versions: [],
                created_at: '2026-01-01T00:00:00Z',
                updated_at: '2026-01-02T00:00:00Z',
            },
            siblings: [],
        });

        const text = wrapper.text();
        expect(text).toContain('رمز الحدث');
        expect(text).toContain('EVT_VID_01');
        expect(text).toContain('رمز التسجيل');
        expect(text).toContain('V1');
    });
});
