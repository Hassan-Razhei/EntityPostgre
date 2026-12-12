import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import path from 'path';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/app.js'],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        tailwindcss(),
    ],
    resolve: {
        alias: {
            '@': path.resolve(__dirname, './resources/js'),
        },
    },
    test: {
        globals: true,
        environment: 'jsdom',
        setupFiles: [path.resolve(__dirname, './resources/js/tests-setup.js')],
        coverage: {
            provider: 'v8',
            all: true,
            include: ['resources/js/Technologies/**/*.{js,vue}'],
            exclude: [
                '**/__tests__/**',
                '**/*.test.*',
                // A41 deprecated islands: kept in the repo, not part of the live graph.
                'resources/js/Technologies/Editor/Core/VideoSceneEditor.vue',
                'resources/js/Technologies/Editor/Core/AudioSegmentEditor.vue',
                'resources/js/Technologies/Editor/UI/EditorFloatingMenu.vue',
                'resources/js/Technologies/Editor/UI/EditorBubbleMenu.vue',
                'resources/js/Technologies/Editor/UI/TableBubbleMenu.vue',
                'resources/js/Technologies/Editor/UI/Modals/**',
                'resources/js/Technologies/Editor/Composables/useEditorNavigation.js',
                'resources/js/Technologies/Player/SegmentsEditor.vue',
                'resources/js/Technologies/Manuscripter/UI/DetailViewer.vue',
                'resources/js/Technologies/Common/HierarchySidebar.vue',
                'resources/js/Technologies/Common/HierarchyTreeItem.vue',
                'resources/js/Technologies/Common/ResourceNavigator.vue',
            ],
            reporter: ['text', 'json-summary', 'html'],
            reportsDirectory: 'coverage',
            thresholds: {
                statements: 47,
                branches: 35,
                functions: 37,
                lines: 48,
            },
        },
    },
});
