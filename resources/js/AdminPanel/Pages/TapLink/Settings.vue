
<template>
    <div class="taplink-settings-page">
        <div class="page-header">
            <div>
                <h1 class="page-title">Настройки Taplink</h1>
                <p class="page-subtitle">
                    Управление внешним видом и параметрами страницы
                </p>
            </div>

            <div class="header-actions">
                <Button
                    variant="outline"
                    @click="loadSettings"
                    :disabled="loading || saving"
                >
                    ↻ Обновить
                </Button>

                <Button
                    variant="primary"
                    :loading="saving"
                    :disabled="loading"
                    @click="saveSettings"
                >
                    💾 Сохранить
                </Button>
            </div>
        </div>

        <div v-if="loading" class="loading-state">
            <div class="spinner"></div>
            Загрузка настроек Taplink...
        </div>

        <template v-else>
            <!-- Статус страницы -->
            <section class="settings-card publish-card">
                <div class="publish-info">
                    <div class="publish-icon">🌐</div>
                    <div>
                        <h2>Публикация страницы</h2>
                        <p>
                            Управление доступностью публичной страницы Taplink.
                        </p>
                    </div>
                </div>

                <label class="switch">
                    <input
                        v-model="form.published"
                        type="checkbox"
                    />
                    <span class="switch-slider"></span>
                </label>

                <span
                    class="publish-status"
                    :class="{ active: form.published }"
                >
                    {{ form.published ? 'Опубликована' : 'Скрыта' }}
                </span>
            </section>

            <!-- Навигация -->
            <div class="settings-layout">
                <aside class="settings-nav">
                    <button
                        v-for="tab in tabs"
                        :key="tab.id"
                        type="button"
                        :class="{ active: activeTab === tab.id }"
                        @click="activeTab = tab.id"
                    >
                        <span>{{ tab.icon }}</span>
                        {{ tab.label }}
                    </button>
                </aside>

                <main class="settings-content">

                    <!-- ПРОФИЛЬ -->
                    <section v-if="activeTab === 'profile'" class="settings-card">
                        <div class="section-heading">
                            <div>
                                <h2>Профиль страницы</h2>
                                <p>Основная информация о компании.</p>
                            </div>
                            <span class="section-icon">👤</span>
                        </div>

                        <div class="form-grid">
                            <div class="field">
                                <label>Название страницы</label>
                                <input
                                    v-model="form.profile.title"
                                    class="form-control"
                                    placeholder="Название компании"
                                />
                            </div>

                            <div class="field">
                                <label>Подзаголовок</label>
                                <input
                                    v-model="form.profile.subtitle"
                                    class="form-control"
                                    placeholder="РАДЫ ВАС ВИДЕТЬ"
                                />
                            </div>

                            <div class="field full">
                                <label>Описание</label>
                                <textarea
                                    v-model="form.profile.description"
                                    class="form-control"
                                    rows="4"
                                    placeholder="Расскажите о своей компании..."
                                />
                            </div>

                            <div class="field full">
                                <label>URL логотипа</label>
                                <input
                                    v-model="form.profile.logo"
                                    class="form-control"
                                    placeholder="https://example.com/logo.png"
                                />

                                <div
                                    v-if="form.profile.logo"
                                    class="logo-preview"
                                >
                                    <img
                                        :src="form.profile.logo"
                                        alt="Логотип"
                                    />
                                    <button
                                        type="button"
                                        @click="form.profile.logo = ''"
                                    >
                                        Удалить логотип
                                    </button>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- КОНТАКТЫ -->
                    <section v-if="activeTab === 'contacts'" class="settings-card">
                        <div class="section-heading">
                            <div>
                                <h2>Контактная информация</h2>
                                <p>
                                    Контакты отображаются в публичной части страницы.
                                </p>
                            </div>
                            <span class="section-icon">📞</span>
                        </div>

                        <div class="form-grid">
                            <div class="field">
                                <label>Телефон</label>
                                <input
                                    v-model="form.contacts.phone"
                                    class="form-control"
                                    placeholder="+7 900 000-00-00"
                                />
                            </div>

                            <div class="field">
                                <label>Email</label>
                                <input
                                    v-model="form.contacts.email"
                                    type="email"
                                    class="form-control"
                                    placeholder="mail@example.com"
                                />
                            </div>

                            <div class="field full">
                                <label>Адрес</label>
                                <input
                                    v-model="form.contacts.address"
                                    class="form-control"
                                    placeholder="Город, улица, дом"
                                />
                            </div>

                            <div class="field">
                                <label>Telegram</label>
                                <input
                                    v-model="form.contacts.telegram"
                                    class="form-control"
                                    placeholder="https://t.me/company"
                                />
                            </div>

                            <div class="field">
                                <label>ВКонтакте</label>
                                <input
                                    v-model="form.contacts.vk"
                                    class="form-control"
                                    placeholder="https://vk.com/company"
                                />
                            </div>

                            <div class="field">
                                <label>Instagram</label>
                                <input
                                    v-model="form.contacts.instagram"
                                    class="form-control"
                                    placeholder="https://instagram.com/company"
                                />
                            </div>
                        </div>
                    </section>

                    <!-- ОФОРМЛЕНИЕ -->
                    <section v-if="activeTab === 'appearance'" class="settings-card">
                        <div class="section-heading">
                            <div>
                                <h2>Цветовая тема</h2>
                                <p>Основная цветовая схема публичной страницы.</p>
                            </div>
                            <span class="section-icon">🎨</span>
                        </div>

                        <div class="field">
                            <label>Идентификатор цветовой схемы</label>
                            <input
                                v-model="form.style.themeSchemeId"
                                class="form-control"
                                placeholder="default"
                            />
                            <small>
                                Используется существующая система themeSchemes.
                            </small>
                        </div>

                        <div class="field">
                            <label>Акцентный цвет</label>
                            <div class="color-row">
                                <input
                                    v-model="form.style.accentColor"
                                    type="color"
                                />
                                <input
                                    v-model="form.style.accentColor"
                                    class="form-control"
                                />
                                <label class="inline-check">
                                    <input
                                        v-model="form.style.accentCustom"
                                        type="checkbox"
                                    />
                                    Использовать свой цвет
                                </label>
                            </div>
                        </div>

                        <div class="field">
                            <label>Тема по умолчанию</label>

                            <div class="theme-options">
                                <button
                                    type="button"
                                    :class="{ active: form.style.defaultThemeMode === 'light' }"
                                    @click="form.style.defaultThemeMode = 'light'"
                                >
                                    ☀️ Светлая
                                </button>

                                <button
                                    type="button"
                                    :class="{ active: form.style.defaultThemeMode === 'dark' }"
                                    @click="form.style.defaultThemeMode = 'dark'"
                                >
                                    🌙 Тёмная
                                </button>
                            </div>
                        </div>
                    </section>

                    <!-- ФОН -->
                    <section v-if="activeTab === 'background'" class="settings-card">
                        <div class="section-heading">
                            <div>
                                <h2>Фон страницы</h2>
                                <p>Настройка фона всей публичной страницы.</p>
                            </div>
                            <span class="section-icon">🖼️</span>
                        </div>

                        <div class="form-grid">
                            <div class="field">
                                <label>Тип фона</label>
                                <select
                                    v-model="form.style.pageBackgroundMode"
                                    class="form-control"
                                >
                                    <option value="theme">Цвет выбранной темы</option>
                                    <option value="solid">Сплошной цвет</option>
                                    <option value="gradient">Градиент</option>
                                </select>
                            </div>

                            <div class="field">
                                <label>Первый цвет</label>
                                <input
                                    v-model="form.style.pageBackgroundColor"
                                    type="color"
                                    class="color-input"
                                />
                            </div>

                            <div
                                v-if="form.style.pageBackgroundMode === 'gradient'"
                                class="field"
                            >
                                <label>Второй цвет</label>
                                <input
                                    v-model="form.style.pageBackgroundColor2"
                                    type="color"
                                    class="color-input"
                                />
                            </div>

                            <div
                                v-if="form.style.pageBackgroundMode === 'gradient'"
                                class="field"
                            >
                                <label>
                                    Угол градиента:
                                    {{ form.style.pageBackgroundAngle }}°
                                </label>
                                <input
                                    v-model.number="form.style.pageBackgroundAngle"
                                    type="range"
                                    min="0"
                                    max="360"
                                    step="5"
                                />
                            </div>

                            <div class="field full">
                                <label>Изображение фона</label>
                                <input
                                    v-model="form.style.pageBackgroundImage"
                                    class="form-control"
                                    placeholder="https://example.com/background.jpg"
                                />
                            </div>

                            <div
                                v-if="form.style.pageBackgroundImage"
                                class="field full"
                            >
                                <label>
                                    Прозрачность:
                                    {{ form.style.pageBackgroundOpacity }}%
                                </label>
                                <input
                                    v-model.number="form.style.pageBackgroundOpacity"
                                    type="range"
                                    min="0"
                                    max="100"
                                />
                            </div>

                            <div class="field">
                                <label>Положение изображения</label>
                                <select
                                    v-model="form.style.pageBackgroundPosition"
                                    class="form-control"
                                >
                                    <option value="center">По центру</option>
                                    <option value="top">Сверху</option>
                                    <option value="bottom">Снизу</option>
                                    <option value="left">Слева</option>
                                    <option value="right">Справа</option>
                                </select>
                            </div>
                        </div>

                        <div
                            v-if="form.style.pageBackgroundImage"
                            class="background-preview"
                            :style="backgroundPreviewStyle"
                        >
                            Предпросмотр фона
                        </div>

                        <div class="field">
                            <label>Анимированный фон</label>

                            <div class="animation-grid">
                                <button
                                    v-for="preset in backgroundPresets"
                                    :key="preset.id"
                                    type="button"
                                    :class="{ active: form.style.backgroundAnimation === preset.id }"
                                    @click="form.style.backgroundAnimation = preset.id"
                                >
                                    <strong>{{ preset.label }}</strong>
                                    <small>{{ preset.description }}</small>
                                </button>
                            </div>
                        </div>

                        <Button
                            variant="outline"
                            @click="resetBackground"
                        >
                            ↺ Сбросить фон
                        </Button>
                    </section>

                    <!-- ОБЛОЖКА -->
                    <section v-if="activeTab === 'cover'" class="settings-card">
                        <div class="section-heading">
                            <div>
                                <h2>Обложка страницы</h2>
                                <p>Верхний визуальный блок Taplink.</p>
                            </div>
                            <span class="section-icon">✨</span>
                        </div>

                        <div class="field">
                            <label>Тип оформления</label>

                            <div class="theme-options">
                                <button
                                    v-for="mode in coverModes"
                                    :key="mode.id"
                                    type="button"
                                    :class="{ active: form.style.coverMode === mode.id }"
                                    @click="form.style.coverMode = mode.id"
                                >
                                    {{ mode.label }}
                                </button>
                            </div>
                        </div>

                        <div
                            v-if="form.style.coverMode === 'preset'"
                            class="cover-grid"
                        >
                            <button
                                v-for="preset in coverPresets"
                                :key="preset.id"
                                type="button"
                                class="cover-preset"
                                :class="{ active: form.style.coverPreset === preset.id }"
                                :style="{ background: preset.preview }"
                                @click="form.style.coverPreset = preset.id"
                            >
                                {{ preset.label }}
                            </button>
                        </div>

                        <div
                            v-if="form.style.coverMode === 'image'"
                            class="field"
                        >
                            <label>URL изображения</label>
                            <input
                                v-model="form.style.backgroundImage"
                                type="url"
                                class="form-control"
                                placeholder="https://example.com/cover.jpg"
                            />
                        </div>

                        <div
                            v-if="form.style.coverMode === 'css'"
                            class="field"
                        >
                            <label>CSS-фон</label>
                            <textarea
                                v-model="form.style.coverCss"
                                class="form-control"
                                rows="4"
                                placeholder="linear-gradient(120deg, #101827, #263c63)"
                            />
                            <small>
                                Указывается только значение CSS-свойства background.
                                Не вставляйте HTML или JavaScript.
                            </small>
                        </div>

                        <div class="cover-preview">
                            <span>
                                {{ form.profile.subtitle || 'РАДЫ ВАС ВИДЕТЬ' }}
                            </span>
                            <strong>
                                {{ form.profile.title || 'Название компании' }}
                            </strong>
                        </div>
                    </section>

                    <!-- КНОПКИ -->
                    <section v-if="activeTab === 'buttons'" class="settings-card">
                        <div class="section-heading">
                            <div>
                                <h2>Отображение быстрых кнопок</h2>
                                <p>Настройка источника быстрых ссылок на странице.</p>
                            </div>
                            <span class="section-icon">🔗</span>
                        </div>

                        <div class="field">
                            <label>Режим быстрых кнопок</label>

                            <div class="mode-options">
                                <label>
                                    <input
                                        v-model="form.quickButtonMode"
                                        type="radio"
                                        value="template"
                                    />
                                    <div>
                                        <strong>Только шаблонные кнопки</strong>
                                        <small>
                                            Использовать кнопки из конфигурации Taplink.
                                        </small>
                                    </div>
                                </label>

                                <label>
                                    <input
                                        v-model="form.quickButtonMode"
                                        type="radio"
                                        value="dynamic"
                                    />
                                    <div>
                                        <strong>Динамический режим</strong>
                                        <small>
                                            Добавлять к шаблонным кнопкам ссылки редактора.
                                        </small>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </section>

                    <!-- Нижняя панель -->
                    <div class="bottom-actions">
                        <span>
                            Все изменения сохраняются в конфигурацию Taplink.
                        </span>

                        <Button
                            variant="primary"
                            :loading="saving"
                            @click="saveSettings"
                        >
                            💾 Сохранить настройки
                        </Button>
                    </div>
                </main>
            </div>
        </template>
    </div>
