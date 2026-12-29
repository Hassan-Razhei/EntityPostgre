import { beforeEach, describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import { nextTick } from 'vue';

const inertiaMock = vi.hoisted(() => ({
    forms: [],
    post: vi.fn(),
}));

vi.mock('@inertiajs/vue3', async () => {
    const { reactive } = await import('vue');

    return {
        Head: { template: '<div />' },
        Link: { template: '<a><slot /></a>' },
        usePage: () => ({ props: {} }),
        useForm: (data) => {
            const form = reactive({
                ...data,
                errors: {},
                processing: false,
                progress: null,
                post: inertiaMock.post,
            });

            inertiaMock.forms.push(form);

            return form;
        },
    };
});

import ManuscriptsCreate from '../Pages/Manuscripts/Create.vue';
import ManuscriptsEdit from '../Pages/Manuscripts/Edit.vue';
import AudiosCreate from '../Pages/Audios/Create.vue';
import AudiosEdit from '../Pages/Audios/Edit.vue';
import VideosCreate from '../Pages/Videos/Create.vue';
import VideosEdit from '../Pages/Videos/Edit.vue';

const layoutStub = {
    template: '<div><slot name="header" /><slot /></div>',
};

const mountPage = (component, props = {}) => mount(component, {
    props,
    global: {
        stubs: {
            AuthenticatedLayout: layoutStub,
        },
    },
});

const expectCodeFields = (wrapper, codeKey, codeLabel, copyLabel) => {
    const codeInput = wrapper.find(`#${codeKey}`);
    expect(codeInput.exists()).toBe(true);
    expect(codeInput.attributes('maxlength')).toBe('50');
    expect(wrapper.find(`label[for="${codeKey}"]`).text()).toContain(codeLabel);

    const copyInput = wrapper.find('#copy_symbol');
    expect(copyInput.exists()).toBe(true);
    expect(copyInput.attributes('maxlength')).toBe('20');
    expect(wrapper.find('label[for="copy_symbol"]').text()).toContain(copyLabel);

    expect(wrapper.find('#code').exists()).toBe(false);
    expect(wrapper.text()).not.toContain('كود العمل');
};

const submitWithNewFields = async (wrapper, form, codeKey, codeValue, copyValue, expectedUrl) => {
    await wrapper.find(`#${codeKey}`).setValue(codeValue);
    await wrapper.find('#copy_symbol').setValue(copyValue);
    await wrapper.find('form').trigger('submit');

    expect(inertiaMock.post).toHaveBeenCalledWith(expectedUrl);
    expect(form[codeKey]).toBe(codeValue);
    expect(form.copy_symbol).toBe(copyValue);
    expect('code' in form).toBe(false);
};

const expectFieldErrors = async (wrapper, form, codeKey, codeError) => {
    form.errors = {
        [codeKey]: codeError,
        copy_symbol: 'رمز النسخة مطلوب',
    };
    await nextTick();

    expect(wrapper.text()).toContain(codeError);
    expect(wrapper.text()).toContain('رمز النسخة مطلوب');
};

describe('Entity Create/Edit code fields (work_code/event_code + copy_symbol)', () => {
    beforeEach(() => {
        inertiaMock.forms.length = 0;
        inertiaMock.post.mockReset();
    });

    describe('Manuscripts', () => {
        it('uses work_code and copy_symbol fields in Create with maxlength and no legacy code field', async () => {
            const wrapper = mountPage(ManuscriptsCreate, {
                authors: [],
                publishers: [],
                categories: [],
            });

            expectCodeFields(wrapper, 'work_code', 'رمز المصنف', 'رمز النسخة');

            const form = inertiaMock.forms[0];
            expect(form.work_code).toBe('');
            expect(form.copy_symbol).toBe('');
            expect('code' in form).toBe(false);

            await submitWithNewFields(wrapper, form, 'work_code', 'MS_GROUP_1', 'A2', 'http://localhost/manuscripts.store');

            await expectFieldErrors(wrapper, form, 'work_code', 'رمز المصنف مطلوب');
        });

        it('hydrates work_code and copy_symbol from props in Edit', async () => {
            const wrapper = mountPage(ManuscriptsEdit, {
                manuscript: {
                    id: 'ms-1',
                    slug: 'ms-1',
                    title: 'صحيح البخاري',
                    work_code: 'MS_GROUP_7',
                    copy_symbol: 'B2',
                    authors: [],
                    versions: [],
                },
                authors: [],
                publishers: [],
                categories: [],
            });

            expectCodeFields(wrapper, 'work_code', 'رمز المصنف', 'رمز النسخة');
            expect(wrapper.find('#work_code').element.value).toBe('MS_GROUP_7');
            expect(wrapper.find('#copy_symbol').element.value).toBe('B2');

            const form = inertiaMock.forms[0];
            await submitWithNewFields(wrapper, form, 'work_code', 'MS_GROUP_8', 'C3', 'http://localhost/manuscripts.update');
        });
    });

    describe('Audios', () => {
        it('uses event_code and copy_symbol fields in Create with maxlength and no legacy code field', async () => {
            const wrapper = mountPage(AudiosCreate, {
                authors: [],
                publishers: [],
                categories: [],
            });

            expectCodeFields(wrapper, 'event_code', 'رمز الحدث', 'رمز التسجيل');

            const form = inertiaMock.forms[0];
            expect(form.event_code).toBe('');
            expect(form.copy_symbol).toBe('');
            expect('code' in form).toBe(false);

            await submitWithNewFields(wrapper, form, 'event_code', 'EVT_AUD_1', 'T2', 'http://localhost/audios.store');

            await expectFieldErrors(wrapper, form, 'event_code', 'رمز الحدث مطلوب');
        });

        it('hydrates event_code and copy_symbol from props in Edit', async () => {
            const wrapper = mountPage(AudiosEdit, {
                audio: {
                    id: 'aud-1',
                    slug: 'aud-1',
                    title: 'شرح كتاب التوحيد',
                    event_code: 'EVT_AUD_7',
                    copy_symbol: 'T2',
                    authors: [],
                    versions: [],
                },
                authors: [],
                publishers: [],
                categories: [],
            });

            expectCodeFields(wrapper, 'event_code', 'رمز الحدث', 'رمز التسجيل');
            expect(wrapper.find('#event_code').element.value).toBe('EVT_AUD_7');
            expect(wrapper.find('#copy_symbol').element.value).toBe('T2');

            const form = inertiaMock.forms[0];
            await submitWithNewFields(wrapper, form, 'event_code', 'EVT_AUD_8', 'T3', 'http://localhost/audios.update');
        });
    });

    describe('Videos', () => {
        it('uses event_code and copy_symbol fields in Create with maxlength and no legacy code field', async () => {
            const wrapper = mountPage(VideosCreate, {
                authors: [],
                publishers: [],
                categories: [],
            });

            expectCodeFields(wrapper, 'event_code', 'رمز الحدث', 'رمز التسجيل');

            const form = inertiaMock.forms[0];
            expect(form.event_code).toBe('');
            expect(form.copy_symbol).toBe('');
            expect('code' in form).toBe(false);

            await submitWithNewFields(wrapper, form, 'event_code', 'EVT_VID_1', 'V2', 'http://localhost/videos.store');

            await expectFieldErrors(wrapper, form, 'event_code', 'رمز الحدث مطلوب');
        });

        it('hydrates event_code and copy_symbol from props in Edit', async () => {
            const wrapper = mountPage(VideosEdit, {
                video: {
                    id: 'vid-1',
                    slug: 'vid-1',
                    title: 'ندوة فهارس المخطوطات',
                    event_code: 'EVT_VID_7',
                    copy_symbol: 'V2',
                    authors: [],
                    versions: [],
                },
                authors: [],
                publishers: [],
                categories: [],
            });

            expectCodeFields(wrapper, 'event_code', 'رمز الحدث', 'رمز التسجيل');
            expect(wrapper.find('#event_code').element.value).toBe('EVT_VID_7');
            expect(wrapper.find('#copy_symbol').element.value).toBe('V2');

            const form = inertiaMock.forms[0];
            await submitWithNewFields(wrapper, form, 'event_code', 'EVT_VID_8', 'V3', 'http://localhost/videos.update');
        });
    });
});
