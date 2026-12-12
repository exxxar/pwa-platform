<script setup>
import ModulePlaceholder from '../Shared/ModulePlaceholder.vue'

defineProps({
  userId: { type: [String, Number], required: true },
})
</script>

<template>
  <ModulePlaceholder
    title="Цепочка рефералов"
    description="Дерево приглашений выбранного пользователя."
    section="Маркетинг"
    :note="`Идентификатор из маршрута: ${userId}. Данные и визуализация появятся после подключения API.`"
  />
</template>
