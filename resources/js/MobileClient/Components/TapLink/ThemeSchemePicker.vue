<template>
  <div class="theme-scheme-picker">
    <div class="d-flex align-items-center gap-2 mb-3"><div class="scheme-icon">◈</div><div><div class="fw-semibold">Цветовая схема</div><small class="text-muted">Меняет фон, карточки и текст всей страницы</small></div></div>
    <div class="schemes-grid">
      <button v-for="scheme in schemes" :key="scheme.id" class="scheme-card" :class="{ active: modelValue === scheme.id }" @click="select(scheme)" type="button">
        <div class="scheme-preview" :style="previewStyle(scheme)"><div class="preview-header"></div><div class="preview-body"><i></i><i></i><b></b></div></div>
        <div class="scheme-name">{{ scheme.name }}</div><span v-if="modelValue === scheme.id" class="scheme-check">✓</span>
      </button>
    </div>
  </div>
</template>
<script>
import { themeSchemes } from './themeSchemes'
export default {
  name:'ThemeSchemePicker', props:{ modelValue:{type:String,default:'default'}, dark:{type:Boolean,default:false} }, emits:['update:modelValue','scheme-change'],
  data:()=>({schemes:themeSchemes}),
  methods:{ select(scheme){ this.$emit('update:modelValue',scheme.id); this.$emit('scheme-change',scheme) }, previewStyle(scheme){ const p=this.dark?scheme.dark:scheme.light; return {'--preview-bg':p['body-bg'],'--preview-header':p.primary,'--preview-line':p['border-color'],'--preview-button':p.primary} } }
}
</script>
<style scoped>
.scheme-icon{width:38px;height:38px;border-radius:11px;background:var(--tl-accent,#6257e8);color:#fff;display:grid;place-items:center;font-size:21px}.schemes-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(92px,1fr));gap:10px}.scheme-card{position:relative;background:var(--tl-surface,#fff);color:var(--tl-text,#172033);border:1px solid var(--tl-border,#e1e6ed);border-radius:12px;padding:7px;cursor:pointer}.scheme-card.active{border:2px solid var(--tl-accent,#6257e8);padding:6px;box-shadow:0 0 0 3px var(--tl-accent-soft, #6257e820)}.scheme-preview{height:74px;border-radius:7px;background:var(--preview-bg);overflow:hidden;border:1px solid var(--preview-line)}.preview-header{height:17px;background:var(--preview-header)}.preview-body{padding:7px;display:grid;gap:5px}.preview-body i{height:4px;width:90%;background:var(--preview-line);border-radius:4px}.preview-body i:nth-child(2){width:60%}.preview-body b{height:9px;width:42%;background:var(--preview-button);border-radius:4px}.scheme-name{display:block;font-size:11px;font-weight:700;text-align:center;padding-top:6px}.scheme-check{position:absolute;right:4px;top:4px;width:18px;height:18px;border-radius:50%;background:var(--tl-accent,#6257e8);color:#fff;font-size:12px;display:grid;place-items:center}
</style>
