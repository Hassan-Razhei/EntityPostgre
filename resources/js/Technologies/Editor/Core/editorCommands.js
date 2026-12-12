/**
 * Single command registry for the editor stores.
 *
 * Both EditorStore and TiptapStore delegate here so the supported command
 * surface cannot drift again.
 */
export function runEditorCommand(editor, command, value = null) {
    if (!editor?.chain) {
        return false
    }

    const chain = editor.chain().focus()

    const commands = {
        bold: () => chain.toggleBold().run(),
        italic: () => chain.toggleItalic().run(),
        underline: () => chain.toggleUnderline().run(),
        strike: () => chain.toggleStrike().run(),
        heading: () => chain.toggleHeading({ level: value }).run(),
        setParagraph: () => chain.setParagraph().run(),
        bulletList: () => chain.toggleBulletList().run(),
        orderedList: () => chain.toggleOrderedList().run(),
        code: () => chain.toggleCode().run(),
        codeBlock: () => chain.toggleCodeBlock().run(),
        blockquote: () => chain.toggleBlockquote().run(),
        horizontalRule: () => chain.setHorizontalRule().run(),
        undo: () => chain.undo().run(),
        redo: () => chain.redo().run(),
        textAlign: () => chain.setTextAlign(value).run(),
        alignRight: () => chain.setTextAlign('right').run(),
        alignCenter: () => chain.setTextAlign('center').run(),
        alignLeft: () => chain.setTextAlign('left').run(),
        alignJustify: () => chain.setTextAlign('justify').run(),

        subscript: () => chain.toggleSubscript().run(),
        superscript: () => chain.toggleSuperscript().run(),
        highlight: () => chain.toggleHighlight().run(),
        unsetAllMarks: () => chain.unsetAllMarks().run(),
        clearNodes: () => chain.clearNodes().run(),

        setLink: () => chain.setLink({ href: value }).run(),
        unsetLink: () => chain.unsetLink().run(),
        setImage: () => chain.setImage({ src: value }).run(),

        insertTable: () => chain.insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run(),
        deleteTable: () => chain.deleteTable().run(),
        addColumnBefore: () => chain.addColumnBefore().run(),
        addColumnAfter: () => chain.addColumnAfter().run(),
        deleteColumn: () => chain.deleteColumn().run(),
        addRowBefore: () => chain.addRowBefore().run(),
        addRowAfter: () => chain.addRowAfter().run(),
        deleteRow: () => chain.deleteRow().run(),
        mergeCells: () => chain.mergeCells().run(),
        splitCell: () => chain.splitCell().run(),

        insertHeritagePoetry: () => chain.setPoetry(value || {}).run(),
        insertQuranicVerse: () => chain.setQuranicVerse(value || {}).run(),
        insertFootnote: () => chain.insertFootnote(value || {}).run(),
        setFootnote: () => chain.setFootnote(value || {}).run(),
    }

    if (!commands[command]) {
        return false
    }

    commands[command]()

    return true
}
