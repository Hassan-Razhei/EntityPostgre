import { ref, unref, watch } from 'vue'
import axios from 'axios'
import { route } from 'ziggy-js'

/**
 * يجلب ملخصات مراجعات العقدة عند الطلب، ويحافظ على تزامنها مع props الصفحة
 * عندما يعيد Inertia تحميلها. لا يجلب المحتوى الكامل لأي مراجعة.
 */
export function useVersionSummaries({
    type,
    slug,
    nodeId,
    initialVersions = [],
    initialCount = 0,
} = {}) {
    const versions = ref(unref(initialVersions) ?? [])
    const count = ref(unref(initialCount) ?? 0)
    const isLoading = ref(false)
    const error = ref(null)

    let requestId = 0

    watch(
        () => unref(initialVersions),
        (value) => {
            versions.value = value ?? []
        },
    )

    watch(
        () => unref(initialCount),
        (value) => {
            count.value = value ?? 0
        },
    )

    watch(
        () => [unref(type), unref(slug), unref(nodeId)],
        () => {
            requestId += 1
            versions.value = []
            count.value = 0
            isLoading.value = false
            error.value = null
        },
    )

    async function load() {
        const targetNodeId = unref(nodeId)

        if (!targetNodeId) {
            return false
        }

        const currentRequestId = ++requestId
        isLoading.value = true
        error.value = null

        try {
            const { data } = await axios.get(
                route('studio.versions.index', {
                    type: unref(type),
                    slug: unref(slug),
                    childId: targetNodeId,
                }),
            )

            if (currentRequestId !== requestId) {
                return false
            }

            versions.value = data?.contentVersions ?? []
            count.value = data?.contentVersionsCount ?? 0

            return true
        } catch (caughtError) {
            if (currentRequestId !== requestId) {
                return false
            }

            error.value = caughtError?.response?.data?.message
                ?? caughtError?.response?.data?.error
                ?? caughtError?.message
                ?? 'تعذر تحميل سجل النسخ.'

            return false
        } finally {
            if (currentRequestId === requestId) {
                isLoading.value = false
            }
        }
    }

    return {
        versions,
        count,
        isLoading,
        error,
        load,
    }
}
