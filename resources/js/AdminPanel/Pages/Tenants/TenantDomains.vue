<template>
    <div class="domains-page">
        <div class="page-header">
            <div>
                <h1 class="page-title">Домены тенантов</h1>
                <p class="page-subtitle">
                    Управление пользовательскими доменами и привязками к организациям
                </p>
            </div>

            <Button
                v-if="authStore.hasPermission('tenant_domains.create')"
                variant="primary"
                @click="openCreateModal"
            >
                <template #icon>➕</template>
                Добавить домен
            </Button>
        </div>

        <div class="domains-toolbar">
            <div class="search-field">
                <span class="search-icon">🔎</span>
                <input
                    v-model="search"
                    type="text"
                    class="form-control"
                    placeholder="Поиск по домену или тенанту..."
                    @input="debouncedLoad"
                >
            </div>

            <Button
                variant="outline"
                :loading="loading"
                @click="loadDomains"
            >
                ↻ Обновить
            </Button>
        </div>

        <DataTable
            :columns="columns"
            :data="domains"
            :loading="loading"
            :pagination="pagination"
            @page-change="loadPage"
        >
            <template #cell-domain="{ row }">
                <div class="domain-cell">
                    <div class="domain-icon">🌐</div>

                    <div class="domain-info">
                        <div class="domain-name">
                            {{ row.domain }}
                        </div>
                        <div class="domain-meta">
                            ID: {{ row.id }}
                        </div>
                    </div>
                </div>
            </template>

            <template #cell-tenant="{ row }">
                <div class="tenant-cell">
                    <div class="tenant-name">
                        {{ row.tenant?.name || 'Неизвестный тенант' }}
                    </div>
                    <div class="tenant-slug">
                        {{ row.tenant?.slug || '—' }}
                    </div>
                </div>
            </template>

            <template #cell-is_active="{ row }">
                <StatusBadge
                    :variant="row.is_active ? 'success' : 'secondary'"
                >
                    {{ row.is_active ? 'Активен' : 'Отключён' }}
                </StatusBadge>
            </template>

            <template #cell-is_primary="{ row }">
                <StatusBadge
                    v-if="row.is_primary"
                    variant="primary"
                >
                    Основной
                </StatusBadge>

                <Button
                    v-else-if="authStore.hasPermission('tenant_domains.update')"
                    variant="outline"
                    size="sm"
                    :disabled="!row.is_active || changingPrimary === row.id"
                    @click="setPrimary(row)"
                >
                    {{ changingPrimary === row.id ? '...' : 'Сделать основным' }}
                </Button>

                <span v-else class="text-muted">—</span>
            </template>

            <template #cell-actions="{ row }">
                <div class="actions-cell">
                    <Button
                        v-if="authStore.hasPermission('tenant_domains.update')"
                        variant="outline"
                        size="sm"
                        icon-only
                        :title="row.is_active ? 'Отключить' : 'Включить'"
                        :loading="changingStatus === row.id"
                        @click="toggleActive(row)"
                    >
                        {{ row.is_active ? '⏸️' : '▶️' }}
                    </Button>

                    <Button
                        v-if="authStore.hasPermission('tenant_domains.delete')"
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

        <div v-if="!loading && !domains.length" class="empty-state">
            <div class="empty-icon">🌐</div>
            <div class="empty-title">Домены не найдены</div>
            <div class="empty-description">
                Добавьте домен и привяжите его к нужному тенанту.
            </div>
        </div>

        <!-- Create Modal -->
        <Modal
            v-model="showForm"
            title="Добавить домен"
            size="lg"
        >
            <form @submit.prevent="createDomain">
                <div class="form-section">
                    <div class="form-section-title">
                        Параметры привязки
                    </div>

                    <div class="form-group">
                        <label class="form-label">Тенант</label>

                        <select
                            v-model="form.tenant_id"
                            class="form-select"
                            required
                            :disabled="loading || !tenants.length"
                        >
                            <option value="" disabled>
                                {{ loading ? 'Загрузка тенантов...' : 'Выберите тенанта' }}
                            </option>

                            <option
                                v-for="tenant in tenants"
                                :key="tenant.id"
                                :value="tenant.id"
                            >
                                {{ tenant.name }} ({{ tenant.slug }})
                            </option>
                        </select>
                        <div v-if="selectedTenant" class="selected-tenant-hint">
                            Домен будет направлять посетителей в тенант
                            <strong>{{ selectedTenant.name }}</strong>
                            <span v-if="selectedTenant.slug"> — {{ selectedTenant.slug }}</span>.
                        </div>
                        <div v-else-if="!loading && !tenants.length" class="form-hint text-danger">
                            Список тенантов пуст. Проверьте, что API возвращает поле tenants.
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Доменное имя</label>

                        <input
                            v-model.trim="form.domain"
                            type="text"
                            class="form-control"
                            placeholder="example.ru"
                            maxlength="253"
                            required
                        >

                        <div class="form-hint">
                            Указывайте домен без https://. www можно добавить
                            отдельной записью. Кириллические домены поддерживаются.
                        </div>
                    </div>

                    <div class="form-options">
                        <label class="form-option">
                            <input
                                v-model="form.is_primary"
                                type="checkbox"
                                class="form-check-input"
                            >
                            <span>
                                <strong>Основной домен</strong>
                                <small>
                                    Назначить основным для выбранного тенанта
                                </small>
                            </span>
                        </label>

                        <label class="form-option">
                            <input
                                v-model="form.is_active"
                                type="checkbox"
                                class="form-check-input"
                            >
                            <span>
                                <strong>Активный домен</strong>
                                <small>
                                    Использовать при определении тенанта
                                </small>
                            </span>
                        </label>
                    </div>
                </div>
            </form>

            <template #footer>
                <Button
                    variant="outline"
                    @click="showForm = false"
                >
                    Отмена
                </Button>

                <Button
                    variant="primary"
                    :loading="saving"
                    :disabled="!form.tenant_id || !form.domain.trim() || !tenants.length"
                    @click="createDomain"
                >
                    Привязать домен
                </Button>
            </template>
        </Modal>

        <!-- Delete Modal -->
        <Modal
            v-model="showDeleteModal"
            title="Удалить домен"
            size="sm"
        >
            <p>
                Вы действительно хотите удалить привязку
                <strong>{{ selectedDomain?.domain }}</strong>?
            </p>

            <p class="text-muted">
                После удаления этот домен больше не будет направлять
                запросы к соответствующему тенанту.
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
                    @click="deleteDomain"
                >
                    Удалить
                </Button>
            </template>
        </Modal>
    </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onBeforeUnmount } from 'vue'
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