</template>

<script setup>
import { reactive, ref, computed, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { useNotifications } from '../../composables/useNotifications'
import Button from '../../components/UI/Button.vue'

const api = useApi()
const notifications = useNotifications()

const loading = ref(false)
const saving = ref(false)
const activeTab = ref('profile')

const tabs = [
    { id: 'profile', label: 'Профиль', icon: '👤' },
    { id: 'contacts', label: 'Контакты', icon: '📞' },
    { id: 'appearance', label: 'Оформление', icon: '🎨' },
    { id: 'background', label: 'Фон страницы', icon: '🖼️' },
    { id: 'cover', label: 'Обложка', icon: '✨' },
    { id: 'buttons', label: 'Быстрые кнопки', icon: '🔗' },
]

const backgroundPresets = [
    { id: 'none', label: 'Без анимации', description: 'Статичный фон' },
    { id: 'rain', label: 'Дождь', description: 'Косые капли и вспышки' },
    { id: 'waves', label: 'Волны', description: 'Движущийся орнамент' },
    { id: 'stripes', label: 'Полосы', description: 'Световые линии' },
    { id: 'blocks', label: 'Парящие блоки', description: 'Полупрозрачные квадраты' },
    { id: 'snow', label: 'Снегопад', description: 'Снежинки и символы' },
    { id: 'foil', label: 'Голография', description: 'Переливающийся узор' },
    { id: 'neon', label: 'Неоновая сетка', description: 'Световая сетка' },
    { id: 'rainbow', label: 'Цветные лучи', description: 'Радужные полосы' },
    { id: 'bubbles', label: 'Пузыри', description: 'Поднимающиеся пузырьки' },
    { id: 'drops', label: 'Цветные капли', description: 'Поток разноцветных капель' },
]

const coverModes = [
    { id: 'preset', label: 'Готовый стиль' },
    { id: 'image', label: 'Изображение' },
    { id: 'css', label: 'CSS-стиль' },
]

const coverPresets = [
    { id: 'aurora', label: 'Северное сияние', preview: 'radial-gradient(circle at 78% 18%, #55d6be 0, transparent 35%), linear-gradient(125deg, #101b35, #334a78 58%, #172033)' },
    { id: 'sunset', label: 'Закат', preview: 'radial-gradient(circle at 78% 18%, #ffd18a 0, transparent 30%), linear-gradient(125deg, #7c2d52, #df704f 55%, #33264f)' },
    { id: 'ocean', label: 'Океан', preview: 'radial-gradient(circle at 80% 15%, #66e0df 0, transparent 34%), linear-gradient(125deg, #082f49, #087e8b 58%, #102b46)' },
    { id: 'violet', label: 'Фиолетовый', preview: 'radial-gradient(circle at 78% 18%, #d7a8ff 0, transparent 32%), linear-gradient(125deg, #24104f, #6941a5 58%, #172044)' },
    { id: 'minimal', label: 'Минимализм', preview: 'linear-gradient(135deg, #e8edf2, #aebdca)' },
    { id: 'graphite', label: 'Графит', preview: 'radial-gradient(circle at 75% 15%, #65758b 0, transparent 34%), linear-gradient(125deg, #111827, #344256)' },
    { id: 'emerald', label: 'Изумруд', preview: 'radial-gradient(circle at 80% 15%, #9de7b3 0, transparent 32%), linear-gradient(125deg, #073b35, #147d63 60%, #102d35)' },
    { id: 'rose', label: 'Розовый', preview: 'radial-gradient(circle at 78% 18%, #ffd0e1 0, transparent 32%), linear-gradient(125deg, #702b55, #c45d88 58%, #342447)' },
]

const defaults = {
    published: false,
    quickButtonMode: 'dynamic',

    profile: {
        title: '',
        subtitle: '',
        description: '',
        logo: '',
    },

    contacts: {
        phone: '',
        email: '',
        address: '',
        telegram: '',
        vk: '',
        instagram: '',
    },

    style: {
        themeSchemeId: 'default',
        accentColor: '#6257e8',
        accentCustom: false,
        defaultThemeMode: 'light',

        pageBackgroundMode: 'theme',
        pageBackgroundColor: '#f4f6f8',
        pageBackgroundColor2: '#dbeafe',
        pageBackgroundAngle: 135,
        pageBackgroundImage: '',
        pageBackgroundOpacity: 35,
        pageBackgroundPosition: 'center',
        backgroundAnimation: 'none',

        coverMode: 'preset',
        coverPreset: 'aurora',
        backgroundImage: '',
        coverCss: '',
    },
}

const form = reactive(JSON.parse(JSON.stringify(defaults)))

const backgroundPreviewStyle = computed(() => {
    const image = form.style.pageBackgroundImage

    if (!image) return {}

    return {
        backgroundImage: `url("${image.replace(/["\\]/g, '')}")`,
        backgroundSize: 'cover',
        backgroundPosition: form.style.pageBackgroundPosition || 'center',
    }
})

const loadSettings = async () => {
    loading.value = true

    try {
        const response = await api.get('/tap-links/config')

        const result = response?.data?.data?.config
            ?? response?.data?.config
            ?? response?.data?.data
            ?? response?.data
            ?? response

        const config = result || {}

        Object.assign(form, {
            ...defaults,
            ...config,
            profile: {
                ...defaults.profile,
                ...(config.profile || {}),
            },
            contacts: {
                ...defaults.contacts,
                ...(config.contacts || {}),
            },
            style: {
                ...defaults.style,
                ...(config.style || {}),
            },
        })

    } catch (error) {
        console.error('Taplink settings load error:', error)

        notifications.error(
            error.response?.data?.message ||
            'Не удалось загрузить настройки Taplink'
        )
    } finally {
        loading.value = false
    }
}

const saveSettings = async () => {
    if (saving.value || loading.value) return

    saving.value = true

    try {
        const payload = JSON.parse(JSON.stringify(form))

        await api.put('/tap-links/config', payload)

        notifications.success('Настройки Taplink успешно сохранены')
    } catch (error) {
        console.error('Taplink settings save error:', error)

        if (error.response?.status === 422) {
            const errors = error.response.data.errors || {}
            const firstError = Object.values(errors).flat()[0]

            notifications.error(firstError || 'Проверьте введённые значения')
        } else {
            notifications.error(
                error.response?.data?.message ||
                'Ошибка сохранения настроек Taplink'
            )
        }
    } finally {
        saving.value = false
    }
}

const resetBackground = () => {
    Object.assign(form.style, {
        pageBackgroundMode: 'theme',
        pageBackgroundColor: '#f4f6f8',
        pageBackgroundColor2: '#dbeafe',
        pageBackgroundAngle: 135,
        pageBackgroundImage: '',
        pageBackgroundOpacity: 35,
        pageBackgroundPosition: 'center',
        backgroundAnimation: 'none',
    })

    notifications.success('Параметры фона сброшены. Не забудьте сохранить.')
}

onMounted(loadSettings)
</script>

<style scoped>
.taplink-settings-page {
    max-width: 1450px;
    margin: 0 auto;
    color: #1a202c;
}

.page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 28px;
}

