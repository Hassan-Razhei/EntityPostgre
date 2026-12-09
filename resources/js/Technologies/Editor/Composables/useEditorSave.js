import { ref, onMounted, onUnmounted } from 'vue'
import { useEditorStore } from '@/Technologies/Store/EditorStore'

export function useEditorSave({ autoStart = false } = {}) {
    const store = useEditorStore()
    const autoSaveInterval = ref(null)

    const save = async (options = {}) => {
        return await store.save(options)
    }

    const startAutoSave = () => {
        if (autoSaveInterval.value) clearInterval(autoSaveInterval.value)
        autoSaveInterval.value = setInterval(() => {
            if (
                store.hasUnsavedChanges
                && !store.isSaving
                && store.currentContentNode
                && store.currentEntity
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

    if (autoStart) {
        onMounted(() => {
            startAutoSave()
        })
    }

    onUnmounted(() => {
        stopAutoSave()
    })

    return {
        save,
        startAutoSave,
        stopAutoSave
    }
}