const endpoint = '/tenant-domains'

const domains = ref([])
const tenants = ref([])

const loading = ref(false)
const saving = ref(false)
const deleting = ref(false)

const changingPrimary = ref(null)
const changingStatus = ref(null)

const search = ref('')
const page = ref(1)

const showForm = ref(false)
const showDeleteModal = ref(false)

const selectedDomain = ref(null)

const pagination = reactive({
    current_page: 1,
    last_page: 1,
    per_page: 25,
    total: 0,
})

const form = reactive({
    tenant_id: '',
    domain: '',
    is_primary: false,
    is_active: true,
})

// Выбранная организация для наглядного подтверждения привязки.
const selectedTenant = computed(() =>
    tenants.value.find(tenant => String(tenant.id) === String(form.tenant_id)) || null
)

let searchTimer = null

const columns = [
    { key: 'domain', label: 'Домен' },
    { key: 'tenant', label: 'Тенант' },
    { key: 'is_active', label: 'Статус' },
    { key: 'is_primary', label: 'Основной домен' },
    { key: 'actions', label: 'Действия', width: '120px' },
]

const showError = (error, fallback = 'Не удалось выполнить запрос') => {
    const validationError = Object.values(
        error?.response?.data?.errors || {}
    ).flat()[0]

    notifications.error(
        error?.response?.data?.message ||
        validationError ||
        fallback
    )
}

/**
 * Загрузка списка доменов и тенантов.
 */
const loadDomains = async () => {
    loading.value = true

    try {
        const response = await api.get(endpoint, {
            params: {
                search: search.value,
                page: page.value,
                per_page: pagination.per_page,
            },
        })

        const result = response.data || response

        domains.value = result.domains?.data || []
        tenants.value = result.tenants || []

        Object.assign(pagination, {
            current_page: result.domains?.current_page || 1,
            last_page: result.domains?.last_page || 1,
            per_page: result.domains?.per_page || 25,
            total: result.domains?.total || 0,
        })
    } catch (error) {
        showError(error, 'Ошибка при загрузке доменов')
        console.error(error)
    } finally {
        loading.value = false
    }
}

/**
 * Переход по страницам.
 */
const loadPage = (nextPage) => {
    page.value = nextPage
    loadDomains()
}

/**
 * Поиск с задержкой.
 */
const debouncedLoad = () => {
    clearTimeout(searchTimer)

    searchTimer = setTimeout(() => {
        page.value = 1
        loadDomains()
    }, 350)
}

/**
 * Открыть форму создания.
 */
const openCreateModal = () => {
    Object.assign(form, {
        tenant_id: '',
        domain: '',
        is_primary: false,
        is_active: true,
    })

    showForm.value = true
}

/**
 * Создание привязки.
 */
const createDomain = async () => {
    if (saving.value) return

    if (!form.tenant_id) {
        notifications.error('Сначала выберите тенанта')
        return
    }

    if (!form.domain.trim()) {
        notifications.error('Укажите доменное имя')
        return
    }

    saving.value = true

    try {
        // Важное поле связи: tenant_id указывает, к какой организации относится домен.
        await api.post(endpoint, {
            tenant_id: Number(form.tenant_id),
            domain: form.domain.trim(),
            is_primary: Boolean(form.is_primary),
            is_active: Boolean(form.is_active),
        })

        notifications.success('Домен успешно привязан')

        showForm.value = false
        page.value = 1

        await loadDomains()
    } catch (error) {
        showError(error, 'Ошибка при создании привязки')
    } finally {
        saving.value = false
    }
}

