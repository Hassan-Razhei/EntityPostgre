<script setup>
import { ref, computed, watch, inject, onMounted } from 'vue';
import axios from 'axios';
import { route } from 'ziggy-js';
import DraggableMediaPlayer from './MediaPlayer.vue';
import { router } from '@inertiajs/vue3';
import { useMediaStore } from '@/Technologies/Store/MediaStore';
import { useEditorStore } from '@/Technologies/Store/EditorStore';
import { buildPlayerSource } from './playerSource';
import { confirmAction } from '@/Technologies/Common/confirmDialog';

const props = defineProps({
    media: Object,
    activeChildId: String, 
    type: String,
    isIntegrated: { type: Boolean, default: false },
    isEmbedded: { type: Boolean, default: false },
    isStudioContext: { type: Boolean, default: false },
    canManageSegments: { type: Boolean, default: true }
});

const emit = defineEmits(['timeupdate', 'segment-change', 'seek', 'toggle-dock', 'navigate', 'navigate-full', 'add-node', 'deleted']);

const mediaStore = useMediaStore();
const isPlayerDocked = inject('isPlayerDocked', { value: false });

onMounted(() => {
    if (props.isEmbedded || props.isIntegrated) {
        mediaStore.setDockMode(false, true);
    }
});

// Sync props to store dynamically (Fix for "Broken" floating logic)
watch(() => props.isIntegrated, (val) => {
    mediaStore.setIntegratedMode(val);
});
watch(() => props.isEmbedded, (val) => {
    if (val) mediaStore.setIntegratedMode(true);
});

const toggleDock = inject('toggleDock', () => {});

// --- Computed State ---

// 1. Get Segments (Tracks/Scenes) from Children
const segments = computed(() => {
    if (props.media?.children?.length) {
        const list = props.media.children.map(child => ({
            id: child.id || child._id,
            slug: child.slug,
            label: child.title, // Map 'title' to 'label' for DraggableMediaPlayer
            title: child.title,
            file_path: child.file_path,
            content: child.content || child.html_content || '', // Pass content for client-side nav
            start: child.start_time || 0,
            end: child.end_time || (child.duration || 0),
            color: child.metadata?.color || '#3b82f6'
        }));
        return list.sort((a, b) => (Number(a.start) || 0) - (Number(b.start) || 0));
    }
    return [];
});

// 2. Determine Current Source
const playerSource = computed(() => buildPlayerSource({
    media: props.media,
    type: props.type,
    activeChildId: props.activeChildId,
    segments: segments.value,
    demo: import.meta.env.VITE_PLAYER_DEMO === 'true'
}));

const currentSource = computed(() => playerSource.value.src);

// Real media must never be replaced with a sample: show an explicit state instead.
const isMediaUnavailable = computed(() => playerSource.value.unavailable);

const currentPoster = computed(() => {
    const poster = props.media?.cover_path 
        ? props.media?.cover_url || `/media/${props.media.cover_path}` 
        : null;
    console.log('[PlayerClient] Poster:', poster);
    return poster;
});

// --- Navigation ---
const handleSegmentChange = (segment) => {
    // When a segment is clicked in the playlist, emit navigate to parent
    const identifier = segment.id || segment._id || segment.slug;
    console.log('[PlayerClient] Segment selected:', segment, 'identifier:', identifier);
    if (identifier) {
        emit('navigate', identifier);
    } else {
        console.warn('[PlayerClient] Segment has no valid identifier:', segment);
    }
};

// --- Store Sync (Metadata) ---
watch(() => props.type, (newType) => {
    mediaStore.type = newType || 'video';
}, { immediate: true });

watch(segments, (newSegments) => {
    mediaStore.segments = newSegments;
}, { immediate: true });

watch(() => props.media, (newMedia) => {
    mediaStore.currentMedia = newMedia;
}, { immediate: true });


// Handle closing the player
// --- Persistence Actions ---
const handleAddSegment = (data) => {
    // Stage 6 Compliance: Emit add-node instead of direct axios
    emit('add-node', {
        type: props.type === 'video' ? 'scene' : 'segment', // Determine default type
        title: data.title,
        time: data.start
    })
};

