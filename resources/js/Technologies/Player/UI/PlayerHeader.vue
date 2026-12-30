<script setup>
import { Pin, PinOff, Minus, Square, X, ChevronDown, Maximize2, Minimize2, StretchHorizontal } from 'lucide-vue-next';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import PlayerMenu from './PlayerMenu.vue';

const props = defineProps({
    title: { type: String, default: '' },
    subtitle: { type: String, default: null },
    copySymbol: { type: String, default: null },
    eventRecordings: { type: Array, default: () => [] },
    activeRecordingId: { type: String, default: null },
    formatLabel: { type: String, default: null },
    isDocked: Boolean,
    isIntegrated: Boolean,
    isCollapsed: Boolean,
    sizeMode: { type: String, default: 'standard' }
});

const emit = defineEmits(['toggle-dock', 'cycle-size', 'close', 'start-drag', 'toggle-collapse', 'select-recording']);

const isMenuOpen = ref(false);
const toggleMenu = () => isMenuOpen.value = !isMenuOpen.value;

const headerTitle = computed(() => props.subtitle?.trim() || props.title);
const copySymbolLabel = computed(() => props.copySymbol?.trim() ?? '');
const recordingBadges = computed(() => (props.eventRecordings || []).filter((recording) => (recording.copy_symbol || '').trim().length > 0));
const formatText = computed(() => props.formatLabel?.trim() || null);

const isMarqueeActive = ref(false);
const marqueeDuration = ref(12);
const titleViewportRef = ref(null);
const titleSpanRef = ref(null);
let titleResizeObserver = null;

const measureTitleOverflow = () => {
    const viewport = titleViewportRef.value;
    const span = titleSpanRef.value;

    if (!viewport || !span) {
        isMarqueeActive.value = false;

        return;
    }

    const availableWidth = viewport.clientWidth;
    const contentWidth = span.scrollWidth;

    if (!availableWidth || contentWidth <= availableWidth + 1) {
        isMarqueeActive.value = false;

        return;
    }

    marqueeDuration.value = Math.min(30, Math.max(8, Math.round(contentWidth / 35)));
    isMarqueeActive.value = true;
};

const scheduleTitleMeasure = () => {
    nextTick(() => measureTitleOverflow());
};

watch(
    () => [props.title, props.subtitle, props.copySymbol, props.eventRecordings, props.activeRecordingId, formatText.value, recordingBadges.value.length],
    scheduleTitleMeasure,
);

onMounted(() => {
    scheduleTitleMeasure();

    if (typeof window !== 'undefined') {
        window.addEventListener('resize', measureTitleOverflow);
    }

    if (typeof ResizeObserver !== 'undefined' && titleViewportRef.value) {
        titleResizeObserver = new ResizeObserver(measureTitleOverflow);
        titleResizeObserver.observe(titleViewportRef.value);
    }
});

const isRecordingsOpen = ref(false);
const activeRecordingSymbol = computed(() => {
    const active = recordingBadges.value.find((recording) => recording.id === props.activeRecordingId);

    return active?.copy_symbol?.trim() || recordingBadges.value[0]?.copy_symbol?.trim() || '';
});
const toggleRecordingsMenu = () => {
    isRecordingsOpen.value = !isRecordingsOpen.value;
};
const closeRecordingsMenu = () => {
    isRecordingsOpen.value = false;
};
const selectRecording = (recording) => {
    isRecordingsOpen.value = false;
    emit('select-recording', recording);
};

watch(isRecordingsOpen, (open) => {
    if (typeof document === 'undefined') return;

    if (open) {
        document.addEventListener('click', closeRecordingsMenu);
    } else {
        document.removeEventListener('click', closeRecordingsMenu);
    }
});

onUnmounted(() => {
    if (typeof document !== 'undefined') {
        document.removeEventListener('click', closeRecordingsMenu);
    }

    if (typeof window !== 'undefined') {
        window.removeEventListener('resize', measureTitleOverflow);
    }

    titleResizeObserver?.disconnect();
});
</script>

