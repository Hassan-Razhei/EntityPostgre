import { describe, expect, it } from 'vitest'
import { runEditorCommand } from '../editorCommands'

const makeEditor = () => {
    const calls = []
    const chain = new Proxy({}, {
        get(_target, property) {
            if (property === 'run') {
                return () => {
                    calls.push('run')
                    return true
                }
            }

            return (...args) => {
                calls.push([property, ...args])
                return chain
            }
        },
    })

    return {
        calls,
        editor: {
            chain: () => ({
                focus: () => chain,
            }),
        },
    }
}

describe('runEditorCommand', () => {
    it('runs formatting and value-carrying commands', () => {
        const { calls, editor } = makeEditor()

        expect(runEditorCommand(editor, 'bold')).toBe(true)
        expect(runEditorCommand(editor, 'heading', 2)).toBe(true)
        expect(runEditorCommand(editor, 'insertFootnote', { type: 'comment' })).toBe(true)
        expect(runEditorCommand(editor, 'alignRight')).toBe(true)

        expect(calls).toContainEqual(['toggleBold'])
        expect(calls).toContainEqual(['toggleHeading', { level: 2 }])
        expect(calls).toContainEqual(['insertFootnote', { type: 'comment' }])
        expect(calls).toContainEqual(['setTextAlign', 'right'])
    })

    it('returns false for unknown commands and missing editors', () => {
        const { editor } = makeEditor()

        expect(runEditorCommand(editor, 'missing')).toBe(false)
        expect(runEditorCommand(null, 'bold')).toBe(false)
    })
})
