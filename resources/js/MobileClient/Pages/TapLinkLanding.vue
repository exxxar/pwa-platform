<template>
    <div class="tl-app" :class="[backgroundClass, resolvedDarkTheme ? 'tl-theme-dark' : 'tl-theme-light']"
         :style="pageStyle">
        <div v-if="backgroundImageStyle.backgroundImage" class="tl-page-background-image"
             :style="backgroundImageStyle"></div>
        <TapLinkAnimatedBackground :type="currentBackgroundAnimation"/>
        <div v-if="canEdit" class="tl-adminbar">
            <div class="tl-admin-brand"><span
                class="tl-brand-mark">m.</span><span>mypwa <small>taplink studio</small></span></div>
            <div class="tl-tabs">
                <button :class="{ active: activeTab === 'page' }" @click="activeTab = 'page'">Страница</button>
                <button :class="{ active: activeTab === 'editor' }" @click="openEditor">Редактор</button>
                <button :class="{ active: activeTab === 'analytics' }" @click="openAnalytics">Статистика</button>
            </div>
            <a class="tl-open-public" :href="publicUrl" target="_blank">Открыть страницу ↗</a></div>

        <div v-if="canEdit && activeTab === 'editor'" class="tl-global-savebar">
            <div><strong>Редактирование Taplink</strong><span>{{
                    store.saving ? 'Сохраняем изменения…' : 'Не забудьте сохранить изменения'
                }}</span></div>
            <div class="tl-savebar-actions">
                <div class="tl-icon-palette-wrap">
                    <button type="button" class="tl-icon-palette-trigger" @click="iconPaletteOpen = !iconPaletteOpen"
                            :aria-expanded="iconPaletteOpen" title="Палитра иконок">✳ <span>Иконки</span></button>
                    <div v-if="iconPaletteOpen" class="tl-icon-palette" @click.stop>
                        <div class="tl-icon-palette-head"><strong>Палитра иконок</strong>
                            <button type="button" @click="iconPaletteOpen = false" aria-label="Закрыть">×</button>
                        </div>
                        <input v-model="iconSearch" class="tl-icon-search" type="search"
                               placeholder="Найти символ или эмодзи…">
                        <div v-for="group in filteredIconGroups" :key="group.label" class="tl-icon-group">
                            <small>{{ group.label }}</small>
                            <div class="tl-icon-grid">
                                <button v-for="icon in group.items" :key="icon" type="button"
                                        :title="`Скопировать ${icon}`" @click="copyIcon(icon)">{{ icon }}
                                </button>
                            </div>
                        </div>
                        <p>Нажмите на символ — он скопируется. Затем вставьте его в текст или поле иконки.</p>
                    </div>
                </div>
                <button type="button" class="tl-save" :disabled="store.saving" @click="save">
                    {{ store.saving ? 'Сохраняем…' : 'Сохранить изменения' }}
                </button>
            </div>
        </div>

        <main v-if="activeTab === 'analytics'" class="tl-analytics-shell">
            <div class="tl-analytics-head">
                <div><span class="tl-kicker">АНАЛИТИКА TAPLINK</span>
                    <h1>Статистика страницы</h1>
                    <p>Просмотры, посетители и переходы по вашим кнопкам и ссылкам</p></div>
                <select v-model.number="analyticsDays" @change="loadAnalytics">
                    <option :value="7">7 дней</option>
                    <option :value="30">30 дней</option>
                    <option :value="90">90 дней</option>
                </select>
            </div>
            <div v-if="analyticsLoading" class="tl-analytics-empty">Загружаем статистику…</div>
            <template v-else>
                <div class="tl-analytics-kpis">
                    <article><small>Просмотры</small><strong>{{ analytics.summary?.views || 0 }}</strong></article>
                    <article><small>Уникальные посетители</small><strong>{{ analytics.summary?.visitors || 0 }}</strong>
                    </article>
                    <article><small>Переходы по ссылкам</small><strong>{{ analytics.summary?.clicks || 0 }}</strong>
                    </article>
                    <article><small>CTR</small><strong>{{ analytics.summary?.ctr || 0 }}%</strong></article>
                </div>
                <section class="tl-analytics-card">
                    <div class="tl-analytics-card-head"><h2>Динамика</h2><small>Просмотры и клики по дням</small></div>
                    <div class="tl-analytics-chart">
                        <div v-for="day in analytics.daily || []" :key="day.day" class="tl-chart-day">
                            <div class="tl-chart-bars"><i :style="{height: chartHeight(day.views) + '%'}"
                                                          title="Просмотры"></i><b
                                :style="{height: chartHeight(day.clicks) + '%'}" title="Переходы"></b></div>
                            <small>{{ formatDay(day.day) }}</small></div>
                    </div>
                    <div class="tl-chart-legend"><span><i></i> Просмотры</span><span><b></b> Переходы</span></div>
                </section>
                <div class="tl-analytics-columns">
                    <section class="tl-analytics-card"><h2>Популярные ссылки</h2>
                        <div v-if="!analytics.top_links?.length" class="tl-analytics-empty">Переходов пока нет</div>
                        <div v-for="(link, i) in analytics.top_links || []" :key="`${link.link_key}-${i}`"
                             class="tl-analytics-link"><span class="tl-analytics-rank">{{ i + 1 }}</span>
                            <div><strong>{{ link.label || 'Ссылка' }}</strong><small>{{ link.destination }}</small>
                            </div>
                            <b>{{ link.clicks }}</b></div>
                    </section>
                    <section class="tl-analytics-card"><h2>Источники посещений</h2>
                        <div v-if="!analytics.sources?.length" class="tl-analytics-empty">Данные появятся после
                            посещений
                        </div>
                        <div v-for="source in analytics.sources || []" :key="source.source" class="tl-analytics-row">
                            <span>{{ source.source || 'Прямой переход' }}</span><b>{{ source.visits }}</b></div>
                        <h2 class="tl-analytics-subhead">Устройства</h2>
                        <div v-for="device in analytics.devices || []" :key="device.device" class="tl-analytics-row">
                            <span>{{ deviceLabel(device.device) }}</span><b>{{ device.visits }}</b></div>
                    </section>
                </div>
            </template>
        </main>

        <main v-else-if="activeTab === 'page'" class="tl-page-shell">
            <div v-if="!config.published && !canEdit" class="tl-unpublished">Эта страница пока не опубликована.</div>
            <template v-else>
                <header class="tl-topline"><a class="tl-mini-brand"
                                              href="#top">{{ tenant?.name || config.profile.title || 'Страница' }}</a>
                    <button class="tl-share" @click="sharePage" aria-label="Поделиться">↗</button>
                </header>



                <section id="top" class="tl-hero">
                    <div class="tl-cover" :style="coverStyle">
                        <div class="tl-cover-glow"></div>
                        <span class="tl-cover-eyebrow">{{ config.profile.subtitle || 'РАДЫ ВАС ВИДЕТЬ' }}</span>
                        <div class="tl-cover-title">{{
                                config.profile.title || tenant?.name || 'Название вашей компании'
                            }}
                        </div>
                        <button class="tl-public-theme-toggle" type="button" @click="togglePublicTheme"
                                :aria-label="resolvedDarkTheme ? 'Включить светлую тему' : 'Включить тёмную тему'"
                                :title="resolvedDarkTheme ? 'Светлая тема' : 'Тёмная тема'">
                            <span aria-hidden="true">{{ resolvedDarkTheme ? '☀' : '☾' }}</span>
                            <small>{{ resolvedDarkTheme ? 'ДЕНЬ' : 'НОЧЬ' }}</small>
                        </button>
                    </div>
                    <div class="tl-profile">
                        <div class="tl-logo"><img v-if="config.profile.logo" :src="config.profile.logo"
                                                  alt="Логотип"><span
                            v-else>{{ (config.profile.title || tenant?.name || 'M').slice(0, 1).toUpperCase() }}</span>
                        </div>
                        <div class="tl-profile-copy"><h1>{{
                                config.profile.title || tenant?.name || 'Название компании'
                            }}</h1>
                            <p v-if="config.profile.description">{{ config.profile.description }}</p>
                            <p v-else class="tl-muted">Добавьте описание вашей компании в редакторе.</p></div>
                    </div>
                    <div v-if="quickButtons.length" class="tl-quick-actions"
                         :class="`layout-${config.style.buttonLayout || 'grid'}`"><a v-for="(button, i) in quickButtons"
                                                                                     :key="i" :href="button.url"
                                                                                     @click="trackClick(button, button.id ? 'tap-link:' + button.id : 'button:' + i)"
                                                                                     target="_blank"
                                                                                     rel="noopener noreferrer"
                                                                                     class="tl-quick"
                                                                                     :class="{ primary: i === 0 }"><span
                        class="tl-quick-icon">{{ button.icon || '↗' }}</span><span>{{ button.title }}</span></a></div>
                </section>

                <div class="tl-shop-link-wrap">
                    <a href="/pwa" class="tl-shop-link">
                        <span class="tl-shop-link-icon">🛍️</span>
                        <span>
                            <strong>Перейти в магазин</strong>
                            <small>Каталог товаров и оформление заказа</small>
                        </span>
                        <span class="tl-shop-link-arrow">↗</span>
                    </a>
                </div>

                <section v-if="socialLinks.length" class="tl-social-row"><span>МЫ НА СВЯЗИ</span>
                    <div><a v-for="social in socialLinks" :key="social.label" :href="social.url"
                            @click="trackClick(social, 'social:' + social.label)" target="_blank"
                            rel="noopener noreferrer">{{ social.label }} ↗</a></div>
                </section>
                <TapLinkBlock v-for="block in config.blocks" :key="block.id" :block="block"
                              :contacts="config.contacts" @track-click="trackClick($event, 'block:' + block.id)"/>
                <section v-if="hasContacts" id="contacts" class="tl-contact-panel">
                    <div><span class="tl-kicker">БУДЕМ РАДЫ ВАС ВИДЕТЬ</span>
                        <h2>Давайте знакомиться.</h2>
                        <p v-if="config.contacts.address">{{ config.contacts.address }}</p><a
                            v-if="config.contacts.phone" :href="`tel:${config.contacts.phone.replace(/[^+\d]/g, '')}`">{{
                                config.contacts.phone
                            }}</a><a v-if="config.contacts.email"
                                     :href="`mailto:${config.contacts.email}`">{{ config.contacts.email }}</a></div>
                    <div class="tl-contact-mark">✳<small>НА СВЯЗИ</small></div>
                </section>
                <footer class="tl-footer"><span>© {{
                        new Date().getFullYear()
                    }} {{ config.profile.title || tenant?.name || 'Бизнес' }}</span><a href="https://mypwa.ru"
                                                                                       target="_blank" rel="noopener">Сделано
                    через mypwa.ru</a></footer>
            </template>
        </main>

        <main v-else class="tl-editor-shell">
            <section class="tl-theme-settings">
                <div class="tl-theme-settings-head">
                    <div>
                        <span class="tl-kicker">ВИЗУАЛЬНЫЙ СТИЛЬ</span>
                        <h2>Оформление страницы</h2>
                        <p>Выберите готовую цветовую схему и настройте акцентный цвет. Изменения сразу отображаются на
                            странице.</p>
                    </div>
                    <button class="tl-theme-preview-btn" type="button" @click="activeTab = 'page'">Посмотреть страницу
                        ↗
                    </button>
                </div>
                <div class="tl-theme-pickers">
                    <ThemeSchemePicker v-model="config.style.themeSchemeId" :dark="isDarkTheme"
                                       @scheme-change="applySelectedScheme"/>
                    <ThemeColorPicker :model-value="config.style.accentColor" @update:modelValue="setAccentColor"/>
                </div>
                <div class="tl-default-theme-setting">
                    <div><span class="tl-kicker">ТЕМА ПО УМОЛЧАНИЮ</span>
                        <h3>Как открывать страницу посетителям</h3>
                        <p>Посетитель сможет переключить тему вручную, но при первом посещении будет выбрана эта.</p>
                    </div>
                    <div class="tl-default-theme-options">
                        <button type="button" :class="{active: (config.style.defaultThemeMode || 'light') === 'light'}"
                                @click="config.style.defaultThemeMode = 'light'"><span>☀</span><b>День</b><small>Светлая
                            тема</small></button>
                        <button type="button" :class="{active: config.style.defaultThemeMode === 'dark'}"
                                @click="config.style.defaultThemeMode = 'dark'"><span>☾</span><b>Ночь</b><small>Тёмная
                            тема</small></button>
                    </div>
                </div>
                <div class="tl-page-background-settings">
                    <div class="tl-background-motion-copy tl-bg-settings-head">
                        <div><span class="tl-kicker">ЦВЕТ И ИЗОБРАЖЕНИЕ</span>
                            <h3>Свой фон страницы</h3>
                            <p>Цвет, градиент, изображение и анимация могут работать одновременно.</p></div>
                        <button type="button" class="tl-bg-reset" @click="resetPageBackground">↺ Сбросить фон</button>
                    </div>
                    <div class="tl-bg-controls">
                        <label class="tl-bg-control">
                            <span>Тип основы</span>
                            <select v-model="config.style.pageBackgroundMode" class="form-select">
                                <option value="theme">Цвет выбранной темы</option>
                                <option value="solid">Сплошной цвет</option>
                                <option value="gradient">Градиент</option>
                            </select>
                        </label>
                        <label class="tl-bg-control">
                            <span>Первый цвет</span>
                            <input v-model="config.style.pageBackgroundColor" type="color"
                                   class="form-control form-control-color">
                        </label>
                        <label v-if="config.style.pageBackgroundMode === 'gradient'" class="tl-bg-control">
                            <span>Второй цвет</span>
                            <input v-model="config.style.pageBackgroundColor2" type="color"
                                   class="form-control form-control-color">
                        </label>
                        <label v-if="config.style.pageBackgroundMode === 'gradient'" class="tl-bg-control">
                            <span>Угол градиента: {{ config.style.pageBackgroundAngle || 135 }}°</span>
                            <input v-model.number="config.style.pageBackgroundAngle" type="range" min="0" max="360"
                                   step="5">
                        </label>
                        <label class="tl-bg-control tl-bg-control-wide">
                            <span>Ссылка на изображение (необязательно)</span>
                            <input v-model="config.style.pageBackgroundImage" type="url" class="form-control"
                                   placeholder="https://example.com/background.jpg">
                        </label>
                        <label class="tl-bg-control tl-bg-control-wide tl-bg-upload">
                            <span>Или загрузить изображение</span>
                            <input type="file" accept="image/*" class="form-control"
                                   @change="handleBackgroundImageUpload">
                            <small>Картинка будет уменьшена и сохранена в настройках страницы (WebP, до 1600 px). Для
                                больших изображений лучше использовать ссылку.</small>
                        </label>
                        <div v-if="config.style.pageBackgroundImage" class="tl-bg-image-tools tl-bg-control-wide">
                            <div class="tl-bg-image-thumb"
                                 :style="{backgroundImage: `url(${config.style.pageBackgroundImage})`}"></div>
                            <label class="tl-bg-control"><span>Прозрачность изображения: {{
                                    config.style.pageBackgroundOpacity ?? 35
                                }}%</span><input v-model.number="config.style.pageBackgroundOpacity" type="range"
                                                 min="0" max="100"></label>
                            <label class="tl-bg-control"><span>Положение</span><select
                                v-model="config.style.pageBackgroundPosition" class="form-select">
                                <option value="center">По центру</option>
                                <option value="top">Сверху</option>
                                <option value="bottom">Снизу</option>
                                <option value="left">Слева</option>
                                <option value="right">Справа</option>
                            </select></label>
                            <button type="button" class="tl-bg-remove" @click="config.style.pageBackgroundImage = ''">
                                Убрать изображение
                            </button>
                        </div>
                    </div>
                </div>

                <div class="tl-background-motion">
                    <div class="tl-background-motion-copy">
                        <span class="tl-kicker">ФОН СТРАНИЦЫ</span>
                        <h3>Анимированные фоны</h3>
                        <p>Выберите атмосферу для всей страницы. Анимация работает поверх выбранной цветовой темы, не
                            заменяя её.</p>
                    </div>
                    <div class="tl-motion-presets">
                        <button v-for="preset in backgroundPresets" :key="preset.id" type="button"
                                class="tl-motion-preset"
                                :class="[`motion-${preset.id}`, {active: (config.style.backgroundAnimation || 'none') === preset.id}]"
                                @click="config.style.backgroundAnimation = preset.id">
                            <div class="tl-motion-preview">
                                <TapLinkAnimatedBackground :type="preset.id" :preview="true"/>
                            </div>
                            <strong>{{ preset.label }}</strong>
                            <small>{{ preset.description }}</small>
                        </button>
                    </div>
                </div>
            </section>
            <section class="tl-cover-settings">
                <div class="tl-cover-settings-head">
                    <div>
                        <span class="tl-kicker">ОБЛОЖКА СТРАНИЦЫ</span>
                        <h2>Верхний визуальный блок</h2>
                        <p>Используйте собственное изображение, CSS-оформление или одну из готовых SVG-композиций.</p>
                    </div>
                </div>

                <div class="tl-cover-mode-row">
                    <label class="tl-cover-option">
                        <input v-model="config.style.coverMode" type="radio" value="preset">
                        <span>Готовый стиль</span>
                    </label>
                    <label class="tl-cover-option">
                        <input v-model="config.style.coverMode" type="radio" value="image">
                        <span>Изображение</span>
                    </label>
                    <label class="tl-cover-option">
                        <input v-model="config.style.coverMode" type="radio" value="css">
                        <span>CSS-стиль</span>
                    </label>
                </div>

                <div v-if="(config.style.coverMode || 'preset') === 'preset'" class="tl-cover-presets">
                    <button v-for="preset in coverPresets" :key="preset.id" type="button"
                            class="tl-cover-preset"
                            :class="{ active: (config.style.coverPreset || 'aurora') === preset.id }"
                            :style="{ background: preset.preview }"
                            @click="config.style.coverPreset = preset.id">
                        <span>{{ preset.label }}</span>
                    </button>
                </div>

                <div v-else-if="config.style.coverMode === 'image'" class="tl-cover-field">
                    <label for="tl-cover-image-url">URL изображения</label>
                    <input id="tl-cover-image-url" v-model="config.style.backgroundImage"
                           type="url" class="form-control"
                           placeholder="https://example.com/cover.jpg">
                    <small>Вставьте прямую ссылку на изображение. Можно использовать URL, возвращённый загрузчиком
                        медиа.</small>
                </div>

                <div v-else class="tl-cover-field">
                    <label for="tl-cover-css">CSS-фон</label>
                    <textarea id="tl-cover-css" v-model="config.style.coverCss"
                              class="form-control" rows="3"
                              placeholder="Например: radial-gradient(circle at 80% 20%, #7c3aed, transparent 40%), linear-gradient(120deg, #101827, #263c63)"></textarea>
                    <small>Укажите CSS-значение свойства background. Не вставляйте HTML или JavaScript.</small>
                </div>

                <div class="tl-cover-preview-wrap">
                    <span class="tl-kicker">ПРЕДПРОСМОТР</span>
                    <div class="tl-cover-preview" :style="coverStyle">
                        <span>{{ config.profile.subtitle || 'РАДЫ ВАС ВИДЕТЬ' }}</span>
                        <strong>{{ config.profile.title || tenant?.name || 'Название вашей компании' }}</strong>
                    </div>
                </div>
            </section>
            <TapLinkEditor :saving="store.saving" @save="save" @accent-change="setAccentColor"/>
        </main>
        <div v-if="toast" class="tl-toast">{{ toast }}</div>
    </div>