const handleDeleteSegment = async (segment) => {
    const confirmed = await confirmAction({
        title: 'حذف المقطع',
        message: 'هل أنت متأكد من حذف هذا المقطع؟',
        confirmLabel: 'حذف',
    })

    if (!confirmed) {
        return;
    }

    try {
        const id = segment.id || segment.slug;
        await axios.delete(route('api.segments.destroy', id), {
            data: {
                entity_id: props.media.id || props.media._id,
                entity_type: props.type
            }
        });

        if (mediaStore.removeSegment) {
            mediaStore.removeSegment(id);
        }

        // Hosts decide what to refresh: the Reader reloads its own props instead
        // of navigating away to the Studio.
        emit('deleted', segment);
    } catch (error) {
        console.error('[PlayerClient] Error deleting segment:', error);
    }
};

const updateSegment = async (segment) => {
    errorMessage.value = '';
    try {
        const id = segment.id || segment._id || segment.slug;
        const payload = {
            entity_id: props.media.id || props.media._id,
            entity_type: props.type,
            title: segment.title
        };
        
        // Include start_time if it exists
        if (segment.start !== undefined) {
            payload.start_time = segment.start;
        }
        
        console.log('[PlayerClient] Updating segment with payload:', payload);
        const response = await axios.put(route('api.segments.update', id), payload);
        
        console.log('[PlayerClient] Segment updated:', response.data);

        // Update stores immediately for instant UI feedback
        mediaStore.updateSegment({
            id: segment.id,
            slug: segment.slug,
            title: segment.title,
            label: segment.title,
            start: segment.start
        });

        // Sync to EditorStore for UI status bar feedback
        const editorStore = useEditorStore();
        editorStore.lastSaveMessage = response.data.message || 'تم تحديث المقطع بنجاح';
        editorStore.lastSaved = new Date();

        // Wait briefly to ensure the write is visible to subsequent reads
        // This prevents race conditions where the reload query runs before the write is committed
        await new Promise(resolve => setTimeout(resolve, 500));

        // Force a complete page reload to get fresh aggregated content
        router.visit(window.location.href, { 
            preserveState: false,
            preserveScroll: true 
        });
    } catch (error) {
         console.error('[PlayerClient] Error updating segment:', error);
         errorMessage.value = 'حدث خطأ أثناء تحديث المقطع. حاول مرة أخرى.';
    }
};

const closePlayer = () => {
    console.log('[PlayerClient] Closing player. setting isOpen to false');
    mediaStore.setOpen(false);
};

const playerRef = ref(null);
const errorMessage = ref('');
const seek = (time) => playerRef.value?.seek(time);

defineExpose({
    seek
});
</script>

<template>
    <div class="contents">
        <div
            v-if="errorMessage"
            class="fixed bottom-4 left-1/2 z-[100000] -translate-x-1/2 rounded-lg border border-red-500/30 bg-red-950/90 px-4 py-2 text-sm text-red-200 shadow-xl"
            role="alert"
        >
            {{ errorMessage }}
            <button type="button" class="ml-3 font-bold text-red-100" aria-label="إغلاق التنبيه" @click="errorMessage = ''">×</button>
        </div>

        <div
            v-if="isMediaUnavailable"
            class="fixed bottom-4 left-1/2 z-[100000] -translate-x-1/2 rounded-lg border border-amber-500/30 bg-amber-950/90 px-4 py-2 text-sm text-amber-100 shadow-xl"
            role="status"
        >
            الوسائط غير متاحة
        </div>

        <!--
            The Draggable Player is mounted here.
            Since it uses 'fixed' positioning, it will float above everything.
            This container should not have visible dimensions that block the UI.
        -->
        <DraggableMediaPlayer
            ref="playerRef"
            :src="currentSource"
            :title="media?.title || 'Unknown Media'"
            :type="type || 'video'"
            :poster="currentPoster"
            :segments="segments"
            :is-docked="isPlayerDocked.value"
            :is-integrated="isIntegrated || isEmbedded"
            :is-studio-context="isStudioContext"
            :can-manage-segments="canManageSegments"
            @close="closePlayer"
            @toggle-dock="() => { toggleDock(); $emit('toggle-dock'); }"
            @segment-change="(seg) => { emit('segment-change', seg); handleSegmentChange(seg); }"
            @timeupdate="(data) => { emit('timeupdate', data); mediaStore.setCurrentTime(data); }"
            @add-segment="handleAddSegment"
            @delete-segment="handleDeleteSegment"
            @update-segment="updateSegment"
            @navigate-full="$emit('navigate-full')"
        />
    </div>
</template>
