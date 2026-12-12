import { afterEach, beforeEach, describe, expect, it } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { useMediaStore } from '../MediaStore'

const windowRect = () => ({
    left: 100,
    top: 100,
    right: 600,
    bottom: 580,
    width: 500,
    height: 480,
})

const mouseDown = (overrides = {}) => ({
    clientX: 120,
    clientY: 120,
    target: {
        closest: () => ({
            getBoundingClientRect: windowRect,
        }),
    },
    ...overrides,
})

const dispatchMouseMove = (clientX, clientY) => {
    window.dispatchEvent(new MouseEvent('mousemove', { clientX, clientY }))
}

describe('MediaStore window interaction cleanup', () => {
    let store

    beforeEach(() => {
        setActivePinia(createPinia())
        store = useMediaStore()
    })

    afterEach(() => {
        window.dispatchEvent(new Event('blur'))
    })

    it('stops moving the window after cancelDrag', () => {
        store.startDrag(mouseDown())

        expect(store.isDragging).toBe(true)

        dispatchMouseMove(500, 350)

        const positionAfterMove = { ...store.windowPos }

        expect(positionAfterMove).not.toEqual({ left: 343, top: 150 })

        store.cancelDrag()

        expect(store.isDragging).toBe(false)

        dispatchMouseMove(900, 700)

        expect(store.windowPos).toEqual(positionAfterMove)
    })

    it('cancels an active drag when the window loses focus', () => {
        store.startDrag(mouseDown())
        dispatchMouseMove(500, 350)

        const positionBeforeBlur = { ...store.windowPos }

        window.dispatchEvent(new Event('blur'))

        expect(store.isDragging).toBe(false)

        dispatchMouseMove(900, 700)

        expect(store.windowPos).toEqual(positionBeforeBlur)
    })

    it('stops resizing the window after cancelResize', () => {
        const dimensionsBeforeResize = { ...store.dimensions }

        store.startResize(mouseDown(), 'se')

        expect(store.isResizing).toBe(true)

        dispatchMouseMove(220, 220)

        const dimensionsAfterMove = { ...store.dimensions }

        expect(dimensionsAfterMove.width).toBeGreaterThan(dimensionsBeforeResize.width)
        expect(dimensionsAfterMove.height).toBeGreaterThan(dimensionsBeforeResize.height)

        store.cancelResize()

        expect(store.isResizing).toBe(false)

        dispatchMouseMove(600, 600)

        expect(store.dimensions).toEqual(dimensionsAfterMove)
    })

    it('cancels an active resize when the window loses focus', () => {
        store.startResize(mouseDown(), 'se')
        dispatchMouseMove(220, 220)

        const dimensionsBeforeBlur = { ...store.dimensions }

        window.dispatchEvent(new Event('blur'))

        expect(store.isResizing).toBe(false)

        dispatchMouseMove(600, 600)

        expect(store.dimensions).toEqual(dimensionsBeforeBlur)
    })

    it('does not leave interaction flags stuck when the window rect is missing', () => {
        const missingRectEvent = mouseDown({
            target: {
                closest: () => null,
            },
        })

        store.startDrag(missingRectEvent)
        store.startResize(missingRectEvent, 'se')

        expect(store.isDragging).toBe(false)
        expect(store.isResizing).toBe(false)
    })

    it('uses pointer capture and pointer events when the event exposes a pointerId', () => {
        const target = {
            closest: () => ({ getBoundingClientRect: windowRect }),
            setPointerCapture: vi.fn(),
            releasePointerCapture: vi.fn(),
        }

        store.startDrag({
            clientX: 120,
            clientY: 120,
            pointerId: 7,
            target,
        })

        expect(target.setPointerCapture).toHaveBeenCalledWith(7)

        window.dispatchEvent(new MouseEvent('pointermove', { clientX: 500, clientY: 350 }))

        const positionAfterMove = { ...store.windowPos }

        window.dispatchEvent(new MouseEvent('pointerup'))

        expect(store.isDragging).toBe(false)
        expect(target.releasePointerCapture).toHaveBeenCalledWith(7)

        window.dispatchEvent(new MouseEvent('pointermove', { clientX: 900, clientY: 700 }))

        expect(store.windowPos).toEqual(positionAfterMove)
    })
})
