import { Extension } from '@tiptap/core'
import { Plugin, PluginKey } from '@tiptap/pm/state'
import { uploadDroppedFile } from './uploadFile'

const dispatchUploadError = (message) => {
    window.dispatchEvent(new CustomEvent('editor:upload-error', {
        detail: { message },
    }))
}

const insertUploadedFile = (view, file, uploaded, position) => {
    const pos = Math.min(position ?? view.state.selection.from, view.state.doc.content.size)

    if (file.type.startsWith('image/')) {
        const node = view.state.schema.nodes.image.create({ src: uploaded.url })
        view.dispatch(view.state.tr.insert(pos, node))

        return
    }

    if (view.state.schema.nodes.fileAttachment) {
        const node = view.state.schema.nodes.fileAttachment.create({
            src: uploaded.url,
            filename: uploaded.name || file.name,
        })
        view.dispatch(view.state.tr.insert(pos, node))

        return
    }

    dispatchUploadError('نوع الملف غير مدعوم في المحرر.')
}

const uploadAndInsert = async (view, file, position) => {
    try {
        const uploaded = await uploadDroppedFile(file)
        insertUploadedFile(view, file, uploaded, position)
    } catch (error) {
        dispatchUploadError(error.message || 'تعذر رفع الملف.')
    }
}

export const DragAndDrop = Extension.create({
    name: 'dragAndDrop',

    addProseMirrorPlugins() {
        return [
            new Plugin({
                key: new PluginKey('dragAndDrop'),
                props: {
                    handleDrop(view, event, slice, moved) {
                        const file = event.dataTransfer?.files?.[0]

                        if (moved || !file) {
                            return false
                        }

                        const coordinates = view.posAtCoords({ left: event.clientX, top: event.clientY })
                        event.preventDefault()
                        uploadAndInsert(view, file, coordinates?.pos ?? view.state.selection.from)

                        return true
                    },
                    handlePaste(view, event) {
                        const file = event.clipboardData?.files?.[0]

                        if (!file) {
                            return false
                        }

                        event.preventDefault()
                        uploadAndInsert(view, file, view.state.selection.from)

                        return true
                    },
                },
            }),
        ]
    },
})