</template>

<script>
import {useTaplinkStore} from '../Stores/taplink'
import axios from 'axios'
import TapLinkBlock from '../Components/TapLink/TapLinkBlock.vue'
import TapLinkEditor from '../Components/TapLink/TapLinkEditor.vue'
import ThemeColorPicker from '../Components/TapLink/ThemeColorPicker.vue'
import ThemeSchemePicker from '../Components/TapLink/ThemeSchemePicker.vue'
import TapLinkAnimatedBackground from '../Components/TapLink/TapLinkAnimatedBackground.vue'
import {getThemeScheme} from '../Components/TapLink/themeSchemes.js'

export default {
    name: 'TapLinkLanding',
    components: {TapLinkBlock, TapLinkEditor, ThemeColorPicker, ThemeSchemePicker, TapLinkAnimatedBackground},
    props: {
        tenant: {type: Object, default: () => ({})},
        tenant_user: {type: Object, default: null},
        taplink: {type: Object, default: () => ({})},
        tap_links: {type: Array, default: () => []}
    },
    data: () => ({
        activeTab: 'page',
        toast: '',
        isDarkTheme: false,
        publicThemeMode: 'auto',
        iconPaletteOpen: false,
        iconSearch: '',
        accentColorTouched: false,
        analytics: {},
        analyticsDays: 30,
        analyticsLoading: false
    }),
    computed: {
        debugTaplink() {
            return {
                theme: this.config.style.themeSchemeId,
                accent: this.config.style.accentColor,
                background: this.config.style.pageBackgroundMode,
                animation: this.config.style.backgroundAnimation,
                cover: this.config.style.coverMode,
                published: this.config.published,
            };
        },
        publicThemeStorageKey() {
            const tenantKey = this.tenant?.id || this.tenant?.slug || this.tenant?.name || 'public'
            return `mypwa-taplink-theme:${tenantKey}`
        },
        store() {
            return useTaplinkStore()
        },
        config() {
            return this.store.config
        },
        canEdit() {
            const u = this.tenant_user;
            return !!u && (u.is_admin || u.is_vip || u.can_edit_taplink || u.is_super_admin)
        },
        publicUrl() {
            return typeof window !== 'undefined' ? window.location.href.split('?')[0] : '/taplink'
        },
        resolvedDarkTheme() {
            if (this.publicThemeMode === 'dark') return true
            if (this.publicThemeMode === 'light') return false
            return this.isDarkTheme
        },
        currentBackgroundAnimation() {
            return this.config?.style?.backgroundAnimation || 'none'
        },
        iconGroups() {
            return [
                {
                    label: 'Популярные',
                    items: ['✨', '⭐', '🌟', '❤️', '💜', '🔥', '⚡', '💎', '🎯', '🚀', '💬', '📌', '🔗', '➡️', '↗️', '✓', '✔️', '✦', '✳️', '❖']
                },
                {
                    label: 'Связь и соцсети',
                    items: ['📞', '☎️', '✉️', '📧', '💌', '💬', '🗨️', '📱', '🌐', '🔔', '📣', '📢', '💻', '📷', '🎥', '▶️', '🎵', '🎧']
                },
                {
                    label: 'Бизнес и услуги',
                    items: ['🏢', '🏬', '🏪', '🛍️', '🛒', '💳', '💰', '🧾', '📦', '🚚', '🛠️', '🔧', '⚙️', '💼', '📊', '📈', '🤝', '🏆']
                },
                {
                    label: 'Места и транспорт',
                    items: ['📍', '🗺️', '🧭', '🏠', '🏡', '🏙️', '🏥', '🏫', '🍽️', '☕', '🚗', '🚕', '🚌', '🚆', '✈️', '🚲', '🅿️', '⛽']
                },
                {
                    label: 'Время и действия',
                    items: ['🕒', '⏰', '📅', '🗓️', '⌛', '🔍', '🔎', '➕', '➖', '❌', '⭕', '⚠️', 'ℹ️', '❓', '❗', '🔒', '🔓', '⬇️', '⬆️', '↘️', '↙️']
                },
                {
                    label: 'Декор и природа',
                    items: ['🌿', '🍀', '🌸', '🌺', '🌼', '🌻', '🌙', '☀️', '☁️', '❄️', '🌈', '🌊', '🦋', '🐾', '🎁', '🎉', '🎈', '🧡', '💚', '💙']
                }
            ]
        },
        filteredIconGroups() {
            const q = this.iconSearch.trim().toLowerCase()
            if (!q) return this.iconGroups
            return this.iconGroups.map(group => ({
                ...group,
                items: group.items.filter(icon => icon.includes(q))
            })).filter(group => group.items.length)
        },
        backgroundClass() {
            const animation = this.currentBackgroundAnimation
            return animation === 'none' ? '' : `tl-bg-${animation}`
        },
        backgroundPresets() {
            return [
                {id: 'none', label: 'Без анимации', description: 'Чистый цвет или изображение'},
                {id: 'rain', label: 'Дождь', description: 'Косые капли и мягкие вспышки'},
                {id: 'waves', label: 'Волны', description: 'Плотный движущийся орнамент'},
                {id: 'stripes', label: 'Полосы', description: 'Плавно движущиеся световые линии'},
                {id: 'blocks', label: 'Парящие блоки', description: 'Полупрозрачные квадраты'},
                {id: 'snow', label: 'Снегопад', description: 'Снежинки и светящиеся символы'},
                {id: 'foil', label: 'Голография', description: 'Переливающийся фольгированный узор'},
                {id: 'neon', label: 'Неоновая сетка', description: 'Перспективная сетка с подсветкой'},
                {id: 'rainbow', label: 'Цветные лучи', description: 'Движущиеся радужные полосы света'},
                {id: 'bubbles', label: 'Пузыри', description: 'Объёмные пузырьки поднимаются вверх'},
                {id: 'drops', label: 'Цветные капли', description: 'Плотный поток разноцветных капель'},
            ]
        },
        pageStyle() {
            const style = this.config?.style || {}
            const scheme = getThemeScheme(style.themeSchemeId || 'default')
            const colors = scheme ? (this.resolvedDarkTheme ? scheme.dark : scheme.light) : {}
            const validHex = value => /^#[\da-f]{6}$/i.test(value || '')
            const accent = style.accentCustom && validHex(style.accentColor) ? style.accentColor : (colors.primary || '#6257e8')
            const bg = style.pageBackgroundMode === 'gradient' ? `linear-gradient(${Number(style.pageBackgroundAngle ?? 135)}deg, ${style.pageBackgroundColor || '#172033'}, ${style.pageBackgroundColor2 || '#334155'})` : (style.pageBackgroundMode === 'solid' && style.pageBackgroundColor ? style.pageBackgroundColor : (style.backgroundCustom && validHex(style.background) ? style.background : colors['body-bg']))
            const surface = style.surfaceCustom && validHex(style.surface) ? style.surface : colors['secondary-bg']
            const text = style.textCustom && validHex(style.textColor) ? style.textColor : colors['body-color']
            const muted = style.mutedCustom && style.mutedColor
                ? style.mutedColor
                : colors['secondary-color']
            const border = colors['border-color']
            const raised = colors['tertiary-bg']
            const rgb = this.hexToRgb(accent)
            return {
                '--tl-bg': bg, '--tl-surface': surface, '--tl-surface-raised': raised,
                '--tl-surface-soft': `color-mix(in srgb, ${accent} 5%, ${surface})`,
                '--tl-text': text, '--tl-muted': muted, '--tl-accent': accent,
                '--tl-accent-rgb': rgb ? `${rgb.r}, ${rgb.g}, ${rgb.b}` : '98, 87, 232',
                '--tl-accent-soft': `color-mix(in srgb, ${accent} 12%, ${surface})`,
                '--tl-accent-border': `color-mix(in srgb, ${accent} 30%, ${border})`,
                '--tl-accent-contrast': '#ffffff', '--tl-border': border, '--tl-input-bg': raised,
                '--tl-shadow': this.resolvedDarkTheme ? '0 18px 50px rgba(0,0,0,.24)' : '0 14px 38px rgba(25,35,55,.07)',
                '--tl-cover-overlay': this.resolvedDarkTheme ? 'rgba(0,0,0,.48)' : 'rgba(16,29,42,.22)',
                colorScheme: this.resolvedDarkTheme ? 'dark' : 'light',
            }
        },
        backgroundImageStyle() {
            const style = this.config?.style || {}
            const url = String(style.pageBackgroundImage || '').trim()
            if (!url) return {}
            const opacity = Math.max(0, Math.min(100, Number(style.pageBackgroundOpacity ?? 35))) / 100
            const safeUrl = url.replace(/["\\]/g, '')
            return {
                backgroundImage: `linear-gradient(rgba(0,0,0,${1 - opacity}), rgba(0,0,0,${1 - opacity})), url("${safeUrl}")`,
                backgroundSize: 'cover',
                backgroundPosition: style.pageBackgroundPosition || 'center',
            }
        },
        coverPresets() {
            return [
                {
                    id: 'aurora',
                    label: 'Северное сияние',
                    preview: 'radial-gradient(circle at 78% 18%, #55d6be 0, transparent 35%), linear-gradient(125deg, #101b35, #334a78 58%, #172033)'
                },
                {
                    id: 'sunset',
                    label: 'Закат',
                    preview: 'radial-gradient(circle at 78% 18%, #ffd18a 0, transparent 30%), linear-gradient(125deg, #7c2d52, #df704f 55%, #33264f)'
                },
                {
                    id: 'ocean',
                    label: 'Океан',
                    preview: 'radial-gradient(circle at 80% 15%, #66e0df 0, transparent 34%), linear-gradient(125deg, #082f49, #087e8b 58%, #102b46)'
                },
                {
                    id: 'violet',
                    label: 'Фиолетовый',
                    preview: 'radial-gradient(circle at 78% 18%, #d7a8ff 0, transparent 32%), linear-gradient(125deg, #24104f, #6941a5 58%, #172044)'
                },
                {id: 'minimal', label: 'Минимализм', preview: 'linear-gradient(135deg, #e8edf2, #aebdca)'},
                {
                    id: 'graphite',
                    label: 'Графит',
                    preview: 'radial-gradient(circle at 75% 15%, #65758b 0, transparent 34%), linear-gradient(125deg, #111827, #344256)'
                },
                {
                    id: 'emerald',
                    label: 'Изумруд',
                    preview: 'radial-gradient(circle at 80% 15%, #9de7b3 0, transparent 32%), linear-gradient(125deg, #073b35, #147d63 60%, #102d35)'
                },
                {
                    id: 'rose',
                    label: 'Розовый',
                    preview: 'radial-gradient(circle at 78% 18%, #ffd0e1 0, transparent 32%), linear-gradient(125deg, #702b55, #c45d88 58%, #342447)'
                }
            ]
        },
        coverStyle() {
            const style = this.config?.style || {}
            const mode = style.coverMode || (style.backgroundImage ? 'image' : 'preset')
            if (mode === 'image' && style.backgroundImage) {
                return {
                    backgroundImage: `linear-gradient(90deg, rgba(23,32,51,.72), rgba(23,32,51,.12)), url("${String(style.backgroundImage).replace(/["\\\\]/g, '')}")`,
                    backgroundSize: 'cover',
                    backgroundPosition: 'center'
                }
            }
            if (mode === 'css' && style.coverCss) {
                return {background: style.coverCss}
            }
            const preset = this.coverPresets.find(item => item.id === (style.coverPreset || 'aurora'))
            return {background: preset?.preview || this.coverPresets[0].preview}
        },
        quickButtons() {
            const configured = this.config.buttons || []
            if (this.config.quickButtonMode === 'template') return configured
            return [...configured, ...this.store.links.map(x => ({id: x.id, title: x.title, url: x.url, icon: x.icon}))]
        },
        socialLinks() {
            const contacts = this.config.contacts || {};

            const directLinks = [
                {label: 'Telegram', url: contacts.telegram},
                {label: 'ВКонтакте', url: contacts.vk},
                {label: 'Instagram', url: contacts.instagram}
            ];

            const arrayLinks = (contacts.socials || []).map(item => ({
                label: item.label || item.name || 'Социальная сеть',
                url: item.url
            }));

            const all = [...directLinks, ...arrayLinks];

            return all.filter(item => item.url);
        },
        hasContacts() {
            const c = this.config.contacts;
            return !!(c.phone || c.email || c.address)
        },
    },
    created() {
        console.log('[TapLink] Initial Inertia props:', {
            tenant: this.tenant,
            taplink: this.taplink,
            tap_links: this.tap_links,
        });

        // Инициализируем конфигурацию непосредственно из Laravel.
        this.store.setInitial(this.taplink, this.tap_links);

        // Проверяем, что настройки действительно загружены.
        console.log('[TapLink] Applied configuration:', this.store.config);

        this.accentColorTouched = !!this.store.config.style.accentCustom;

        const legacyAnimations = {
            aurora: 'rainbow',
            mesh: 'stripes',
            nebula: 'foil',
            bloom: 'bubbles',
            hearts: 'bubbles',
            stars: 'snow',
        };

        const oldAnimation = this.store.config.style.backgroundAnimation;

        if (legacyAnimations[oldAnimation]) {
            this.store.config.style.backgroundAnimation =
                legacyAnimations[oldAnimation];
        }
    },
    mounted() {
        this.isDarkTheme = document.documentElement.getAttribute('data-bs-theme') === 'dark'
        try {
            const savedMode = window.localStorage.getItem(this.publicThemeStorageKey)
            if (savedMode === 'light' || savedMode === 'dark') this.publicThemeMode = savedMode
            else this.publicThemeMode = this.config.style.defaultThemeMode || 'light'
        } catch (_) {
        }
        this.applyThemeSettings()
        this.trackPageView()
        this.themeObserver = new MutationObserver(() => {
            this.isDarkTheme = document.documentElement.getAttribute('data-bs-theme') === 'dark'
            this.applyThemeSettings()
        })
        this.themeObserver.observe(document.documentElement, {attributes: true, attributeFilter: ['data-bs-theme']})
    },
    beforeUnmount() {
        this.themeObserver?.disconnect()
    },
    watch: {
        taplink: {
            handler(value) {
                this.store.setInitial(value, this.tap_links);
            },
            deep: true,
        },

        tap_links(value) {
            this.store.setInitial(this.taplink, value);
        },

        'config.style.themeSchemeId': 'applyThemeSettings',
        'config.style.accentColor': 'applyThemeSettings',

        resolvedDarkTheme() {
            this.isDarkTheme = this.resolvedDarkTheme;
        },
    },
    methods: {
        async handleBackgroundImageUpload(event) {
            const file = event.target.files?.[0]
            if (!file) return
            if (!file.type.startsWith('image/')) {
                this.toast = 'Выберите файл изображения';
                return
            }
            if (file.size > 12 * 1024 * 1024) {
                this.toast = 'Файл слишком большой. Максимум 12 МБ';
                event.target.value = '';
                return
            }
            try {
                const source = await new Promise((resolve, reject) => {
                    const reader = new FileReader()
                    reader.onload = () => resolve(reader.result)
                    reader.onerror = reject
                    reader.readAsDataURL(file)
                })
                const image = await new Promise((resolve, reject) => {
                    const img = new Image()
                    img.onload = () => resolve(img)
                    img.onerror = reject
                    img.src = source
                })
                const scale = Math.min(1, 1600 / Math.max(image.width, image.height))
                const canvas = document.createElement('canvas')
                canvas.width = Math.max(1, Math.round(image.width * scale))
                canvas.height = Math.max(1, Math.round(image.height * scale))
                canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height)
                const compressed = canvas.toDataURL('image/webp', 0.78)
                if (compressed.length > 2_500_000) {
                    this.toast = 'Изображение получилось слишком большим. Используйте ссылку на файл.'
                    return
                }
                this.config.style.pageBackgroundImage = compressed
                this.config.style.pageBackgroundOpacity ??= 35
                this.toast = 'Изображение добавлено. Не забудьте сохранить страницу.'
            } catch (_) {
                this.toast = 'Не удалось обработать изображение'
            } finally {
                event.target.value = ''
            }
        },
        hexToRgb(hex) {
            const match = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex || '')
            return match ? {r: parseInt(match[1], 16), g: parseInt(match[2], 16), b: parseInt(match[3], 16)} : null
        },
        togglePublicTheme() {
            this.publicThemeMode = this.resolvedDarkTheme ? 'light' : 'dark'
            this.isDarkTheme = this.publicThemeMode === 'dark'
            try {
                window.localStorage.setItem(this.publicThemeStorageKey, this.publicThemeMode)
            } catch (_) {
            }
        },
        resetPageBackground() {
            const style = this.config.style
            style.pageBackgroundMode = 'theme'
            style.pageBackgroundColor = '#f4f6f8'
            style.pageBackgroundColor2 = '#dbeafe'
            style.pageBackgroundAngle = 135
            style.pageBackgroundImage = ''
            style.pageBackgroundOpacity = 35
            style.pageBackgroundPosition = 'center'
            style.backgroundAnimation = 'none'
            this.toast = 'Фон и анимация сброшены. Не забудьте сохранить изменения.'
            window.setTimeout(() => {
                this.toast = ''
            }, 2600)
        },
        async copyIcon(icon) {
            try {
                await navigator.clipboard.writeText(icon)
                this.toast = `${icon} скопирована — можно вставлять в текст`
            } catch (_) {
                const field = document.createElement('textarea')
                field.value = icon
                field.style.position = 'fixed'
                field.style.opacity = '0'
                document.body.appendChild(field)
                field.select()
                const copied = document.execCommand('copy')
                field.remove()
                this.toast = copied ? `${icon} скопирована — можно вставлять в текст` : 'Не удалось скопировать символ'
            }
            window.setTimeout(() => {
                this.toast = ''
            }, 2200)
        },
        setAccentColor(color) {
            this.accentColorTouched = true
            this.config.style.accentCustom = true
            this.config.style.accentColor = color
            this.applyThemeSettings()
        },
        applyThemeSettings() {
            // Палитра применяется локально через pageStyle на .tl-app, а не к documentElement.
            // Поэтому публичная страница получает те же цвета, что и редактор, без влияния на весь сайт.
        },
        applySelectedScheme(scheme) {
            if (!scheme) return
            const palette = this.isDarkTheme ? scheme.dark : scheme.light
            this.config.style.accentCustom = false
            this.config.style.accentColor = palette.primary
            this.config.style.backgroundCustom = false
            this.config.style.surfaceCustom = false
            this.config.style.textCustom = false
            this.config.style.background = palette['body-bg']
            this.config.style.surface = palette['secondary-bg']
            this.config.style.textColor = palette['body-color']
            this.config.style.mutedColor = palette['secondary-color']
            this.applyThemeSettings()
        },
        openEditor() {
            this.activeTab = 'editor';

            console.log(
                '[TapLink] Editor opened. Hydrated:',
                this.store.isHydrated
            );
        },
        async openAnalytics() {
            this.activeTab = 'analytics'
            await this.loadAnalytics()
        },
        async trackPageView() {
            try {
                await axios.post('/api/taplink/track', {
                    event: 'page_view',
                    source: new URLSearchParams(window.location.search).get('utm_source') || undefined,
                    tenant_slug: this.tenant?.slug || undefined
                })
            } catch (_) {
            }
        },
        trackClick(item, key) {
            const payload = {
                event: 'click',
                link_key: key,
                label: item?.title || item?.label || item?.buttonText || key,
                destination: item?.url || '',
                tenant_slug: this.tenant?.slug || undefined
            }
            try {
                const body = new Blob([JSON.stringify(payload)], {type: 'application/json'})
                if (navigator.sendBeacon) {
                    navigator.sendBeacon('/api/taplink/track', body);
                    return
                }
            } catch (_) {
            }
            axios.post('/api/taplink/track', payload).catch(() => {
            })
        },
        async loadAnalytics() {
            this.analyticsLoading = true
            try {
                const {data} = await axios.get('/tap-links/analytics', {params: {days: this.analyticsDays}});
                this.analytics = data
            } catch (e) {
                this.toast = e.response?.data?.message || 'Не удалось загрузить статистику'
            } finally {
                this.analyticsLoading = false
            }
        },
        chartHeight(value) {
            const max = Math.max(1, ...(this.analytics.daily || []).flatMap(x => [Number(x.views) || 0, Number(x.clicks) || 0]))
            return Math.max(value > 0 ? 5 : 0, Math.round((Number(value) / max) * 100))
        },
        formatDay(value) {
            return value ? new Date(value + 'T00:00:00').toLocaleDateString('ru-RU', {
                day: '2-digit',
                month: '2-digit'
            }) : ''
        },
        deviceLabel(value) {
            return ({mobile: 'Мобильные', tablet: 'Планшеты', desktop: 'Компьютеры'})[value] || value
        },
        async save() {
            try {
                const result = await this.store.save();

                if (!result) {
                    throw new Error(
                        this.store.lastError || 'Не удалось сохранить настройки'
                    );
                }

                this.toast = 'Изменения сохранены';
            } catch (e) {
                this.toast = e.message || 'Ошибка сохранения';
            }

            setTimeout(() => {
                this.toast = '';
            }, 3000);
        },
        async sharePage() {
            try {
                if (navigator.share) await navigator.share({
                    title: this.config.profile.title || this.tenant?.name,
                    url: window.location.href
                }); else {
                    await navigator.clipboard.writeText(window.location.href);
                    this.toast = 'Ссылка скопирована';
                    setTimeout(() => {
                        this.toast = ''
                    }, 2200)
                }
            } catch (_) {
            }
        },
    },
}
</script>

