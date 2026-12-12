import { afterEach, beforeEach, describe, expect, it } from 'vitest'
import { effectScope, nextTick } from 'vue'
import { createPinia, setActivePinia } from 'pinia'
import { useTheme } from '../Core/useTheme'

describe('Reader theme scope', () => {
    beforeEach(() => {
        setActivePinia(createPinia())
        localStorage.clear()
        document.documentElement.className = 'app-root'
    })

    afterEach(() => {
        document.documentElement.className = ''
        localStorage.clear()
    })

    it('preserves unrelated root classes and restores the previous theme', async () => {
        const scope = effectScope()
        let theme

        scope.run(() => {
            theme = useTheme()
        })

        expect(document.documentElement.classList.contains('app-root')).toBe(true)
        expect(document.documentElement.classList.contains('theme-light')).toBe(true)

        theme.setTheme('dark')
        await nextTick()

        expect(document.documentElement.classList.contains('theme-dark')).toBe(true)
        expect(document.documentElement.classList.contains('theme-light')).toBe(false)

        scope.stop()

        expect(document.documentElement.classList.contains('app-root')).toBe(true)
        expect(document.documentElement.classList.contains('theme-dark')).toBe(false)
    })

    it('shares one watcher between multiple consumers', async () => {
        const scope = effectScope()
        let first

        scope.run(() => {
            first = useTheme()
            useTheme()
        })

        first.setTheme('sepia')
        await nextTick()

        expect(document.documentElement.classList.contains('theme-sepia')).toBe(true)

        scope.stop()

        expect(document.documentElement.classList.contains('theme-sepia')).toBe(false)
    })
})