.page-title {
    margin: 0 0 7px;
    font-size: 30px;
    font-weight: 750;
}

.page-subtitle {
    margin: 0;
    color: #718096;
    font-size: 14px;
}

.header-actions {
    display: flex;
    gap: 10px;
}

.settings-card {
    padding: 28px;
    margin-bottom: 20px;
    background: #fff;
    border: 1px solid #e8edf3;
    border-radius: 14px;
    box-shadow: 0 3px 12px rgba(20, 30, 50, .04);
}

.publish-card {
    display: flex;
    align-items: center;
    gap: 18px;
}

.publish-info {
    display: flex;
    align-items: center;
    gap: 14px;
    flex: 1;
}

.publish-icon,
.section-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 46px;
    height: 46px;
    flex-shrink: 0;
    background: #edf2ff;
    border-radius: 12px;
    font-size: 21px;
}

.publish-info h2 {
    margin: 0 0 5px;
    font-size: 16px;
    font-weight: 700;
}

.publish-info p {
    margin: 0;
    color: #718096;
    font-size: 13px;
}

.publish-status {
    color: #a0aec0;
    font-size: 12px;
    font-weight: 700;
}

.publish-status.active {
    color: #16834a;
}

.settings-layout {
    display: grid;
    grid-template-columns: 220px minmax(0, 1fr);
    gap: 22px;
    align-items: start;
}

