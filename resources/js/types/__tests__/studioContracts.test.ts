import { describe, expect, expectTypeOf, it } from 'vitest';
import {
    CONTENT_NODE_TYPES,
    EDITOR_NODE_TYPES,
    MATN_NODE_TYPES,
    STUDIO_CONTRACT_VERSION,
    STUDIO_LOCK_HEARTBEAT_SECONDS,
    STUDIO_LOCK_TTL_SECONDS,
    type BookChildSaveRequest,
    type ContentNodeType,
    type EditorNodeType,
    type FullViewSaveResponse,
    type LockAcquireRequest,
    type LockHeartbeatRequest,
    type LockNodeError,
    type LockReleaseRequest,
    type MatnNodeType,
    type NodeRevisionPayload,
    type SaveMode,
    type SaveNodeRequest,
    type SaveNodeResponse,
    type StudioLockConflict,
    type StudioLockPayload,
} from '../studioContracts';

const EXPECTED_CONTENT_NODE_TYPES = [
    'sub-book',
    'volume',
    'part',
    'bab',
    'chapter',
    'folio',
    'page',
    'segment',
    'scene',
];

const EXPECTED_EDITOR_NODE_TYPES = [
    'section',
    'qism',
    'masalah',
    'paragraph',
    'page_break_anchor',
    'quranic_verse',
    'hadith',
    'athar',
    'heritage_poetry',
    'scientific_footnote',
    'blockquote',
    'isnad_chain',
    'segment_link',
    'cross_entity_link',
    'matn',
    'sharh',
    'hashiyah',
    'taqrir',
];

const EXPECTED_MATN_NODE_TYPES = [
    'sub-book',
    'bab',
    'fasl',
    'matn_sentence',
    'matn_bayt',
];

describe('Studio contract constants', () => {
    it('freezes the contract version at 1.0.0', () => {
        expect(STUDIO_CONTRACT_VERSION).toBe('1.0.0');
        expectTypeOf(STUDIO_CONTRACT_VERSION).toEqualTypeOf<'1.0.0'>();
    });

    it('freezes the lock TTL and heartbeat at 45 and 30 seconds', () => {
        expect(STUDIO_LOCK_TTL_SECONDS).toBe(45);
        expect(STUDIO_LOCK_HEARTBEAT_SECONDS).toBe(30);
        expectTypeOf(STUDIO_LOCK_TTL_SECONDS).toEqualTypeOf<45>();
        expectTypeOf(STUDIO_LOCK_HEARTBEAT_SECONDS).toEqualTypeOf<30>();
    });
});

describe('Studio node type arrays', () => {
    it('matches the ContentNodeType enum values exactly', () => {
        expect(CONTENT_NODE_TYPES).toEqual(EXPECTED_CONTENT_NODE_TYPES);
    });

    it('matches the EditorNodeType enum values exactly', () => {
        expect(EDITOR_NODE_TYPES).toEqual(EXPECTED_EDITOR_NODE_TYPES);
    });

    it('matches the MatnNodeType enum values exactly', () => {
        expect(MATN_NODE_TYPES).toEqual(EXPECTED_MATN_NODE_TYPES);
    });

    it('contains no duplicate node types in any array', () => {
        for (const nodeTypes of [CONTENT_NODE_TYPES, EDITOR_NODE_TYPES, MATN_NODE_TYPES]) {
            expect(new Set(nodeTypes).size).toBe(nodeTypes.length);
        }
    });
});

describe('Studio contract types', () => {
    it('derives the node type unions from the frozen arrays', () => {
        expectTypeOf<ContentNodeType>().toEqualTypeOf<(typeof CONTENT_NODE_TYPES)[number]>();
        expectTypeOf<EditorNodeType>().toEqualTypeOf<(typeof EDITOR_NODE_TYPES)[number]>();
        expectTypeOf<MatnNodeType>().toEqualTypeOf<(typeof MATN_NODE_TYPES)[number]>();
    });

    it('restricts save modes to autosave and milestone', () => {
        expectTypeOf<SaveMode>().toEqualTypeOf<'autosave' | 'milestone'>();
    });

    it('restricts conflict and lock-node error codes', () => {
        expectTypeOf<StudioLockConflict['code']>().toEqualTypeOf<'lock_conflict'>();
        expectTypeOf<LockNodeError['code']>().toEqualTypeOf<'lock_node_required' | 'lock_node_mismatch'>();
    });
});

describe('Studio lock payload shapes', () => {
    it('keeps the successful payload and conflict shapes stable', () => {
        const payload: StudioLockPayload = {
            lock_token: 'token',
            expires_at: '2026-12-07T12:00:45+00:00',
            heartbeat_interval: STUDIO_LOCK_HEARTBEAT_SECONDS,
        };

        const conflict: StudioLockConflict = {
            message: 'القفل محجوز لمستخدم آخر',
            code: 'lock_conflict',
            locked_by: 'user-uuid',
            expires_at: '2026-12-07T12:00:45+00:00',
        };

        expect(Object.keys(payload).sort()).toEqual(['expires_at', 'heartbeat_interval', 'lock_token']);
        expect(payload.heartbeat_interval).toBe(30);
        expect(Object.keys(conflict).sort()).toEqual(['code', 'expires_at', 'locked_by', 'message']);
        expect(conflict.code).toBe('lock_conflict');
    });

    it('keeps the acquire, heartbeat, and release request shapes stable', () => {
        const acquire: LockAcquireRequest = { node_id: 'node-uuid' };
        const heartbeat: LockHeartbeatRequest = { lock_token: 'token' };
        const release: LockReleaseRequest = { lock_token: 'token' };

        expect(acquire).toEqual({ node_id: 'node-uuid' });
        expect(heartbeat).toEqual({ lock_token: 'token' });
        expect(release).toEqual({ lock_token: 'token' });
    });
});

