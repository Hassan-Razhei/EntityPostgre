import { describe, expect, it, vi } from 'vitest'
import {
    STUDIO_MEDIA_DELETED_PROPS,
    reloadAfterMediaDeletion,
} from '../studioMediaDeletion'

describe('Studio media deletion reload', () => {
    it('reloads the studio props without navigating away', () => {
        const router = {
            reload: vi.fn(),
            visit: vi.fn(),
        }

        reloadAfterMediaDeletion(router)

        expect(router.reload).toHaveBeenCalledTimes(1)
        expect(router.reload).toHaveBeenCalledWith({
            only: STUDIO_MEDIA_DELETED_PROPS,
        })
        expect(router.visit).not.toHaveBeenCalled()
    })
})
