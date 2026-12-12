import { describe, expect, it } from 'vitest'
import { readFileSync, readdirSync, statSync } from 'node:fs'
import { join, relative } from 'node:path'

const ROOT = join(process.cwd(), 'resources/js/Technologies')

// A41 deprecated islands are intentionally not part of the live import graph yet.
const DEPRECATED_FILES = new Set([
    join('Common', 'HierarchySidebar.vue'),
    join('Common', 'ResourceNavigator.vue'),
])

const walk = (dir) => readdirSync(dir).flatMap((entry) => {
    if (entry === '__tests__') {
        return []
    }

    const path = join(dir, entry)

    if (statSync(path).isDirectory()) {
        return walk(path)
    }

    return [path]
})

const sourceFiles = walk(ROOT).filter((path) => /\.(js|vue)$/.test(path))

describe('Technologies explicit imports', () => {
    it('does not rely on implicit axios or route globals', () => {
        const violations = []

        for (const file of sourceFiles) {
            const relativePath = relative(ROOT, file)

            if (DEPRECATED_FILES.has(relativePath)) {
                continue
            }

            const source = readFileSync(file, 'utf8')

            if (/\baxios\./.test(source) && !/from\s+['"]axios['"]/.test(source)) {
                violations.push(`${relativePath}: uses axios without importing it`)
            }

            if (/\broute\(/.test(source) && !/from\s+['"]ziggy-js['"]/.test(source)) {
                violations.push(`${relativePath}: uses route() without importing it`)
            }
        }

        expect(violations).toEqual([])
    })
})
