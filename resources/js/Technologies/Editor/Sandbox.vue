<script setup>
import EditorClient from './EditorClient.vue'
import { useEditorStore } from '@/Technologies/Store/EditorStore'
import { onMounted, ref } from 'vue'

const store = useEditorStore()
const notice = ref('')

const sampleContent = '<p>مرحباً بك في بيئة المحرر المعزولة (Sandbox)! 🧪</p><p>يمكنك تجربة كل خصائص المحرر هنا بحرية.</p>'

// Mock Data for Store to enable Toolbar interactions
onMounted(() => {
    store.setEditorMode('book')
    store.loadDocument(
        { id: 999, title: 'Sandbox Entity' },
        { id: 1, slug: 'sandbox-slug', title: 'Sandbox Page', content: sampleContent }
    )
})

const handleMockSave = () => {
    if (!store.editor) {
        return
    }

    if (import.meta.env.DEV) {
        console.log('--- Editor JSON Output ---')
        console.log(JSON.stringify(store.editor.getJSON(), null, 2))
        notice.value = 'تم طباعة الـ JSON في الكونسول للفحص'

        return
    }

    notice.value = 'طباعة JSON متاحة في بيئة التطوير فقط.'
}
</script>

<template>
  <div
    class="h-screen bg-gray-50 font-ui flex flex-col overflow-hidden"
    dir="rtl"
  >
    <div
      v-if="notice"
      class="fixed bottom-4 left-4 z-[100] rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm text-emerald-800 shadow-lg"
      role="status"
    >
      {{ notice }}
      <button type="button" class="ml-3 font-bold" aria-label="إغلاق التنبيه" @click="notice = ''">×</button>
    </div>
    <!-- Sandbox Header (Minimal) -->
    <div class="flex items-center justify-between px-4 py-2 bg-white border-b border-gray-200 shrink-0 z-40">
      <div class="flex items-center gap-3">
        <span class="text-xl">🏗️</span>
        <div>
          <h1 class="text-sm font-bold text-gray-800 leading-none">
            مختبر المحرر
          </h1>
          <p class="text-[10px] text-gray-400 leading-none mt-0.5">
            Sandbox Environment
          </p>
        </div>
      </div>
      <div class="flex gap-2">
        <button class="px-3 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50 text-xs">
          تصفير
        </button>
        <button 
            dusk="sandbox-mock-save"
            class="px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 text-xs shadow-sm"
            @click="handleMockSave"
        >
          حفظ وهمي (Log JSON)
        </button>
      </div>
    </div>

    <!-- The Editor Assembly (Full Screen) -->
    <div class="flex-1 overflow-hidden">
      <EditorClient :initial-content="sampleContent" />
    </div>
  </div>
</template>

<style>
.font-ui {
    font-family: 'Inter', 'Noto Sans Arabic', sans-serif;
}
</style>
