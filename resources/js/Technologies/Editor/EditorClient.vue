<script setup>
import { onMounted, onBeforeUnmount, watch, ref, nextTick } from 'vue'
import TiptapEditor from './Core/TiptapEditor.vue'
import EditorToolbar from './UI/Toolbar/EditorToolbar.vue'
import FootnoteEditor from './Extensions/Footnotes/FootnoteEditor.vue'
import ReferencePane from '../Studio/Panes/ReferencePane.vue' // Added ReferencePane
import { useEditorStore } from '@/Technologies/Store/EditorStore'
import { useMediaStore } from '@/Technologies/Store/MediaStore'
import { useStudioLock } from '@/Technologies/Studio/Composables/useStudioLock'
import { injectFootnoteBodies } from './Extensions/Footnotes/footnoteBodies'

const props = defineProps({
    initialContent: { type: [String, Object, Array], default: '' },
    mediaEntity: { type: Object, default: null }, // NEW
    type: { type: String, default: 'manuscript' } // NEW
})

const emit = defineEmits(['navigate', 'navigate-full', 'add-node', 'deleted']);

import { useEditorSave } from './Composables/useEditorSave'

const store = useEditorStore()
const mediaStore = useMediaStore()
const { save } = useEditorSave()
const studioLock = useStudioLock()
const uploadError = ref('')
const saveNotice = ref('')

const handleUploadError = (event) => {
    uploadError.value = event.detail?.message || 'تعذر رفع الملف.'
}

// Footnote bodies live in node metadata; inject them into the editor document
// after the editor is ready and whenever the active node changes.
watch(
    () => [store.currentContentNode?.id, store.editor],
    async () => {
        await nextTick()

        const node = store.currentContentNode
        const json = node?.content_json
        const footnotes = node?.metadata?.footnotes

        if (!store.editor || !json || !footnotes) {
            return
        }

        store.editor.commands.setContent(injectFootnoteBodies(json, footnotes), false)
    },
    { immediate: true }
)

onMounted(() => {
    window.addEventListener('editor:upload-error', handleUploadError)
})

onBeforeUnmount(() => {
    window.removeEventListener('editor:upload-error', handleUploadError)
})

const isUuid = (value) => /^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(value || '')

const handleSave = async () => {
    const nodeId = store.currentContentNode?._id || store.currentContentNode?.id

    if (nodeId && nodeId !== 'full' && isUuid(nodeId) && studioLock.nodeId.value !== nodeId) {
        try {
            await studioLock.acquire(nodeId)
        } catch (error) {
            store.lastSaveMessage = error.response?.data?.message || 'تعذر الحصول على قفل التحرير للحفظ.'
            saveNotice.value = store.lastSaveMessage

            return false
        }
    }

    const saved = await save({ mode: 'milestone' })

    if (!saved && store.lastSaveMessage) {
        saveNotice.value = store.lastSaveMessage
    }

    return saved
}

const isFloating = ref(false)

const toggleDock = () => {
    isFloating.value = !isFloating.value
}

// ... (Existing watchers and handlers) ...
watch(() => props.initialContent, (newVal) => {
    if (newVal !== store.content) {
        store.updateContent(newVal)
    }
})

const handleCommand = ({ command, value }) => {
    if (command === 'save') {
        void handleSave()
    } else if (command === 'togglePin') {
        store.togglePin()
    } else {
        store.executeCommand(command, value)
    }
}

// --- STEP 4: ORCHESTRATOR LISTENER REMOVED ---
// Relying exclusively on "Save & Reload" pattern for consistency.

// Seek player when clicking segment title
const handleTitleClick = () => {
    if (store.currentContentNode?.start_time !== undefined) {
        mediaStore.requestSeek(store.currentContentNode.start_time);
    }
}
</script>

<template>
  <div class="flex-1 flex flex-col bg-white overflow-hidden relative h-full w-full">
    <div v-if="uploadError" class="absolute left-4 top-16 z-[60] max-w-sm rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-700 shadow-lg" role="alert">
      {{ uploadError }}
      <button type="button" class="ml-3 font-bold" aria-label="إغلاق تنبيه الرفع" @click="uploadError = ''">×</button>
    </div>

    <div v-if="saveNotice" class="absolute left-4 top-16 z-[60] max-w-sm rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-sm text-amber-800 shadow-lg" role="alert">
      {{ saveNotice }}
      <button type="button" class="ml-3 font-bold" aria-label="إغلاق تنبيه الحفظ" @click="saveNotice = ''">×</button>
    </div>

    <!-- Toolbar -->
    <EditorToolbar @command="handleCommand" />
          
    <!-- Editor Core -->
    <div class="flex-1 overflow-y-auto bg-white custom-scrollbar">
      <div class="w-full min-h-full p-8 md:p-12 relative">
        
        <!-- Segment Title Input (Only for specific segments) -->
         <div v-if="store.currentContentNode && store.currentContentNode.id !== 'full'" class="mb-6 border-b border-gray-100 pb-4">
            <input 
                v-model="store.currentContentNode.title" 
                class="text-2xl font-bold w-full border-none focus:ring-0 px-0 text-gray-800 placeholder-gray-300 bg-transparent text-right cursor-pointer hover:text-blue-600 transition-colors" 
                placeholder="عنوان المقطع"
                @click="handleTitleClick"
                @keydown.enter.prevent
                title="انقر للقفز إلى بداية المقطع في المشغل"
            />
        </div>

        <!-- Wrapped/Floating Media Player -->
        <div 
          v-if="['audio', 'video'].includes(props.type) && props.mediaEntity" 
          v-show="mediaStore.isOpen"
          :class="[
            isFloating ? 'fixed top-[150px] left-[343px] z-[90]' : 'float-left ml-0 mr-8 mb-8 sticky top-4 z-[90] w-fit h-fit'
          ]"
        >
           <ReferencePane
             :type="props.type"
             :entity="props.mediaEntity"
             :is-integrated="!isFloating"
             :is-studio-context="true"
             @toggle-dock="toggleDock"
             @navigate="(id) => $emit('navigate', id)"
             @navigate-full="$emit('navigate-full')"
             @add-node="(data) => $emit('add-node', data)"
             @deleted="(segment) => $emit('deleted', segment)"
           />
        </div>

        <TiptapEditor
          v-model="store.content"
          @set-editor="store.setEditor"
          @navigate="(id) => $emit('navigate', id)"
        />
      </div>
    </div>
    
    <!-- Extensions UI -->
    <FootnoteEditor />
  </div>
</template>
