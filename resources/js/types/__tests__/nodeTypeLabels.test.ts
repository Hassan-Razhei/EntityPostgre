import { describe, expect, it } from 'vitest';
import { CONTENT_NODE_LABELS, contentNodeLabel } from '../nodeTypeLabels';

const EXPECTED_LABELS = {
    'sub-book': 'كتاب فرعي',
    'volume': 'مجلد',
    'part': 'جزء',
    'bab': 'باب',
    'chapter': 'فصل',
    'folio': 'ورقة',
    'page': 'صفحة',
    'segment': 'مقطع',
    'scene': 'مشهد',
};

describe('content node labels', () => {
    it('labels every content node type correctly', () => {
        for (const [type, label] of Object.entries(EXPECTED_LABELS)) {
            expect(contentNodeLabel(type)).toBe(label);
        }
    });

    it('exposes exactly the nine content node types in the map', () => {
        expect(CONTENT_NODE_LABELS).toEqual(EXPECTED_LABELS);
    });

    it('falls back to عقدة for unknown types', () => {
        expect(contentNodeLabel('unknown-node-type')).toBe('عقدة');
        expect(contentNodeLabel('')).toBe('عقدة');
    });

    it('does not contain masala, section, or prologue in the map', () => {
        for (const editorType of ['masala', 'section', 'prologue']) {
            expect(CONTENT_NODE_LABELS).not.toHaveProperty(editorType);
        }
    });
});
