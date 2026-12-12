<script setup>
import { RouterLink } from 'vue-router'
</script>

<template>
  <div class="container-fluid py-5">
    <div class="mx-auto text-center" style="max-width: 560px">
      <div class="display-1 fw-bold text-secondary">404</div>
      <h1 class="h3 fw-bold mb-3">Страница не найдена</h1>
      <p class="text-secondary mb-4">Такого адреса нет в административной панели.</p>
      <RouterLink class="btn btn-primary" :to="{ name: 'admin.dashboard' }">Вернуться на главную</RouterLink>
    </div>
  </div>
</template>
