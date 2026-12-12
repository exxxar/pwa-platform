
<template>
    <div class="settings-page">
        <div class="page-header">
            <div>
                <h1 class="page-title">Системные настройки</h1>
                <p class="page-subtitle">
                    Управление глобальными параметрами платформы
                </p>
            </div>

            <div class="header-actions">
                <Button
                    variant="outline"
                    :loading="clearingCache"
                    :disabled="loading || saving"
                    @click="clearCache"
                >
                    <template #icon>🧹</template>
                    Очистить кэш
                </Button>

                <Button
                    variant="primary"
                    :loading="saving"
                    :disabled="loading || clearingCache"
                    @click="handleSubmit"
                >
                    <template #icon>💾</template>
                    Сохранить настройки
                </Button>
            </div>
        </div>

        <!-- Загрузка -->
        <div v-if="loading" class="loading-state">
            <div class="spinner"></div>
            <span>Загрузка настроек...</span>
        </div>

        <template v-else>
            <!-- Биллинг -->
            <section class="settings-card">
                <div class="card-header">
                    <div class="section-icon billing-icon">💳</div>
                    <div>
                        <h2 class="section-title">Биллинг</h2>
                        <p class="section-description">
                            Настройки тарифов и пробного периода
                        </p>
                    </div>
                </div>

                <div class="settings-grid">
                    <div class="setting-field">
                        <label class="field-label">
                            Тариф по умолчанию
                        </label>

                        <select
                            v-model="form.billing.default_plan"
                            class="form-control"
                        >
                            <option value="basic">Basic</option>
                            <option value="standard">Standard</option>
                            <option value="premium">Premium</option>
                            <option value="enterprise">Enterprise</option>
                        </select>

                        <span class="field-hint">
                            Тариф, назначаемый новым тенантам по умолчанию.
                        </span>
                    </div>

                    <div class="setting-field">
                        <label class="field-label">
                            Пробный период, дней
                        </label>

                        <input
                            v-model.number="form.billing.trial_days"
                            type="number"
                            min="0"
                            max="365"
                            class="form-control"
                        />

                        <span class="field-hint">
                            Количество дней бесплатного использования платформы.
                        </span>
                    </div>
                </div>
            </section>

            <!-- Уведомления -->
            <section class="settings-card">
                <div class="card-header">
                    <div class="section-icon notification-icon">🔔</div>
                    <div>
                        <h2 class="section-title">Уведомления</h2>
                        <p class="section-description">
                            Глобальное управление каналами уведомлений
                        </p>
                    </div>
                </div>

                <div class="toggle-list">
                    <div class="toggle-item">
                        <div class="toggle-info">
                            <div class="toggle-title">
                                Email-уведомления
                            </div>
                            <div class="toggle-description">
                                Разрешить отправку системных уведомлений по электронной почте.
                            </div>
                        </div>

                        <label class="switch">
                            <input
                                v-model="form.notifications.email_enabled"
                                type="checkbox"
                            />
                            <span class="switch-slider"></span>
                        </label>
                    </div>

                    <div class="toggle-item">
                        <div class="toggle-info">
                            <div class="toggle-title">
                                Telegram-уведомления
                            </div>
                            <div class="toggle-description">
                                Разрешить отправку системных уведомлений через Telegram.
                            </div>
                        </div>

                        <label class="switch">
                            <input
                                v-model="form.notifications.telegram_enabled"
                                type="checkbox"
                            />
                            <span class="switch-slider"></span>
                        </label>
                    </div>
                </div>
            </section>

            <!-- Лимиты -->
            <section class="settings-card">
                <div class="card-header">
                    <div class="section-icon limits-icon">📊</div>
                    <div>
                        <h2 class="section-title">Лимиты платформы</h2>
                        <p class="section-description">
                            Ограничения ресурсов для каждого тенанта
                        </p>
                    </div>
                </div>

                <div class="settings-grid">
                    <div class="setting-field">
                        <label class="field-label">
                            Максимум пользователей
                        </label>

                        <input
                            v-model.number="form.limits.max_users_per_tenant"
                            type="number"
                            min="1"
                            class="form-control"
                        />

                        <span class="field-hint">
                            Максимальное количество пользователей внутри одного тенанта.
                        </span>
                    </div>

                    <div class="setting-field">
                        <label class="field-label">
                            Максимум товаров
                        </label>

                        <input
                            v-model.number="form.limits.max_products_per_tenant"
                            type="number"
                            min="1"
                            class="form-control"
                        />

                        <span class="field-hint">
                            Максимальное количество товаров внутри одного тенанта.
                        </span>
                    </div>
                </div>
            </section>

            <!-- Нижняя панель -->
            <div class="bottom-actions">
                <div class="save-hint">
                    Изменения вступят в силу после сохранения настроек.
                </div>

                <Button
                    variant="primary"
                    :loading="saving"
                    :disabled="clearingCache"
                    @click="handleSubmit"
                >
                    💾 Сохранить настройки
                </Button>
            </div>
        </template>
    </div>
</template>

