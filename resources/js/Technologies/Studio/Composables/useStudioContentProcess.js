import axios from 'axios'
import { route } from 'ziggy-js'
import { useEditorStore } from '../../Store/EditorStore'
import { useMediaStore } from '@/Technologies/Store/MediaStore'
import { useTiptapStore } from '../../Editor/Core/TiptapStore'
import { allowedVisualMap, isAllowedContentNodeType } from '@/Technologies/Common/visualMapContracts'
import { router } from '@inertiajs/vue3'

const debugLog = (...args) => {
    if (import.meta.env.DEV) {
        console.log(...args)
    }
}

/**
 * Step 2: useStudioContentProcess (The Orchestrator) 🎼
 * 
 * Orchestrates the "Universal Execution" across Editor, Player, and Backend.
 */
export function useStudioContentProcess() {
    const editorStore = useEditorStore()
    const mediaStore = useMediaStore()
    const tiptapStore = useTiptapStore()

    const findParentIdFromEditor = () => {
        const editor = tiptapStore.editor
        if (!editor) return null

        const { state } = editor
        const { selection } = state
        const { $from } = selection

        // Search upwards for a node with data-id
        for (let depth = $from.depth; depth >= 0; depth--) {
            const node = $from.node(depth)
            if (node.attrs && node.attrs['data-id']) {
                debugLog('[useStudioContentProcess] Detected Parent Node:', node.attrs.type, node.attrs['data-id'])
                return node.attrs['data-id']
            }
        }

        return null
    }

    const insertNode = async (type, title, time = null) => {
        if (!editorStore.currentEntity) {
            return { ok: false, message: 'تعذر تحديد الكيان.' }
        }

        const visualMap = allowedVisualMap(editorStore.resourceData?.visual_map)

        if (!isAllowedContentNodeType(type) || !visualMap[type]) {
            console.error('[useStudioContentProcess] Rejected non-content node type:', type)

            return { ok: false, message: 'نوع العنصر غير مدعوم.' }
        }

        const parentId = findParentIdFromEditor()
        let optimisticSegment = null

        try {
            // 1. Optimistic UI: REMOVED (Step 29 Requirement)
            // Relying exclusively on server-side reload as Source of Truth.

            // 2. Media Store Update (Step 2 Requirement)
            if (time !== null && (editorStore.editorMode === 'audio' || editorStore.editorMode === 'video')) {
                // Feature Refinement: Do NOT activate segment automatically when adding structural nodes
                optimisticSegment = mediaStore.addSegment && mediaStore.addSegment({
                    title: title,
                    start: time
                }, { setActive: false })
            }

            // 3. Persistence (Step 5 Requirement)
            debugLog('[useStudioContentProcess] Sending persistence request...')

            const response = await axios.post(
                route('studio.nodes.store', {
                    type: editorStore.editorMode,
                    slug: editorStore.currentEntity.slug,
                }),
                {
                    type: type,
                    title: title,
                    time: time,
                    parent_id: parentId
                },
            )

            debugLog('[useStudioContentProcess] Persistence successful:', response.data.message)

            // Step 15 Refinement: Stay on Full Content!
            // Instead of redirecting to the new node, we just reload the data to refresh everything.
            router.reload({
                only: ['entity', 'editorContent', 'fullContent', 'hierarchy'],
                onSuccess: () => {
                    debugLog('[useStudioContentProcess] Navigation Success (Reloaded Data)')
                }
            })

            editorStore.lastSaveMessage = null
            editorStore.lastSaveIsError = false

            return { ok: true, segment: optimisticSegment }

        } catch (error) {
            console.error('[useStudioContentProcess] Integration failed:', error)

            // Roll back the optimistic playlist entry so the UI does not show
            // a segment that was never persisted.
            if (optimisticSegment?.slug && mediaStore.removeSegment) {
                mediaStore.removeSegment(optimisticSegment.slug)
            }

            const message = 'فشل إضافة العقدة: ' + (error.response?.data?.message || error.message)

            editorStore.lastSaveMessage = message
            editorStore.lastSaveIsError = true

            return { ok: false, message }
        }
    }

    return {
        editorStore,
        mediaStore,
        insertNode
    }
}
