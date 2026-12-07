import { describe, expect, it } from 'vitest';
import { nodeDepth, nodeIsLeaf } from '../treeDisplay';

describe('tree display metadata', () => {
    describe('nodeDepth', () => {
        it('returns the backend depth when it is an integer', () => {
            expect(nodeDepth({ depth: 0 }, 5)).toBe(0);
            expect(nodeDepth({ depth: 3 }, 0)).toBe(3);
        });

        it('falls back to the passed level when depth is missing or invalid', () => {
            expect(nodeDepth({}, 2)).toBe(2);
            expect(nodeDepth({ depth: null }, 1)).toBe(1);
            expect(nodeDepth({ depth: '2' }, 4)).toBe(4);
            expect(nodeDepth({ depth: 1.5 }, 3)).toBe(3);
            expect(nodeDepth(undefined, 7)).toBe(7);
        });

        it('defaults the fallback level to zero', () => {
            expect(nodeDepth({})).toBe(0);
        });
    });

    describe('nodeIsLeaf', () => {
        it('returns the backend is_leaf flag when it is a boolean', () => {
            expect(nodeIsLeaf({ is_leaf: true }, 3)).toBe(true);
            expect(nodeIsLeaf({ is_leaf: false }, 0)).toBe(false);
        });

        it('falls back to the children count when is_leaf is missing or invalid', () => {
            expect(nodeIsLeaf({}, 0)).toBe(true);
            expect(nodeIsLeaf({}, 2)).toBe(false);
            expect(nodeIsLeaf({ is_leaf: 'true' }, 0)).toBe(true);
            expect(nodeIsLeaf(undefined, 1)).toBe(false);
        });

        it('defaults the children count to zero', () => {
            expect(nodeIsLeaf({})).toBe(true);
        });
    });
});