.settings-nav {
    position: sticky;
    top: 20px;
    display: flex;
    flex-direction: column;
    gap: 5px;
    padding: 10px;
    background: #fff;
    border: 1px solid #e8edf3;
    border-radius: 12px;
}

.settings-nav button {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 12px;
    border: 0;
    border-radius: 8px;
    background: transparent;
    color: #4a5568;
    text-align: left;
    font-size: 13px;
    cursor: pointer;
}

.settings-nav button.active {
    color: #4c51bf;
    background: #edf2ff;
    font-weight: 700;
}

.settings-content {
    min-width: 0;
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 15px;
    margin-bottom: 26px;
    padding-bottom: 18px;
    border-bottom: 1px solid #edf0f4;
}

.section-heading h2 {
    margin: 0 0 6px;
    font-size: 20px;
    font-weight: 700;
}

.section-heading p {
    margin: 0;
    color: #718096;
    font-size: 13px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 22px;
}

.field {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 22px;
}

.form-grid .field {
    margin-bottom: 0;
}

.field.full {
    grid-column: 1 / -1;
}

.field > label {
    font-size: 13px;
    font-weight: 650;
    color: #2d3748;
}

.field small {
    color: #718096;
    font-size: 12px;
}

.form-control {
    width: 100%;
    min-height: 43px;
    padding: 10px 12px;
    border: 1px solid #dce3eb;
    border-radius: 8px;
    font-size: 14px;
    outline: none;
}

