import type { ContentNodeType } from './studioContracts';

/** تسميات أنواع عُقد المحتوى القابلة للحفظ كأسطر في content_nodes. */
export const CONTENT_NODE_LABELS: Record<ContentNodeType, string> = {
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

/** يعيد تسمية نوع العقدة، أو "عقدة" عندما يكون النوع غير معروف. */
export function contentNodeLabel(type: string): string {
    if (Object.hasOwn(CONTENT_NODE_LABELS, type)) {
        return CONTENT_NODE_LABELS[type as ContentNodeType];
    }

    return 'عقدة';
}
