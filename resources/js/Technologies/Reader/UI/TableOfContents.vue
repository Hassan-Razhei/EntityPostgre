<script setup>
import { ref, computed, inject, watch, onUnmounted } from 'vue';

const store = inject('readerStore');
const themeClasses = inject('themeClasses');

const searchQuery = ref('');
const expandedNodes = ref(new Set());
let scrollTimer = null;

const nodeKey = (node) => String(node._id || node.id);

/**
 * 1. Index wrapper entries instead of cloning or mutating store nodes.
 */
const hierarchyIndex = computed(() => {
    const index = new Map();

    store.hierarchy.forEach(node => {
        index.set(nodeKey(node), { node, children: [] });
    });

    store.hierarchy.forEach(node => {
        const parentId = node.parent_id;
        if (parentId && index.has(String(parentId))) {
            index.get(String(parentId)).children.push(index.get(nodeKey(node)));
        }
    });

    return index;
});

/**
 * 2. Flatten wrappers with level/expansion info; never write to store nodes.
 */
const treeData = computed(() => {
    const flatTree = [];

    const flatten = (entries, level = 0, parentExpanded = true) => {
        entries.forEach(entry => {
            const id = entry.node._id || entry.node.id;
            const isExpanded = expandedNodes.value.has(id);
            const hasChildren = entry.children.length > 0;

            flatTree.push({
                ...entry.node,
                level,
                isExpanded,
                hasChildren,
                isVisible: parentExpanded
            });

            if (hasChildren) {
                flatten(entry.children, level + 1, parentExpanded && isExpanded);
            }
        });
    };

    const roots = store.hierarchy
        .filter(node => !node.parent_id || !hierarchyIndex.value.has(String(node.parent_id)))
        .map(node => hierarchyIndex.value.get(nodeKey(node)));

    flatten(roots);

    return flatTree;
});

/**
 * 3. Filter nodes based on search while preserving structure if matches found in children
 */
const filteredHierarchy = computed(() => {
    if (!searchQuery.value.trim()) {
        return treeData.value.filter(n => n.isVisible);
    }
    
    const query = searchQuery.value.toLowerCase();
    
    // For search, we show all matching nodes and their parents (flattend list)
    // First find all matching IDs
    const matchedIds = new Set();
    const ancestorIds = new Set();
    
    store.hierarchy.forEach(node => {
        const title = node.title?.toLowerCase() || '';
        if (!title.includes(query)) {
            return;
        }

        matchedIds.add(nodeKey(node));

        // Add all ancestors to ensure path to match is visible
        let parentId = node.parent_id;
        while (parentId) {
            const key = String(parentId);
            if (ancestorIds.has(key)) {
                break;
            }
            ancestorIds.add(key);
            parentId = hierarchyIndex.value.get(key)?.node.parent_id;
        }
    });

    return treeData.value.filter(node => {
        const id = nodeKey(node);
        return matchedIds.has(id) || ancestorIds.has(id);
    });
});

const toggleNode = (nodeId) => {
    const next = new Set(expandedNodes.value);
    if (next.has(nodeId)) {
        next.delete(nodeId);
    } else {
        next.add(nodeId);
    }
    expandedNodes.value = next;
};

const handleNavigate = (node) => {
    store.navigate(node._id || node.id);
};

const expandAll = () => {
    const next = new Set(expandedNodes.value);
    store.hierarchy.forEach(node => {
        next.add(node._id || node.id);
    });
    expandedNodes.value = next;
};

const collapseAll = () => {
    expandedNodes.value = new Set();
};

