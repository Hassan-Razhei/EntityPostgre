<script setup>
import { inject, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { useTheme } from '../Core/useTheme';

const store = inject('readerStore');
const themeClasses = inject('themeClasses');
const { themes, setTheme } = useTheme();

const fontSizes = [12, 14, 16, 18, 20, 24, 28, 32];

const props = defineProps({
    isOpen: Boolean
});

const emit = defineEmits(['close']);

const dialogRef = ref(null);
let previouslyFocused = null;

const focusableSelector = 'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

const getFocusable = () => Array.from(dialogRef.value?.querySelectorAll(focusableSelector) || []);

const focusFirst = async () => {
    await nextTick();
    const items = getFocusable();
    (items[0] || dialogRef.value)?.focus();
};

const close = () => emit('close');

const handleKeydown = (event) => {
    if (event.key === 'Escape') {
        event.preventDefault();
        close();

        return;
    }

    if (event.key !== 'Tab') {
        return;
    }

    const items = getFocusable();

    if (items.length === 0) {
        event.preventDefault();
        dialogRef.value?.focus();

        return;
    }

    const first = items[0];
    const last = items[items.length - 1];

    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
};

watch(() => props.isOpen, async (isOpen) => {
    if (isOpen) {
        previouslyFocused = document.activeElement;
        document.addEventListener('keydown', handleKeydown);
        await focusFirst();
    } else {
        document.removeEventListener('keydown', handleKeydown);
        previouslyFocused?.focus?.();
        previouslyFocused = null;
    }
}, { immediate: true });

onMounted(() => {
    if (props.isOpen) {
        focusFirst();
    }
});

onUnmounted(() => {
    document.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-sm" @click.self="close">
        <div ref="dialogRef" role="dialog" aria-modal="true" aria-labelledby="reading-controls-title" tabindex="-1" :class="['w-full max-w-sm rounded-2xl shadow-2xl overflow-hidden animate-slide-up', themeClasses.bg, themeClasses.text]">
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 id="reading-controls-title" class="font-bold text-lg italic">إعدادات القراءة</h3>
                    <button @click="close" class="p-2 hover:bg-black/5 rounded-full transition-colors" aria-label="إغلاق إعدادات القراءة">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Theme Selection -->
                <div class="mb-8">
                    <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-3">السمة البصرية</label>
                    <div class="grid grid-cols-3 gap-3">
                        <button 
                            v-for="(theme, key) in themes" 
                            :key="key"
                            @click="setTheme(key)"
                            :class="[
                                'flex flex-col items-center gap-2 p-3 rounded-xl border-2 transition-all',
                                store.theme === key ? 'border-blue-500 scale-105 shadow-md' : 'border-transparent hover:bg-black/5'
                            ]"
                        >
                            <div :class="['h-8 w-8 rounded-full border border-black/10', theme.bg]"></div>
                            <span class="text-[10px] font-bold">{{ key === 'light' ? 'فاتح' : key === 'dark' ? 'داكن' : 'قديم' }}</span>
                        </button>
                    </div>
                </div>

                <!-- Font Size Selection -->
                <div class="mb-6">
                    <div class="flex items-center justify-between mb-3">
                        <label class="text-xs font-black text-slate-400 uppercase tracking-widest">حجم الخط</label>
                        <span class="text-xs font-mono font-bold px-2 py-1 bg-black/5 rounded-md">{{ store.fontSize }}px</span>
                    </div>
                    <div class="flex items-center gap-4">
                        <button 
                            @click="store.setFontSize(store.fontSize - 2)"
                            class="p-3 bg-black/5 rounded-xl hover:bg-black/10 transition-colors disabled:opacity-30"
                            :disabled="store.fontSize <= 12"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" />
                            </svg>
                        </button>
                        
                        <div class="flex-1 h-2 bg-black/5 rounded-full overflow-hidden relative">
                             <input 
                                type="range" 
                                :min="12" 
                                :max="32" 
                                :step="2"
                                v-model.number="store.fontSize"
                                @input="store.setFontSize(store.fontSize)"
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                             >
                             <div 
                                :class="['h-full transition-all duration-300', themeClasses.accent.replace('text-', 'bg-')]"
                                :style="{ width: `${((store.fontSize - 12) / (32 - 12)) * 100}%` }"
                             ></div>
                        </div>

                        <button 
                            @click="store.setFontSize(store.fontSize + 2)"
                            class="p-3 bg-black/5 rounded-xl hover:bg-black/10 transition-colors disabled:opacity-30"
                            :disabled="store.fontSize >= 32"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Display Sample -->
                <div :class="['p-4 rounded-xl border border-dashed mb-4', themeClasses.border, themeClasses.bg]">
                    <p :style="{ fontSize: `${store.fontSize}px` }" class="text-center truncate">
                        هذا مثال لنص القراءة
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.animate-slide-up {
    animation: slideUp 0.3s ease-out;
}

@keyframes slideUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>