describe('Studio save payload shapes', () => {
    const revision: NodeRevisionPayload = {
        id: 'revision-uuid',
        node_type: 'content_node',
        node_id: 'node-uuid',
        version_number: 1,
        content_hash: 'a'.repeat(64),
        title: 'فصل تجريبي',
        content_html: '<p>نص</p>',
        content_json: { type: 'doc' },
        plain_text: 'نص',
        word_count: 1,
        char_count: 2,
        change_summary: 'نقطة حفظ',
        created_by: 'user-uuid',
        created_at: '2026-12-07T12:00:00+00:00',
    };

    it('accepts every documented save request field', () => {
        const request: SaveNodeRequest = {
            child_id: 'child-uuid',
            title: 'عنوان',
            lock_token: 'token',
            lock_node_id: 'node-uuid',
            save_mode: 'milestone',
            summary: 'ملخص',
            change_summary: 'ملخص التغيير',
            content: { html: '<p>نص</p>', json: { type: 'doc' }, text: 'نص' },
            html_content: '<p>نص</p>',
            json_content: { type: 'doc' },
            plain_text: 'نص',
            segments: [{ id: 'segment-uuid', title: 'فصل', json: { type: 'doc' } }],
            base_content_hashes: { 'segment-uuid': 'a'.repeat(64) },
        };

        expect(request.save_mode).toBe('milestone');
        expect(request.content).toEqual({ html: '<p>نص</p>', json: { type: 'doc' }, text: 'نص' });
        expect(request.html_content).toBe('<p>نص</p>');
        expect(request.json_content).toEqual({ type: 'doc' });
        expect(request.segments).toEqual([{ id: 'segment-uuid', title: 'فصل', json: { type: 'doc' } }]);
        expect(request.base_content_hashes).toEqual({ 'segment-uuid': 'a'.repeat(64) });
        expectTypeOf<SaveNodeRequest>().not.toHaveProperty('content_blocks');
        expectTypeOf<SaveNodeRequest>().not.toHaveProperty('content_html');
        expectTypeOf<SaveNodeRequest>().not.toHaveProperty('content_json');
    });

    it('keeps content_blocks exclusive to the book-children save request', () => {
        const request: BookChildSaveRequest = {
            content_blocks: [],
            content_html: '<p>نص</p>',
            plain_text: 'نص',
            title: 'عنوان',
            summary: 'ملخص',
            change_summary: 'ملخص التغيير',
            lock_token: 'token',
            save_mode: 'autosave',
        };

        expect(request.content_blocks).toEqual([]);
        expect(Object.keys(request).sort()).toEqual([
            'change_summary',
            'content_blocks',
            'content_html',
            'lock_token',
            'plain_text',
            'save_mode',
            'summary',
            'title',
        ]);
        expectTypeOf<BookChildSaveRequest>().toHaveProperty('content_blocks');
    });

    it('keeps the revision payload keys stable', () => {
        expect(Object.keys(revision).sort()).toEqual([
            'change_summary',
            'char_count',
            'content_hash',
            'content_html',
            'content_json',
            'created_at',
            'created_by',
            'id',
            'node_id',
            'node_type',
            'plain_text',
            'title',
            'version_number',
            'word_count',
        ]);
    });

    it('keeps the single-node and full-view response shapes stable', () => {
        const single: SaveNodeResponse = {
            message: 'تم الحفظ بنجاح',
            last_saved: '2026-12-07T12:00:00+00:00',
            revision,
        };

        const full: FullViewSaveResponse = {
            message: 'تم الحفظ بنجاح',
            updated_count: 2,
            last_saved: '2026-12-07T12:00:00+00:00',
            revisions: [revision],
        };

        const withoutUpdatedCount: FullViewSaveResponse = {
            message: 'No segments found to update',
            last_saved: '2026-12-07T12:00:00+00:00',
        };

        expect(single.revision?.version_number).toBe(1);
        expect(full.updated_count).toBe(2);
        expect(full.revisions).toHaveLength(1);
        expect(withoutUpdatedCount.updated_count).toBeUndefined();
        expectTypeOf<FullViewSaveResponse['updated_count']>().toEqualTypeOf<number | undefined>();
    });

    it('keeps both lock-node error codes stable', () => {
        const required: LockNodeError = { message: 'lock_node_id مطلوب', code: 'lock_node_required' };
        const mismatch: LockNodeError = { message: 'lock_node_id غير مطابق', code: 'lock_node_mismatch' };

        expect([required.code, mismatch.code]).toEqual(['lock_node_required', 'lock_node_mismatch']);
    });
});
