import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { runEditorCommand } from './editorCommands'

export const useTiptapStore = defineStore('tiptap', () => {
    const editor = ref(null)
    const content = ref('')
    const revision = ref(0)
    let revisionHandler = null

    const setEditor = (instance) => {
        if (editor.value && revisionHandler && typeof editor.value.off === 'function') {
            editor.value.off('transaction', revisionHandler)
            editor.value.off('selectionUpdate', revisionHandler)
        }

        editor.value = instance
        revisionHandler = instance
            ? () => {
                revision.value += 1
            }
            : null

        if (instance && revisionHandler && typeof instance.on === 'function') {
            instance.on('transaction', revisionHandler)
            instance.on('selectionUpdate', revisionHandler)
        }
    }

    const updateContent = (newContent) => {
        content.value = newContent
    }

    const executeCommand = (command, value = null) => {
        return runEditorCommand(editor.value, command, value)
    }

    const isActive = (name, attributes = {}) => {
        // Track editor transactions so toolbar active states re-render.
        revision.value

        if (!editor.value) return false
        return editor.value.isActive(name, attributes)
    }

    const canUndo = computed(() => {
        revision.value
        return Boolean(editor.value?.can().undo())
    })

    const canRedo = computed(() => {
        revision.value
        return Boolean(editor.value?.can().redo())
    })

    return {
        editor,
        content,
        revision,
        canUndo,
        canRedo,
        setEditor,
        updateContent,
        executeCommand,
        isActive
    }
})