<style src="../Components/TapLink/taplink.css"></style>
<style scoped>
.tl-theme-settings {
    max-width: 1040px;
    margin: 0 auto 22px;
    padding: 22px;
    border: 1px solid var(--bs-border-color, #e5e7eb);
    border-radius: 20px;
    background: var(--bs-body-bg, #fff);
    color: var(--bs-body-color, #172033);
    box-shadow: 0 8px 28px rgba(20, 30, 50, .06);
}

.tl-theme-settings-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 18px;
    margin-bottom: 20px;
}

.tl-theme-settings-head h2 {
    margin: 4px 0 6px;
    font-size: clamp(20px, 3vw, 26px);
    font-weight: 750;
    letter-spacing: -.03em;
}

.tl-theme-settings-head p {
    margin: 0;
    color: var(--bs-secondary-color, #687386);
    font-size: 14px;
    max-width: 620px;
}

.tl-theme-preview-btn {
    flex: 0 0 auto;
    border: 1px solid var(--bs-border-color, #ddd);
    border-radius: 11px;
    background: var(--bs-tertiary-bg, #f8f9fa);
    color: var(--bs-body-color, #172033);
    padding: 10px 14px;
    font-weight: 650;
    font-size: 13px;
}

.tl-theme-pickers {
    display: grid;
    grid-template-columns:minmax(0, 1.25fr) minmax(260px, .75fr);
    gap: 16px;
    align-items: start;
}

/* Настройки темы выводятся здесь; скрываем старый дублирующий блок внутри дочернего редактора. */
:deep(.tl-editor-card:has(.tl-appearance-grid)) {
    display: none !important;
}

@media (max-width: 700px) {
    .tl-theme-settings {
        padding: 16px;
        border-radius: 16px;
    }

    .tl-theme-settings-head {
        flex-direction: column;
    }

    .tl-theme-pickers {
        grid-template-columns:1fr;
    }

    .tl-theme-preview-btn {
        width: 100%;
    }
}

.tl-cover-settings {
    max-width: 1040px;
    margin: 0 auto 22px;
    padding: 22px;
    border: 1px solid var(--bs-border-color, #e5e7eb);
    border-radius: 20px;
    background: var(--bs-body-bg, #fff);
    color: var(--bs-body-color, #172033);
    box-shadow: 0 8px 28px rgba(20, 30, 50, .06);
}

.tl-cover-settings-head h2 {
    margin: 4px 0 6px;
    font-size: clamp(20px, 3vw, 26px);
    font-weight: 750;
    letter-spacing: -.03em;
}

.tl-cover-settings-head p,
.tl-cover-field small {
    display: block;
    margin: 0;
    color: var(--bs-secondary-color, #687386);
    font-size: 13px;
}

.tl-cover-mode-row {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin: 20px 0;
}

.tl-cover-option {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 14px;
    border: 1px solid var(--bs-border-color, #dce2e9);
    border-radius: 12px;
    background: var(--bs-tertiary-bg, #f8fafc);
    cursor: pointer;
    font-size: 13px;
    font-weight: 650;
}

.tl-cover-presets {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
}

.tl-cover-preset {
    position: relative;
    min-height: 88px;
    overflow: hidden;
    border: 2px solid transparent;
    border-radius: 13px;
    color: #fff;
    cursor: pointer;
    text-align: left;
}

.tl-cover-preset span {
    position: absolute;
    right: 9px;
    bottom: 8px;
    left: 9px;
    padding: 5px 7px;
    border-radius: 7px;
    background: rgba(0, 0, 0, .28);
    font-size: 12px;
    font-weight: 700;
}

.tl-cover-preset.active {
    border-color: var(--bs-primary, #6257e8);
    box-shadow: 0 0 0 2px rgba(var(--bs-primary-rgb, 98, 87, 232), .18);
}

.tl-cover-field label {
    display: block;
    margin-bottom: 7px;
    font-size: 13px;
    font-weight: 700;
}

.tl-cover-field small {
    margin-top: 7px;
}

.tl-cover-field textarea {
    resize: vertical;
}

.tl-cover-preview-wrap {
    margin-top: 20px;
}

.tl-cover-preview {
    display: flex;
    min-height: 155px;
    flex-direction: column;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 8px;
    padding: 22px;
    overflow: hidden;
    border-radius: 15px;
    background-size: cover;
    background-position: center;
    color: #fff;
}

.tl-cover-preview span {
    font-size: 10px;
    font-weight: 750;
    letter-spacing: .14em;
}

.tl-cover-preview strong {
    max-width: 75%;
    font-size: clamp(20px, 4vw, 30px);
    line-height: 1.05;
}

@media (max-width: 700px) {
    .tl-cover-settings {
        padding: 16px;
        border-radius: 16px;
    }

    .tl-cover-presets {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .tl-cover-mode-row {
        flex-direction: column;
    }

    .tl-cover-option {
        width: 100%;
    }
}

.tl-shop-link-wrap {
    max-width: 760px;
    margin: 14px auto 0;
    padding: 0 16px;
}

.tl-shop-link {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 13px 16px;
    border: 1px solid var(--tl-accent-border);
    border-radius: 15px;
    background: var(--tl-surface);
    color: var(--tl-text);
    text-decoration: none;
    box-shadow: var(--tl-shadow);
    transition: transform .2s ease, border-color .2s ease;
}

.tl-shop-link:hover {
    color: var(--tl-text);
    border-color: var(--tl-accent);
    transform: translateY(-2px);
}

.tl-shop-link-icon {
    display: grid;
    place-items: center;
    flex: 0 0 42px;
    width: 42px;
    height: 42px;
    border-radius: 12px;
    background: var(--tl-accent-soft);
    font-size: 21px;
}

.tl-shop-link > span:nth-child(2) {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 3px;
}

.tl-shop-link strong {
    font-size: 14px;
    font-weight: 750;
}

.tl-shop-link small {
    color: var(--tl-muted);
    font-size: 12px;
}

.tl-shop-link-arrow {
    color: var(--tl-accent);
    font-size: 21px;
    font-weight: 700;
}
</style>
