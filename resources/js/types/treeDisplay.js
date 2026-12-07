/**
 * عمق العقدة المعروض. القيمة القادمة من الباكند هي المصدر،
 * ويُستخدم المستوى الممرر كاحتياط فقط عند غياب depth.
 *
 * @param {{ depth?: unknown }|null|undefined} node
 * @param {number} fallbackLevel
 * @returns {number}
 */
export function nodeDepth(node, fallbackLevel = 0) {
    if (Number.isInteger(node?.depth)) {
        return node.depth;
    }

    return fallbackLevel;
}

/**
 * هل العقدة ورقة؟ is_leaf القادم من الباكند هو المصدر،
 * ويُستخدم عدد الأبناء كاحتياط فقط عند غياب is_leaf.
 *
 * @param {{ is_leaf?: unknown }|null|undefined} node
 * @param {number} childrenCount
 * @returns {boolean}
 */
export function nodeIsLeaf(node, childrenCount = 0) {
    if (typeof node?.is_leaf === 'boolean') {
        return node.is_leaf;
    }

    return childrenCount === 0;
}