// Auto-expand path to active node
watch(() => store.activeChildId, (newId) => {
    if (!newId) return;
    
    // 1. Expand parents
    const next = new Set(expandedNodes.value);
    let currentId = newId;
    while (currentId) {
        const entry = hierarchyIndex.value.get(String(currentId));
        if (entry && entry.node.parent_id) {
            next.add(entry.node.parent_id);
            currentId = entry.node.parent_id;
        } else {
            currentId = null;
        }
    }
    expandedNodes.value = next;

    // 2. Auto-scroll to active node (next tick to ensure DOM is updated)
    clearTimeout(scrollTimer);
    scrollTimer = setTimeout(() => {
        const activeEl = document.getElementById(`toc-node-${newId}`);
        if (activeEl) {
            activeEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }, 100);
}, { immediate: true });

onUnmounted(() => {
    clearTimeout(scrollTimer);
});

const emit = defineEmits(['close']);

</script>

<template>
    <div :class="['flex flex-col h-full border-l shadow-2xl transition-all duration-300', themeClasses.sidebar, themeClasses.border]">
        <!-- TOC Header -->
        <div :class="['p-6 border-b', themeClasses.border]">
            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center gap-2">
                    <span class="text-xl">📜</span>
                    <h3 class="font-bold text-xl italic tracking-tight">فهرس المحتوى</h3>
                </div>
                <button @click="emit('close')" class="p-2 hover:bg-black/5 rounded-full transition-colors lg:hidden" aria-label="إغلاق الفهرس">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- TOC Search & Controls -->
            <div class="flex items-center gap-2">
                <div class="relative group flex-1">
                    <input 
                        v-model="searchQuery"
                        type="text" 
                        placeholder="ابحث..."
                        aria-label="البحث في الفهرس"
                        class="w-full pr-10 pl-4 py-2.5 bg-black/5 border-transparent focus:bg-white focus:ring-2 focus:ring-blue-500/20 rounded-2xl text-xs transition-all"
                    >
                    <svg
                        class="w-4 h-4 absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-blue-500 transition-colors"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    ><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>

                <div class="flex items-center gap-1 shrink-0">
                    <button 
                        @click="expandAll"
                        class="p-2.5 rounded-xl bg-black/5 hover:bg-black/10 text-slate-600 transition-all"
                        title="توسيع الكل"
                        aria-label="توسيع الكل"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <button 
                        @click="collapseAll"
                        class="p-2.5 rounded-xl bg-black/5 hover:bg-black/10 text-slate-600 transition-all"
                        title="طي الكل"
                        aria-label="طي الكل"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- TOC List -->
        <div class="flex-1 overflow-y-auto p-4 custom-scrollbar">
            <nav class="space-y-1">
                <div 
                    v-for="node in filteredHierarchy" 
                    :key="node.id || node._id"
                    :id="`toc-node-${node.id || node._id}`"
                    :class="[
                        'w-full text-right p-3 my-1 transition-all duration-300 flex items-center gap-2 group cursor-pointer relative',
                        String(node._id || node.id) === String(store.activeChildId)
                            ? 'bg-blue-500 text-white shadow-xl shadow-blue-500/30 rounded-2xl scale-[1.02]' 
                            : 'hover:bg-black/5 dark:hover:bg-white/5 rounded-xl text-slate-700 dark:text-slate-300'
                    ]"
                    :style="{ marginRight: (String(node._id || node.id) === String(store.activeChildId) ? 0 : node.level * 1.2) + 'rem' }"
                    @click="handleNavigate(node)"
                >
                    <!-- Expand/Collapse Button (Logical Property for RTL) -->
                    <button 
                        v-if="node.hasChildren"
                        @click.stop="toggleNode(node._id || node.id)"
                        class="shrink-0 p-1 rounded-lg transition-transform duration-300"
                        :class="[
                            String(node._id || node.id) === String(store.activeChildId) ? 'hover:bg-white/20' : 'hover:bg-black/10 dark:hover:bg-white/10',
                            { 'rotate-0': !node.isExpanded, '-rotate-90': node.isExpanded }
                        ]"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                    <div v-else class="w-6 shrink-0 flex items-center justify-center opacity-40">•</div>

                    <div class="flex-1 min-w-0">
                        <div :class="['truncate text-sm transition-all', String(node._id || node.id) === String(store.activeChildId) ? 'font-bold' : 'font-medium group-hover:translate-x-[-2px]']">
                            {{ node.title }}
                        </div>
                    </div>

                    <svg 
                        v-if="String(node._id || node.id) === String(store.activeChildId)"
                        xmlns="http://www.w3.org/2000/svg" 
                        class="h-5 w-5 shrink-0 opacity-100 animate-pulse ml-2" 
                        fill="none" 
                        viewBox="0 0 24 24" 
                        stroke="currentColor"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </div>

                <div v-if="filteredHierarchy.length === 0" class="flex flex-col items-center justify-center py-20 opacity-20">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 9.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <p class="text-sm font-bold italic">لا يوجد نتائج للبحث</p>
                </div>
            </nav>
        </div>

        <!-- TOC Footer -->
        <div :class="['p-4 border-t text-center', themeClasses.border]">
            <p class="text-[10px] font-black opacity-30 uppercase tracking-widest text-wrap">
                إجمالي الأقسام: {{ store.hierarchy.length }}
            </p>
        </div>
    </div>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: rgba(0, 0, 0, 0.05);
  border-radius: 10px;
}
.theme-dark .custom-scrollbar::-webkit-scrollbar-thumb {
  background: rgba(255, 255, 255, 0.05);
}
</style>

