import { defineStore } from 'pinia';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import { route } from 'ziggy-js';
import { useMediaStore } from '@/Technologies/Store/MediaStore';

/**
 * Safely parse persisted reader bookmarks.
 *
 * Invalid JSON, non-array payloads, non-string entries, and empty strings are
 * discarded so creating the store can never throw on bad localStorage data.
 *
 * @param {string|null|undefined} raw
 * @returns {string[]}
 */
export function parseStoredBookmarks(raw) {
    if (typeof localStorage === 'undefined') {
        return [];
    }

    let parsed;

    try {
        parsed = JSON.parse(raw);
    } catch {
        return [];
    }

    if (!Array.isArray(parsed)) {
        return [];
    }

    const bookmarks = [];

    parsed.forEach((bookmark) => {
        if (typeof bookmark === 'string' && bookmark.length > 0 && !bookmarks.includes(bookmark)) {
            bookmarks.push(bookmark);
        }
    });

    return bookmarks;
}

export const useReaderStore = defineStore('reader', {
    state: () => ({
        currentNode: null,
        entity: null,
        type: null,
        hierarchy: [],
        searchResults: [], // Store search results for context-aware navigation
        fontSize: parseInt(localStorage.getItem('reader_font_size')) || 18,
        theme: localStorage.getItem('reader_theme') || 'light',
        isFullscreen: false,
        isTocOpen: true,
        isSearchOpen: false,
        isFullView: false,
        activeChildId: null,
        scrollProgress: 0,
        bookmarks: parseStoredBookmarks(
            typeof localStorage === 'undefined' ? null : localStorage.getItem('reader_bookmarks')
        ),
        isLoading: false,
    }),

    getters: {
        // Use search results when search is open, otherwise use full hierarchy
        activeList: (state) => {
            return state.isSearchOpen && state.searchResults.length > 0
                ? state.searchResults
                : state.hierarchy;
        },
        activeNodeIndex: (state) => {
            if (!state.currentNode || !state.activeList.length) return -1;
            return state.activeList.findIndex(node => (node._id || node.id) === state.activeChildId);
        },
        prevNode: (state) => {
            const index = state.activeNodeIndex;
            return index > 0 ? state.activeList[index - 1] : null;
        },
        nextNode: (state) => {
            const index = state.activeNodeIndex;
            return index >= 0 && index < state.activeList.length - 1 ? state.activeList[index + 1] : null;
        },
        isMediaVisible: (state) => {
            const mediaStore = useMediaStore();
            return mediaStore.isOpen;
        }
    },

    actions: {
        init(props) {
            this.entity = props.entity;
            this.type = props.type;
            this.hierarchy = props.hierarchy || [];
            this.isFullView = props.isFullView || false;
            this.activeChildId = props.activeChildId;

            // Find current node in hierarchy
            const node = this.activeChildId
                ? this.hierarchy.find(n => (n._id || n.id) === this.activeChildId)
                : this.hierarchy[0];

            this.currentNode = node ? {
                id: node._id || node.id,
                slug: node.slug,
                title: node.title,
            } : null;
        },

        navigate(id = null) {
            this.isLoading = true;
            router.visit(route('reader.show', {
                type: this.type,
                slug: this.entity.slug,
                childId: id
            }), {
                preserveState: true,
                onSuccess: () => {
                    this.isLoading = false;
                }
            });
        },

        setFontSize(size) {
            this.fontSize = Math.min(Math.max(size, 12), 32);
            localStorage.setItem('reader_font_size', this.fontSize);
        },

        setTheme(theme) {
            this.theme = theme;
            localStorage.setItem('reader_theme', theme);
        },

        toggleMedia() {
            const mediaStore = useMediaStore();
            mediaStore.setOpen(!mediaStore.isOpen);
        },

        toggleToc() {
            this.isTocOpen = !this.isTocOpen;
            if (this.isTocOpen) this.isSearchOpen = false;
        },

        toggleSearch() {
            this.isSearchOpen = !this.isSearchOpen;
            if (this.isSearchOpen) this.isTocOpen = false;
        },

        toggleFullscreen() {
            this.isFullscreen = !this.isFullscreen;
        },

        async savePosition(nodeSlug, scrollOffset, timestamp = null) {
            if (!this.entity?.id) {
                return;
            }

            try {
                await axios.post(route('reader.save-position'), {
                    entity_id: this.entity.id,
                    entity_type: this.type,
                    node_slug: nodeSlug || this.currentNode?.slug || '',
                    scroll_offset: Math.max(0, Math.round(Number(scrollOffset) || 0)),
                    timestamp: timestamp
                });
            } catch (error) {
                console.error('Failed to save reading position:', error);
            }
        },

        setSearchResults(results) {
            this.searchResults = results || [];
        },

        toggleBookmark(slug) {
            const index = this.bookmarks.indexOf(slug);
            if (index === -1) {
                this.bookmarks.push(slug);
            } else {
                this.bookmarks.splice(index, 1);
            }
            localStorage.setItem('reader_bookmarks', JSON.stringify(this.bookmarks));
        }
    }
});
