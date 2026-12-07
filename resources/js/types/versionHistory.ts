/**
 * أنواع محلية لواجهة سجل النسخ في الاستوديو.
 *
 * هذه الأنواع تصف حمولات مساري المعاينة والاسترجاع فقط،
 * ولا تعيد تعريف عقد Studio المجمد في studioContracts.ts.
 */

/** ملخص مراجعة كما يصل ضمن contentVersions، بلا حقول محتوى كاملة. */
export interface VersionSummary {
    version_number: number;
    created_at: string;
    change_summary: string | null;
    title: string;
    word_count: number;
    char_count: number;
    content_hash: string;
}

/** استجابة معاينة نسخة محددة برقمها المستقر. */
export interface VersionPreview {
    version_number: number;
    created_at: string;
    change_summary: string | null;
    title: string;
    content_html: string | null;
    content_json: unknown;
    plain_text: string | null;
    word_count: number;
    char_count: number;
    content_hash: string;
}

/** استجابة استرجاع ناجح لنسخة محددة. */
export interface VersionRestoreResponse {
    message: string;
    restored_content: string | null;
    version_number: number;
}
