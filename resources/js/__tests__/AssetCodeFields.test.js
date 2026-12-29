import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import DenseDataTable from '../Components/Table/DenseDataTable.vue';
import AssetTableView from '../Components/Table/AssetTableView.vue';
import {
    manuscriptsColumns,
    audiosColumns,
    videosColumns,
    sampleManuscriptsRows,
    sampleAudiosRows,
    sampleVideosRows,
} from '../Config/assetTableConfigs';

describe('AdminDashboard asset code configuration and rendering', () => {
    it('replaces legacy code columns with work_code/event_code and copy_symbol labels', () => {
        expect(manuscriptsColumns.find(col => col.key === 'work_code')).toMatchObject({ label: 'رمز المصنف' });
        expect(manuscriptsColumns.find(col => col.key === 'copy_symbol')).toMatchObject({ label: 'رمز النسخة' });
        expect(manuscriptsColumns.some(col => col.key === 'code')).toBe(false);

        expect(audiosColumns.find(col => col.key === 'event_code')).toMatchObject({ label: 'رمز الحدث' });
        expect(audiosColumns.find(col => col.key === 'copy_symbol')).toMatchObject({ label: 'رمز التسجيل' });
        expect(audiosColumns.some(col => col.key === 'code')).toBe(false);

        expect(videosColumns.find(col => col.key === 'event_code')).toMatchObject({ label: 'رمز الحدث' });
        expect(videosColumns.find(col => col.key === 'copy_symbol')).toMatchObject({ label: 'رمز التسجيل' });
        expect(videosColumns.some(col => col.key === 'code')).toBe(false);
    });

    it('uses work_code/event_code and copy_symbol in sample rows without legacy code', () => {
        expect(sampleManuscriptsRows[0]).not.toHaveProperty('code');
        expect(sampleManuscriptsRows[0].work_code).toBeTruthy();
        expect(sampleManuscriptsRows[0]).toHaveProperty('copy_symbol');

        expect(sampleAudiosRows[0]).not.toHaveProperty('code');
        expect(sampleAudiosRows[0].event_code).toBeTruthy();
        expect(sampleAudiosRows[0]).toHaveProperty('copy_symbol');

        expect(sampleVideosRows[0]).not.toHaveProperty('code');
        expect(sampleVideosRows[0].event_code).toBeTruthy();
        expect(sampleVideosRows[0]).toHaveProperty('copy_symbol');
    });

    it('renders work_code, event_code and copy_symbol cells in monospace in DenseDataTable', () => {
        const wrapper = mount(DenseDataTable, {
            props: {
                assetType: 'manuscripts',
                columns: [
                    { key: 'work_code', label: 'رمز المصنف', visible: true },
                    { key: 'copy_symbol', label: 'رمز النسخة', visible: true },
                ],
                rows: [
                    { id: 'ms-1', work_code: 'MS-KOP-01', copy_symbol: 'A1' },
                ],
            },
        });

        const codeCell = wrapper.findAll('tbody td').find(td => td.text() === 'MS-KOP-01');
        expect(codeCell).toBeTruthy();
        expect(codeCell.find('span').attributes('style')).toContain('monospace');

        const copyCell = wrapper.findAll('tbody td').find(td => td.text() === 'A1');
        expect(copyCell).toBeTruthy();
        expect(copyCell.find('span').attributes('style')).toContain('monospace');
    });

    it('uses work_code for the manuscript plates badge instead of legacy code', () => {
        const wrapper = mount(DenseDataTable, {
            props: {
                assetType: 'books',
                columns: [
                    { key: 'work_code', label: 'رمز المصنف', visible: true },
                    { key: 'files', label: 'الملفات', visible: true },
                ],
                rows: [
                    { id: 'row-1', work_code: 'MS-123', has_cover: false },
                ],
            },
        });

        expect(wrapper.text()).toContain('MS-123');
        expect(wrapper.text()).toContain('📜 لوحات');
    });

    it('renders work_code and copy_symbol on manuscript cards in AssetTableView', () => {
        const wrapper = mount(AssetTableView, {
            props: {
                assetTitle: 'المخطوطات',
                assetType: 'manuscripts',
                columns: [
                    { key: 'title', label: 'العنوان', visible: true },
                    { key: 'work_code', label: 'رمز المصنف', visible: true },
                    { key: 'copy_symbol', label: 'رمز النسخة', visible: true },
                ],
                rows: [
                    {
                        id: 'ms-1',
                        title: 'صحيح البخاري',
                        work_code: 'MS-KOP-01',
                        copy_symbol: 'A1',
                        code: 'LEGACY-MANUSCRIPT-CODE',
                    },
                ],
                initialViewMode: 'cards',
            },
        });

        const card = wrapper.find('.entity-card');
        expect(card.exists()).toBe(true);
        expect(card.text()).toContain('MS-KOP-01');
        expect(card.text()).toContain('A1');
        expect(card.text()).not.toContain('LEGACY-MANUSCRIPT-CODE');
    });

    it('renders event_code and copy_symbol on audio cards in AssetTableView', () => {
        const wrapper = mount(AssetTableView, {
            props: {
                assetTitle: 'الصوتيات',
                assetType: 'audios',
                columns: [
                    { key: 'title', label: 'العنوان', visible: true },
                    { key: 'event_code', label: 'رمز الحدث', visible: true },
                    { key: 'copy_symbol', label: 'رمز التسجيل', visible: true },
                ],
                rows: [
                    {
                        id: 'aud-1',
                        title: 'شرح كتاب التوحيد',
                        event_code: 'EVT-AUD-01',
                        copy_symbol: 'T1',
                        code: 'LEGACY-AUDIO-CODE',
                    },
                ],
                initialViewMode: 'cards',
            },
        });

        const card = wrapper.find('.entity-card');
        expect(card.exists()).toBe(true);
        expect(card.text()).toContain('EVT-AUD-01');
        expect(card.text()).toContain('T1');
        expect(card.text()).not.toContain('LEGACY-AUDIO-CODE');
    });
});
