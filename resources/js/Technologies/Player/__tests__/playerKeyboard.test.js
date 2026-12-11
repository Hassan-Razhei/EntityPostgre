import { describe, expect, it } from 'vitest'
import { getPlayerShortcut, getPlayerVolumeShortcut } from '../playerShortcuts'

const event = (key, overrides = {}) => ({
    key,
    target: { tagName: 'BODY', isContentEditable: false },
    ctrlKey: false,
    metaKey: false,
    altKey: false,
    ...overrides,
})

describe('Player shortcuts', () => {
    it('ignores keys while the player is closed or collapsed', () => {
        expect(getPlayerShortcut(event(' '), { isOpen: false, isCollapsed: false })).toBeNull()
        expect(getPlayerShortcut(event('m'), { isOpen: true, isCollapsed: true })).toBeNull()
        expect(getPlayerVolumeShortcut(event('ArrowUp'), { isOpen: false, isCollapsed: false })).toBeNull()
    })

    it('ignores keys while typing in editable targets', () => {
        expect(getPlayerShortcut(event(' ', { target: { tagName: 'INPUT' } }), { isOpen: true })).toBeNull()
        expect(getPlayerShortcut(event('m', { target: { tagName: 'DIV', isContentEditable: true } }), { isOpen: true })).toBeNull()
        expect(getPlayerVolumeShortcut(event('ArrowDown', { target: { tagName: 'TEXTAREA' } }), { isOpen: true })).toBeNull()
    })

    it('maps open-player shortcuts', () => {
        expect(getPlayerShortcut(event(' '), { isOpen: true })).toBe('toggle-play')
        expect(getPlayerShortcut(event('m'), { isOpen: true })).toBe('toggle-mute')
        expect(getPlayerShortcut(event('f'), { isOpen: true })).toBe('toggle-fullscreen')
        expect(getPlayerShortcut(event('ArrowRight'), { isOpen: true })).toBe('seek-forward')
    })

    it('maps volume arrows separately', () => {
        expect(getPlayerVolumeShortcut(event('ArrowUp'), { isOpen: true })).toBe('volume-up')
        expect(getPlayerVolumeShortcut(event('ArrowDown'), { isOpen: true })).toBe('volume-down')
    })
})
