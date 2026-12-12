export const FOOTNOTE_TYPES = {
    TAHQIQ: 'tahqiq',
    SHARH: 'sharh',
    TAKHRIJ: 'takhrij',
    COMMENT: 'comment'
};

export const FOOTNOTE_TYPE_VALUES = Object.values(FOOTNOTE_TYPES);

export const FOOTNOTE_LABELS = {
    [FOOTNOTE_TYPES.TAHQIQ]: 'تحقيق',
    [FOOTNOTE_TYPES.SHARH]: 'شرح',
    [FOOTNOTE_TYPES.TAKHRIJ]: 'تخريج',
    [FOOTNOTE_TYPES.COMMENT]: 'تعليق'
};

const LEGACY_TYPE_MAP = {
    normal: FOOTNOTE_TYPES.COMMENT,
    scholarly: FOOTNOTE_TYPES.TAHQIQ
};

/**
 * Normalize persisted/legacy footnote type values to the current vocabulary.
 */
export function normalizeFootnoteType(type) {
    const value = String(type || '').trim();

    if (FOOTNOTE_TYPE_VALUES.includes(value)) {
        return value;
    }

    return LEGACY_TYPE_MAP[value] || FOOTNOTE_TYPES.COMMENT;
}
