import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import axios from 'axios'
import { route } from 'ziggy-js'
import { allowedVisualMap, isAllowedContentNodeType } from '@/Technologies/Common/visualMapContracts'
import { useStudioLock as useDefaultStudioLock, isStudioLockableNodeId } from '@/Technologies/Common/studioLock'
import { runEditorCommand } from '../Editor/Core/editorCommands'
import { splitFullViewSegments } from '../Editor/Core/splitFullView'
import {
    extractFootnoteBodies,
    stripFootnoteBodies,
} from '../Editor/Extensions/Footnotes/footnoteBodies'

let lockAdapter = null

/**
 * Overrides the lock state consumed by the editor store.
 *
 * Hosts and tests can inject their own lock adapter; passing null restores
 * the shared Studio lock.
 *
 * @param {object|null} adapter
 */
export function setEditorLockAdapter(adapter) {
    lockAdapter = adapter
}

export const useEditorStore = defineStore('editor', () => {
    const lockState = lockAdapter ?? useDefaultStudioLock()

    // State
    const currentEntity = ref(null)
    const currentContentNode = ref(null)
    const content = ref('')
    const isToolbarPinned = ref(false)
    const editorMode = ref('book')
    const isSaving = ref(false)
    const lastSaved = ref(null)
    const lastRevision = ref(null)
    const lastRevisions = ref([])
    const lastSaveMessage = ref(null) // NEW: Capture backend message
    const lastSaveIsError = ref(false)
    const documentLockToken = ref(null)
    const editor = ref(null)
    const resourceData = ref(null)
    const hierarchy = ref([])
    const navigation = ref({ prev: null, next: null })
    const contentVersion = ref(0)
    const savedContentSnapshot = ref('')
    const fullContent = ref('')
    const baseContentHashes = ref({})
    const saveGeneration = ref(0)
    const inFlightSave = ref(null)

    // Getters
    const documentTitle = computed(() => currentContentNode.value?.title || 'مستند جديد')

    const hasUnsavedChanges = computed(() => {
        return content.value !== savedContentSnapshot.value
    })

    // Actions
    const setEditor = (editorInstance) => {
        editor.value = editorInstance
    }

    const setDocumentLockToken = (token) => {
        documentLockToken.value = token || null
    }

    const loadDocument = (entity, contentNode, hierarchyData = [], navigationData = {}) => {
        saveGeneration.value++
        currentEntity.value = entity
        const nodeContent = contentNode?.content !== undefined 
            ? contentNode.content 
            : (contentNode?.content_html ?? contentNode?.html_content ?? '')
        currentContentNode.value = contentNode ? {
            ...contentNode,
            content: nodeContent
        } : null
        content.value = nodeContent
        savedContentSnapshot.value = nodeContent
        if (contentNode?.id === 'full') {
            fullContent.value = nodeContent
            setBaseContentHashes(nodeContent)
        }
        hierarchy.value = hierarchyData
        navigation.value = navigationData
        contentVersion.value = 0
        lastSaveIsError.value = false
        lastSaveMessage.value = null
        lastRevision.value = null
        lastRevisions.value = []
    }

    const setBaseContentHashes = (html) => {
        const hashes = {}

        if (typeof html === 'string' && html !== '') {
            const markers = html.match(/<h[1-6][^>]*class="[^"]*structure-marker[^"]*"[^>]*>/gi) || []

            for (const marker of markers) {
                const id = marker.match(/data-id="([^"]+)"/)?.[1]
                const hash = marker.match(/data-content-hash="([^"]*)"/)?.[1]

                if (id && hash) {
                    hashes[id] = hash
                }
            }
        }

        baseContentHashes.value = hashes
    }

    const updateContent = (newContent) => {
        content.value = newContent
        contentVersion.value++
    }

    const togglePin = () => {
        isToolbarPinned.value = !isToolbarPinned.value
    }

    const setEditorMode = (mode) => {
        editorMode.value = mode
        resourceData.value = null
    }

    const setResourceData = (data) => {
        resourceData.value = data
    }

    const setTitle = (title) => {
        if (currentContentNode.value) currentContentNode.value.title = title
    }

    const addMediaNode = () => {
        if (!Array.isArray(content.value)) {
            content.value = []
        }

        if (editorMode.value === 'audio') {
            content.value = [...content.value, {
                id: Date.now(),
                startTime: '00:00',
                endTime: '00:00',
                label: 'مقطع جديد',
                text: ''
            }]
        } else if (editorMode.value === 'video') {
            content.value = [...content.value, {
                id: Date.now(),
                timestamp: '00:00',
                title: 'مشهد جديد',
                description: ''
            }]
        }
    }

    const removeMediaNode = (index) => {
        if (!Array.isArray(content.value)) return
        const newContent = [...content.value]
        newContent.splice(index, 1)
        content.value = newContent
    }

    const executeCommand = (command, value = null) => {
        return runEditorCommand(editor.value, command, value)
    }

    const isActive = (name, attributes = {}) => {
        if (!editor.value) return false
        return editor.value.isActive(name, attributes)
    }

    /**
     * Capture the editor state exactly once per save.
     *
     * @returns {{ html: string, text: string, json: object|null, doc: object|null }}
     */
    const snapshotEditor = () => {
        if (!editor.value) {
            return {
                html: content.value,
                text: null,
                json: null,
                doc: null,
                hasEditor: false,
            }
        }

        return {
            html: editor.value.getHTML(),
            text: editor.value.getText(),
            json: editor.value.getJSON(),
            doc: editor.value.state?.doc ?? null,
            hasEditor: true,
        }
    }

    const performSave = async (options = {}) => {
        if (!currentContentNode.value || !currentEntity.value) {
            console.error('[EditorStore] Cannot save: missing entity or content node')
            return false
        }

        const generation = saveGeneration.value
        const nodeSnapshot = currentContentNode.value
        const childId = currentContentNode.value.id === 'full' ? 'full' : (currentContentNode.value._id || currentContentNode.value.id)
        const saveMode = options.mode === 'milestone' ? 'milestone' : 'autosave'
        const lockToken = lockState.lockToken.value
        const lockNodeId = lockState.nodeId.value

        // Ephemeral nodes (local MediaStore segments, slugs, temp ids) have no
        // persisted row and must never be sent to the save endpoint.
        const isEphemeralNode = currentContentNode.value.isEphemeral === true
            || (childId !== 'full' && !isStudioLockableNodeId(childId))

        if (isEphemeralNode) {
            if (!options.silent) {
                lastSaveMessage.value = 'لا يمكن حفظ عقدة مؤقتة — افتح العقدة المحفوظة أولاً.'
            }

            lastSaveIsError.value = true

            return false
        }

        if (childId !== 'full' && (!lockToken || lockNodeId !== childId)) {
            if (!options.silent) {
                lastSaveMessage.value = 'لا يمكن الحفظ: لا يوجد قفل نشط لهذه العقدة.'
            }

            lastSaveIsError.value = true

            return false
        }

        if (childId === 'full' && !documentLockToken.value) {
            if (!options.silent) {
                lastSaveMessage.value = 'لا يمكن الحفظ: قفل المستند غير نشط — أعد المحاولة.'
            }

            lastSaveIsError.value = true

            return false
        }

        isSaving.value = true

        try {
            // Snapshot the editor once (HTML, text, JSON, doc) and reuse it for the payload.
            const snapshot = snapshotEditor()

            // Sync latest content from editor if active
            if (editor.value) {
                content.value = snapshot.html
            }

            const payload = {
                child_id: childId,
                title: currentContentNode.value.title || '',
                html_content: content.value,
            }

            if (snapshot.hasEditor) {
                const footnotes = extractFootnoteBodies(snapshot.json)

                payload.plain_text = snapshot.text
                payload.json_content = stripFootnoteBodies(snapshot.json)

                if (childId !== 'full' || Object.keys(footnotes).length > 0) {
                    payload.footnotes = footnotes
                }
            }

            // --- SMART SPLITTING FOR FULL VIEW ---
            if (childId === 'full' && snapshot.doc) {
                const segments = splitFullViewSegments(snapshot.doc)

                payload.segments = segments.map(seg => {
                    const segmentJson = seg.nodes.map(node => node.toJSON ? node.toJSON() : node)
                    const segmentDoc = { type: 'doc', content: segmentJson }
                    const segmentFootnotes = extractFootnoteBodies(segmentDoc)
                    const segmentPayload = {
                        id: seg.id,
                        title: seg.title,
                        json: stripFootnoteBodies(segmentDoc).content || [],
                    }

                    if (Object.keys(segmentFootnotes).length > 0) {
                        segmentPayload.footnotes = segmentFootnotes
                    }

                    return segmentPayload
                })
                payload.base_content_hashes = baseContentHashes.value
            }

            if (childId === 'full') {
                payload.document_lock_token = documentLockToken.value

                if (lockToken && lockNodeId) {
                    payload.lock_token = lockToken
                    payload.lock_node_id = lockNodeId
                }
            } else if (lockToken && lockNodeId === childId) {
                payload.lock_token = lockToken
            }

            payload.save_mode = saveMode

            const response = await axios.post(
                route('studio.save', {
                    type: editorMode.value,
                    slug: currentEntity.value.slug,
                    childId: childId
                }),
                payload
            )

            const revision = response.data.revision ?? response.data.revisions?.[0] ?? null
            const revisions = response.data.revisions ?? (revision ? [revision] : [])

            // A node switch or reload happened while this request was in flight.
            // Never apply the old response to the newly loaded document.
            if (generation !== saveGeneration.value || currentContentNode.value !== nodeSnapshot) {
                lastSaveMessage.value = 'تم تجاهل استجابة حفظ قديمة بعد تغيير العقدة.'
                return false
            }

            lastSaveIsError.value = false

            if (response.data.full_content !== undefined) {
                fullContent.value = response.data.full_content
                setBaseContentHashes(response.data.full_content)
            }

            lastRevision.value = revision
            lastRevisions.value = revisions
            lastSaved.value = new Date(response.data.last_saved || new Date())

            if (revisions.length > 1) {
                lastSaveMessage.value = `تم الحفظ — ${revisions.length} مراجعات`
            } else if (revision) {
                lastSaveMessage.value = `تم الحفظ — مراجعة #${revision.version_number}`
            } else {
                lastSaveMessage.value = 'تم الحفظ بنجاح'
            }

            // Sync local node state so hasUnsavedChanges immediately becomes false
            if (currentContentNode.value) {
                currentContentNode.value.content = content.value
                currentContentNode.value.content_html = content.value
                currentContentNode.value.html_content = content.value
            }
            savedContentSnapshot.value = content.value

            // Also update node in currentEntity.children
            if (currentEntity.value?.children && childId !== 'full') {
                const targetChild = currentEntity.value.children.find(c => 
                    (c.id === childId || c._id === childId || c.slug === childId)
                )
                if (targetChild) {
                    targetChild.title = currentContentNode.value.title
                    targetChild.content = content.value
                    targetChild.content_html = content.value
                    targetChild.html_content = content.value
                }
            }

            console.log('[EditorStore] Content saved successfully:', lastSaveMessage.value)
            return true
        } catch (error) {
            console.error('[EditorStore] Save failed:', error)

            if (error.response?.status === 423) {
                lockState.setConflict(error.response.data)

                if (!options.silent) {
                    lastSaveMessage.value = 'تعذر الحفظ: القفل محجوز لمستخدم آخر'
                }

                lastSaveIsError.value = true

                return false
            }

            lastSaveMessage.value = 'فشل الحفظ: ' + (error.response?.data?.message || error.message)
            lastSaveIsError.value = true
            return false
        } finally {
            isSaving.value = false
        }
    }

    const save = (options = {}) => {
        if (inFlightSave.value) {
            return inFlightSave.value
        }

        const request = performSave(options)
        inFlightSave.value = request

        request.finally(() => {
            if (inFlightSave.value === request) {
                inFlightSave.value = null
            }
        })

        return request
    }

    const insertNode = (type, title, metadata = {}) => {
        if (!editor.value) return false

        if (!isAllowedContentNodeType(type)) {
            return false
        }

        const visualMap = allowedVisualMap(resourceData.value?.visual_map)
        const config = visualMap[type]

        if (!config || typeof config.tag !== 'string') {
            return false
        }

        const level = parseInt(config.tag.replace('h', ''), 10)

        if (!Number.isInteger(level)) {
            return false
        }

        if (config.behavior === 'container') {
            // 1. Container Behavior (Standard Heading)
            editor.value.commands.insertStructureNode(type, title, level)
        } else {
            // 2. Marker Behavior (Heading with Metadata)
            editor.value.commands.insertMarkerNode(type, title, {
                ...metadata,
                level
            })
        }

        return true
    }

    return {
        currentEntity, currentContentNode, content, isToolbarPinned,
        editorMode, resourceData, isSaving, lastSaved, lastRevision, lastRevisions, lastSaveMessage, lastSaveIsError, documentLockToken, editor,
        setDocumentLockToken,
        hierarchy, navigation,
        documentTitle, hasUnsavedChanges,
        savedContentSnapshot, fullContent, baseContentHashes,
        setEditor, loadDocument, updateContent, setBaseContentHashes, togglePin,
        executeCommand, isActive,
        setEditorMode, setResourceData, setTitle,
        addMediaNode, removeMediaNode,
        insertNode,
        save,
        contentVersion
    }
})
