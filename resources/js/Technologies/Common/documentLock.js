import { computed, ref } from 'vue'
import axios from 'axios'
import { route } from 'ziggy-js'

const lockToken = ref(null)
const expiresAt = ref(null)
const heartbeatInterval = ref(30)
const status = ref('idle')
const conflict = ref(null)
const entityId = ref(null)
const entityType = ref(null)
const errorMessage = ref(null)

const isLocked = computed(() => status.value === 'locked' && Boolean(lockToken.value))
const isAcquiring = computed(() => status.value === 'acquiring')
const hasConflict = computed(() => status.value === 'conflict')

let heartbeatTimer = null
let heartbeatInFlight = false
let generation = 0

function stopHeartbeat() {
    if (heartbeatTimer !== null) {
        clearInterval(heartbeatTimer)
        heartbeatTimer = null
    }

    heartbeatInFlight = false
}

function clearState() {
    lockToken.value = null
    expiresAt.value = null
    conflict.value = null
    errorMessage.value = null
}

function reset() {
    generation += 1
    stopHeartbeat()
    clearState()
    status.value = 'idle'
    entityId.value = null
    entityType.value = null
}

function startHeartbeat(seconds, currentGeneration) {
    stopHeartbeat()

    const safeSeconds = Number.isFinite(Number(seconds)) && Number(seconds) > 0
        ? Number(seconds)
        : 30

    heartbeatInterval.value = safeSeconds

    heartbeatTimer = setInterval(async () => {
        if (currentGeneration !== generation || status.value !== 'locked' || heartbeatInFlight) {
            return
        }

        heartbeatInFlight = true

        try {
            const { data } = await axios.post(
                route('api.document-locks.heartbeat', {
                    entityType: entityType.value,
                    entityId: entityId.value,
                }),
                { lock_token: lockToken.value },
            )

            if (currentGeneration !== generation) {
                return
            }

            lockToken.value = data?.lock_token ?? lockToken.value
            expiresAt.value = data?.expires_at ?? expiresAt.value
        } catch (error) {
            if (currentGeneration !== generation) {
                return
            }

            if (error?.response?.status === 423) {
                conflict.value = error.response.data
                status.value = 'conflict'
            } else {
                errorMessage.value = error?.response?.data?.message ?? 'تعذر تجديد قفل المستند.'
                status.value = 'error'
            }

            stopHeartbeat()
        } finally {
            if (currentGeneration === generation) {
                heartbeatInFlight = false
            }
        }
    }, safeSeconds * 1000)
}

function releaseToken(type, id, token) {
    if (!token || !type || !id) {
        return
    }

    axios.delete(route('api.document-locks.release', { entityType: type, entityId: id }), {
        data: { lock_token: token },
        timeout: 1500,
    }).catch(() => {
        // The lock expires on the server even if this best-effort release fails.
    })
}

async function acquire(type, id) {
    if (!type || !id) {
        errorMessage.value = 'نوع المستند ومعرّفه مطلوبان لحجز القفل.'
        status.value = 'error'

        return
    }

    const currentGeneration = ++generation

    stopHeartbeat()
    clearState()

    entityType.value = type
    entityId.value = id
    status.value = 'acquiring'

    try {
        const { data } = await axios.post(route('api.document-locks.acquire'), {
            entity_type: type,
            entity_id: id,
        })

        if (currentGeneration !== generation) {
            // The user navigated away while the request was in flight; drop
            // the freshly granted lease instead of blocking the document.
            releaseToken(type, id, data?.lock_token)

            return
        }

        lockToken.value = data?.lock_token ?? null
        expiresAt.value = data?.expires_at ?? null
        status.value = lockToken.value ? 'locked' : 'error'

        if (lockToken.value) {
            startHeartbeat(data?.heartbeat_interval, currentGeneration)
        }
    } catch (error) {
        if (currentGeneration !== generation) {
            return
        }

        if (error?.response?.status === 423) {
            conflict.value = error.response.data
            status.value = 'conflict'
        } else {
            errorMessage.value = error?.response?.data?.message ?? 'تعذر حجز قفل المستند.'
            status.value = 'error'
        }
    }
}

async function release({ keepalive = false } = {}) {
    const token = lockToken.value
    const type = entityType.value
    const id = entityId.value
    const currentGeneration = ++generation

    stopHeartbeat()
    clearState()
    status.value = 'idle'
    entityType.value = null
    entityId.value = null

    if (!token || !type || !id) {
        return true
    }

    try {
        if (keepalive && typeof fetch === 'function') {
            await fetch(route('api.document-locks.release', { entityType: type, entityId: id }), {
                method: 'DELETE',
                credentials: 'same-origin',
                keepalive: true,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ lock_token: token }),
            })
        } else {
            await axios.delete(route('api.document-locks.release', { entityType: type, entityId: id }), {
                data: { lock_token: token },
                timeout: 1500,
            })
        }

        return true
    } catch (error) {
        if (currentGeneration === generation) {
            errorMessage.value = error?.response?.data?.message ?? 'تعذر تحرير قفل المستند.'
        }

        return false
    }
}

export function useDocumentLock() {
    return {
        lockToken,
        expiresAt,
        heartbeatInterval,
        status,
        conflict,
        entityId,
        entityType,
        errorMessage,
        isLocked,
        isAcquiring,
        hasConflict,
        acquire,
        release,
        stopHeartbeat,
        reset,
    }
}
