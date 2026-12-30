<script setup>
import { ref, onUnmounted } from 'vue'
import { useManuscriptStore } from '@/Technologies/Store/ManuscriptStore'
import { useManuscript } from '@/Technologies/Manuscripter/Composables/useManuscript'

const store = useManuscriptStore()
const { parseFilename, calculateResize } = useManuscript()

// Resizing State
const isResizing = ref(false)
const resizeIndex = ref(-1)

const startResizing = (e, index) => {
    isResizing.value = true
    resizeIndex.value = index
    window.addEventListener('mousemove', handleResizeMove)
    window.addEventListener('mouseup', stopResizing)
    document.body.style.cursor = 'col-resize'
    document.body.style.userSelect = 'none'
}

const handleResizeMove = (e) => {
    if (!isResizing.value) return
    const container = document.getElementById('compare-container')
    if (!container) return

    const containerWidth = container.getBoundingClientRect().width
    const idx = resizeIndex.value
    const nextIdx = idx + 1

    if (nextIdx >= store.panelWidths.length) return

    const currentWidth = store.panelWidths[idx]
    const nextWidth = store.panelWidths[nextIdx]

    const result = calculateResize(e.movementX, containerWidth, currentWidth, nextWidth)

    if (result) {
        store.panelWidths[idx] = result.newCurrent
        store.panelWidths[nextIdx] = result.newNext
    }
}

const stopResizing = () => {
    isResizing.value = false
    resizeIndex.value = -1
    window.removeEventListener('mousemove', handleResizeMove)
    window.removeEventListener('mouseup', stopResizing)
    document.body.style.cursor = ''
    document.body.style.userSelect = ''
}

onUnmounted(() => {
    stopResizing()
})

const panelWidth = (index) => {
    return store.panelWidths[index] ?? 100 / Math.max(1, store.displayedVersions.length)
}

const pageUrl = (version) => {
    return store.getPageUrl(store.getVersionShot(version.id), version)
}

const versionPageCount = (version) => {
    return version.pages?.length || 0
}

const goToPreviousPage = (version) => {
    const maxPages = versionPageCount(version)
    if (maxPages === 0) return

    const current = store.getVersionShot(version.id)
    if (current > maxPages) {
        store.setVersionShot(version.id, maxPages)
        return
    }

    if (current > 1) {
        store.setVersionShot(version.id, current - 1)
    }
}

const goToNextPage = (version) => {
    const maxPages = versionPageCount(version)
    if (maxPages === 0) return

    const current = store.getVersionShot(version.id)
    if (current < maxPages) {
        store.setVersionShot(version.id, current + 1)
    }
}
</script>

<template>
    <div
        id="compare-container"
        class="w-full h-full flex overflow-hidden"
    >
        <template
            v-for="(version, idx) in store.displayedVersions"
            :key="version.id"
        >
            <div
                class="relative flex h-full flex-col items-center overflow-hidden border-white/5 bg-black/40 pb-12"
                :class="{ 'border-l': idx > 0 }"
                :style="{ width: panelWidth(idx) + '%' }"
            >
                <!-- Top Version Info Badge -->
                <div class="pointer-events-none absolute top-14 right-4 z-10 flex items-center gap-2 rounded-lg border border-white/10 bg-black/70 px-3 py-1 text-white shadow-md backdrop-blur-md">
                    <span class="h-2 w-2 rounded-full bg-blue-500"></span>
                    <span class="text-xs font-bold">{{ version.name }}</span>
                    <span class="font-mono text-[10px] text-white/50">لوحة {{ store.getVersionShot(version.id) }}</span>
                </div>

                <!-- Filename Overlay -->
                <div class="pointer-events-none absolute top-14 left-4 z-10 rounded bg-black/40 px-2 py-1 font-mono text-[10px] text-white/50 backdrop-blur">
                    {{ parseFilename(pageUrl(version)) }}
                </div>

                <!-- Image -->
                <div class="flex min-h-0 w-full flex-1 items-center justify-center p-4 pt-14">
                    <img
                        v-if="pageUrl(version)"
                        :src="pageUrl(version)"
                        :alt="version.name"
                        class="max-h-full max-w-full object-contain opacity-90 shadow-2xl transition-opacity hover:opacity-100"
                    >
                    <span v-else class="font-mono text-sm text-white/30">لا توجد صورة</span>
                </div>

                <!-- Per-copy page filmstrip -->
                <div class="panel-filmstrip relative z-20 flex w-full shrink-0 items-center gap-2 px-3 pb-1">
                    <button
                        type="button"
                        class="panel-prev-button shrink-0 rounded border border-white/10 bg-white/5 px-2 py-1 text-[9px] font-bold text-stone-300 transition-colors hover:bg-white/10 hover:text-white disabled:cursor-not-allowed disabled:opacity-40"
                        :disabled="versionPageCount(version) === 0 || store.getVersionShot(version.id) <= 1"
                        :aria-label="`اللقطة السابقة - ${version.name}`"
                        title="السابق"
                        @click="goToPreviousPage(version)"
                    >
                        السابق
                    </button>
                    <span class="panel-shot-number shrink-0 font-mono text-[10px] font-bold text-stone-300">
                        #{{ store.getVersionShot(version.id) }}
                    </span>
                    <div class="panel-pages-viewport custom-scrollbar min-w-0 flex-1 overflow-x-auto">
                        <div class="panel-pages flex shrink-0 items-center gap-1">
                            <button
                                v-for="page in versionPageCount(version)"
                                :key="page"
                                type="button"
                                class="panel-filmstrip-button h-6 w-5 shrink-0 rounded-sm border border-white/10 text-[9px] font-bold transition-all"
                                :class="
                                    page === store.getVersionShot(version.id)
                                        ? 'bg-blue-600 text-white'
                                        : 'bg-white/5 text-stone-400 hover:bg-white/10 hover:text-stone-200'
                                "
                                :title="`لقطة ${page}`"
                                :aria-label="`لقطة ${page} - ${version.name}`"
                                @click="store.setVersionShot(version.id, page)"
                            >
                                {{ page }}
                            </button>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="panel-next-button shrink-0 rounded border border-white/10 bg-white/5 px-2 py-1 text-[9px] font-bold text-stone-300 transition-colors hover:bg-white/10 hover:text-white disabled:cursor-not-allowed disabled:opacity-40"
                        :disabled="versionPageCount(version) === 0 || store.getVersionShot(version.id) >= versionPageCount(version)"
                        :aria-label="`اللقطة التالية - ${version.name}`"
                        title="التالي"
                        @click="goToNextPage(version)"
                    >
                        التالي
                    </button>
                </div>
            </div>

            <!-- Resize Handle -->
            <div
                v-if="idx < store.displayedVersions.length - 1"
                class="w-4 -mr-2 -ml-2 z-50 h-full flex items-center justify-center cursor-col-resize group/handle select-none relative"
                @mousedown.prevent="startResizing($event, idx)"
            >
                <div class="h-full w-[1px] bg-white/10 group-hover/handle:bg-blue-500/50 transition-colors" />
                <div class="absolute w-4 h-8 bg-black/60 border border-white/20 rounded-full flex flex-col items-center justify-center gap-0.5 opacity-0 group-hover/handle:opacity-100 transition-opacity backdrop-blur hover:bg-black/80 hover:border-blue-500/50">
                    <div class="w-0.5 h-0.5 rounded-full bg-white/70" />
                    <div class="w-0.5 h-0.5 rounded-full bg-white/70" />
                    <div class="w-0.5 h-0.5 rounded-full bg-white/70" />
                </div>
            </div>
        </template>
    </div>
</template>