.form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, .12);
}

.color-row {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.color-row > input[type="color"],
.color-input {
    width: 54px;
    height: 42px;
    padding: 3px;
    border: 1px solid #dce3eb;
    border-radius: 7px;
    background: #fff;
}

.color-row > input.form-control {
    width: 130px;
}

.inline-check {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 12px;
}

.theme-options,
.mode-options {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.theme-options button {
    padding: 11px 18px;
    border: 1px solid #dce3eb;
    border-radius: 8px;
    background: #fff;
    cursor: pointer;
}

.theme-options button.active {
    color: #4c51bf;
    border-color: #667eea;
    background: #edf2ff;
}

.animation-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
}

.animation-grid button {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-height: 75px;
    padding: 12px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    background: #f8fafc;
    text-align: left;
    cursor: pointer;
}

.animation-grid button.active {
    border-color: #667eea;
    background: #edf2ff;
}

.animation-grid strong {
    font-size: 13px;
}

.animation-grid small {
    font-size: 11px;
}

.cover-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 24px;
}

.cover-preset {
    min-height: 90px;
    padding: 12px;
    border: 2px solid transparent;
    border-radius: 10px;
    color: #fff;
    font-weight: 700;
    text-align: left;
    cursor: pointer;
}

.cover-preset.active {
    border-color: #667eea;
    box-shadow: 0 0 0 2px rgba(102, 126, 234, .2);
}

