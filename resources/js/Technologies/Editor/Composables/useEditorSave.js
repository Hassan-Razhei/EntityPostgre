import { ref, onMounted, onUnmounted } from 'vue'
import { useEditorStore } from '@/Technologies/Store/EditorStore'
import { isStudioLockableNodeId } from '@/Technologies/Common/studioLock'

export function useEditorSave({ autoStart = false } = {}) {
    const store = useEditorStore()
    const autoSaveInterval = ref(null)

    const save = async (options = {}) => {
        return await store.save(options)
    }

    const startAutoSave = () => {
        if (autoSaveInterval.value) clearInterval(autoSaveInterval.value)
        autoSaveInterval.value = setInterval(() => {
            const nodeId = store.currentContentNode?.id
            const isEphemeralNode = store.currentContentNode?.isEphemeral === true
                || (nodeId !== 'full' && !isStudioLockableNodeId(nodeId))

            if (
                store.hasUnsavedChanges
                && !store.isSaving
                && store.currentContentNode
                && store.currentEntity
                && !isEphemeralNode
            ) {
                save({ mode: 'autosave', silent: true })
            }
        }, 30000)
    }

    const stopAutoSave = () => {
        if (autoSaveInterval.value) {
            clearInterval(autoSaveInterval.value)
            autoSaveInterval.value = null
        }
    }

    const flush = async () => {
        if (!store.hasUnsavedChanges || store.isSaving) {
            return false
        }

        return await save({ mode: 'autosave', silent: true })
    }

    if (autoStart) {
        onMounted(() => {
            startAutoSave()
        })
    }

    onUnmounted(() => {
        // Best-effort flush before the editor is destroyed. The store's mutex
        // makes this a no-op when another save is already in flight.
        void flush()
        stopAutoSave()
    })

    return {
        save,
        flush,
        startAutoSave,
        stopAutoSave
    }
}
