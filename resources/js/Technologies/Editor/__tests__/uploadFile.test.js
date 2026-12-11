import { beforeEach, describe, expect, it, vi } from 'vitest'
import axios from 'axios'
import { MAX_UPLOAD_BYTES, uploadDroppedFile, validateUploadFile } from '../Extensions/DragAndDrop/uploadFile'

vi.mock('axios', () => ({
    default: { post: vi.fn() },
}))

const file = (name, type, size = 100) => {
    const value = new File(['x'], name, { type })
    Object.defineProperty(value, 'size', { value: size })

    return value
}

describe('uploadDroppedFile', () => {
    beforeEach(() => {
        axios.post.mockReset()
    })

    it('uploads an allowed file and returns the server payload', async () => {
        axios.post.mockResolvedValueOnce({
            data: { url: '/storage/uploads/1/x.png', name: 'x.png' },
        })

        const result = await uploadDroppedFile(file('x.png', 'image/png'))

        expect(axios.post).toHaveBeenCalledTimes(1)
        expect(axios.post.mock.calls[0][0]).toBe('http://localhost/studio.uploads.store')
        expect(result.url).toBe('/storage/uploads/1/x.png')
    })

    it('rejects disallowed types without calling the server', async () => {
        await expect(uploadDroppedFile(file('x.exe', 'application/x-msdownload')))
            .rejects.toThrow('نوع الملف غير مدعوم')

        expect(axios.post).not.toHaveBeenCalled()
    })

    it('rejects files over the size cap', () => {
        expect(validateUploadFile(file('x.png', 'image/png', MAX_UPLOAD_BYTES + 1)))
            .toContain('10 ميجابايت')
    })
})
