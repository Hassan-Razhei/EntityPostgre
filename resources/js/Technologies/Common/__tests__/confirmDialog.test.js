import { afterEach, describe, expect, it } from 'vitest'
import { confirmAction } from '../confirmDialog'

const clickButton = (label) => {
    const button = [...document.querySelectorAll('[role="dialog"] button')]
        .find((element) => element.textContent === label)

    button.click()
}

describe('confirmAction', () => {
    afterEach(() => {
        document.body.innerHTML = ''
    })

    it('resolves true when confirmed', async () => {
        const result = confirmAction({ title: 'حذف', message: 'هل أنت متأكد؟', confirmLabel: 'حذف' })

        expect(document.querySelector('[role="dialog"]')).toBeTruthy()

        clickButton('حذف')

        await expect(result).resolves.toBe(true)
        expect(document.querySelector('[role="dialog"]')).toBeNull()
    })

    it('resolves false when cancelled', async () => {
        const result = confirmAction({ title: 'حذف', message: 'هل أنت متأكد؟' })

        clickButton('إلغاء')

        await expect(result).resolves.toBe(false)
    })

    it('resolves false on Escape', async () => {
        const result = confirmAction({ title: 'حذف', message: 'هل أنت متأكد؟' })

        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))

        await expect(result).resolves.toBe(false)
    })
})
