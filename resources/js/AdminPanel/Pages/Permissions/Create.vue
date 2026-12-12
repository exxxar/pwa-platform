
<template>
    <div class="permission-create-page">
        <div class="page-header">
            <div>
                <h1 class="page-title">Создать разрешение</h1>
                <p class="page-subtitle">
                    Создайте системное разрешение для управления доступом
                </p>
            </div>
        </div>

        <form @submit.prevent="handleSubmit" class="permission-form">
            <!-- Основная информация -->
            <div class="form-section">
                <h2 class="section-title">Основная информация</h2>

                <div class="form-grid">
                    <Input
                        v-model="form.name"
                        label="Системное имя"
                        placeholder="orders.view"
                        :error="errors.name?.[0]"
                        required
                        hint="Уникальный идентификатор. Например: orders.view, users.create"
                    />

                    <Input
                        v-model="form.label"
                        label="Отображаемое название"
                        placeholder="Просмотр заказов"
                        :error="errors.label?.[0]"
                        required
                        hint="Понятное название разрешения для администратора"
                    />

                    <Input
                        v-model="form.guard_name"
                        label="Guard"
                        placeholder="web"
                        :error="errors.guard_name?.[0]"
                        required
                        hint="Контекст авторизации: web или tenant"
                    />
                </div>
            </div>

            <!-- Подсказка -->
            <div class="form-section">
                <h2 class="section-title">Принцип именования</h2>

                <div class="naming-info">
                    <div class="naming-item">
                        <span class="naming-code">orders.view</span>
                        <span class="naming-description">
                            Просмотр заказов
                        </span>
                    </div>

                    <div class="naming-item">
                        <span class="naming-code">orders.create</span>
                        <span class="naming-description">
                            Создание заказов
                        </span>
                    </div>

                    <div class="naming-item">
                        <span class="naming-code">orders.update</span>
                        <span class="naming-description">
                            Редактирование заказов
                        </span>
                    </div>

                    <div class="naming-item">
                        <span class="naming-code">orders.delete</span>
                        <span class="naming-description">
                            Удаление заказов
                        </span>
                    </div>
                </div>

                <p class="section-hint">
                    Рекомендуется использовать структуру
                    <strong>модуль.действие</strong>.
                    Это упрощает группировку разрешений и проверку доступа.
                </p>
            </div>

            <!-- Информация о Guard -->
            <div class="guard-notice">
                <span class="notice-icon">ℹ️</span>

                <div>
                    <strong>Обратите внимание на Guard</strong>
                    <p>
                        Разрешение с Guard web предназначено для глобальной
                        системы авторизации. Guard tenant используется
                        для пользователей внутри конкретного тенанта.
                        Роли и разрешения должны иметь совместимый Guard.
                    </p>
                </div>
            </div>

            <!-- Действия -->
            <div class="form-actions">
                <Button
                    type="button"
                    variant="outline"
                    @click="router.push({ name: 'admin.permissions.index' })"
                >
                    Отмена
                </Button>

                <Button
                    type="submit"
                    variant="primary"
                    :loading="loading"
                    :disabled="loading"
                >
                    Создать разрешение
                </Button>
            </div>
        </form>
    </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'

import { useApi } from '../../composables/useApi'
import { useNotifications } from '../../composables/useNotifications'

import Button from '../../components/UI/Button.vue'
import Input from '../../components/UI/Input.vue'

const router = useRouter()
const api = useApi()
const notifications = useNotifications()

const loading = ref(false)
const errors = ref({})

const form = reactive({
    name: '',
    label: '',
    guard_name: 'web',
})

const handleSubmit = async () => {
    if (loading.value) return

    loading.value = true
    errors.value = {}

    try {
        await api.post('/permissions', {
            name: form.name.trim(),
            label: form.label.trim(),
            guard_name: form.guard_name.trim(),
        })

        notifications.success('Разрешение успешно создано')

        router.push({
            name: 'admin.permissions.index',
        })
    } catch (error) {
        console.error('Ошибка создания разрешения:', error)

        if (error.response?.status === 422) {
            errors.value = error.response.data.errors || {}

            notifications.error(
                'Пожалуйста, исправьте ошибки в форме'
            )
        } else {
            notifications.error(
                error.response?.data?.message ||
                'Ошибка при создании разрешения'
            )
        }
    } finally {
        loading.value = false
    }
}
</script>

<style scoped>
.permission-create-page {
    max-width: 1200px;
    margin: 0 auto;
}

.page-header {
    margin-bottom: 32px;
}

.page-title {
    font-size: 32px;
    font-weight: 700;
    color: #1a202c;
    margin: 0 0 8px;
}

.page-subtitle {
    font-size: 16px;
    color: #718096;
    margin: 0;
}

.permission-form {
    background: white;
    border-radius: 12px;
    padding: 32px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.form-section {
    margin-bottom: 36px;
}

.section-title {
    font-size: 20px;
    font-weight: 600;
    color: #1a202c;
    margin: 0 0 20px;
    padding-bottom: 12px;
    border-bottom: 2px solid #e2e8f0;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.naming-info {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 12px;
}

.naming-item {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 14px 16px;
    background: #f7fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
}

.naming-code {
    font-family: 'Courier New', monospace;
    font-size: 14px;
    font-weight: 600;
    color: #4c51bf;
}

.naming-description {
    font-size: 13px;
    color: #718096;
}

.section-hint {
    margin: 16px 0 0;
    color: #718096;
    font-size: 13px;
    line-height: 1.6;
}

.guard-notice {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 16px;
    margin-bottom: 28px;
    background: #ebf8ff;
    border: 1px solid #bee3f8;
    border-radius: 8px;
    color: #2c5282;
}

.notice-icon {
    font-size: 20px;
}

.guard-notice strong {
    display: block;
    margin-bottom: 5px;
}

.guard-notice p {
    margin: 0;
    font-size: 13px;
    line-height: 1.6;
}

.form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    padding-top: 24px;
    border-top: 1px solid #e2e8f0;
}

@media (max-width: 768px) {
    .permission-form {
        padding: 20px;
    }

    .form-grid,
    .naming-info {
        grid-template-columns: 1fr;
    }

    .page-title {
        font-size: 26px;
    }

    .form-actions {
        flex-direction: column-reverse;
    }
}
</style>