<template>
    <div 
        dir="rtl" 
        class="header h-[30px] bg-[#1f1f1f] flex items-center justify-between px-2 cursor-grab select-none border-b border-[#2a2a2a] shrink-0 shadow-md relative z-[100]"
        :class="{'cursor-default': isDocked || isIntegrated}"
        @pointerdown="(e) => emit('start-drag', e)"
    >
        <!-- Window Controls (Now on Right in RTL = Left visually) -->
        <div class="header-controls flex items-center h-full">
            <!-- Close Button (First/Rightmost) -->
            <div 
                class="win-btn close w-7 h-full flex items-center justify-center hover:bg-[#d00] hover:text-white cursor-pointer group" 
                role="button"
                tabindex="0"
                aria-label="إغلاق المشغّل"
                @click.stop="$emit('close')" 
                @keydown.enter.prevent="$emit('close')"
                @keydown.space.prevent="$emit('close')"
                title="Close"
            >
                <X class="w-3 h-3 text-[#aaaaaa] group-hover:text-white" />
            </div>

            <!-- Maximize/Size Toggle -->
            <div 
                class="win-btn w-7 h-full flex items-center justify-center hover:bg-[#333] cursor-pointer" 
                role="button"
                tabindex="0"
                aria-label="تغيير حجم المشغّل"
                :title="sizeMode === 'mini' ? 'الحجم الصغير' : (sizeMode === 'standard' ? 'الحجم القياسي' : (sizeMode === 'theater' ? 'حجم المسرح' : 'الملء الكامل'))"
                @click.stop="$emit('cycle-size')"
                @keydown.enter.prevent="$emit('cycle-size')"
                @keydown.space.prevent="$emit('cycle-size')"
            >
                <component 
                    :is="sizeMode === 'mini' ? Minimize2 : (sizeMode === 'standard' ? Square : (sizeMode === 'theater' ? StretchHorizontal : Maximize2))" 
                    class="w-3 h-3 text-[#aaaaaa]" 
                    :class="sizeMode !== 'standard' ? 'text-yellow-500' : ''" 
                />
            </div>
            
            <!-- Minimize/Collapse -->
            <div 
                class="win-btn w-7 h-full flex items-center justify-center hover:bg-[#333] cursor-pointer" 
                role="button"
                tabindex="0"
                aria-label="تصغير المشغّل"
                :aria-pressed="isCollapsed"
                :title="isCollapsed ? 'توسيع' : 'تصغير'"
                @click.stop="$emit('toggle-collapse')"
                @keydown.enter.prevent="$emit('toggle-collapse')"
                @keydown.space.prevent="$emit('toggle-collapse')"
            >
                <Minus class="w-3 h-3 text-[#aaaaaa]" />
            </div>
            
            <!-- Pin/Dock Toggle (Last/Leftmost) -->
            <div 
                class="win-btn w-7 h-full flex items-center justify-center hover:bg-[#333] cursor-pointer transition-colors" 
                role="button"
                tabindex="0"
                aria-label="تثبيت أو تعويم المشغّل"
                :aria-pressed="isDocked || isIntegrated"
                :title="(isDocked || isIntegrated) ? 'إلغاء التثبيت (تعويم)' : 'تثبيت'" 
                @click.stop="$emit('toggle-dock')"
                @keydown.enter.prevent="$emit('toggle-dock')"
                @keydown.space.prevent="$emit('toggle-dock')"
            >
                <PinOff 
                    v-if="!isDocked && !isIntegrated"
                    class="w-3 h-3 text-[#aaaaaa]" 
                />
                <Pin 
                    v-else
                    class="w-3 h-3 text-yellow-500" 
                />
            </div>
        </div>

        <!-- Centered Title and Copy Symbols -->
        <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 max-w-[40%] h-full flex items-center justify-center gap-1.5 pointer-events-none select-none">
            <div
                ref="titleViewportRef"
                class="marquee-container flex min-w-0 items-center overflow-hidden whitespace-nowrap"
                :title="headerTitle"
            >
                <div
                    class="track-title flex items-center whitespace-nowrap"
                    :class="{ 'animate-marquee': isMarqueeActive }"
                    :style="{ '--marquee-duration': `${marqueeDuration}s` }"
                >
                    <span
                        ref="titleSpanRef"
                        class="track-title-text inline-block text-[#aaaaaa] text-[11px] font-medium"
                        :class="isMarqueeActive ? 'shrink-0' : 'min-w-0 max-w-full truncate'"
                    >{{ headerTitle }}</span>
                    <span
                        v-if="isMarqueeActive"
                        class="track-title-text inline-block shrink-0 text-[#aaaaaa] text-[11px] font-medium"
                        aria-hidden="true"
                    >{{ headerTitle }}</span>
                </div>
            </div>
            <div
                v-if="recordingBadges.length > 1"
                class="copy-symbol-menu relative pointer-events-auto shrink-0"
                @pointerdown.stop
                @keydown.escape.stop="closeRecordingsMenu"
            >
                <button
                    type="button"
                    class="copy-symbol-trigger flex items-center gap-1 rounded border border-lime-500/40 bg-lime-500/15 px-1.5 py-0.5 font-mono text-[9px] leading-none font-bold text-lime-400 shadow-[0_0_8px_rgba(163,230,53,0.2)] hover:bg-lime-500/25"
                    :aria-expanded="isRecordingsOpen"
                    aria-haspopup="menu"
                    :aria-label="`اختيار نسخة التسجيل (${recordingBadges.length})`"
                    :title="activeRecordingSymbol"
                    dir="auto"
                    @click.stop="toggleRecordingsMenu"
                >
                    {{ activeRecordingSymbol }}
                    <ChevronDown class="w-3 h-3 transition-transform duration-200" :class="{ 'rotate-180': isRecordingsOpen }" />
                </button>
                <div
                    v-if="isRecordingsOpen"
                    class="recordings-menu absolute top-full left-1/2 z-[120] mt-1 max-h-48 min-w-[120px] max-w-[220px] -translate-x-1/2 overflow-y-auto rounded-md border border-[#333] bg-[#1f1f1f] p-1 shadow-lg"
                    role="menu"
                >
                    <button
                        v-for="recording in recordingBadges"
                        :key="recording.id"
                        type="button"
                        role="menuitemradio"
                        class="recording-option flex w-full items-center justify-between gap-2 rounded px-2 py-1 text-right font-mono text-[10px] leading-none font-bold transition-colors"
                        :class="recording.id === activeRecordingId ? 'bg-lime-500/20 text-lime-300' : 'text-yellow-400 hover:bg-yellow-500/10'"
                        :aria-checked="recording.id === activeRecordingId"
                        :title="recording.subtitle?.trim() || recording.title"
                        dir="auto"
                        @click.stop="selectRecording(recording)"
                    >
                        <span class="recording-symbol truncate">{{ recording.copy_symbol }}</span>
                        <span v-if="recording.id === activeRecordingId" class="text-[8px] text-lime-400" aria-hidden="true">●</span>
                    </button>
                </div>
            </div>
            <span
                v-else-if="recordingBadges.length === 1"
                class="copy-symbol shrink-0 rounded border border-lime-500/40 bg-lime-500/15 px-1.5 py-0.5 font-mono text-[9px] leading-none font-bold text-lime-400 shadow-[0_0_8px_rgba(163,230,53,0.2)]"
                dir="auto"
            >
                {{ recordingBadges[0].copy_symbol.trim() }}
            </span>
            <span
                v-else-if="copySymbolLabel"
                class="copy-symbol shrink-0 rounded border border-lime-500/40 bg-lime-500/15 px-1.5 py-0.5 font-mono text-[9px] leading-none font-bold text-lime-400 shadow-[0_0_8px_rgba(163,230,53,0.2)]"
                dir="auto"
            >
                {{ copySymbolLabel }}
            </span>
        </div>

        <!-- Brand (Now on Left in RTL = Right visually) -->
        <div class="flex items-center relative" dir="ltr">
            <div 
                class="pot-logo ml-2 text-[#aaa] hover:text-white transition-all cursor-pointer flex items-center gap-1 text-[11px] font-bold px-2 py-1 rounded hover:bg-white/5 active:scale-95"
                role="button"
                tabindex="0"
                aria-label="قائمة المشغّل"
                aria-haspopup="menu"
                :aria-expanded="isMenuOpen"
                :class="{'text-white bg-white/10 shadow-[0_0_10px_rgba(255,255,255,0.1)]': isMenuOpen}"
                @click.stop="toggleMenu"
                @keydown.enter.prevent="toggleMenu"
                @keydown.space.prevent="toggleMenu"
            >
                EntPlayer <ChevronDown class="w-3 h-3 transition-transform duration-300" :class="{'rotate-180': isMenuOpen}" />
            </div>
            
            <PlayerMenu 
                :is-open="isMenuOpen" 
                @close="isMenuOpen = false" 
                @show-shortcuts="() => { /* Implement shortcuts overlay later */ isMenuOpen = false; }"
            />

            <span v-if="formatText" class="file-info text-yellow-500 opacity-80 text-[11px] mx-2 font-bold">{{ formatText }}</span>
        </div>
    </div>
</template>

<style scoped>
[role="button"]:focus-visible {
    outline: 2px solid #eab308;
    outline-offset: -2px;
}

.track-title {
    display: flex;
    align-items: center;
    min-width: 0;
    max-width: 100%;
}

.track-title.animate-marquee {
    animation: marquee var(--marquee-duration, 12s) linear infinite;
}

.track-title.animate-marquee .track-title-text {
    padding-inline-end: 2rem;
}

@keyframes marquee {
    0% { transform: translateX(0); }
    100% { transform: translateX(-50%); }
}

@media (prefers-reduced-motion: reduce) {
    .track-title.animate-marquee {
        animation: none;
    }
}

.recordings-menu {
    scrollbar-width: thin;
}

.copy-symbol-trigger:focus-visible,
.recording-option:focus-visible {
    outline: 2px solid #eab308;
    outline-offset: -2px;
}
</style>
