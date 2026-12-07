import { computed, ref, unref, watch } from 'vue'
import axios from 'axios'
import { route } from 'ziggy-js'
import { useStudioLock } from './useStudioLock'

const NO_ACTIVE_LOCK_MESSAGE = 'لا يوجد قفل نشط لهذه العقدة.'
const INVALID_VERSION_MESSAGE = 'رقم النسخة غير صالح.'

function resolveErrorMessage(error, fallback) {
    return error?.response?.data?.message
        ?? error?.response?.data?.error
        ?? error?.message
        ?? fallback
}

/**
 * يدير قراءة سجل النسخ ومعاينتها واسترجاعها لعقدة استوديو واحدة.
 *
 * يقبل الحقول الثلاثة كقيم عادية أو كـ refs/computed، وينظّف حالته
 * بالكامل عند تبدّل العقدة أو الأصل.
 */
export function useVersionHistory({ type, slug, nodeId }) {
    const lockState = useStudioLock()

    const selectedVersion = ref(null)
    const preview = ref(null)
    const isLoadingPreview = ref(false)
    const isRestoring = ref(false)
    const error = ref(null)

    let previewRequestId = 0
    let restoreRequestId = 0

    const currentType = () => unref(type)
    const currentSlug = () => unref(slug)
    const currentNodeId = () => unref(nodeId)

    const hasMatchingLock = computed(() => (
        lockState.isLocked.value
        && lockState.nodeId.value === currentNodeId()
    ))

    function reset() {
        previewRequestId += 1
        restoreRequestId += 1
        selectedVersion.value = null
        preview.value = null
        isLoadingPreview.value = false
        isRestoring.value = false
        error.value = null
    }

    watch(
        () => [currentType(), currentSlug(), currentNodeId()],
        () => reset(),
    )

    function buildRouteParameters(versionNumber) {
        return {
            type: currentType(),
            slug: currentSlug(),
            childId: currentNodeId(),
            versionNumber,
        }
    }

    async function loadPreview(versionNumber) {
        const normalizedVersion = Number(versionNumber)

        if (!Number.isInteger(normalizedVersion) || normalizedVersion < 1) {
            error.value = INVALID_VERSION_MESSAGE

            return null
        }

        if (
            selectedVersion.value === normalizedVersion
            && preview.value?.version_number === normalizedVersion
        ) {
            return preview.value
        }

        if (isLoadingPreview.value && selectedVersion.value === normalizedVersion) {
            return null
        }

        const requestId = ++previewRequestId
        selectedVersion.value = normalizedVersion
        preview.value = null
        error.value = null
        isLoadingPreview.value = true

        try {
            const { data } = await axios.get(
                route('studio.versions.show', buildRouteParameters(normalizedVersion)),
            )

            if (requestId !== previewRequestId) {
                return null
            }

            preview.value = data

            return data
        } catch (caughtError) {
            if (requestId !== previewRequestId) {
                return null
            }

            error.value = resolveErrorMessage(caughtError, 'تعذر تحميل معاينة النسخة.')

            return null
        } finally {
            if (requestId === previewRequestId) {
                isLoadingPreview.value = false
            }
        }
    }

    async function restore(versionNumber) {
        const normalizedVersion = Number(versionNumber)

        if (!Number.isInteger(normalizedVersion) || normalizedVersion < 1) {
            error.value = INVALID_VERSION_MESSAGE

            return false
        }

        if (!hasMatchingLock.value) {
            error.value = NO_ACTIVE_LOCK_MESSAGE

            return false
        }

        if (isRestoring.value) {
            return false
        }

        const requestId = ++restoreRequestId
        isRestoring.value = true
        error.value = null

        try {
            const { data } = await axios.post(
                route('studio.versions.restore', buildRouteParameters(normalizedVersion)),
                { lock_token: lockState.lockToken.value },
            )

            if (requestId !== restoreRequestId) {
                return false
            }

            return data
        } catch (caughtError) {
            if (requestId !== restoreRequestId) {
                return false
            }

            if (caughtError?.response?.status === 423) {
                lockState.setConflict(caughtError.response.data)
                error.value = caughtError.response.data?.message
                    ?? 'تعذر استرجاع النسخة بسبب تعارض في القفل.'
            } else {
                error.value = resolveErrorMessage(caughtError, 'تعذر استرجاع النسخة.')
            }

            return false
        } finally {
            if (requestId === restoreRequestId) {
                isRestoring.value = false
            }
        }
    }

    return {
        selectedVersion,
        preview,
        isLoadingPreview,
        isRestoring,
        error,
        hasMatchingLock,
        loadPreview,
        restore,
        reset,
    }
}
