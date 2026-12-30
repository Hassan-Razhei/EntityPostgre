import { defineStore } from 'pinia'

export const useManuscriptStore = defineStore('manuscript', {
    state: () => ({
        // Data
        manuscript: null,
        siblings: [],

        // Navigation State
        shotNumber: 1,
        versionShots: {},
        activeSlug: null,

        // View State
        viewMode: 'list', // 'list', 'grid', 'default'
        isCompareMode: false,
        selectedVersionIds: [],
        panelWidths: [],

        // Viewer State (Pan/Zoom)
        zoomLevel: 1.0,
        isPanning: false,

        // Responsive
        windowWidth: 1024
    }),

    getters: {
        // Computed Versions List (Merges Main + Siblings)
        allVersions: (state) => {
            if (!state.manuscript) return [];

            const copyLabel = (version) => {
                const copySymbol = version.copy_symbol?.trim();
                if (copySymbol) return copySymbol;

                return version.original_title?.trim() || '';
            };

            const entries = [
                {
                    id: state.manuscript.id,
                    name: copyLabel(state.manuscript) || state.manuscript.catalog_number || state.manuscript.work_code || 'الأصل',
                    manuscript: state.manuscript,
                    pages: state.manuscript.children || []
                },
                ...(state.siblings || []).map(s => ({
                    id: s.id,
                    name: copyLabel(s) || s.catalog_number || s.work_code || s.title || 'نسخة أخرى',
                    manuscript: s,
                    pages: s.children || []
                }))
            ];

            const labelCounts = new Map();
            for (const entry of entries) {
                labelCounts.set(entry.name, (labelCounts.get(entry.name) || 0) + 1);
            }

            const usedLabels = new Map();
            return entries.map((entry) => {
                let name = entry.name;

                if ((labelCounts.get(name) || 0) > 1) {
                    const title = entry.manuscript.title?.trim();
                    if (title && title !== name) {
                        name = `${name} (${title})`;
                    }
                }

                const seen = (usedLabels.get(name) || 0) + 1;
                usedLabels.set(name, seen);
                if (seen > 1) {
                    name = `${name} #${seen}`;
                }

                return name === entry.name ? entry : { ...entry, name };
            });
        },

        // Filtered Versions for Display
        displayedVersions() {
            return this.allVersions.filter(v => this.selectedVersionIds.includes(v.id));
        },

        // Max pages across selected versions
        totalPages() {
            if (this.displayedVersions.length === 0) return 0;
            return Math.max(...this.displayedVersions.map(v => v.pages.length));
        },

        // Get URL for current shot of a specific version
        getPageUrl: (state) => (shotIndex, version) => {
            if (!version || !version.pages || version.pages.length === 0) return '';
            const page = version.pages[shotIndex - 1];
            const rawUrl = page?.image_url || page?.metadata?.image_url || version.manuscript?.file_path || version.manuscript?.cover_path || '';
            if (!rawUrl) return '';
            if (rawUrl.startsWith('http://') || rawUrl.startsWith('https://') || rawUrl.startsWith('/') || rawUrl.startsWith('blob:')) {
                return rawUrl;
            }
            return '/media/' + rawUrl;
        },

        getVersionShot: (state) => (versionId) => {
            return state.versionShots[versionId] || state.shotNumber;
        }
    },

    actions: {
        reset() {
            // Data
            this.manuscript = null;
            this.siblings = [];

            // Navigation State
            this.shotNumber = 1;
            this.versionShots = {};
            this.activeSlug = null;

            // View State
            this.viewMode = 'list';
            this.isCompareMode = false;
            this.selectedVersionIds = [];
            this.panelWidths = [];

            // Viewer State (Pan/Zoom)
            this.zoomLevel = 1.0;
            this.isPanning = false;
            // windowWidth intentionally kept (responsive state, not per-entity)
        },

        setResource(manuscript, siblings = [], initialChildId = null) {
            // Never leak navigation/view state from a previous entity
            this.reset();

            this.manuscript = manuscript;
            this.siblings = siblings;

            // Initialize selection (Default to Main)
            if (manuscript) {
                this.selectedVersionIds = [manuscript.id];
            }

            const pages = this.allVersions[0]?.pages || [];
            const pageIndex = initialChildId
                ? pages.findIndex(p => (p._id || p.id) === initialChildId || p.slug === initialChildId)
                : -1;

            // Deep links carry a content-node UUID; legacy callers may still pass a slug.
            this.activeSlug = pageIndex !== -1 ? pages[pageIndex].slug : initialChildId;

            if (pageIndex !== -1) {
                this.shotNumber = pageIndex + 1;
            }
        },

        setShot(number) {
            const parsed = Number(number);
            if (!Number.isFinite(parsed) || parsed < 1 || parsed > this.totalPages) return;
            this.shotNumber = parsed;
            // Sync all version shots to global shot number
            this.versionShots = {};
        },

        maxPagesForVersion(versionId) {
            const version = this.allVersions.find(v => v.id === versionId);
            return version?.pages?.length || this.totalPages || 1;
        },

        clampShotForVersion(versionId, shot) {
            const parsed = Number(shot);
            if (!Number.isFinite(parsed)) return 1;
            const maxPages = this.maxPagesForVersion(versionId);
            return Math.min(Math.max(1, Math.trunc(parsed)), maxPages);
        },

        ensureVersionShot(versionId) {
            if (this.versionShots[versionId] === undefined) {
                this.versionShots[versionId] = this.clampShotForVersion(versionId, this.shotNumber);
            }
        },

        setVersionShot(versionId, number) {
            const version = this.allVersions.find(v => v.id === versionId);
            const maxPages = version?.pages?.length || this.totalPages;
            const parsed = parseInt(number, 10);
            if (!isNaN(parsed) && parsed >= 1 && parsed <= maxPages) {
                this.versionShots[versionId] = parsed;
            }
        },

        // Toggle Version (Compare Mode Logic)
        toggleVersionSelection(versionId) {
            if (!this.isCompareMode) {
                // Single Mode: Direct switch
                this.selectedVersionIds = [versionId];
            } else {
                // Compare Mode: Toggle
                const index = this.selectedVersionIds.indexOf(versionId);
                if (index === -1) {
                    this.selectedVersionIds.push(versionId);
                    this.ensureVersionShot(versionId);
                } else if (this.selectedVersionIds.length > 1) {
                    // Prevent deselecting last one
                    this.selectedVersionIds.splice(index, 1);
                }
            }

            // Reset widths distribution
            this.distributeWidths();
        },

        distributeWidths() {
            const count = this.displayedVersions.length;
            if (count > 0) {
                this.panelWidths = new Array(count).fill(100 / count);
            }
        },

        setCompareMode(value) {
            if (value) {
                this.isCompareMode = true;
                // Automatically select first 2 versions if only 1 was selected
                if (this.selectedVersionIds.length <= 1 && this.allVersions.length > 1) {
                    this.selectedVersionIds = this.allVersions.slice(0, 2).map(v => v.id);
                }
                this.selectedVersionIds.forEach(id => this.ensureVersionShot(id));
                // Automatically switch viewMode to 'list' so CompareView is immediately displayed
                this.viewMode = 'list';
                this.distributeWidths();
            } else {
                const toKeep = this.selectedVersionIds[0] || this.manuscript?.id;
                this.isCompareMode = false;
                if (toKeep) {
                    const keptShot = this.versionShots[toKeep];
                    this.selectedVersionIds = [toKeep];
                    this.shotNumber = keptShot !== undefined
                        ? keptShot
                        : this.clampShotForVersion(toKeep, this.shotNumber);
                }
                this.versionShots = {};
            }
        }
    }
})
