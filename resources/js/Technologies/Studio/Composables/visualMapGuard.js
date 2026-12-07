import { CONTENT_NODE_TYPES } from '@/types/studioContracts'

const ALLOWED_CONTENT_NODE_TYPES = new Set(CONTENT_NODE_TYPES)

/**
 * يتحقق أن النوع من أنواع صفوف DB المصرّح بها في عقد الاستوديو حصراً.
 *
 * @param {unknown} type
 * @returns {boolean}
 */
export function isAllowedContentNodeType(type) {
    return ALLOWED_CONTENT_NODE_TYPES.has(type)
}

/**
 * يرشّح visual_map القادم من الباكند ويُبقي مفاتيح CONTENT_NODE_TYPES فقط
 * مع إعداداتها كما هي، دون أي نوع محرر أو نوع غير معروف.
 *
 * @param {Record<string, object>|null|undefined} visualMap
 * @returns {Record<string, object>}
 */
export function allowedVisualMap(visualMap) {
    if (!visualMap || typeof visualMap !== 'object' || Array.isArray(visualMap)) {
        return {}
    }

    const filteredMap = {}

    for (const type of CONTENT_NODE_TYPES) {
        if (Object.prototype.hasOwnProperty.call(visualMap, type)) {
            filteredMap[type] = visualMap[type]
        }
    }

    return filteredMap
}
