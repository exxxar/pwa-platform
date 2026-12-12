<script setup>
import ModulePlaceholder from '../Shared/ModulePlaceholder.vue'

defineProps({
  tenantId: { type: [String, Number], required: true },
})
</script>

<template>
  <ModulePlaceholder
    title="Статистика тенанта"
    description="Отчёт по выбранному тенанту."
    section="Аналитика"
    :note="`Идентификатор из маршрута: ${tenantId}. Данные и визуализация появятся после подключения API.`"
  />
</template>
