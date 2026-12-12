import { computed, getCurrentScope, onScopeDispose, watch } from 'vue';
import { useReaderStore } from './ReaderStore';

const THEME_CLASSES = ['theme-light', 'theme-dark', 'theme-sepia'];

let activeConsumers = 0;
let stopThemeWatcher = null;
let previousThemeClasses = [];

function applyTheme(theme) {
    if (typeof document === 'undefined') {
        return;
    }

    const root = document.documentElement;
    root.classList.remove(...THEME_CLASSES);
    root.classList.add(`theme-${theme || 'light'}`);
}

function startThemeWatcher(store) {
    if (stopThemeWatcher || typeof document === 'undefined') {
        return;
    }

    previousThemeClasses = THEME_CLASSES.filter((className) =>
        document.documentElement.classList.contains(className)
    );

    stopThemeWatcher = watch(
        () => store.theme,
        (theme) => applyTheme(theme),
        { immediate: true }
    );
}

function stopThemeWatcherIfUnused() {
    if (activeConsumers > 0 || !stopThemeWatcher) {
        return;
    }

    stopThemeWatcher();
    stopThemeWatcher = null;

    if (typeof document !== 'undefined') {
        const root = document.documentElement;
        root.classList.remove(...THEME_CLASSES);
        previousThemeClasses.forEach((className) => root.classList.add(className));
    }

    previousThemeClasses = [];
}

export function useTheme() {
    const store = useReaderStore();

    const themes = {
        light: {
            bg: 'bg-white',
            text: 'text-gray-900',
            accent: 'text-blue-600',
            border: 'border-gray-200',
            button: 'bg-gray-100 hover:bg-gray-200 text-gray-700',
            sidebar: 'bg-gray-50',
            scrollbar: 'scrollbar-light'
        },
        dark: {
            bg: 'bg-gray-900',
            text: 'text-gray-100',
            accent: 'text-blue-400',
            border: 'border-gray-800',
            button: 'bg-gray-800 hover:bg-gray-700 text-gray-300',
            sidebar: 'bg-gray-950',
            scrollbar: 'scrollbar-dark'
        },
        sepia: {
            bg: 'bg-[#f4ecd8]',
            text: 'text-[#5b4636]',
            accent: 'text-[#8c6239]',
            border: 'border-[#e4dcc8]',
            button: 'bg-[#e9e0c9] hover:bg-[#dfd7bf] text-[#6b5646]',
            sidebar: 'bg-[#ebe3cf]',
            scrollbar: 'scrollbar-sepia'
        }
    };

    const currentThemeClasses = computed(() => themes[store.theme] || themes.light);

    if (getCurrentScope()) {
        activeConsumers += 1;
        startThemeWatcher(store);
        onScopeDispose(() => {
            activeConsumers = Math.max(0, activeConsumers - 1);
            stopThemeWatcherIfUnused();
        });
    } else {
        // Outside a component scope, keep the historical behaviour but still
        // avoid clobbering unrelated root classes.
        watch(() => store.theme, (theme) => applyTheme(theme), { immediate: true });
    }

    return {
        themes,
        currentThemeClasses,
        setTheme: store.setTheme
    };
}
