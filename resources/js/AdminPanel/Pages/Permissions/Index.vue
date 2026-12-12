
<template>
    <div class="permissions-page">
        <div class="page-header">
            <div>
                <h1 class="page-title">Разрешения</h1>
                <p class="page-subtitle">
                    Управление системными разрешениями и доступом ролей
                </p>
            </div>

            <Button
                v-if="authStore.hasPermission('permissions.create')"
                variant="primary"
                @click="$router.push({ name: 'admin.permissions.create' })"
            >
                <template #icon>➕</template>
                Создать разрешение
            </Button>
        </div>

        <DataTable
            :columns="columns"
            :data="data"
            :loading="loading"
            :pagination="{ last_page: 1 }"
            :show-pagination="false"
        >
            <!-- Название разрешения -->
            <template #cell-name="{ row }">
                <div class="permission-name-cell">
                    <div class="permission-name">
                        {{ row.label || row.name }}
                    </div>
                    <div class="permission-system-name">
                        {{ row.name }}
                    </div>
                </div>
            </template>

            <!-- Guard -->
            <template #cell-guard_name="{ row }">
                <StatusBadge
                    :variant="row.guard_name === 'tenant' ? 'info' : 'primary'"
                >
                    {{ row.guard_name || 'web' }}
                </StatusBadge>
            </template>

            <!-- Количество ролей -->
            <template #cell-roles_count="{ row }">
                <StatusBadge variant="info">
                    {{ row.roles_count ?? row.roles?.length ?? 0 }}
                    ролей
                </StatusBadge>
            </template>

            <!-- Дата создания -->
            <template #cell-created_at="{ row }">
                {{ formatDate(row.created_at) }}
            </template>

            <!-- Действия -->
            <template #cell-actions="{ row }">
                <div class="actions-cell">
                    <Button
                        v-if="authStore.hasPermission('permissions.update')"
                        variant="outline"
                        size="sm"
                        icon-only
                        title="Редактировать"
                        @click="
                            $router.push({
                                name: 'admin.permissions.edit',
                                params: { id: row.id },
                            })
                        "
                    >
                        ✏️
                    </Button>

                    <Button
                        v-if="authStore.hasPermission('permissions.delete')"
                        variant="danger"
                        size="sm"
                        icon-only
                        title="Удалить"
                        @click="openDeleteModal(row)"
                    >
                        🗑️
                    </Button>
                </div>
            </template>
        </DataTable>

        <!-- Delete Modal -->
        <Modal
            v-model="showDeleteModal"
            title="Удалить разрешение"
            size="sm"
        >
            <p>
                Вы уверены, что хотите удалить разрешение
                <strong>
                    {{ selectedPermission?.label || selectedPermission?.name }}
                </strong>?
            </p>

            <p class="delete-warning">
                Если разрешение используется в ролях, удаление может повлиять
                на настройки доступа пользователей.
            </p>

            <template #footer>
                <Button
                    variant="outline"
                    @click="showDeleteModal = false"
                >
                    Отмена
                </Button>

                <Button
                    variant="danger"
                    :loading="deleting"
                    @click="deletePermission"
                >
                    Удалить
                </Button>
            </template>
        </Modal>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { useAuthStore } from '../../stores/auth'
import { useNotifications } from '../../composables/useNotifications'

import Button from '../../components/UI/Button.vue'
import DataTable from '../../components/UI/DataTable.vue'
import StatusBadge from '../../components/UI/StatusBadge.vue'
import Modal from '../../components/UI/Modal.vue'

const api = useApi()
const authStore = useAuthStore()
const notifications = useNotifications()

const data = ref([])
const loading = ref(false)

const showDeleteModal = ref(false)
const selectedPermission = ref(null)
const deleting = ref(false)

// Колонки таблицы
const columns = [
    { key: 'name', label: 'Разрешение' },
    { key: 'guard_name', label: 'Guard' },
    { key: 'roles_count', label: 'Используется в ролях' },
    { key: 'created_at', label: 'Создано' },
    { key: 'actions', label: 'Действия', width: '120px' },
]

// Загрузка разрешений
const loadPermissions = async () => {
    loading.value = true

    try {
        const response = await api.get('/permissions')

        // Поддерживаем обычный массив и Laravel pagination.
        const result = response?.data ?? response

        if (Array.isArray(result)) {
            data.value = result
        } else if (Array.isArray(result?.data)) {
            data.value = result.data
        } else {
            data.value = []
        }
    } catch (error) {
        console.error('Ошибка загрузки разрешений:', error)
        notifications.error('Не удалось загрузить разрешения')
    } finally {
        loading.value = false
    }
}

// Открытие окна удаления
const openDeleteModal = (permission) => {
    selectedPermission.value = permission
    showDeleteModal.value = true
}

// Удаление разрешения
const deletePermission = async () => {
    if (!selectedPermission.value || deleting.value) return

    deleting.value = true

    try {
        await api.del(`/permissions/${selectedPermission.value.id}`)

        notifications.success('Разрешение успешно удалено')

        showDeleteModal.value = false
        selectedPermission.value = null

        await loadPermissions()
    } catch (error) {
        console.error('Ошибка удаления разрешения:', error)

        const message =
            error?.response?.data?.message ||
            'Не удалось удалить разрешение'

        notifications.error(message)
    } finally {
        deleting.value = false
    }
}

// Форматирование даты
const formatDate = (date) => {
    if (!date) return '-'

    return new Date(date).toLocaleDateString('ru-RU', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    })
}

onMounted(() => {
    loadPermissions()
})
</script>

<style scoped>
.permissions-page {
    max-width: 1400px;
    margin: 0 auto;
}

.page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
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

.permission-name-cell {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.permission-name {
    font-weight: 600;
    color: #1a202c;
}

.permission-system-name {
    font-size: 12px;
    color: #718096;
    font-family: 'Courier New', monospace;
}

.actions-cell {
    display: flex;
    gap: 6px;
}

.delete-warning {
    margin-top: 12px;
    padding: 10px 12px;
    background: #fff8e6;
    border-radius: 6px;
    color: #946200;
    font-size: 13px;
}

@media (max-width: 768px) {
    .page-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .page-title {
        font-size: 26px;
    }
}
</style>
