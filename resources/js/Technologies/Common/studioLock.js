import { computed, getCurrentScope, onScopeDispose, ref } from 'vue'
import axios from 'axios'
import { route } from 'ziggy-js'
import { STUDIO_LOCK_HEARTBEAT_SECONDS } from '@/types/studioContracts'

const STUDIO_LOCK_NODE_ID_PATTERN = /^[\da-f]{8}-[\da-f]{4}-[\da-f]{4}-[\da-f]{4}-[\da-f]{12}$/i

export const STUDIO_LOCK_RELEASE_TIMEOUT_MS = 1500

/**
 * يتحقق أن المعرّف UUID صالح يمكن ربط قفل الاستوديو به.
 *
 * @param {unknown} value
 * @returns {boolean}
 */
export function isStudioLockableNodeId(value) {
    return typeof value === 'string'
        && value !== 'full'
        && STUDIO_LOCK_NODE_ID_PATTERN.test(value)
}

/**
 * يحدّد العقدة التي يجوز ربط القفل بها.
 *
 * العرض الكامل لا يقفل عقدة محددة، ومعرّفات غير الصالحة (مثل slug أو 'full')
 * لا تُرسل إلى الخادم لأنه يرفض كل ما ليس UUID.
 */
export function resolveStudioLockNodeId({
    isFullView = false,
    currentContentNodeId = null,
    contentNodeId = null,
    legacyContentNodeId = null,
    activeChildId = null,
} = {}) {
    if (isFullView) {
        return null
    }

    const candidate = currentContentNodeId || contentNodeId || legacyContentNodeId || activeChildId

    if (!isStudioLockableNodeId(candidate)) {
        return null
    }

    return candidate
}

/**
 * حالة قفل الاستوديو المشتركة بين مكوّنات الاستوديو.
 *
 * الحالة على مستوى الوحدة حتى يراها Layout وStatus معاً، بينما يبقى
 * مؤقّت النبضة واحداً فقط مهما تكرر استدعاء الـ composable.
 */
const lockToken = ref(null)
const expiresAt = ref(null)
const heartbeatInterval = ref(STUDIO_LOCK_HEARTBEAT_SECONDS)
const status = ref('idle')
const conflict = ref(null)
const nodeId = ref(null)
const errorMessage = ref(null)

const isLocked = computed(() => status.value === 'locked' && Boolean(lockToken.value))
const isAcquiring = computed(() => status.value === 'acquiring')
const hasConflict = computed(() => status.value === 'conflict')

let heartbeatTimer = null
let heartbeatInFlight = false
let requestGeneration = 0
let activeConsumers = 0

function stopHeartbeat() {
    if (heartbeatTimer !== null) {
        clearInterval(heartbeatTimer)
        heartbeatTimer = null
    }

    heartbeatInFlight = false
}

function clearLockState() {
    lockToken.value = null
    expiresAt.value = null
    heartbeatInterval.value = STUDIO_LOCK_HEARTBEAT_SECONDS
    conflict.value = null
    errorMessage.value = null
}

function reset() {
    requestGeneration += 1
    stopHeartbeat()
    clearLockState()
    nodeId.value = null
    status.value = 'idle'
}

function normalizeConflict(payload) {
    return {
        message: payload?.message ?? 'القفل محجوز لمستخدم آخر',
        code: 'lock_conflict',
        locked_by: payload?.locked_by ?? null,
        expires_at: payload?.expires_at ?? null,
    }
}

function resolveErrorMessage(error, fallback) {
    return error?.response?.data?.message ?? error?.message ?? fallback
}

function setConflict(payload) {
    conflict.value = normalizeConflict(payload)
    lockToken.value = null
    expiresAt.value = null
    status.value = 'conflict'
    stopHeartbeat()
}

async function sendHeartbeat(generation) {
    if (generation !== requestGeneration || status.value !== 'locked') {
        return
    }

    if (!lockToken.value || !nodeId.value || heartbeatInFlight) {
        return
    }

    const token = lockToken.value
    heartbeatInFlight = true

    try {
        const { data } = await axios.post(
            route('api.studio.locks.heartbeat', nodeId.value),
            { lock_token: token },
        )

        if (generation !== requestGeneration) {
            return
        }

        lockToken.value = data?.lock_token ?? token
        expiresAt.value = data?.expires_at ?? expiresAt.value

        const nextInterval = Number(data?.heartbeat_interval)

        if (Number.isFinite(nextInterval) && nextInterval > 0 && nextInterval !== heartbeatInterval.value) {
            startHeartbeat(nextInterval)
        }
    } catch (error) {
        if (generation !== requestGeneration) {
            return
        }

        if (error?.response?.status === 423) {
            conflict.value = normalizeConflict(error.response.data)
            lockToken.value = null
            expiresAt.value = null
            status.value = 'conflict'
        } else {
            errorMessage.value = resolveErrorMessage(error, 'تعذر تجديد قفل الاستوديو.')
            status.value = 'error'
        }

        stopHeartbeat()
    } finally {
        if (generation === requestGeneration) {
            heartbeatInFlight = false
        }
    }
}

