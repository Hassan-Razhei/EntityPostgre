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
  <NodeViewWrapper class="poetry-node">
    <div class="poetry-container">
      <div class="poetry-verse">
        <input
          :value="node.attrs.sadr"
          class="poetry-input poetry-sadr"
          aria-label="صدر البيت"
          placeholder="الصدر"
          @input="update('sadr', $event)"
        >
        <div class="poetry-separator">
          ***
        </div>
        <input
          :value="node.attrs.ajuz"
          class="poetry-input poetry-ajuz"
          aria-label="عجز البيت"
          placeholder="العجز"
          @input="update('ajuz', $event)"
        >
      </div>
      <div class="poetry-meta">
        <input
          :value="node.attrs.poet"
          class="poetry-input poetry-poet"
          aria-label="اسم الشاعر"
          placeholder="الشاعر"
          @input="update('poet', $event)"
        >
        <input
          :value="node.attrs.source"
          class="poetry-input poetry-source"
          aria-label="مصدر البيت"
          placeholder="المصدر"
          @input="update('source', $event)"
        >
      </div>
      <button type="button" class="poetry-delete" aria-label="حذف البيت" @click="deleteNode">حذف</button>
    </div>
  </NodeViewWrapper>
</template>

<style scoped>
.poetry-node {
    margin: 2rem 0;
}

.poetry-container {
    background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
    border-right: 4px solid #f59e0b;
    border-radius: 8px;
    padding: 1.5rem;
    font-family: 'Amiri', serif;
}

.poetry-verse {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    font-size: 1.25rem;
    line-height: 2;
    color: #78350f;
}

.poetry-sadr,
.poetry-ajuz {
    flex: 1;
    text-align: center;
}

.poetry-input {
    width: 100%;
    border: 0;
    border-bottom: 1px solid #fbbf24;
    background: transparent;
    color: #78350f;
    font-family: 'Amiri', serif;
    text-align: center;
    outline: none;
}

.poetry-sadr,
.poetry-ajuz {
    font-size: 1.25rem;
    line-height: 2;
}

.poetry-delete {
    margin-top: 0.75rem;
    color: #92400e;
    font-size: 0.75rem;
    text-decoration: underline;
}

.poetry-separator {
    color: #f59e0b;
    font-weight: bold;
}

.poetry-meta {
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid #fbbf24;
    display: flex;
    justify-content: space-between;
    font-size: 0.875rem;
    color: #92400e;
}

.poetry-poet {
    font-weight: 600;
}

.poetry-source {
    font-style: italic;
}
</style>