<script setup>
import { reactive, ref, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { useNotifications } from '../../composables/useNotifications'
import Button from '../../components/UI/Button.vue'

const api = useApi()
const notifications = useNotifications()

const loading = ref(true)
const saving = ref(false)
const clearingCache = ref(false)

const form = reactive({
    billing: {
        default_plan: 'basic',
        trial_days: 14,
    },
    notifications: {
        email_enabled: true,
        telegram_enabled: true,
    },
    limits: {
        max_users_per_tenant: 1000,
        max_products_per_tenant: 5000,
    },
})

// Загрузка настроек
const loadSettings = async () => {
    loading.value = true

    try {
        const response = await api.get('/settings')

        const settings = response?.data?.data
            ?? response?.data
            ?? response

        if (!settings || typeof settings !== 'object') {
            throw new Error('Некорректный формат настроек')
        }

        Object.assign(form.billing, settings.billing || {})
        Object.assign(form.notifications, settings.notifications || {})
        Object.assign(form.limits, settings.limits || {})

    } catch (error) {
        console.error('Ошибка загрузки настроек:', error)

        notifications.error(
            error.response?.data?.message ||
            'Не удалось загрузить системные настройки'
        )
    } finally {
        loading.value = false
    }
}

// Сохранение
const handleSubmit = async () => {
    if (saving.value || loading.value) return

    saving.value = true

    try {
        const payload = {
            billing: {
                default_plan: form.billing.default_plan,
                trial_days: Number(form.billing.trial_days),
            },
            notifications: {
                email_enabled: Boolean(form.notifications.email_enabled),
                telegram_enabled: Boolean(form.notifications.telegram_enabled),
            },
            limits: {
                max_users_per_tenant: Number(form.limits.max_users_per_tenant),
                max_products_per_tenant: Number(form.limits.max_products_per_tenant),
            },
        }

        await api.put('/settings', payload)

        notifications.success('Системные настройки успешно сохранены')

    } catch (error) {
        console.error('Ошибка сохранения настроек:', error)

        if (error.response?.status === 422) {
            const validationErrors = error.response.data.errors || {}
            const firstError = Object.values(validationErrors).flat()[0]

            notifications.error(firstError || 'Проверьте введённые значения')
        } else {
            notifications.error(
                error.response?.data?.message ||
                'Не удалось сохранить настройки'
            )
        }
    } finally {
        saving.value = false
    }
}

// Очистка кэша
const clearCache = async () => {
    if (clearingCache.value || saving.value) return

    clearingCache.value = true

    try {
        await api.post('/settings/clear-cache')

        notifications.success('Кэш системных настроек очищен')

        await loadSettings()

    } catch (error) {
        console.error('Ошибка очистки кэша:', error)

        notifications.error(
            error.response?.data?.message ||
            'Не удалось очистить кэш'
        )
    } finally {
        clearingCache.value = false
    }
}

onMounted(() => {
    loadSettings()
})
</script>

<style scoped>
.settings-page {
    max-width: 1200px;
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

.header-actions {
    display: flex;
    align-items: center;
    gap: 10px;
}

.settings-card {
    background: white;
    border-radius: 12px;
    padding: 28px 32px;
    margin-bottom: 24px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.card-header {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 28px;
    padding-bottom: 20px;
    border-bottom: 1px solid #e2e8f0;
}

.section-icon {
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    font-size: 23px;
}

.billing-icon {
    background: #ebf4ff;
}

.notification-icon {
    background: #fffaf0;
}

.limits-icon {
    background: #f0fff4;
}

.section-title {
    font-size: 20px;
    font-weight: 600;
    color: #1a202c;
    margin: 0 0 5px;
}

.section-description {
    font-size: 14px;
    color: #718096;
    margin: 0;
}

.settings-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 24px;
}

.setting-field {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.field-label {
    font-size: 14px;
    font-weight: 600;
    color: #2d3748;
}

.form-control {
    width: 100%;
    min-height: 44px;
    padding: 10px 12px;
    border: 1px solid #cbd5e0;
    border-radius: 7px;
    background: white;
    color: #2d3748;
    font-size: 14px;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
}

.form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.12);
}

.field-hint {
    font-size: 12px;
    line-height: 1.5;
    color: #718096;
}

.toggle-list {
    display: flex;
    flex-direction: column;
}

.toggle-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    padding: 20px 0;
    border-bottom: 1px solid #edf2f7;
}

.toggle-item:first-child {
    padding-top: 0;
}

.toggle-item:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.toggle-info {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.toggle-title {
    font-size: 15px;
    font-weight: 600;
    color: #2d3748;
}

.toggle-description {
    font-size: 13px;
    color: #718096;
    line-height: 1.5;
}

/* Switch */
.switch {
    position: relative;
    display: inline-block;
    width: 48px;
    height: 26px;
    flex-shrink: 0;
}

.switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.switch-slider {
    position: absolute;
    cursor: pointer;
    inset: 0;
    background: #cbd5e0;
    border-radius: 30px;
    transition: 0.25s;
}

.switch-slider::before {
    content: '';
    position: absolute;
    width: 20px;
    height: 20px;
    left: 3px;
    bottom: 3px;
    background: white;
    border-radius: 50%;
    transition: 0.25s;
}

.switch input:checked + .switch-slider {
    background: #667eea;
}

.switch input:checked + .switch-slider::before {
    transform: translateX(22px);
}

.switch input:focus-visible + .switch-slider {
    outline: 3px solid rgba(102, 126, 234, 0.25);
    outline-offset: 2px;
}

.bottom-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    padding: 20px 0 32px;
}

.save-hint {
    font-size: 13px;
    color: #718096;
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

@media (max-width: 768px) {
    .page-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .header-actions {
        width: 100%;
        flex-wrap: wrap;
    }

    .settings-card {
        padding: 20px;
    }

    .settings-grid {
        grid-template-columns: 1fr;
    }

    .page-title {
        font-size: 26px;
    }

    .bottom-actions {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
