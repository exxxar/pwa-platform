
<template>
    <div class="permission-edit-page">
        <div class="page-header">
            <div>
                <h1 class="page-title">Редактировать разрешение</h1>
                <p class="page-subtitle">
                    {{ permission?.label || permission?.name || 'Загрузка...' }}
                </p>
            </div>
        </div>

        <!-- Загрузка -->
        <div v-if="loading" class="loading-state">
            <div class="spinner"></div>
            <span>Загрузка разрешения...</span>
        </div>

        <!-- Форма -->
        <form
            v-else-if="permission"
            class="permission-form"
            @submit.prevent="handleSubmit"
        >
            <!-- Основная информация -->
            <div class="form-section">
                <h2 class="section-title">Основная информация</h2>

                <div class="form-grid">
                    <Input
                        v-model="form.name"
                        label="Системное имя"
                        placeholder="users.view"
                        :error="errors.name?.[0]"
                        required
                        hint="Уникальный идентификатор разрешения. Например: users.view"
                    />

                    <Input
                        v-model="form.label"
                        label="Отображаемое название"
                        placeholder="Просмотр пользователей"
                        :error="errors.label?.[0]"
                        hint="Название, которое отображается в интерфейсе"
                    />

                    <Input
                        v-model="form.guard_name"
                        label="Guard"
                        placeholder="web"
                        :error="errors.guard_name?.[0]"
                        required
                        hint="Контекст авторизации, например web или tenant"
                    />
                </div>
            </div>

            <!-- Информация о разрешении -->
            <div class="form-section">
                <h2 class="section-title">Информация</h2>

                <div class="info-grid">
                    <div class="info-card">
                        <span class="info-label">ID разрешения</span>
                        <strong>{{ permission.id }}</strong>
                    </div>

                    <div class="info-card">
                        <span class="info-label">Создано</span>
                        <strong>{{ formatDate(permission.created_at) }}</strong>
                    </div>

                    <div class="info-card">
                        <span class="info-label">Последнее изменение</span>
                        <strong>{{ formatDate(permission.updated_at) }}</strong>
                    </div>

                    <div class="info-card">
                        <span class="info-label">Используется в ролях</span>
                        <strong>
                            {{ permission.roles_count ?? permission.roles?.length ?? 0 }}
                        </strong>
                    </div>
                </div>
            </div>

            <!-- Предупреждение -->
            <div class="form-notice">
                <span class="notice-icon">ℹ️</span>
                <div>
                    <strong>Обратите внимание</strong>
                    <p>
                        Изменение системного имени или Guard может повлиять
                        на работу проверок доступа и назначение разрешения ролям.
                        Перед изменением проверьте связанные роли.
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
                    :loading="saving"
                    :disabled="saving"
                >
                    Сохранить изменения
                </Button>
            </div>
        </form>

        <!-- Ошибка загрузки -->
        <div v-else class="error-state">
            <div class="error-icon">⚠️</div>
            <h3>Разрешение не найдено</h3>
            <p>
                Не удалось загрузить разрешение или оно было удалено.
            </p>

            <Button
                variant="outline"
                @click="router.push({ name: 'admin.permissions.index' })"
            >
                Вернуться к списку
            </Button>
        </div>
    </div>
</template>

<script setup>
import { reactive, ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { useApi } from '../../composables/useApi'
import { useNotifications } from '../../composables/useNotifications'

import Button from '../../components/UI/Button.vue'
import Input from '../../components/UI/Input.vue'

const route = useRoute()
const router = useRouter()

const api = useApi()
const notifications = useNotifications()

const permissionId = route.params.id

const permission = ref(null)

const loading = ref(true)
const saving = ref(false)

const errors = ref({})

const form = reactive({
    name: '',
    label: '',
    guard_name: 'web',
})

// Загрузка разрешения
const loadPermission = async () => {
    loading.value = true

    try {
        const response = await api.get(`/permissions/${permissionId}`)

        const result = response?.data ?? response

        permission.value = result?.data ?? result

        if (!permission.value?.id) {
            throw new Error('Разрешение не найдено')
        }

        // Заполняем форму
        form.name = permission.value.name || ''
        form.label = permission.value.label || ''
        form.guard_name = permission.value.guard_name || 'web'

    } catch (error) {
        console.error('Ошибка загрузки разрешения:', error)

        permission.value = null

        notifications.error(
            error.response?.data?.message ||
            'Не удалось загрузить разрешение'
        )
    } finally {
        loading.value = false
    }
}

// Сохранение
const handleSubmit = async () => {
    if (saving.value) return

    saving.value = true
    errors.value = {}

    try {
        await api.put(`/permissions/${permissionId}`, {
            name: form.name.trim(),
            label: form.label.trim(),
            guard_name: form.guard_name.trim(),
        })

        notifications.success('Разрешение успешно обновлено')

        router.push({ name: 'admin.permissions.index' })

    } catch (error) {
        console.error('Ошибка обновления разрешения:', error)

        if (error.response?.status === 422) {
            errors.value = error.response.data.errors || {}

            notifications.error(
                'Пожалуйста, исправьте ошибки в форме'
            )
        } else {
            notifications.error(
                error.response?.data?.message ||
                'Ошибка при обновлении разрешения'
            )
        }
    } finally {
        saving.value = false
    }
}

// Форматирование даты
const formatDate = (date) => {
    if (!date) return '—'

    return new Date(date).toLocaleDateString('ru-RU', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    })
}

onMounted(() => {
    loadPermission()
})
</script>

<style scoped>
.permission-edit-page {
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

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px;
}

.info-card {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 16px;
    background: #f7fafc;
    border-radius: 8px;
}

.info-label {
    color: #718096;
    font-size: 13px;
}

.info-card strong {
    color: #2d3748;
    font-size: 15px;
}

.form-notice {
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

.form-notice strong {
    display: block;
    margin-bottom: 5px;
}

.form-notice p {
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

.loading-state {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding: 60px;
    color: #718096;
}

.spinner {
    width: 32px;
    height: 32px;
    border: 3px solid #e2e8f0;
    border-top-color: #667eea;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}

@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}

.error-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 60px 20px;
    background: white;
    border-radius: 12px;
}

.error-icon {
    font-size: 36px;
    margin-bottom: 12px;
}

.error-state h3 {
    color: #2d3748;
    margin: 0 0 8px;
}

.error-state p {
    color: #718096;
    margin: 0 0 24px;
}

@media (max-width: 768px) {
    .permission-form {
        padding: 20px;
    }

    .form-grid,
    .info-grid {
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