.cover-preview {
    display: flex;
    min-height: 160px;
    flex-direction: column;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 24px;
    padding: 24px;
    border-radius: 12px;
    background: linear-gradient(125deg, #101b35, #334a78 58%, #172033);
    color: #fff;
}

.cover-preview span {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .14em;
}

.cover-preview strong {
    font-size: 26px;
}

.background-preview {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 150px;
    margin: 18px 0 24px;
    border-radius: 12px;
    color: #fff;
    font-weight: 700;
    text-shadow: 0 2px 6px #000;
}

.mode-options {
    flex-direction: column;
}

.mode-options label {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 15px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    cursor: pointer;
}

.mode-options label div {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.mode-options strong {
    font-size: 13px;
}

.mode-options small {
    color: #718096;
    font-size: 12px;
}

.logo-preview {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-top: 10px;
}

.logo-preview img {
    width: 70px;
    height: 70px;
    object-fit: contain;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
}

.logo-preview button {
    border: 0;
    background: transparent;
    color: #c53030;
    cursor: pointer;
}

.bottom-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 20px 0 35px;
    color: #718096;
    font-size: 12px;
}

.loading-state {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    padding: 70px;
    color: #718096;
}

.spinner {
    width: 25px;
    height: 25px;
    border: 3px solid #e2e8f0;
    border-top-color: #667eea;
    border-radius: 50%;
    animation: spin .8s linear infinite;
}

.switch {
    position: relative;
    width: 46px;
    height: 25px;
    flex-shrink: 0;
}

.switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.switch-slider {
    position: absolute;
    inset: 0;
    border-radius: 30px;
    background: #cbd5e0;
    cursor: pointer;
    transition: .2s;
}

.switch-slider::before {
    content: '';
    position: absolute;
    width: 19px;
    height: 19px;
    left: 3px;
    bottom: 3px;
    border-radius: 50%;
    background: white;
    transition: .2s;
}

.switch input:checked + .switch-slider {
    background: #48bb78;
}

.switch input:checked + .switch-slider::before {
    transform: translateX(21px);
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

@media (max-width: 900px) {
    .settings-layout {
        grid-template-columns: 1fr;
    }

    .settings-nav {
        position: static;
        flex-direction: row;
        overflow-x: auto;
    }

    .settings-nav button {
        white-space: nowrap;
    }
}

@media (max-width: 650px) {
    .page-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .header-actions {
        width: 100%;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .field.full {
        grid-column: auto;
    }

    .settings-card {
        padding: 18px;
    }

    .animation-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .cover-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .bottom-actions {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
