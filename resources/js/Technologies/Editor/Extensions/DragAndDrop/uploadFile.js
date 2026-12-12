import axios from 'axios'
import { route } from 'ziggy-js'

export const MAX_UPLOAD_BYTES = 10 * 1024 * 1024

export const ALLOWED_UPLOAD_TYPES = [
    'image/png',
    'image/jpeg',
    'image/webp',
    'image/gif',
    'application/pdf',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
]

export function validateUploadFile(file) {
    if (!file) {
        return 'لم يتم اختيار ملف.'
    }

    if (file.size > MAX_UPLOAD_BYTES) {
        return 'حجم الملف يتجاوز الحد المسموح (10 ميجابايت).'
    }

    if (!ALLOWED_UPLOAD_TYPES.includes(file.type)) {
        return 'نوع الملف غير مدعوم. المسموح: صور، PDF، DOCX.'
    }

    return null
}

export async function uploadDroppedFile(file) {
    const validationError = validateUploadFile(file)

    if (validationError) {
        throw new Error(validationError)
    }

    const formData = new FormData()
    formData.append('file', file)

    const response = await axios.post(route('studio.uploads.store'), formData)

    return response.data
}
