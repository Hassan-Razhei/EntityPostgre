import { describe, expect, it } from 'vitest'
import { isEditableTarget } from '../keyboard'

const target = (tagName, isContentEditable = false) => ({
    tagName,
    isContentEditable,
})

describe('isEditableTarget', () => {
    it('detects form controls and contenteditable', () => {
        expect(isEditableTarget(target('INPUT'))).toBe(true)
        expect(isEditableTarget(target('TEXTAREA'))).toBe(true)
        expect(isEditableTarget(target('SELECT'))).toBe(true)
        expect(isEditableTarget(target('DIV', true))).toBe(true)
    })

    it('allows shortcuts on ordinary page elements', () => {
        expect(isEditableTarget(target('BODY'))).toBe(false)
        expect(isEditableTarget(target('BUTTON'))).toBe(false)
        expect(isEditableTarget(null)).toBe(false)
    })
})
