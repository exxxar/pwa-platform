<template>
    <div class="forma-page" :class="`theme-${themeMode}`" :style="themeStyles" :data-theme="themeMode">
        <!-- Верхняя панель -->
        <header class="forma-topbar">
            <a class="forma-brand" href="#" @click.prevent="scrollToTop">
                <span class="forma-brand-mark">f.</span>
                <span>{{ tenantName }}</span>
            </a>

            <div class="forma-topbar-actions">
                <span v-if="isOpen !== null" class="forma-open-state">
                    <i :class="{ 'is-closed': !isOpen }"></i>
                    {{ isOpen ? 'Сейчас открыты' : 'Сейчас закрыты' }}
                </span>
                <button class="forma-icon-button" type="button" :aria-label="themeMode === 'dark' ? 'Включить светлую тему' : 'Включить тёмную тему'" :title="themeMode === 'dark' ? 'Светлая тема' : 'Тёмная тема'" @click="toggleTheme">
                    <i :class="themeMode === 'dark' ? 'fa-solid fa-sun' : 'fa-solid fa-moon'"></i>
                </button>
                <button class="forma-icon-button" type="button" aria-label="Поделиться" @click="sharePage">
                    <i class="fa-solid fa-arrow-up-from-bracket"></i>
                </button>
                <button class="forma-icon-button" type="button" aria-label="Открыть корзину" @click="showCart = true">
                    <i class="fa-solid fa-bag-shopping"></i>
                    <span v-if="basket.cartTotalCount" class="forma-cart-count">{{ basket.cartTotalCount }}</span>
                </button>
            </div>
        </header>

        <main class="forma-main">
            <!-- Профиль / обложка -->
            <section class="forma-profile-card">
                <div class="forma-cover" :style="coverStyle">
                    <div class="forma-cover-grid"></div>
                    <div class="forma-cover-orb forma-cover-orb-one"></div>
                    <div class="forma-cover-orb forma-cover-orb-two"></div>
                    <span class="forma-cover-kicker">{{ config.hero?.badge || 'ВАШ БИЗНЕС В ОДНОМ МЕСТЕ' }}</span>
                    <div class="forma-cover-copy">
                        <span class="forma-cover-title">{{ config.hero?.title || tenantName }}</span>
                        <span class="forma-cover-subtitle">{{ config.hero?.subtitle || tenantDescription }}</span>
                    </div>
                    <span class="forma-cover-index">ЦИФРОВОЙ ПРОФИЛЬ</span>
                </div>

                <div class="forma-profile">
                    <div class="forma-avatar">
                        <img v-if="tenantLogo" :src="tenantLogo" :alt="tenantName">
                        <span v-else>{{ tenantInitial }}</span>
                    </div>

                    <div class="forma-profile-content">
                        <div class="forma-profile-title-row">
                            <h1>{{ tenantName }}</h1>
                            <span v-if="tenant?.is_verified" class="forma-verified" title="Проверенная организация">
                                <i class="fa-solid fa-check"></i>
                            </span>
                        </div>
                        <div class="forma-profile-handle">
                            {{ tenant?.slug ? '@' + tenant.slug : 'Бизнес-профиль' }}
                            <span v-if="tenantCity">· {{ tenantCity }}</span>
                        </div>
                        <p v-if="tenantDescription" class="forma-description">{{ tenantDescription }}</p>

                        <div class="forma-profile-meta">
                            <span v-if="tenantAddress">
                                <i class="fa-solid fa-location-dot"></i>{{ tenantAddress }}
                            </span>
                            <span v-if="tenantPhone">
                                <i class="fa-solid fa-phone"></i>{{ tenantPhone }}
                            </span>
                            <span v-if="workingHours">
                                <i class="fa-regular fa-clock"></i>{{ workingHours }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="forma-quick-actions">
                    <a v-if="tenantPhone" class="forma-action forma-action-primary" :href="phoneHref">
                        <i class="fa-solid fa-phone"></i><span>Позвонить</span>
                    </a>
                    <button class="forma-action" type="button" @click="showFeedbackModal = true">
                        <i class="fa-regular fa-envelope"></i><span>Написать</span>
                    </button>
                    <button v-if="tenantAddress" class="forma-action" type="button" @click="openMap">
                        <i class="fa-solid fa-location-arrow"></i><span>Маршрут</span>
                    </button>
                    <button class="forma-action" type="button" @click="sharePage">
                        <i class="fa-solid fa-share-nodes"></i><span>Поделиться</span>
                    </button>
                </div>
            </section>

            <!-- Социальные сети -->
            <section v-if="socialLinks.length" class="forma-social-row">
                <span class="forma-social-label">Мы на связи</span>
                <div class="forma-social-list">
                    <a
                        v-for="(social, index) in socialLinks"
                        :key="`${social.url}-${index}`"
                        :href="social.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="forma-social-link"
                    >
                        <i :class="social.icon || 'fa-solid fa-link'"></i>
                        <span>{{ social.title || social.name || social.label || 'Перейти' }}</span>
                    </a>
                </div>
            </section>

            <!-- Истории -->
            <section v-if="hasStories" class="forma-section forma-stories-section">
                <div class="forma-section-heading">
                    <div>
                        <div class="forma-eyebrow">НОВОСТИ И СОБЫТИЯ</div>
                        <h2>Будьте в курсе</h2>
                    </div>
                    <button v-if="isAdmin" class="forma-text-link" type="button" @click="openStoryCreator">
                        Добавить историю <span>↗</span>
                    </button>
                </div>
                <div class="forma-component-surface">
                    <StoryListLanding :is-admin="isAdmin" @create-story="openStoryCreator" />
                </div>
            </section>

            <!-- Партнеры -->
            <section
                v-if="config.sectionsVisibility?.partners !== false && settings?.partners?.is_active"
                id="partners-section"
                class="forma-section"
            >
                <div class="forma-section-heading">
                    <div>
                        <div class="forma-eyebrow">НАШИ ПЛОЩАДКИ</div>
                        <h2>Выберите заведение</h2>
                    </div>
                </div>
                <div class="forma-component-surface forma-partners-surface">
                    <ShopPartners @select-partner="handlePartnerSelect" />
                    <ShopSelectedPartnerBanner
                        v-if="selectedPartner"
                        :partner="selectedPartner"
                        @reset="resetPartnerSelection"
                    />
                </div>
            </section>

            <div v-else-if="tenant" class="forma-self-shop">
                <SelfShopBanner :tenant="tenant" />
            </div>

            <!-- Услуги / категории -->
            <section
                v-if="config.sectionsVisibility?.categories !== false && (shopStore.isLoading || hasCategories)"
                class="forma-section"
                id="services"
            >
                <div class="forma-section-heading">
                    <div>
                        <div class="forma-eyebrow">ЧТО МЫ ПРЕДЛАГАЕМ</div>
                        <h2>{{ config.catalog?.title || 'Услуги и направления' }}</h2>
                        <p class="forma-section-description">
                            Выберите подходящее направление и посмотрите, что мы можем для вас сделать.
                        </p>
                    </div>
                </div>
                <ShopProductsSkeleton v-if="shopStore.isLoading" />
                <div v-else class="forma-component-surface">
                    <ShopCategories />
                </div>
            </section>

            <!-- Каталог -->
            <section
                v-if="config.sectionsVisibility?.products !== false && (shopStore.isLoading || hasProducts)"
                class="forma-section forma-catalog-section"
                id="shop-products-section"
            >
                <div class="forma-section-heading">
                    <div>
                        <div class="forma-eyebrow">ВЫБРАННОЕ ДЛЯ ВАС</div>
                        <h2>{{ config.products?.title || 'Каталог' }}</h2>
                        <p class="forma-section-description">Посмотрите предложения и добавьте понравившееся в заявку.</p>
                    </div>
                    <button class="forma-text-link" type="button" @click="scrollToProducts">
                        Смотреть каталог <span>↗</span>
                    </button>
                </div>
                <div v-if="!shopStore.isLoading" class="forma-component-surface forma-products-surface">
                    <ShopProducts
                        @open-modal="openProductModal"
                        @go-to-partners="scrollToPartners"
                    />
                </div>
            </section>

            <!-- Запись -->
            <section v-if="config.sectionsVisibility?.reservation !== false" class="forma-booking-banner">
                <div class="forma-booking-copy">
                    <div class="forma-eyebrow forma-eyebrow-light">ВАШЕ ВРЕМЯ — ВАШИ ПРАВИЛА</div>
                    <h2>{{ config.booking?.title || 'Запланируйте время для себя.' }}</h2>
                    <p>{{ config.booking?.text || 'Выберите удобное время. Мы подтвердим запись и ответим на вопросы.' }}</p>
                    <button type="button" class="forma-light-button" @click="scrollToReservation">
                        Записаться <span>↗</span>
                    </button>
                </div>
                <div class="forma-booking-decoration" aria-hidden="true">
                    <div class="forma-booking-ring"></div>
                    <div class="forma-booking-date"><span>YOUR</span><b>TIME</b><small>MATTERS</small></div>
                </div>
            </section>

            <section v-if="config.sectionsVisibility?.reservation !== false" class="forma-section" id="forma-reservation">
                <div class="forma-section-heading">
                    <div>
                        <div class="forma-eyebrow">ОНЛАЙН-ЗАПИСЬ</div>
                        <h2>Выберите удобный формат</h2>
                    </div>
                </div>
                <div class="forma-component-surface">
                    <ShopReservation :address="tenantAddress || config.footer?.address" :phone="tenantPhone || config.footer?.phone" />
                </div>
            </section>

            <!-- FAQ -->
            <section v-if="config.sectionsVisibility?.faq !== false" class="forma-section">
                <div class="forma-component-surface forma-faq-surface">
                    <ShopFaq @open-feedback="showFeedbackModal = true" />
                </div>
            </section>

            <!-- CTA -->
            <section v-if="config.sectionsVisibility?.cta !== false" class="forma-cta">
                <div>
                    <div class="forma-eyebrow forma-eyebrow-light">ОСТАЛИСЬ ВОПРОСЫ?</div>
                    <h2>{{ config.cta?.title || 'Давайте знакомиться.' }}</h2>
                    <p>{{ config.cta?.text || 'Напишите нам — поможем разобраться и подскажем следующий шаг.' }}</p>
                </div>
                <button type="button" class="forma-light-button" @click="showFeedbackModal = true">
                    {{ config.cta?.buttonText || 'Связаться с нами' }} <span>↗</span>
                </button>
            </section>

            <!-- Контакты: заметный самостоятельный блок -->
            <section class="forma-contact-section" id="forma-contacts">
                <div class="forma-contact-copy">
                    <div class="forma-eyebrow">МЫ НА СВЯЗИ</div>
                    <h2>Контакты</h2>
                    <p class="forma-contact-intro">Свяжитесь с нами удобным способом — ответим на вопросы и поможем определиться.</p>
                    <div class="forma-contact-details">
                        <a v-if="tenantPhone" class="forma-contact-detail" :href="phoneHref">
                            <span class="forma-contact-detail-icon"><i class="fa-solid fa-phone"></i></span>
                            <span><small>Телефон</small><strong>{{ tenantPhone }}</strong></span>
                        </a>
                        <a v-if="tenantEmail" class="forma-contact-detail" :href="`mailto:${tenantEmail}`">
                            <span class="forma-contact-detail-icon"><i class="fa-solid fa-envelope"></i></span>
                            <span><small>Электронная почта</small><strong>{{ tenantEmail }}</strong></span>
                        </a>
                        <div v-if="tenantAddress" class="forma-contact-detail">
                            <span class="forma-contact-detail-icon"><i class="fa-solid fa-location-dot"></i></span>
                            <span><small>Адрес</small><strong>{{ tenantAddress }}</strong></span>
                        </div>
                        <div v-if="workingHours" class="forma-contact-detail">
                            <span class="forma-contact-detail-icon"><i class="fa-regular fa-clock"></i></span>
                            <span><small>График работы</small><strong>{{ workingHours }}</strong></span>
                        </div>
                    </div>
                    <div class="forma-contact-buttons">
                        <a v-if="tenantPhone" class="forma-contact-primary" :href="phoneHref"><i class="fa-solid fa-phone"></i> Позвонить</a>
                        <button type="button" @click="showFeedbackModal = true"><i class="fa-regular fa-paper-plane"></i> Написать нам</button>
                        <button v-if="tenantAddress" type="button" @click="openMap"><i class="fa-solid fa-route"></i> Построить маршрут</button>
                    </div>
                    <div v-if="socialLinks.length" class="forma-contact-socials">
                        <a v-for="(social, index) in socialLinks" :key="`${social.url}-${index}`" :href="social.url" target="_blank" rel="noopener noreferrer" :aria-label="social.title || social.name || social.label || 'Социальная сеть'">
                            <i :class="social.icon || 'fa-solid fa-link'"></i>
                        </a>
                    </div>
                </div>
                <button v-if="tenantAddress" class="forma-map-card" type="button" @click="openMap">
                    <span class="forma-map-lines"></span>
                    <span class="forma-map-pin"><i class="fa-solid fa-location-dot"></i></span>
                    <strong>{{ tenantName }}</strong>
                    <small>{{ tenantAddress }}</small>
                    <span class="forma-map-link">Открыть карту <i class="fa-solid fa-arrow-up-right-from-square"></i></span>
                </button>
            </section>

            <!-- Подвал -->
            <footer v-if="config.sectionsVisibility?.footer !== false" class="forma-footer">
                <a class="forma-brand" href="#" @click.prevent="scrollToTop">
                    <span class="forma-brand-mark">f.</span>
                    <span>{{ config.footer?.companyName || tenantName }}</span>
                </a>
                <span>{{ config.footer?.description || tenantDescription }}</span>
                <button type="button" @click="showPrivacyModal = true">Политика конфиденциальности</button>
            </footer>
        </main>

        <!-- Мобильная навигация -->
        <nav class="forma-mobile-dock" aria-label="Быстрая навигация">
            <button v-if="hasCategories" type="button" @click="scrollToSection('services')"><i class="fa-solid fa-sparkles"></i>Услуги</button>
            <button v-if="hasProducts" type="button" @click="scrollToSection('shop-products-section')"><i class="fa-solid fa-grid-2"></i>Каталог</button>
            <button v-if="config.sectionsVisibility?.reservation !== false" type="button" class="forma-dock-primary" @click="scrollToReservation"><i class="fa-solid fa-plus"></i>Запись</button>
            <button type="button" @click="scrollToSection('forma-contacts')"><i class="fa-solid fa-location-dot"></i>Контакты</button>
        </nav>

        <!-- Существующие модальные окна и корзина: бизнес-логика сохранена -->
        <ShopCart
            :is-open="showCart"
            :config="config.cart"
            @close="showCart = false"
            @success="onOrderSuccess"
        />

        <ShopCheckoutForm
            v-if="showCheckoutForm"
            :is-open="showCheckoutForm"
            @close="showCheckoutForm = false"
            @success="handleOrderSuccess"
        />

        <ShopProductModal
            v-if="selectedProduct"
            :product="selectedProduct"
            :is-open="showProductModal"
            @close="showProductModal = false"
        />

        <ShopFeedbackModal
            v-if="showFeedbackModal"
            :config="config.feedbackModal"
            @close="showFeedbackModal = false"
            @submit="submitFeedback"
        />

        <ShopPrivacyModal
            v-if="showPrivacyModal"
            :config="config.privacyModal"
            @close="showPrivacyModal = false"
        />
    </div>
</template>

<script>
import ShopCategories from '@/MobileClient/Components/ShopLanding/ShopCategories.vue';
import ShopProducts from '@/MobileClient/Components/ShopLanding/ShopProducts.vue';
import ShopCart from '@/MobileClient/Components/ShopLanding/ShopCart.vue';
import ShopFeedbackModal from '@/MobileClient/Components/ShopLanding/ShopFeedbackModal.vue';
import ShopPrivacyModal from '@/MobileClient/Components/ShopLanding/ShopPrivacyModal.vue';
import ShopProductModal from '@/MobileClient/Components/ShopLanding/ShopProductModal.vue';
import ShopReservation from '@/MobileClient/Components/ShopLanding/ShopReservation.vue';
import ShopFaq from '@/MobileClient/Components/ShopLanding/ShopFaq.vue';
import ShopPartners from '@/MobileClient/Components/ShopLanding/ShopPartners.vue';
import ShopProductsSkeleton from '@/MobileClient/Components/ShopLanding/ShopProductsSkeleton.vue';
import ShopCheckoutForm from '@/MobileClient/Components/ShopLanding/ShopCheckoutForm.vue';
import ShopSelectedPartnerBanner from '@/MobileClient/Components/ShopLanding/ShopSelectedPartnerBanner.vue';
import SelfShopBanner from '@/MobileClient/Components/ShopLanding/SelfShopBanner.vue';
import StoryListLanding from '@/MobileClient/Components/ShopLanding/StoryListLanding.vue';

import { useShopLandingStore } from '@/MobileClient/stores/ShopLanding/shop';
import { useBasket } from '@/MobileClient/composables/useBasket';
import { useStories } from '@/MobileClient/Composables/useStories.js';

export default {
    name: 'ShopLanding',

    components: {
        ShopSelectedPartnerBanner,
        SelfShopBanner,
        StoryListLanding,
        ShopCheckoutForm,
        ShopPartners,
        ShopProductsSkeleton,
        ShopCategories,
        ShopProducts,
        ShopCart,
        ShopReservation,
        ShopProductModal,
        ShopFeedbackModal,
        ShopPrivacyModal,
        ShopFaq,
    },

    props: {
        tenant: { type: Object, required: true },
        tenant_user: { type: Object, default: null },
        initial_data: { type: Object, default: () => ({}) },
    },

    setup() {
        return {
            basket: useBasket(),
            shopStore: useShopLandingStore(),
            storiesStore: useStories(),
        };
    },

    data() {
        return {
            selectedProduct: null,
            showCart: false,
            showProductModal: false,
            showFeedbackModal: false,
            showPrivacyModal: false,
            showCheckoutForm: false,
            selectedPartner: null,
            config: {},
            themeMode: 'light',
        };
    },

    created() {
        window.Tenant = this.tenant;
        window.TenantUser = this.tenant_user;

        const backendLandingConfig = this.tenant?.settings?.landing || {};
        this.config = this.deepMerge(this.getDefaultConfig(), backendLandingConfig);
        try {
            const savedTheme = window.localStorage?.getItem('forma-landing-theme');
            this.themeMode = savedTheme === 'dark' || savedTheme === 'light'
                ? savedTheme
                : (this.config.theme?.mode === 'dark' ? 'dark' : 'light');
        } catch (error) {
            this.themeMode = this.config.theme?.mode === 'dark' ? 'dark' : 'light';
        }
    },

    async mounted() {
        const initialPartnerId = typeof window !== 'undefined' ? window.Tenant?.id : null;
        await Promise.all([
            this.shopStore.fetchShopData(initialPartnerId),
            this.basket.loadProductsInBasket(),
            this.storiesStore.loadStories().catch(error => console.warn('Не удалось загрузить истории:', error)),
        ]);
    },

    computed: {
        settings() {
            return this.tenant?.settings || {};
        },

        tenantName() {
            return this.tenant?.name || this.tenant?.title || this.config?.footer?.companyName || 'Ваш бизнес';
        },

        tenantDescription() {
            return this.tenant?.description || this.tenant?.settings?.description || this.config?.footer?.description || '';
        },

        tenantLogo() {
            return this.tenant?.logo_url || this.tenant?.logo || this.tenant?.avatar || null;
        },

        tenantInitial() {
            return String(this.tenantName || 'Б').trim().charAt(0).toUpperCase();
        },

        tenantAddress() {
            return this.tenant?.address || this.tenant?.settings?.address || this.config?.footer?.address || '';
        },

        tenantCity() {
            return this.tenant?.city || this.tenant?.settings?.city || '';
        },

        tenantPhone() {
            return this.tenant?.phone || this.tenant?.settings?.phone || this.config?.footer?.phone || '';
        },

        tenantEmail() {
            return this.tenant?.email || this.tenant?.settings?.email || this.config?.footer?.email || '';
        },

        hasCategories() {
            return Array.isArray(this.shopStore.categories) && this.shopStore.categories.some(category => Array.isArray(category.products) && category.products.length > 0);
        },

        hasProducts() {
            return this.hasCategories;
        },

        phoneHref() {
            return `tel:${String(this.tenantPhone).replace(/[^\d+]/g, '')}`;
        },

        workingHours() {
            return this.tenant?.working_hours || this.tenant?.settings?.working_hours || '';
        },

        isOpen() {
            const value = this.tenant?.is_open ?? this.tenant?.settings?.is_open;
            return typeof value === 'boolean' ? value : null;
        },

        socialLinks() {
            const links = this.tenant?.settings?.social_links || this.config?.footer?.socialLinks || [];
            return Array.isArray(links) ? links.filter(item => item && item.url && item.url !== '#') : [];
        },

        isAdmin() {
            const user = window.TenantUser;
            return user?.is_admin === true || user?.role === 'admin';
        },

        hasStories() {
            const rawStories = this.storiesStore?.activeStories;
            const stories = Array.isArray(rawStories) ? rawStories : (rawStories?.value || []);
            const rawHydrated = this.storiesStore?.isHydrated;
            const hydrated = typeof rawHydrated === 'boolean' ? rawHydrated : rawHydrated?.value === true;
            return this.config.sectionsVisibility?.stories !== false && hydrated && stories.length > 0;
        },

        themeStyles() {
            const theme = this.config.theme || {};
            return {
                '--forma-primary': theme.primary || '#27c7bd',
                '--forma-accent': theme.accent || '#27c7bd',
                '--primary': theme.primary || '#27c7bd',
                '--primary-light': theme.primaryLight || '#69e1d8',
                '--primary-rgb': theme.primaryRgb || '39, 199, 189',
                '--bs-accent': theme.accent || '#27c7bd',
                '--bs-primary': theme.primary || '#27c7bd',
            };
        },

        coverStyle() {
            const image = this.config.hero?.backgroundImage;
            return image
                ? { backgroundImage: `linear-gradient(90deg, rgba(32,43,40,.88), rgba(32,43,40,.25)), url("${image}")` }
                : {};
        },
    },

    methods: {
        toggleTheme() {
            this.themeMode = this.themeMode === 'dark' ? 'light' : 'dark';
            try { window.localStorage?.setItem('forma-landing-theme', this.themeMode); } catch (error) { /* storage may be unavailable */ }
        },

        getDefaultConfig() {
            return {
                theme: {
                    primary: '#27c7bd',
                    accent: '#27c7bd',
                    mode: 'light',
                },
                hero: {
                    badge: 'YOUR BUSINESS, IN ONE PLACE',
                    title: 'Ваш бизнес — ближе',
                    subtitle: 'Все важное в одном месте',
                    backgroundImage: null,
                },
                sectionsVisibility: {
                    stories: true,
                    partners: true,
                    categories: true,
                    products: true,
                    promotions: false,
                    delivery: false,
                    pwaBanner: false,
                    faq: true,
                    reservation: true,
                    cta: true,
                    footer: true,
                },
                catalog: { title: 'Услуги и направления' },
                products: { title: 'Каталог' },
                booking: {
                    title: 'Запланируйте время для себя.',
                    text: 'Выберите удобное время. Мы подтвердим запись и ответим на вопросы.',
                },
                cta: {
                    title: 'Давайте знакомиться.',
                    text: 'Напишите нам — поможем разобраться и подскажем следующий шаг.',
                    buttonText: 'Связаться с нами',
                },
                footer: {
                    companyName: 'Ваш бизнес',
                    description: '',
                    phone: '',
                    email: '',
                    address: '',
                    socialLinks: [],
                },
                cart: {
                    title: 'Ваш заказ',
                    emptyText: 'Корзина пуста',
                    checkoutText: 'Оформить заказ',
                    totalText: 'Итого:',
                },
                feedbackModal: {
                    title: 'Связаться с нами',
                    subtitle: 'Оставьте контакт — мы свяжемся с вами',
                    nameLabel: 'Ваше имя',
                    phoneLabel: 'Телефон',
                    messageLabel: 'Сообщение',
                    submitText: 'Отправить',
                },
                privacyModal: {
                    title: 'Политика конфиденциальности',
                    content: 'Здесь будет текст политики конфиденциальности...',
                },
            };
        },

        deepMerge(target, source) {
            const output = Array.isArray(target) ? [...target] : { ...target };
            if (!this.isObject(target) || !this.isObject(source)) return output;

            Object.keys(source).forEach(key => {
                if (this.isObject(source[key]) && this.isObject(target[key])) {
                    output[key] = this.deepMerge(target[key], source[key]);
                } else if (Array.isArray(source[key])) {
                    output[key] = [...source[key]];
                } else {
                    output[key] = source[key];
                }
            });
            return output;
        },

        isObject(value) {
            return value !== null && typeof value === 'object' && !Array.isArray(value);
        },

        onOrderSuccess() {
            this.$notify?.({
                title: 'Заказ оформлен!',
                text: 'Информация о заказе отправлена.',
                type: 'success',
            });
            this.showCart = false;
        },

        openStoryCreator() {
            this.$notify?.({
                title: 'Создание истории',
                text: 'Здесь откроется форма добавления новой истории.',
                type: 'info',
            });
        },

        resetPartnerSelection() {
            this.selectedPartner = null;
            this.shopStore.partnerId = null;
            this.$notify?.({
                title: 'Выбор сброшен',
                text: 'Показаны все доступные заведения.',
                type: 'info',
            });
            this.scrollToPartners();
        },

        async handleCheckout(orderData) {
            try {
                await this.basket.startCheckout(orderData);
                this.$notify?.({
                    title: 'Заказ успешно оформлен!',
                    text: `Сумма: ${orderData.total} ₽. Мы свяжемся с вами.`,
                    type: 'success',
                });
                this.showCart = false;
            } catch (error) {
                console.error('Ошибка при оформлении:', error);
                this.$notify?.({ title: 'Ошибка', text: 'Не удалось оформить заказ.', type: 'error' });
            }
        },

        handleOrderSuccess(response) {
            this.onOrderSuccess(response);
            this.showCheckoutForm = false;
        },

        handlePartnerSelect(partner) {
            this.selectedPartner = partner;
            this.shopStore.partnerId = partner.id;
            this.shopStore.fetchShopData(partner.tenant_partner_id);

            this.$nextTick(() => this.scrollToProducts());

            this.$notify?.({
                title: 'Заведение выбрано',
                text: `Меню обновлено для: ${partner.title || partner.name}`,
                type: 'success',
            });
        },

        scrollToPartners() {
            this.scrollToSection('partners-section');
        },

        scrollToProducts() {
            this.scrollToSection('shop-products-section');
        },

        scrollToReservation() {
            this.scrollToSection('forma-reservation');
        },

        scrollToSection(id) {
            document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },

        scrollToTop() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },

        openProductModal(product) {
            this.selectedProduct = product;
            this.showProductModal = true;
        },

        submitFeedback(data) {
            this.$emit?.('feedback', data);
            this.$notify?.({
                title: 'Отправлено',
                text: 'Мы свяжемся с вами в ближайшее время.',
                type: 'success',
            });
            this.showFeedbackModal = false;
        },

        openMap() {
            if (!this.tenantAddress) return;
            const url = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(this.tenantAddress)}`;
            window.open(url, '_blank', 'noopener');
        },

        async sharePage() {
            const shareData = {
                title: this.tenantName,
                text: this.tenantDescription || this.tenantName,
                url: window.location.href,
            };

            try {
                if (navigator.share) {
                    await navigator.share(shareData);
                } else if (navigator.clipboard?.writeText) {
                    await navigator.clipboard.writeText(window.location.href);
                    this.$notify?.({ title: 'Ссылка скопирована', text: 'Можно отправлять клиентам.', type: 'success' });
                } else {
                    this.$notify?.({ title: 'Поделиться', text: window.location.href, type: 'info' });
                }
            } catch (error) {
                if (error?.name !== 'AbortError') console.warn('Не удалось поделиться ссылкой:', error);
            }
        },
    },
};
</script>

<style lang="scss">
.forma-page {
    --forma-primary: #27c7bd;
    --forma-accent: #27c7bd;
    --primary: #27c7bd;
    --primary-rgb: 39, 199, 189;
    --bs-accent: #27c7bd;
    --primary-light: #69e1d8;
    --dark: #14253d;
    --light: #f3f6fa;
    --bs-primary: #27c7bd;
    --bs-body-bg: #f3f6fa;
    --bs-body-color: #18263a;
    --bs-border-color: #dce4ee;
    --forma-dark: #14253d;
    --forma-text: #18263a;
    --forma-surface: #ffffff;
    --forma-muted: #858e88;
    --forma-line: #e8ece7;

    min-height: 100vh;
    overflow-x: clip;
    isolation: isolate;
    color: var(--forma-text);
    background: var(--forma-page-bg, #f3f6fa);
    transition: background .25s ease, color .25s ease;
    font-family: 'DM Sans', 'Inter', sans-serif;
    padding-bottom: 20px;

    *, *::before, *::after { box-sizing: border-box; }

    button, a { -webkit-tap-highlight-color: transparent; }
    button { font-family: inherit; }

    .forma-topbar {
        max-width: 1120px;
        height: 72px;
        margin: 0 auto;
        padding: 0 28px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .forma-brand {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        color: var(--forma-text);
        text-decoration: none;
        font: 800 19px 'Manrope', sans-serif;
        letter-spacing: -.8px;
    }

    .forma-brand-mark {
        width: 30px;
        height: 30px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        background: var(--forma-primary);
        color: #293428;
        font-size: 18px;
    }

    .forma-topbar-actions { display: flex; align-items: center; gap: 10px; }
    .forma-open-state { display: flex; align-items: center; gap: 8px; margin-right: 7px; color: #667068; font-size: 11px; }
    .forma-open-state i { width: 7px; height: 7px; border-radius: 50%; background: #8ebd43; box-shadow: 0 0 0 4px #8ebd4322; }
    .forma-open-state i.is-closed { background: #d18b68; box-shadow: 0 0 0 4px #d18b6822; }

    .forma-icon-button {
        position: relative;
        width: 36px;
        height: 36px;
        border: 1px solid var(--forma-line);
        border-radius: 50%;
        background: #fff;
        color: #354039;
        cursor: pointer;
        transition: .2s ease;
    }
    .forma-icon-button:hover { background: var(--forma-primary); border-color: var(--forma-primary); transform: translateY(-1px); }
    .forma-cart-count { position: absolute; top: -4px; right: -4px; min-width: 16px; height: 16px; border-radius: 10px; padding: 0 4px; display: grid; place-items: center; background: #26352e; color: #fff; font-size: 9px; }

    .forma-main { max-width: 1120px; margin: 0 auto; padding: 0 28px; }
    .forma-profile-card { overflow: hidden; border: 1px solid var(--forma-line); border-radius: 25px; background: #fff; }
    .forma-cover {
        min-height: 250px;
        position: relative;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        overflow: hidden;
        padding: 29px 35px;
        color: #fff;
        background: linear-gradient(115deg, #27332e, #42534b 58%, #a7b49c);
        background-position: center;
        background-size: cover;
    }
    .forma-cover-grid {
        position: absolute; inset: 0;
        background-image: linear-gradient(#ffffff0c 1px, transparent 1px), linear-gradient(90deg, #ffffff0c 1px, transparent 1px);
        background-size: 42px 42px;
        mask-image: linear-gradient(90deg, transparent, #000);
    }
    .forma-cover-orb { position: absolute; border-radius: 50%; pointer-events: none; }
    .forma-cover-orb-one { width: 340px; height: 340px; right: 13%; top: -180px; background: linear-gradient(140deg, #d9f36a, #8da65b); opacity: .8; }
    .forma-cover-orb-two { width: 230px; height: 230px; right: 29%; bottom: -185px; border: 1px solid #e8f4c955; background: #d9f36a33; }
    .forma-cover-kicker, .forma-cover-index { position: relative; z-index: 1; color: #e5e9dd; font-size: 9px; letter-spacing: .19em; text-transform: uppercase; }
    .forma-cover-copy { position: relative; z-index: 1; display: flex; flex-direction: column; gap: 6px; max-width: 570px; }
    .forma-cover-title { font: 800 clamp(25px, 4vw, 35px)/1.12 'Manrope', sans-serif; letter-spacing: -1.3px; }
    .forma-cover-subtitle { max-width: 480px; color: #e2e8df; font-size: 12px; line-height: 1.6; }
    .forma-cover-index { position: absolute; right: 30px; bottom: 28px; color: #ffffff9c; }

    .forma-profile { display: flex; align-items: flex-start; gap: 22px; padding: 0 35px 20px; }
    .forma-avatar {
        flex: 0 0 88px;
        width: 88px; height: 88px;
        margin-top: -36px;
        position: relative; z-index: 2;
        display: grid; place-items: center;
        overflow: hidden;
        border: 5px solid #fff; border-radius: 24px;
        background: var(--forma-primary);
        color: #34432c;
        font: 800 35px 'Manrope', sans-serif;
        box-shadow: 0 7px 25px #202b2818;
    }
    .forma-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .forma-profile-content { flex: 1; min-width: 0; padding-top: 15px; }
    .forma-profile-title-row { display: flex; align-items: center; gap: 9px; }
    .forma-profile-title-row h1 { margin: 0; font: 800 22px 'Manrope', sans-serif; letter-spacing: -.7px; }
    .forma-verified { width: 17px; height: 17px; display: grid; place-items: center; border-radius: 50%; background: #536b52; color: #fff; font-size: 9px; }
    .forma-profile-handle { margin-top: 3px; color: #8a9290; font-size: 10px; }
    .forma-description { max-width: 660px; margin: 12px 0; color: #66706a; font-size: 12px; line-height: 1.65; }
    .forma-profile-meta { display: flex; flex-wrap: wrap; gap: 17px; color: #78817b; font-size: 10px; }
    .forma-profile-meta span { display: inline-flex; align-items: center; gap: 7px; }
    .forma-profile-meta i { color: #829b51; }

    .forma-quick-actions { display: flex; flex-wrap: wrap; gap: 9px; padding: 0 35px 25px 145px; }
    .forma-action {
        min-height: 38px; display: inline-flex; align-items: center; justify-content: center; gap: 9px;
        padding: 9px 15px; border: 1px solid var(--forma-line); border-radius: 10px;
        background: #fff; color: #354039; text-decoration: none; font-size: 10px; font-weight: 700; cursor: pointer; transition: .2s;
    }
    .forma-action i { color: #91aa52; }
    .forma-action:hover { border-color: #b9cf7a; transform: translateY(-2px); }
    .forma-action-primary { border-color: var(--forma-dark); background: var(--forma-dark); color: #fff; }
    .forma-action-primary:hover { background: #34463d; border-color: #34463d; }

    .forma-social-row { display: flex; align-items: center; justify-content: space-between; gap: 18px; padding: 19px 5px 23px; border-bottom: 1px solid var(--forma-line); }
    .forma-social-label { color: #969e99; font-size: 9px; letter-spacing: .13em; text-transform: uppercase; }
    .forma-social-list { display: flex; flex-wrap: wrap; gap: 19px; }
    .forma-social-link { display: inline-flex; align-items: center; gap: 8px; color: #4e5851; text-decoration: none; font-size: 10px; font-weight: 700; }
    .forma-social-link i { color: #829c4b; font-size: 14px; }
    .forma-social-link:hover { color: #829c4b; }

    .forma-section { padding: 39px 0 36px; border-bottom: 1px solid var(--forma-line); scroll-margin-top: 20px; }
    .forma-section-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 18px; margin-bottom: 18px; }
    .forma-eyebrow { margin-bottom: 8px; color: #8c9890; font-size: 9px; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; }
    .forma-section-heading h2, .forma-contact-section h2 { margin: 0; color: var(--forma-text); font: 800 24px 'Manrope', sans-serif; letter-spacing: -.9px; }
    .forma-section-description { margin: 8px 0 0; color: #8a928d; font-size: 11px; line-height: 1.6; }
    .forma-text-link { border: 0; padding: 7px 0; background: none; color: #566d38; font: 700 10px 'DM Sans', sans-serif; cursor: pointer; white-space: nowrap; }
    .forma-text-link span { margin-left: 6px; font-size: 14px; }
    .forma-component-surface { min-width: 0; }
    .forma-stories-section { padding-top: 30px; }
    .forma-compact-section { padding-top: 17px; padding-bottom: 17px; }
    .forma-self-shop { padding-top: 22px; }
    .forma-products-surface { padding-top: 2px; }

    .forma-booking-banner, .forma-cta {
        position: relative; display: flex; align-items: center; justify-content: space-between; gap: 25px;
        min-height: 270px; margin: 38px 0 0; padding: 36px 42px; overflow: hidden;
        border-radius: 21px; background: #26352e; color: #fff;
    }
    .forma-booking-copy { position: relative; z-index: 2; max-width: 480px; }
    .forma-eyebrow-light { color: #b4c49e; }
    .forma-booking-copy h2, .forma-cta h2 { max-width: 480px; margin: 0 0 12px; color: #fff; font: 800 31px/1.13 'Manrope', sans-serif; letter-spacing: -1.2px; }
    .forma-booking-copy p, .forma-cta p { max-width: 380px; margin: 0 0 19px; color: #c3cdc5; font-size: 11px; line-height: 1.7; }
    .forma-light-button { border: 0; border-radius: 9px; padding: 12px 16px; background: var(--forma-primary); color: #293428; font: 800 10px 'DM Sans', sans-serif; cursor: pointer; transition: .2s; }
    .forma-light-button:hover { transform: translateY(-2px); box-shadow: 0 8px 20px #0002; }
    .forma-light-button span { margin-left: 15px; }
    .forma-booking-decoration { position: absolute; top: 50%; right: 10%; width: 240px; height: 240px; display: grid; place-items: center; border: 1px solid #d8f36a45; border-radius: 50%; transform: translateY(-50%); }
    .forma-booking-ring { position: absolute; inset: 18px; border: 1px solid #d8f36a38; border-radius: 50%; }
    .forma-booking-ring::before, .forma-booking-ring::after { content: ''; position: absolute; top: 24px; left: 50%; width: 8px; height: 8px; border-radius: 50%; background: var(--forma-primary); }
    .forma-booking-ring::after { top: auto; right: 25px; bottom: 34px; left: auto; }
    .forma-booking-date { width: 112px; height: 125px; display: flex; flex-direction: column; align-items: center; justify-content: center; border-radius: 13px; background: #dce6d0; color: #34412e; box-shadow: 0 20px 40px #0003; transform: rotate(7deg); }
    .forma-booking-date span, .forma-booking-date small { font-size: 8px; letter-spacing: .2em; }
    .forma-booking-date b { font: 800 25px 'Manrope', sans-serif; }

    .forma-cta { min-height: 190px; margin-top: 35px; }
    .forma-cta h2 { font-size: 27px; }
    .forma-cta p { margin-bottom: 0; }

    .forma-contact-section { display: grid; grid-template-columns: 1fr 1fr; align-items: center; gap: 35px; padding: 40px 0; }
    .forma-contact-section h2 { font-size: 25px; }
    .forma-contact-section p { margin: 12px 0 17px; color: #7c8580; font-size: 11px; line-height: 1.8; }
    .forma-contact-buttons { display: flex; flex-wrap: wrap; gap: 9px; }
    .forma-contact-buttons a, .forma-contact-buttons button { padding: 10px 13px; border: 1px solid #dfe4dc; border-radius: 9px; background: #fff; color: #354036; text-decoration: none; font: 700 10px 'DM Sans', sans-serif; cursor: pointer; }
    .forma-contact-buttons button { border-color: var(--forma-dark); background: var(--forma-dark); color: #fff; }
    .forma-map-card { min-height: 180px; position: relative; overflow: hidden; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 5px; border: 0; border-radius: 15px; background: #e7ebe3; color: #435143; cursor: pointer; }
    .forma-map-lines { position: absolute; inset: -40px; background: repeating-linear-gradient(35deg, transparent 0 25px, #ffffff8a 26px 29px, transparent 30px 56px), repeating-linear-gradient(120deg, transparent 0 40px, #cbd5c5 41px 44px, transparent 45px 78px); transform: rotate(-8deg); }
    .forma-map-card > i, .forma-map-card strong, .forma-map-card small, .forma-map-link { position: relative; z-index: 1; }
    .forma-map-card > i { color: #718d40; font-size: 25px; }
    .forma-map-card strong { font: 800 10px 'Manrope', sans-serif; letter-spacing: .1em; }
    .forma-map-card small { color: #7c8878; font-size: 9px; }
    .forma-map-link { position: absolute; right: 13px; bottom: 12px; color: #566b3b; font-size: 9px; font-weight: 800; }

    .forma-footer { display: flex; align-items: center; justify-content: space-between; gap: 15px; padding: 18px 0 30px; border-top: 1px solid var(--forma-line); color: #9aa09c; font-size: 9px; }
    .forma-footer .forma-brand { font-size: 15px; }
    .forma-footer .forma-brand-mark { width: 25px; height: 25px; border-radius: 8px; font-size: 15px; }
    .forma-footer button { border: 0; padding: 5px 0; background: none; color: #7b867d; font: 600 9px 'DM Sans', sans-serif; cursor: pointer; }

    .forma-mobile-dock { display: none; }

    /* Обрамление старых компонентов в новой визуальной системе.
       Внутренние стили самих компонентов намеренно не переписываются здесь. */
    .forma-page .container { max-width: 100%; }
    .forma-page .btn-primary { border-radius: 10px; background: var(--forma-dark); box-shadow: none; }
    .forma-page .btn-primary:hover { background: #34463d; box-shadow: 0 8px 20px #26352e20; }
    .forma-page .stories-card { border: 1px solid var(--forma-line); border-radius: 16px; box-shadow: none; }
    .forma-page .cta-section { border-radius: 18px; background: var(--forma-dark); }
    .forma-page .cta-section .btn-primary { background: var(--forma-primary); color: #293428; }

    @media (max-width: 700px) {
        padding-bottom: 76px;
        .forma-topbar { height: 60px; padding: 0 16px; }
        .forma-brand { font-size: 17px; }
        .forma-main { padding: 0 13px; }
        .forma-profile-card { border-radius: 19px; }
        .forma-cover { min-height: 205px; padding: 22px 19px; }
        .forma-cover-title { font-size: 25px; }
        .forma-cover-subtitle { max-width: 80%; font-size: 10px; }
        .forma-cover-kicker { font-size: 8px; }
        .forma-cover-index { right: 17px; bottom: 18px; font-size: 7px; }
        .forma-cover-orb-one { right: -10%; width: 250px; height: 250px; top: -130px; }
        .forma-profile { gap: 13px; padding: 0 15px 15px; }
        .forma-avatar { flex-basis: 67px; width: 67px; height: 67px; margin-top: -27px; border-radius: 18px; font-size: 28px; }
        .forma-profile-content { padding-top: 10px; }
        .forma-profile-title-row h1 { font-size: 17px; }
        .forma-profile-handle { font-size: 9px; }
        .forma-description { margin: 8px 0; font-size: 10px; }
        .forma-profile-meta { flex-direction: column; gap: 6px; font-size: 9px; }
        .forma-quick-actions { gap: 6px; padding: 0 12px 17px; }
        .forma-action { flex: 1 1 calc(50% - 6px); min-height: 36px; padding: 8px 5px; gap: 6px; font-size: 9px; }
        .forma-social-row { align-items: flex-start; flex-direction: column; gap: 11px; padding: 16px 3px 18px; }
        .forma-social-list { width: 100%; justify-content: space-between; gap: 8px; }
        .forma-social-link { gap: 5px; font-size: 9px; }
        .forma-section { padding: 30px 0; }
        .forma-section-heading h2 { font-size: 21px; }
        .forma-section-description { font-size: 10px; }
        .forma-text-link { font-size: 9px; }
        .forma-booking-banner, .forma-cta { min-height: 280px; margin-top: 27px; padding: 27px 21px; border-radius: 18px; }
        .forma-booking-copy { max-width: 78%; }
        .forma-booking-copy h2, .forma-cta h2 { font-size: 25px; }
        .forma-booking-copy p, .forma-cta p { font-size: 10px; }
        .forma-booking-decoration { right: -95px; width: 205px; height: 205px; opacity: .7; }
        .forma-booking-date { width: 91px; height: 105px; }
        .forma-cta { min-height: 220px; align-items: flex-start; flex-direction: column; justify-content: center; gap: 16px; }
        .forma-contact-section { grid-template-columns: 1fr; gap: 19px; padding: 31px 0; }
        .forma-contact-section h2 { font-size: 22px; }
        .forma-map-card { min-height: 155px; }
        .forma-footer { align-items: flex-start; flex-wrap: wrap; padding-bottom: 12px; }
        .forma-footer > span { width: 100%; order: 3; }
        .forma-mobile-dock {
            position: fixed; z-index: 30; right: 0; bottom: 0; left: 0;
            height: calc(62px + env(safe-area-inset-bottom));
            display: flex; align-items: center; justify-content: space-around;
            padding: 5px 7px env(safe-area-inset-bottom);
            border-top: 1px solid #e9ece8; background: #fff;
            box-shadow: 0 -5px 20px #1c2a2010;
        }
        .forma-mobile-dock button { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; border: 0; background: none; color: #727b73; font: 700 9px 'DM Sans', sans-serif; }
        .forma-mobile-dock button i { color: #718b40; font-size: 15px; }
        .forma-mobile-dock .forma-dock-primary i { width: 25px; height: 25px; display: grid; place-items: center; border-radius: 8px; background: var(--forma-primary); color: #273022; }
    }

    @media (min-width: 701px) and (max-width: 900px) {
        .forma-main { padding: 0 20px; }
        .forma-topbar { padding: 0 20px; }
        .forma-quick-actions { padding-left: 125px; }
        .forma-booking-decoration { right: 4%; }
    }
}


/* Forma Premium: light/dark theme tokens and high-contrast sections */
.forma-page.theme-light {
    --forma-page-bg: #f3f6fa;
    --forma-panel: #ffffff;
    --forma-panel-raised: #f8fafc;
    --forma-text: #18263a;
    --forma-muted: #64748b;
    --forma-line: #dce4ee;
    --forma-dark: #14253d;
    --forma-primary: #27c7bd;
    --forma-accent: #27c7bd;
    --primary: #27c7bd;
    --primary-light: #69e1d8;
    --primary-rgb: 39, 199, 189;
    --bs-accent: #27c7bd;
    --dark: #14253d;
    --light: #f3f6fa;
    --bs-primary: #27c7bd;
    --bs-body-bg: #f3f6fa;
    --bs-body-color: #18263a;
    --bs-border-color: #dce4ee;
}
.forma-page.theme-dark {
    --forma-page-bg: #0c1422;
    --forma-panel: #131f31;
    --forma-panel-raised: #1a2a40;
    --forma-text: #edf4fb;
    --forma-muted: #a6b5c8;
    --forma-line: #2a3a50;
    --forma-dark: #07101d;
    --forma-primary: #39d6ca;
    --forma-accent: #39d6ca;
    --primary: #39d6ca;
    --primary-rgb: 57, 214, 202;
    --bs-accent: #39d6ca;
    --primary-light: #79e9e0;
    --dark: #172a42;
    --light: #131f31;
    --bs-primary: #39d6ca;
    --bs-body-bg: #0c1422;
    --bs-body-color: #edf4fb;
    --bs-border-color: #2a3a50;
    color: var(--forma-text);
    background: var(--forma-page-bg);
}
.forma-page.theme-dark .forma-profile-card,
.forma-page.theme-dark .forma-icon-button,
.forma-page.theme-dark .forma-action,
.forma-page.theme-dark .forma-contact-section,
.forma-page.theme-dark .forma-footer,
.forma-page.theme-dark .forma-partners-surface,
.forma-page.theme-dark .forma-products-surface {
    background-color: var(--forma-panel);
    border-color: var(--forma-line);
    color: var(--forma-text);
}
.forma-page.theme-dark .forma-brand,
.forma-page.theme-dark .forma-section-heading h2,
.forma-page.theme-dark .forma-contact-section h2,
.forma-page.theme-dark .forma-profile-title-row h1,
.forma-page.theme-dark .forma-icon-button,
.forma-page.theme-dark .forma-action,
.forma-page.theme-dark .forma-footer button { color: var(--forma-text); }
.forma-page.theme-dark .forma-profile-handle,
.forma-page.theme-dark .forma-description,
.forma-page.theme-dark .forma-profile-meta,
.forma-page.theme-dark .forma-section-description,
.forma-page.theme-dark .forma-contact-section p,
.forma-page.theme-dark .forma-footer,
.forma-page.theme-dark .forma-eyebrow { color: var(--forma-muted); }
.forma-page.theme-dark .forma-avatar { border-color: var(--forma-panel); }
.forma-page.theme-dark .forma-quick-actions { background: transparent; }
.forma-page.theme-dark .forma-action { border-color: var(--forma-line); }
.forma-page.theme-dark .forma-contact-section {
    border: 1px solid var(--forma-line);
    border-radius: 24px;
    padding: 32px;
    box-shadow: 0 18px 50px #0003;
}
.forma-page.theme-dark .forma-contact-detail { background: var(--forma-panel-raised); border-color: var(--forma-line); color: var(--forma-text); }
.forma-page.theme-dark .forma-contact-detail small { color: var(--forma-muted); }
.forma-page.theme-dark .forma-contact-detail strong { color: var(--forma-text); }
.forma-page.theme-dark .forma-map-card { background: #20334b; color: #edf4fb; }
.forma-page.theme-dark .forma-map-lines { opacity: .35; }
.forma-page.theme-dark .forma-map-card small { color: #c1d0df; }
.forma-page.theme-dark .forma-mobile-dock { background: #131f31; border-color: var(--forma-line); box-shadow: 0 -8px 25px #0005; }
.forma-page.theme-dark .forma-mobile-dock button { color: #bdcadd; }
.forma-page.theme-dark .forma-mobile-dock button i { color: var(--forma-primary); }
.forma-page.theme-dark .forma-stories-section .forma-component-surface,
.forma-page.theme-dark .forma-component-surface { color: var(--forma-text); }
.forma-page.theme-dark .forma-partners-surface,
.forma-page.theme-dark .forma-products-surface {
    padding: 18px;
    border: 1px solid #344a65;
    border-radius: 22px;
    background: linear-gradient(145deg, #17283e, #101c2e);
    box-shadow: 0 18px 45px #0003;
}
.forma-page.theme-light .forma-partners-surface,
.forma-page.theme-light .forma-products-surface {
    padding: 18px;
    border: 1px solid #d5e0eb;
    border-radius: 22px;
    background: linear-gradient(145deg, #ffffff, #edf3f8);
    box-shadow: 0 14px 36px #19314d12;
}
.forma-page .forma-booking-banner {
    background: radial-gradient(circle at 82% 35%, #315a78 0, #1b3856 30%, #10243d 72%);
    border: 1px solid #3b6686;
    box-shadow: 0 20px 50px #10243d35;
}
.forma-page .forma-booking-copy h2 { color: #ffffff; }
.forma-page .forma-booking-copy p { color: #e0edf7; }
.forma-page .forma-booking-date { background: #d7fff8; color: #103449; }
.forma-page .forma-booking-decoration { border-color: #53e2d655; }
.forma-page .forma-booking-ring { border-color: #53e2d655; }
.forma-page .forma-contact-section {
    margin: 35px 0 20px;
    padding: 34px;
    border: 1px solid #c9d9e8;
    border-radius: 24px;
    background: linear-gradient(135deg, #eaf5f8 0%, #ffffff 58%, #e8f0fa 100%);
    box-shadow: 0 18px 48px #16324c12;
}
.forma-page.theme-dark .forma-contact-section { background: linear-gradient(135deg, #152a40, #101d30 70%, #19384a); border-color: #34516c; }
.forma-contact-copy { min-width: 0; }
.forma-contact-intro { max-width: 480px; }
.forma-contact-details { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin: 20px 0; }
.forma-contact-detail { display: flex; align-items: center; gap: 11px; min-width: 0; padding: 12px; border: 1px solid #dce6ee; border-radius: 13px; background: #fff; color: #18263a; text-decoration: none; }
.forma-contact-detail-icon { width: 36px; height: 36px; flex: 0 0 36px; display: grid; place-items: center; border-radius: 11px; background: #d9f7f3; color: #087f79; }
.forma-contact-detail small, .forma-contact-detail strong { display: block; }
.forma-contact-detail small { margin-bottom: 3px; color: #738399; font-size: 9px; }
.forma-contact-detail strong { overflow-wrap: anywhere; color: #18263a; font-size: 11px; }
.forma-contact-buttons { display: flex; flex-wrap: wrap; gap: 9px; }
.forma-contact-buttons a, .forma-contact-buttons button { display: inline-flex; align-items: center; gap: 8px; padding: 12px 15px; border: 1px solid #cbd8e4; border-radius: 11px; background: #fff; color: #1a3048; text-decoration: none; font: 800 10px 'DM Sans', sans-serif; cursor: pointer; }
.forma-contact-buttons .forma-contact-primary { border-color: #0d344c; background: #0d344c; color: #fff; }
.forma-contact-buttons button:hover, .forma-contact-buttons a:hover { transform: translateY(-2px); }
.forma-contact-socials { display: flex; gap: 8px; margin-top: 16px; }
.forma-contact-socials a { width: 34px; height: 34px; display: grid; place-items: center; border: 1px solid var(--forma-line); border-radius: 10px; background: var(--forma-panel); color: var(--forma-text); text-decoration: none; }
.forma-map-pin { position: relative; z-index: 1; width: 54px; height: 54px; display: grid; place-items: center; margin-bottom: 8px; border-radius: 18px; background: #d8fff7; color: #087f79; font-size: 22px; box-shadow: 0 10px 30px #082a3a20; }
.forma-map-card { border: 1px solid #c9dce8; background: linear-gradient(145deg, #dcecf2, #c9dce9); color: #15324a; }
.forma-map-card small { color: #536d80; }
.forma-map-link { display: inline-flex; align-items: center; gap: 6px; }
.forma-page.theme-dark .shop-categories,
.forma-page.theme-dark .shop-products,
.forma-page.theme-dark .shop-partners-section { background: transparent !important; color: var(--forma-text) !important; }
.forma-page.theme-dark .shop-products .product-card,
.forma-page.theme-dark .shop-categories .categories-wrapper,
.forma-page.theme-dark .shop-categories .category-btn,
.forma-page.theme-dark .shop-partners-section .partner-card,
.forma-page.theme-dark .shop-partners-section .search-box { background: #1b2b40 !important; border-color: #344a62 !important; color: #edf4fb !important; }
.forma-page.theme-dark .shop-products .product-name,
.forma-page.theme-dark .shop-products .category-title,
.forma-page.theme-dark .shop-categories .category-btn,
.forma-page.theme-dark .shop-partners-section .header-title,
.forma-page.theme-dark .shop-partners-section .header-subtitle { color: #edf4fb !important; }
.forma-page.theme-dark .shop-products input,
.forma-page.theme-dark .shop-partners-section input { background: #0f1b2b !important; border-color: #3a5069 !important; color: #edf4fb !important; }
.forma-page.theme-dark .shop-products .empty-state-positive { background: #1b2b40 !important; color: #edf4fb !important; }
.forma-page.theme-dark .landing-stories-card { background: transparent !important; color: var(--forma-text) !important; }
.forma-page.theme-dark .stories-empty { color: var(--forma-muted) !important; }
.forma-page.theme-dark .shop-reservation,
.forma-page.theme-dark .reservation-section { background: #172a42 !important; color: #edf4fb !important; border-color: #3b5d7a !important; }

.forma-page.theme-light .shop-partners-section .partner-card,
.forma-page.theme-light .shop-products .product-card { border: 1px solid #d6e1eb; box-shadow: 0 12px 30px #17314b12; }
.forma-page.theme-light .shop-partners-section .partner-card:hover,
.forma-page.theme-light .shop-products .product-card:hover { border-color: #27bdb4; box-shadow: 0 18px 38px #17314b1e; }
.forma-page.theme-dark .shop-partners-section .partner-card { background: #1b2b40 !important; border: 1px solid #405872 !important; box-shadow: 0 12px 30px #0004; }
.forma-page.theme-dark .shop-partners-section .partner-name,
.forma-page.theme-dark .shop-partners-section .partner-description,
.forma-page.theme-dark .shop-partners-section .meta-item { color: #e8f1fa !important; }
.forma-page.theme-dark .shop-products .product-card { border: 1px solid #405872 !important; box-shadow: 0 12px 30px #0004; }
.forma-page.theme-dark .shop-products .product-info,
.forma-page.theme-dark .shop-products .cart-controls { background: #1b2b40 !important; }
.forma-page.theme-dark .shop-products .current-price { color: #59dfd4 !important; }
.forma-page.theme-dark .shop-products .old-price,
.forma-page.theme-dark .shop-products p { color: #a6b5c8 !important; }
.forma-page.theme-dark .shop-products .btn-positive-action,
.forma-page.theme-dark .shop-products .cart-controls button { border-color: #3d647a !important; }
.forma-page.theme-dark .forma-component-surface .shop-reservation,
.forma-page.theme-dark .forma-component-surface .reservation-section { background: #172a42 !important; color: #edf4fb !important; }


.forma-page.theme-dark .shop-categories h1,
.forma-page.theme-dark .shop-categories h2,
.forma-page.theme-dark .shop-categories h3,
.forma-page.theme-dark .shop-products h1,
.forma-page.theme-dark .shop-products h2,
.forma-page.theme-dark .shop-products h3,
.forma-page.theme-dark .shop-faq h1,
.forma-page.theme-dark .shop-faq h2,
.forma-page.theme-dark .shop-faq h3,
.forma-page.theme-dark .shop-faq p,
.forma-page.theme-dark .shop-faq button { color: #edf4fb !important; }
.forma-page.theme-dark .shop-reservation .reservation-form { background: #1b2b40 !important; color: #edf4fb !important; border: 1px solid #405872; }
.forma-page.theme-dark .shop-reservation .reservation-form h3,
.forma-page.theme-dark .shop-reservation .reservation-form label { color: #edf4fb !important; }
.forma-page.theme-dark .shop-reservation .reservation-form input,
.forma-page.theme-dark .shop-reservation .reservation-form select,
.forma-page.theme-dark .shop-reservation .reservation-form textarea { background: #0f1b2b !important; color: #edf4fb !important; border-color: #405872 !important; }
.forma-page.theme-dark .shop-reservation .reservation-info h2 { color: #ffffff !important; }
.forma-page.theme-dark .shop-reservation .reservation-info p,
.forma-page.theme-dark .shop-reservation .reservation-info li { color: #c8d6e5 !important; }


/* Dark theme for drawers, dialogs and remaining reusable sections */
.forma-page.theme-dark .cart-sidebar,
.forma-page.theme-dark .checkout-modal,
.forma-page.theme-dark .product-modal,
.forma-page.theme-dark .modal-container,
.forma-page.theme-dark .modal-body,
.forma-page.theme-dark .cart-content,
.forma-page.theme-dark .checkout-modal-body,
.forma-page.theme-dark .checkout-form-content,
.forma-page.theme-dark .step-content,
.forma-page.theme-dark .modal-info { background: #142238 !important; color: #edf4fb !important; border-color: #344a62 !important; }
.forma-page.theme-dark .cart-header,
.forma-page.theme-dark .checkout-modal-header,
.forma-page.theme-dark .modal-header,
.forma-page.theme-dark .checkout-section { background: #1b2b40 !important; color: #edf4fb !important; border-color: #344a62 !important; }
.forma-page.theme-dark .cart-sidebar h1,
.forma-page.theme-dark .cart-sidebar h2,
.forma-page.theme-dark .cart-sidebar h3,
.forma-page.theme-dark .checkout-modal h1,
.forma-page.theme-dark .checkout-modal h2,
.forma-page.theme-dark .checkout-modal h3,
.forma-page.theme-dark .product-modal h1,
.forma-page.theme-dark .product-modal h2,
.forma-page.theme-dark .product-modal h3,
.forma-page.theme-dark .modal-container h1,
.forma-page.theme-dark .modal-container h2,
.forma-page.theme-dark .modal-container h3 { color: #edf4fb !important; }
.forma-page.theme-dark .cart-sidebar input,
.forma-page.theme-dark .cart-sidebar select,
.forma-page.theme-dark .cart-sidebar textarea,
.forma-page.theme-dark .checkout-modal input,
.forma-page.theme-dark .checkout-modal select,
.forma-page.theme-dark .checkout-modal textarea,
.forma-page.theme-dark .product-modal input,
.forma-page.theme-dark .product-modal select,
.forma-page.theme-dark .product-modal textarea,
.forma-page.theme-dark .modal-container input,
.forma-page.theme-dark .modal-container select,
.forma-page.theme-dark .modal-container textarea { background: #0c1727 !important; color: #edf4fb !important; border-color: #3a5069 !important; }
.forma-page.theme-dark .cart-empty,
.forma-page.theme-dark .cart-sidebar p,
.forma-page.theme-dark .checkout-modal p,
.forma-page.theme-dark .product-modal p,
.forma-page.theme-dark .modal-container p { color: #b7c6d8 !important; }
.forma-page.theme-dark .shop-faq .faq-item,
.forma-page.theme-dark .shop-promotions .promo-card,
.forma-page.theme-dark .partner-banner { background: #17283e !important; border-color: #3a5069 !important; color: #edf4fb !important; }
.forma-page.theme-dark .shop-faq .faq-question,
.forma-page.theme-dark .shop-faq .faq-answer,
.forma-page.theme-dark .shop-promotions .promo-title,
.forma-page.theme-dark .shop-promotions .promo-desc,
.forma-page.theme-dark .partner-banner .partner-name,
.forma-page.theme-dark .partner-banner .partner-meta { color: #edf4fb !important; }
.forma-page.theme-dark .shop-promotions .promo-timer,
.forma-page.theme-dark .shop-promotions .timer-blocks { background: #203750 !important; color: #d7e6f4 !important; }
.forma-page.theme-dark .shop-feedback-modal,
.forma-page.theme-dark .shop-privacy-modal { color: #edf4fb !important; }

@media (max-width: 700px) {
    .forma-contact-details { grid-template-columns: 1fr; }
    .forma-contact-section { padding: 22px 16px !important; }
    .forma-page.theme-light .forma-partners-surface,
    .forma-page.theme-light .forma-products-surface,
    .forma-page.theme-dark .forma-partners-surface,
    .forma-page.theme-dark .forma-products-surface { padding: 10px; border-radius: 17px; }
}


/* v3: remove inherited light blocks, unify FAQ/footer with page themes */
.forma-page .forma-faq-surface,
.forma-page .forma-faq-surface .shop-faq {
    background: transparent !important;
    padding: 0 !important;
    margin: 0 !important;
}
.forma-page .forma-faq-surface .shop-faq .container {
    max-width: 100% !important;
    padding: 0 !important;
}
.forma-page .forma-faq-surface .shop-faq .section-title {
    color: var(--forma-text) !important;
    font-size: clamp(24px, 3vw, 34px) !important;
}
.forma-page .forma-faq-surface .shop-faq .section-subtitle {
    color: var(--forma-muted) !important;
}
.forma-page .forma-faq-surface .shop-faq .faq-item {
    background: var(--forma-panel) !important;
    border: 1px solid var(--forma-line) !important;
    box-shadow: 0 8px 24px rgba(0,0,0,.08) !important;
}
.forma-page .forma-faq-surface .shop-faq .faq-question:hover {
    background: var(--forma-panel-raised) !important;
}
.forma-page .forma-faq-surface .shop-faq .question-content span,
.forma-page .forma-faq-surface .shop-faq .faq-answer p {
    color: var(--forma-text) !important;
}
.forma-page .forma-faq-surface .shop-faq .faq-cta {
    background: linear-gradient(145deg, #12334b 0%, #126d70 100%) !important;
    border: 1px solid rgba(57,214,202,.35);
    box-shadow: 0 18px 42px rgba(0,0,0,.18);
    color: #fff !important;
}
.forma-page .forma-faq-surface .shop-faq .faq-cta h4,
.forma-page .forma-faq-surface .shop-faq .faq-cta p { color: #fff !important; }
.forma-page .forma-faq-surface .shop-faq .cta-btn {
    background: #e8fffb !important;
    color: #075b59 !important;
}
.forma-page.theme-light .forma-faq-surface .shop-faq .faq-item {
    background: #fff !important;
}
.forma-page.theme-dark .forma-faq-surface .shop-faq .faq-item {
    background: #17283e !important;
}
.forma-page .forma-footer {
    display: grid;
    grid-template-columns: minmax(180px, 1.2fr) minmax(180px, 2fr) auto;
    align-items: center;
    gap: 22px;
    margin-top: 20px;
    padding: 24px 26px;
    border: 1px solid var(--forma-line);
    border-radius: 20px;
    background: var(--forma-panel);
    color: var(--forma-muted);
    box-shadow: 0 12px 32px rgba(0,0,0,.06);
}
.forma-page .forma-footer .forma-brand { color: var(--forma-text); }
.forma-page .forma-footer > span { line-height: 1.65; }
.forma-page .forma-footer button {
    color: var(--forma-muted);
    font-size: 10px;
    text-align: right;
}
.forma-page .forma-footer button:hover { color: var(--forma-primary); }
.forma-page.theme-dark .forma-footer {
    background: linear-gradient(135deg, #142238, #101b2c);
    border-color: #30445e;
    box-shadow: 0 16px 40px #0004;
}
.forma-page.theme-light .forma-footer {
    background: linear-gradient(135deg, #fff, #f1f6fa);
}
@media (max-width: 700px) {
    .forma-page .forma-faq-surface .shop-faq { padding: 0 !important; }
    .forma-page .forma-faq-surface .shop-faq .section-title { font-size: 23px !important; }
    .forma-page .forma-footer {
        grid-template-columns: 1fr;
        gap: 12px;
        padding: 20px;
    }
    .forma-page .forma-footer button { text-align: left; }
}

/* ===== Forma Premium v4: reliable section contrast and theme surfaces ===== */
.forma-page .forma-faq-surface,
.forma-page .forma-faq-surface .shop-faq,
.forma-page .forma-faq-surface .shop-faq .container {
    background: transparent !important;
    background-color: transparent !important;
}
.forma-page .forma-faq-surface {
    padding: clamp(22px, 4vw, 42px) !important;
    border-radius: 26px;
    border: 1px solid var(--forma-line);
}
.forma-page .forma-faq-surface .shop-faq {
    padding: 0 !important;
}
.forma-page .forma-faq-surface .shop-faq .section-header {
    margin-bottom: 30px !important;
}
.forma-page .forma-faq-surface .shop-faq .section-title {
    color: var(--forma-text) !important;
    background: none !important;
    -webkit-text-fill-color: currentColor !important;
    text-shadow: none !important;
}
.forma-page .forma-faq-surface .shop-faq .section-subtitle {
    color: var(--forma-muted) !important;
    opacity: 1 !important;
}
.forma-page .forma-faq-surface .shop-faq .section-badge {
    background: color-mix(in srgb, var(--forma-primary) 13%, transparent) !important;
    color: var(--forma-primary) !important;
    border: 1px solid color-mix(in srgb, var(--forma-primary) 28%, transparent) !important;
}
.forma-page .forma-faq-surface .shop-faq .faq-item {
    background: var(--forma-panel) !important;
    border: 1px solid var(--forma-line) !important;
    border-radius: 17px !important;
    box-shadow: 0 8px 24px rgba(0,0,0,.09) !important;
    overflow: hidden;
}
.forma-page .forma-faq-surface .shop-faq .faq-question {
    background: transparent !important;
    color: var(--forma-text) !important;
}
.forma-page .forma-faq-surface .shop-faq .question-content span,
.forma-page .forma-faq-surface .shop-faq .faq-answer p {
    color: var(--forma-text) !important;
    opacity: 1 !important;
}
.forma-page .forma-faq-surface .shop-faq .question-icon,
.forma-page .forma-faq-surface .shop-faq .toggle-icon {
    color: var(--forma-primary) !important;
}
.forma-page .forma-faq-surface .shop-faq .faq-cta {
    background: linear-gradient(140deg, #12324b 0%, #087f80 100%) !important;
    color: #fff !important;
    border: 1px solid rgba(80,225,211,.4) !important;
    box-shadow: 0 18px 42px rgba(0,0,0,.2) !important;
}
.forma-page .forma-faq-surface .shop-faq .faq-cta h4,
.forma-page .forma-faq-surface .shop-faq .faq-cta p {
    color: #fff !important;
    opacity: 1 !important;
}
.forma-page .forma-faq-surface .shop-faq .cta-btn {
    background: #f0fffc !important;
    color: #075b59 !important;
}
.forma-page.theme-dark .forma-faq-surface {
    background: #111e30 !important;
    border-color: #30445e !important;
}
.forma-page.theme-dark .forma-faq-surface .shop-faq .faq-item {
    background: #1b2b40 !important;
    border-color: #405872 !important;
}
.forma-page.theme-dark .forma-faq-surface .shop-faq .question-content span,
.forma-page.theme-dark .forma-faq-surface .shop-faq .faq-answer p {
    color: #edf4fb !important;
}
.forma-page.theme-light .forma-faq-surface {
    background: #f5f8fb !important;
    border-color: #dce5ed !important;
}
.forma-page.theme-light .forma-faq-surface .shop-faq .faq-item {
    background: #fff !important;
    border-color: #dce5ed !important;
}
.forma-page.theme-light .forma-faq-surface .shop-faq .question-content span,
.forma-page.theme-light .forma-faq-surface .shop-faq .faq-answer p {
    color: #17283e !important;
}

/* Footer as a full-width premium panel in both themes */
.forma-page .forma-footer {
    display: grid !important;
    grid-template-columns: minmax(180px, 1fr) minmax(220px, 2fr) auto !important;
    align-items: center !important;
    gap: 22px !important;
    margin: 34px 0 28px !important;
    padding: 26px 30px !important;
    border: 1px solid var(--forma-line) !important;
    border-radius: 22px !important;
    background: var(--forma-panel) !important;
    color: var(--forma-muted) !important;
    box-shadow: 0 14px 36px rgba(0,0,0,.09) !important;
}
.forma-page .forma-footer .forma-brand,
.forma-page .forma-footer .forma-brand span:last-child {
    color: var(--forma-text) !important;
}
.forma-page .forma-footer > span {
    color: var(--forma-muted) !important;
    line-height: 1.7 !important;
}
.forma-page .forma-footer button {
    color: var(--forma-text) !important;
    background: transparent !important;
    border: 1px solid var(--forma-line) !important;
    border-radius: 12px !important;
    padding: 11px 15px !important;
}
.forma-page .forma-footer button:hover {
    border-color: var(--forma-primary) !important;
    color: var(--forma-primary) !important;
}
.forma-page.theme-dark .forma-footer {
    background: linear-gradient(135deg, #17283e, #101b2c) !important;
    border-color: #3a5069 !important;
}
.forma-page.theme-light .forma-footer {
    background: linear-gradient(135deg, #fff, #f1f6fa) !important;
    border-color: #dce5ed !important;
}
@media (max-width: 700px) {
    .forma-page .forma-faq-surface { padding: 18px !important; }
    .forma-page .forma-footer {
        grid-template-columns: 1fr !important;
        gap: 14px !important;
        padding: 21px !important;
    }
    .forma-page .forma-footer button { justify-self: start; }
}

.shop-reservation {
    border-radius: 24px;
    padding: 30px !important;
}

/* ==========================================
   FORMA PREMIUM — UI FIXES
   ========================================== */

/* 1. Кнопки + и - в карточках товаров */
.theme-dark .forma-products-surface button,
.forma-page[data-theme="dark"] .forma-products-surface button {
    color: #f4f7fb;
}

.theme-dark .forma-products-surface button[aria-label*="Количество"],
.theme-dark .forma-products-surface button[aria-label*="Уменьшить"],
.theme-dark .forma-products-surface button[aria-label*="Увеличить"],
.forma-page[data-theme="dark"] .forma-products-surface button[aria-label*="Количество"],
.forma-page[data-theme="dark"] .forma-products-surface button[aria-label*="Уменьшить"],
.forma-page[data-theme="dark"] .forma-products-surface button[aria-label*="Увеличить"] {
    min-width: 32px;
    min-height: 32px;
    border: 1px solid #53677f !important;
    border-radius: 9px !important;
    background: #24364e !important;
    color: #ffffff !important;
    font-weight: 800;
}

.theme-dark .forma-products-surface button:hover,
.forma-page[data-theme="dark"] .forma-products-surface button:hover {
    border-color: var(--forma-primary) !important;
}

/* 2. Название выбранного заведения */
.theme-dark .forma-partners-surface,
.forma-page[data-theme="dark"] .forma-partners-surface {
    color: #edf3fa;
}

.theme-dark .forma-partners-surface *,
.forma-page[data-theme="dark"] .forma-partners-surface * {
    --bs-body-color: #edf3fa;
}

.theme-dark .forma-partners-surface h1,
.theme-dark .forma-partners-surface h2,
.theme-dark .forma-partners-surface h3,
.theme-dark .forma-partners-surface strong,
.theme-dark .forma-partners-surface .fw-bold,
.forma-page[data-theme="dark"] .forma-partners-surface h1,
.forma-page[data-theme="dark"] .forma-partners-surface h2,
.forma-page[data-theme="dark"] .forma-partners-surface h3,
.forma-page[data-theme="dark"] .forma-partners-surface strong,
.forma-page[data-theme="dark"] .forma-partners-surface .fw-bold {
    color: #f4f7fb !important;
}

/* Белые карточки выбранного заведения */
.theme-dark .forma-partners-surface .card,
.theme-dark .forma-partners-surface [class*="selected"],
.theme-dark .forma-partners-surface [class*="Selected"],
.forma-page[data-theme="dark"] .forma-partners-surface .card,
.forma-page[data-theme="dark"] .forma-partners-surface [class*="selected"],
.forma-page[data-theme="dark"] .forma-partners-surface [class*="Selected"] {
    color: #f4f7fb;
}

/* 3. Отступы в секции категорий */
#services .forma-component-surface {
    padding: 10px;
    border: 1px solid var(--forma-line);
    border-radius: 20px;
    background: var(--forma-surface);
}

#services .forma-component-surface > * {
    min-width: 0;
}

@media (max-width: 700px) {
    #services .forma-component-surface {
        padding: 10px;
        border-radius: 16px;
    }
}

/* 4. Адрес и ссылка на карту в тёмной теме */
.theme-dark .forma-profile-meta,
.theme-dark .forma-contact-section,
.forma-page[data-theme="dark"] .forma-profile-meta,
.forma-page[data-theme="dark"] .forma-contact-section {
    color: #dce6f2;
}

.theme-dark .forma-contact-detail,
.theme-dark .forma-contact-detail strong,
.theme-dark .forma-contact-detail small,
.theme-dark .forma-contact-section p,
.forma-page[data-theme="dark"] .forma-contact-detail,
.forma-page[data-theme="dark"] .forma-contact-detail strong,
.forma-page[data-theme="dark"] .forma-contact-detail small,
.forma-page[data-theme="dark"] .forma-contact-section p {
    color: #dce6f2 !important;
}

.theme-dark .forma-map-card,
.forma-page[data-theme="dark"] .forma-map-card {
    border: 1px solid #40536b;
    background: #1c2d43;
    color: #f3f7fc;
}

.theme-dark .forma-map-card strong,
.theme-dark .forma-map-card small,
.theme-dark .forma-map-link,
.forma-page[data-theme="dark"] .forma-map-card strong,
.forma-page[data-theme="dark"] .forma-map-card small,
.forma-page[data-theme="dark"] .forma-map-link {
    color: #f3f7fc !important;
}

.theme-dark .forma-map-lines,
.forma-page[data-theme="dark"] .forma-map-lines {
    opacity: .18;
}

.theme-dark .forma-map-link,
.forma-page[data-theme="dark"] .forma-map-link {
    color: #5de0d3 !important;
}

/* =========================================
   DARK THEME — CONTACT INFO
   ========================================= */

[data-theme="dark"] .info-text,
.theme-dark .info-text {
    color: #e2e8f0;
}

[data-theme="dark"] .info-text .info-label,
.theme-dark .info-text .info-label {
    display: block;
    color: #a5b4c5;
    font-size: 0.78rem;
    font-weight: 600;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    margin-bottom: 6px;
}

[data-theme="dark"] .info-text .info-value,
.theme-dark .info-text .info-value {
    display: block;
    color: #f1f5f9;
    font-size: 0.95rem;
    font-weight: 500;
    line-height: 1.5;
}

[data-theme="dark"] .info-text .info-link,
.theme-dark .info-text .info-link {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    margin-top: 9px;
    color: #7dd3fc;
    font-size: 0.88rem;
    font-weight: 600;
    text-decoration: none;
    transition: color 0.2s ease;
}

[data-theme="dark"] .info-text .info-link:hover,
.theme-dark .info-text .info-link:hover {
    color: #bae6fd;
    text-decoration: underline;
}

[data-theme="dark"] .info-text .info-link i,
.theme-dark .info-text .info-link i {
    color: inherit;
}


/* =========================================
   DARK THEME — PRODUCT CATEGORIES
   ========================================= */

[data-theme="dark"] .forma-component-surface .shop-categories,
.theme-dark .forma-component-surface .shop-categories {
    background: transparent;
    color: #e2e8f0;
}

[data-theme="dark"] .shop-categories .categories-wrapper,
.theme-dark .shop-categories .categories-wrapper {
    background: transparent;
    padding: 12px;
    border-radius: 18px;
}

/* Кнопка «Все» */

[data-theme="dark"] .shop-categories .show-all-btn,
.theme-dark .shop-categories .show-all-btn {
    background: #263449;
    color: #e2e8f0;
    border: 1px solid #40516a;
    border-radius: 12px;
    transition: all 0.2s ease;
}

[data-theme="dark"] .shop-categories .show-all-btn:hover,
.theme-dark .shop-categories .show-all-btn:hover {
    background: #33465f;
    border-color: #647b98;
    color: #ffffff;
}

/* Обычные категории */

[data-theme="dark"] .shop-categories .category-btn,
.theme-dark .shop-categories .category-btn {
    background: #202d40;
    color: #cbd5e1;
    border: 1px solid #3b4b61;
    border-radius: 12px;
    transition: all 0.2s ease;
}

[data-theme="dark"] .shop-categories .category-btn:hover,
.theme-dark .shop-categories .category-btn:hover {
    background: #2d4058;
    color: #ffffff;
    border-color: #607995;
}

/* Активная категория */

[data-theme="dark"] .shop-categories .category-btn.active,
.theme-dark .shop-categories .category-btn.active {
    background: #164e63;
    color: #ecfeff;
    border-color: #22d3ee;
    box-shadow: 0 0 0 1px rgba(34, 211, 238, 0.18);
}

[data-theme="dark"] .shop-categories .category-btn.active i,
.theme-dark .shop-categories .category-btn.active i {
    color: #67e8f9;
}

/* Иконки */

[data-theme="dark"] .shop-categories .show-all-btn i,
[data-theme="dark"] .shop-categories .category-btn i,
.theme-dark .shop-categories .show-all-btn i,
.theme-dark .shop-categories .category-btn i {
    color: inherit;
}

/* Стрелки слайдера */

[data-theme="dark"] .shop-categories .swiper-button-prev-custom,
[data-theme="dark"] .shop-categories .swiper-button-next-custom,
.theme-dark .shop-categories .swiper-button-prev-custom,
.theme-dark .shop-categories .swiper-button-next-custom {
    background: #263449;
    color: #e2e8f0;
    border: 1px solid #40516a;
    box-shadow: 0 3px 12px rgba(0, 0, 0, 0.25);
}

[data-theme="dark"] .shop-categories .swiper-button-prev-custom:hover,
[data-theme="dark"] .shop-categories .swiper-button-next-custom:hover,
.theme-dark .shop-categories .swiper-button-prev-custom:hover,
.theme-dark .shop-categories .swiper-button-next-custom:hover {
    background: #33465f;
    color: #ffffff;
}

[data-theme="dark"] .shop-categories .swiper-button-prev-custom.swiper-button-disabled,
[data-theme="dark"] .shop-categories .swiper-button-next-custom.swiper-button-disabled,
.theme-dark .shop-categories .swiper-button-prev-custom.swiper-button-disabled,
.theme-dark .shop-categories .swiper-button-next-custom.swiper-button-disabled {
    opacity: 0.35;
    cursor: not-allowed;

}

[data-theme="dark"] #services .forma-component-surface {
    background: #0c1422;
}

[data-theme="dark"] .partner-name {
    background: #17283e;
    color:white;
}
</style>

