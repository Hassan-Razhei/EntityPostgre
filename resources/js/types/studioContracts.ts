/**
 * عقود أنواع وواجهات الاستوديو المجمّدة — الإصدار 1.0.0.
 *
 * المرجع الحاكم: ADR-005 وADR-009 وADR-013 و3.8 و4.5.1 من دستور قاعدة البيانات.
 * هذا الملف يجمّد العقود فقط، ولا يغيّر أي سلوك.
 */

export const STUDIO_CONTRACT_VERSION = '1.0.0' as const;

/** أنواع العُقد القابلة للحفظ كأسطر في content_nodes حصراً. */
export const CONTENT_NODE_TYPES = [
    'sub-book',
    'volume',
    'part',
    'bab',
    'chapter',
    'folio',
    'page',
    'segment',
    'scene',
] as const;

/** أنواع عُقد المحرر التي تعيش داخل content_json حصراً. */
export const EDITOR_NODE_TYPES = [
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
] as const;

/** أنواع عُقد المتون التأسيسية القابلة للحفظ كأسطر في matn_nodes حصراً. */
export const MATN_NODE_TYPES = [
    'sub-book',
    'bab',
    'fasl',
    'matn_sentence',
    'matn_bayt',
] as const;

export type ContentNodeType = (typeof CONTENT_NODE_TYPES)[number];

export type EditorNodeType = (typeof EDITOR_NODE_TYPES)[number];

export type MatnNodeType = (typeof MATN_NODE_TYPES)[number];

export type SaveMode = 'autosave' | 'milestone';

/** مدة صلاحية قفل الاستوديو بالثواني. */
export const STUDIO_LOCK_TTL_SECONDS = 45 as const;

/** الفاصل الزمني لنبضة تجديد قفل الاستوديو بالثواني. */
export const STUDIO_LOCK_HEARTBEAT_SECONDS = 30 as const;

/** حمولة القفل الناجحة، ويعاد إرسالها عند كل نبضة. */
export interface StudioLockPayload {
    lock_token: string;
    expires_at: string;
    heartbeat_interval: number;
}

/** استجابة تعارض القفل (HTTP 423). */
export interface StudioLockConflict {
    message: string;
    code: 'lock_conflict';
    locked_by: string | null;
    expires_at: string | null;
}

export interface LockAcquireRequest {
    node_id: string;
}

export interface LockHeartbeatRequest {
    lock_token: string;
}

export interface LockReleaseRequest {
    lock_token: string;
}

/**
 * حمولة حفظ عقدة واحدة أو العرض الكامل عبر مسارات /studio.
 *
 * أسماء الحقول هنا مطابقة لما يُرسل على السلك: الواجهة ترسل html_content
 * وjson_content، والخادم يقرأهما ثم يحوّلهما داخلياً إلى content_html
 * وcontent_json قبل تمريرهما إلى NodeSaveService. لذلك لا تُعرّف
 * content_html/content_json في هذا العقد.
 *
 * lock_node_id يخص العرض الكامل فقط، ولا يُفحص إلا عند تمرير lock_token؛
 * تمريره وحده دون lock_token يُتجاهل في B4. وsegments/base_content_hashes
 * يُرسلان في حفظ العرض الكامل فقط.
 */
export interface SaveNodeRequest {
    child_id?: string;
    title?: string;
    lock_token?: string;
    lock_node_id?: string;
    save_mode?: SaveMode;
    summary?: string;
    change_summary?: string;
    content?: string | { html?: string; json?: unknown; text?: string };
    html_content?: string;
    /** يُرسل إلى الخادم كـ json_content؛ قاعدة التحقق تقبل array فقط. */
    json_content?: unknown[] | Record<string, unknown> | null;
    plain_text?: string;
    segments?: Array<{ id: string; title?: string; json?: unknown }>;
    base_content_hashes?: Record<string, string>;
}

/**
 * حمولة POST /api/book-children/{id}/save حصراً.
 *
 * content_blocks ليس حقلاً في عقد /studio، ويُطبع في هذا المسار داخلياً
 * إلى content_json قبل تمريره إلى NodeSaveService.
 */
export interface BookChildSaveRequest {
    content_blocks?: unknown[] | null;
    content_html?: string | null;
    plain_text?: string | null;
    title?: string;
    summary?: string;
    change_summary?: string;
    lock_token?: string;
    save_mode?: SaveMode;
}

/** لقطة مراجعة كبرى كما تُرجعها واجهة الحفظ. */
export interface NodeRevisionPayload {
    id: string;
    node_type: string;
    node_id: string;
    version_number: number;
    content_hash: string;
    title: string;
    content_html: string | null;
    content_json: unknown;
    plain_text: string | null;
    word_count: number;
    char_count: number;
    change_summary: string | null;
    created_by: string | null;
    created_at: string;
}

/** استجابة حفظ عقدة واحدة. */
export interface SaveNodeResponse {
    message: string;
    last_saved: string;
    revision?: NodeRevisionPayload;
}

/** استجابة حفظ العرض الكامل. updated_count غائب في استجابة "No segments". */
export interface FullViewSaveResponse {
    message: string;
    updated_count?: number;
    last_saved: string;
    revisions?: NodeRevisionPayload[];
}

/** خطأ ربط قفل العرض الكامل بالعقدة (HTTP 422). */
export interface LockNodeError {
    message: string;
    code: 'lock_node_required' | 'lock_node_mismatch';
}
