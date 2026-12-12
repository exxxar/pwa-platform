<script setup>
defineProps({
  title: { type: String, required: true },
  description: { type: String, default: '' },
  section: { type: String, default: 'Раздел администрирования' },
  note: { type: String, default: 'Страница создана. Для отображения реальных данных необходимо подключить API.' },
})
</script>

<template>
  <div class="container-fluid py-4">
    <div class="mb-4">
      <div class="text-uppercase small fw-semibold text-secondary mb-2">{{ section }}</div>
      <h1 class="h3 fw-bold mb-2">{{ title }}</h1>
      <p v-if="description" class="text-secondary mb-0">{{ description }}</p>
    </div>

    <div class="row g-3 mb-4">
      <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body">
            <div class="small text-secondary mb-2">Состояние модуля</div>
            <div class="h5 mb-1">Интерфейс готов</div>
            <div class="small text-secondary">Ожидает подключения данных</div>
          </div>
        </div>
      </div>
      <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body">
            <div class="small text-secondary mb-2">Записей</div>
            <div class="h4 mb-1">—</div>
            <div class="small text-secondary">Нет загруженных данных</div>
          </div>
        </div>
      </div>
      <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body">
            <div class="small text-secondary mb-2">Последнее обновление</div>
            <div class="h5 mb-1">—</div>
            <div class="small text-secondary">API ещё не подключено</div>
          </div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body p-4">
        <div class="d-flex align-items-start gap-3">
          <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3">
            <span class="fw-bold">i</span>
          </div>
          <div>
            <h2 class="h6 fw-bold mb-2">Раздел подготовлен</h2>
            <p class="text-secondary mb-0">{{ note }}</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