/**
 * Назначить основной домен.
 */
const setPrimary = async (item) => {
    if (changingPrimary.value) return

    changingPrimary.value = item.id

    try {
        await api.patch(`${endpoint}/${item.id}/primary`)

        notifications.success('Основной домен изменён')

        await loadDomains()
    } catch (error) {
        showError(error, 'Не удалось изменить основной домен')
    } finally {
        changingPrimary.value = null
    }
}

/**
 * Включить или отключить домен.
 */
const toggleActive = async (item) => {
    changingStatus.value = item.id

    try {
        await api.put(`${endpoint}/${item.id}`, {
            is_active: !item.is_active,
        })

        notifications.success(
            item.is_active
                ? 'Домен отключён'
                : 'Домен активирован'
        )

        await loadDomains()
    } catch (error) {
        showError(error, 'Не удалось изменить статус домена')
    } finally {
        changingStatus.value = null
    }
}

/**
 * Открыть подтверждение удаления.
 */
const openDeleteModal = (item) => {
    selectedDomain.value = item
    showDeleteModal.value = true
}

/**
 * Удалить привязку.
 */
const deleteDomain = async () => {
    if (!selectedDomain.value || deleting.value) return

    deleting.value = true

    try {
        await api.del(`${endpoint}/${selectedDomain.value.id}`)

        notifications.success('Домен успешно удалён')

        showDeleteModal.value = false
        selectedDomain.value = null

        await loadDomains()
    } catch (error) {
        showError(error, 'Ошибка при удалении домена')
    } finally {
        deleting.value = false
    }
}

onMounted(() => {
    loadDomains()
})

onBeforeUnmount(() => {
    clearTimeout(searchTimer)
})
</script>

<style scoped>
.domains-page {
    max-width: 1400px;
    margin: 0 auto;
}

/* Header */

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

/* Toolbar */

.domains-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 20px;
}

.search-field {
    position: relative;
    width: 100%;
    max-width: 420px;
}

.search-icon {
    position: absolute;
    left: 13px;
    top: 50%;
    transform: translateY(-50%);
    color: #718096;
    font-size: 14px;
    pointer-events: none;
}

.search-field .form-control {
    padding-left: 40px;
}

/* Domain cell */

.domain-cell {
    display: flex;
    align-items: center;
    gap: 12px;
}

.domain-icon {
    width: 38px;
    height: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #edf2ff;
    border-radius: 10px;
    font-size: 17px;
    flex-shrink: 0;
}

.domain-info {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.domain-name {
    font-weight: 600;
    color: #1a202c;
    word-break: break-word;
}

.domain-meta {
    font-size: 12px;
    color: #a0aec0;
    font-family: 'Courier New', monospace;
}

/* Tenant */

.tenant-cell {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.tenant-name {
    font-weight: 600;
    color: #2d3748;
}

.tenant-slug {
    color: #718096;
    font-size: 12px;
    font-family: 'Courier New', monospace;
}

/* Actions */

.actions-cell {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 6px;
}

/* Modal form */

.form-section {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.form-section-title {
    font-size: 15px;
    font-weight: 700;
    color: #2d3748;
    padding-bottom: 12px;
    border-bottom: 1px solid #edf2f7;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.form-label {
    font-size: 14px;
    font-weight: 600;
    color: #4a5568;
}

.form-hint {
    font-size: 12px;
    color: #718096;
    line-height: 1.5;
}

.form-options {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}

.form-option {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 14px;
    background: #f7fafc;
    border: 1px solid #edf2f7;
    border-radius: 10px;
    cursor: pointer;
}

.form-option .form-check-input {
    margin-top: 3px;
    flex-shrink: 0;
}

.form-option span {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.form-option strong {
    color: #2d3748;
    font-size: 13px;
}

.form-option small {
    color: #718096;
    font-size: 12px;
    line-height: 1.4;
}

/* Empty state */

.empty-state {
    padding: 48px 20px;
    text-align: center;
    background: #fff;
    border: 1px solid #edf2f7;
    border-radius: 12px;
    margin-top: 16px;
}

.empty-icon {
    font-size: 34px;
    margin-bottom: 12px;
}

.empty-title {
    font-size: 17px;
    font-weight: 700;
    color: #2d3748;
    margin-bottom: 6px;
}

.empty-description {
    font-size: 14px;
    color: #718096;
}

/* Responsive */

@media (max-width: 768px) {
    .page-header {
        align-items: flex-start;
        flex-direction: column;
        margin-bottom: 24px;
    }

    .page-title {
        font-size: 26px;
    }

    .domains-toolbar {
        align-items: stretch;
        flex-direction: column;
    }

    .search-field {
        max-width: none;
    }

    .form-options {
        grid-template-columns: 1fr;
    }

    .actions-cell {
        justify-content: flex-start;
    }
}
</style>
