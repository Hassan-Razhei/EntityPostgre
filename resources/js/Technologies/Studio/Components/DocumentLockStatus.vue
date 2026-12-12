<script setup>
import { computed } from 'vue'
import { useDocumentLock } from '@/Technologies/Common/documentLock'

const {
    status,
    conflict,
    expiresAt,
    errorMessage,
    entityType,
    entityId,
    acquire,
} = useDocumentLock()

const expiresLabel = computed(() => {
    if (!expiresAt.value) return ''
    const date = new Date(expiresAt.value)
    return Number.isNaN(date.getTime()) ? expiresAt.value : date.toLocaleTimeString('ar')
})

const retry = () => {
    if (entityType.value && entityId.value) {
        acquire(entityType.value, entityId.value)
    }
}
</script>

<template>
    <div v-if="status !== 'idle'" class="inline-flex items-center" dir="rtl">
        <span
            v-if="status === 'acquiring'"
            dusk="document-lock-acquiring"
            class="inline-flex items-center gap-1.5 rounded-md border border-gray-700 bg-gray-800/80 px-2 py-1 text-[10px] text-gray-300"
        >
            جارٍ حجز قفل المستند...
        </span>

        <span
            v-else-if="status === 'locked'"
            dusk="document-lock-active"
            class="inline-flex items-center gap-1.5 rounded-md border border-emerald-500/30 bg-emerald-500/10 px-2 py-1 text-[10px] text-emerald-300"
            :title="expiresAt"
        >
            قفل المستند نشط — ينتهي {{ expiresLabel }}
        </span>

        <div
            v-else-if="status === 'conflict'"
            dusk="document-lock-conflict"
            class="flex flex-wrap items-center gap-2 rounded-md border border-amber-500/40 bg-amber-500/10 px-2 py-1 text-[10px] text-amber-200"
        >
            <span class="font-bold">المستند محجوز لمستخدم آخر</span>
            <span v-if="conflict?.locked_by" class="text-amber-300/80">
                المستخدم: <span class="font-mono">{{ conflict.locked_by }}</span>
            </span>
            <button
                type="button"
                dusk="document-lock-retry"
                class="rounded border border-amber-400/40 bg-amber-500/10 px-2 py-0.5 font-bold text-amber-200 transition-colors hover:bg-amber-500/20"
                @click="retry"
            >
                إعادة المحاولة
            </button>
        </div>

        <div
            v-else-if="status === 'error'"
            dusk="document-lock-error"
            class="flex flex-wrap items-center gap-2 rounded-md border border-red-500/40 bg-red-500/10 px-2 py-1 text-[10px] text-red-200"
        >
            <span class="font-bold">تعذر حجز قفل المستند</span>
            <span v-if="errorMessage" class="text-red-300/80">{{ errorMessage }}</span>
            <button
                v-if="entityId"
                type="button"
                dusk="document-lock-retry"
                class="rounded border border-red-400/40 bg-red-500/10 px-2 py-0.5 font-bold text-red-200 transition-colors hover:bg-red-500/20"
                @click="retry"
            >
                إعادة المحاولة
            </button>
        </div>
    </div>
</template>
