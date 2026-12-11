<script setup>
import { NodeViewWrapper } from '@tiptap/vue-3'

const props = defineProps({
    node: Object,
    updateAttributes: Function,
    deleteNode: Function
})

const update = (field, event) => {
    props.updateAttributes?.({ [field]: event.target.value })
}
</script>

<template>
  <NodeViewWrapper class="quranic-verse-node">
    <div class="quranic-container">
      <div class="quranic-icon">
        📿
      </div>
      <div class="quranic-content">
        <textarea
          :value="node.attrs.text"
          class="quranic-textarea"
          rows="3"
          aria-label="نص الآية"
          placeholder="نص الآية..."
          @input="update('text', $event)"
        ></textarea>
        <div class="quranic-reference">
          <input
            :value="node.attrs.surah"
            class="quranic-input"
            aria-label="اسم السورة"
            placeholder="السورة"
            @input="update('surah', $event)"
          >
          <input
            :value="node.attrs.ayah"
            class="quranic-input"
            aria-label="رقم الآية"
            placeholder="رقم الآية"
            @input="update('ayah', $event)"
          >
        </div>
        <button type="button" class="quranic-delete" aria-label="حذف الآية" @click="deleteNode">حذف</button>
      </div>
    </div>
  </NodeViewWrapper>
</template>

<style scoped>
.quranic-verse-node {
    margin: 2rem 0;
}

.quranic-container {
    background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
    border-right: 4px solid #3b82f6;
    border-radius: 8px;
    padding: 1.5rem;
    display: flex;
    gap: 1rem;
    align-items: flex-start;
}

.quranic-icon {
    font-size: 2rem;
    flex-shrink: 0;
}

.quranic-content {
    flex: 1;
}

.quranic-text {
    font-family: 'Amiri', serif;
    font-size: 1.5rem;
    line-height: 2.5;
    color: #1e3a8a;
    text-align: center;
    margin-bottom: 1rem;
}

.quranic-textarea {
    width: 100%;
    border: 0;
    border-bottom: 1px solid #93c5fd;
    background: transparent;
    color: #1e3a8a;
    font-family: 'Amiri', serif;
    font-size: 1.5rem;
    line-height: 2.2;
    text-align: center;
    resize: vertical;
    outline: none;
    margin-bottom: 1rem;
}

.quranic-input {
    width: 45%;
    border: 0;
    border-bottom: 1px solid #93c5fd;
    background: transparent;
    color: #1e40af;
    font-weight: 600;
    text-align: center;
    outline: none;
}

.quranic-delete {
    margin-top: 0.75rem;
    color: #1e40af;
    font-size: 0.75rem;
    text-decoration: underline;
}

.quranic-reference {
    text-align: center;
    font-size: 0.875rem;
    color: #1e40af;
    font-weight: 600;
    padding-top: 0.75rem;
    border-top: 1px solid #93c5fd;
}
</style>