function startHeartbeat(intervalSeconds) {
    stopHeartbeat()

    const seconds = Number(intervalSeconds)
    const safeInterval = Number.isFinite(seconds) && seconds > 0
        ? seconds
        : STUDIO_LOCK_HEARTBEAT_SECONDS

    heartbeatInterval.value = safeInterval
    const generation = requestGeneration

    heartbeatTimer = setInterval(() => {
        void sendHeartbeat(generation)
    }, safeInterval * 1000)
}

async function acquire(targetNodeId) {
    if (!targetNodeId) {
        errorMessage.value = 'معرّف العقدة مطلوب لحجز القفل.'
        status.value = 'error'

        return
    }

    const generation = ++requestGeneration

    stopHeartbeat()
    clearLockState()

    nodeId.value = targetNodeId
    status.value = 'acquiring'

    try {
        const { data } = await axios.post(
            route('api.studio.locks.acquire'),
            { node_id: targetNodeId },
        )

        if (generation !== requestGeneration) {
            return
        }

        lockToken.value = data?.lock_token ?? null
        expiresAt.value = data?.expires_at ?? null

        if (!lockToken.value) {
            errorMessage.value = 'استجابة قفل غير مكتملة.'
            status.value = 'error'

            return
        }

        status.value = 'locked'
        startHeartbeat(data?.heartbeat_interval)
    } catch (error) {
        if (generation !== requestGeneration) {
            return
        }

        if (error?.response?.status === 423) {
            conflict.value = normalizeConflict(error.response.data)
            lockToken.value = null
            expiresAt.value = null
            status.value = 'conflict'
        } else {
            errorMessage.value = resolveErrorMessage(error, 'تعذر حجز قفل الاستوديو.')
            status.value = 'error'
        }

        stopHeartbeat()
    }
}

function readXsrfToken() {
    if (typeof document === 'undefined') {
        return null
    }

    const cookie = document.cookie
        .split('; ')
        .find((row) => row.startsWith('XSRF-TOKEN='))

    if (!cookie) {
        return null
    }

    try {
        return decodeURIComponent(cookie.slice('XSRF-TOKEN='.length))
    } catch {
        return null
    }
}

function buildKeepaliveHeaders() {
    const xsrfToken = readXsrfToken()

    return {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(xsrfToken ? { 'X-XSRF-TOKEN': xsrfToken } : {}),
    }
}

async function releaseWithAxios(targetNodeId, token) {
    await axios.delete(route('api.studio.locks.release', targetNodeId), {
        data: { lock_token: token },
        timeout: STUDIO_LOCK_RELEASE_TIMEOUT_MS,
    })
}

/**
 * تحرير القفل أثناء تفكيك الصفحة: fetch مع keepalive يضمن وصول الطلب
 * حتى لو غادر المتصفح الصفحة قبل اكتماله.
 */
async function releaseWithKeepalive(targetNodeId, token) {
    if (typeof fetch !== 'function') {
        await releaseWithAxios(targetNodeId, token)

        return
    }

    const response = await fetch(route('api.studio.locks.release', targetNodeId), {
        method: 'DELETE',
        credentials: 'same-origin',
        keepalive: true,
        headers: buildKeepaliveHeaders(),
        body: JSON.stringify({ lock_token: token }),
    })

    if (response.ok || response.status === 404) {
        return
    }

    const payload = await response.json().catch(() => null)
    const error = new Error(payload?.message ?? 'تعذر تحرير قفل الاستوديو.')

    error.response = { status: response.status, data: payload ?? {} }

    throw error
}

async function release({ keepalive = false } = {}) {
    const token = lockToken.value
    const targetNodeId = nodeId.value
    const generation = ++requestGeneration

    stopHeartbeat()
    clearLockState()

    nodeId.value = null
    status.value = 'idle'

    if (!token || !targetNodeId) {
        return true
    }

    try {
        if (keepalive) {
            await releaseWithKeepalive(targetNodeId, token)
        } else {
            await releaseWithAxios(targetNodeId, token)
        }

        return true
    } catch (error) {
        if (generation !== requestGeneration) {
            return false
        }

        errorMessage.value = error?.response?.data?.message ?? 'تعذر تحرير قفل الاستوديو.'

        return false
    }
}

export function useStudioLock() {
    if (getCurrentScope()) {
        activeConsumers += 1

        onScopeDispose(() => {
            activeConsumers = Math.max(0, activeConsumers - 1)

            if (activeConsumers === 0) {
                stopHeartbeat()
            }
        })
    }

    return {
        lockToken,
        expiresAt,
        heartbeatInterval,
        status,
        conflict,
        nodeId,
        errorMessage,
        isLocked,
        isAcquiring,
        hasConflict,
        acquire,
        release,
        stopHeartbeat,
        reset,
        setConflict,
    }
}
