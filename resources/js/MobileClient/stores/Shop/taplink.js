
import { defineStore } from 'pinia';
import axios from 'axios';

const BASE = '/tenant';

function createDefaultConfig() {
    return {

        profile: {
            title: '',
            subtitle: '',
            description: '',
            logo: '',
        },
        style: {
            themeSchemeId: 'default',
            accentColor: '#6257e8',
            defaultThemeMode: 'light',
            pageBackgroundMode: 'theme',
            pageBackgroundColor: '#f4f6f8',
            pageBackgroundColor2: '#dbeafe',
            pageBackgroundAngle: 135,
            pageBackgroundOpacity: 35,
            pageBackgroundPosition: 'center',
            pageBackgroundImage: '',
            backgroundAnimation: 'none',
            coverMode: 'preset',
            coverPreset: 'aurora',
            backgroundImage: '',
            coverCss: '',
            buttonLayout: 'grid',
        },
        buttons: [],
        contacts: {
            telegram: '',
            vk: '',
            instagram: '',
            phone: '',
            email: '',
            address: '',
        },
        blocks: [],
        published: false,
        quickButtonMode: 'template',
    };
}

function mergeConfig(saved = {}) {
    const defaults = createDefaultConfig();

    if (typeof saved === 'string') {
        try {
            saved = JSON.parse(saved);
        } catch {
            saved = {};
        }
    }

    if (!saved || typeof saved !== 'object' || Array.isArray(saved)) {
        saved = {};
    }

    return {
        ...defaults,
        ...saved,

        profile: {
            ...defaults.profile,
            ...(saved.profile || {}),
        },

        style: {
            ...defaults.style,
            ...(saved.style || {}),
        },

        contacts: {
            ...defaults.contacts,
            ...(saved.contacts || {}),
        },

        buttons: Array.isArray(saved.buttons) ? saved.buttons : [],
        blocks: Array.isArray(saved.blocks) ? saved.blocks : [],

        published: saved.published ?? defaults.published,
        quickButtonMode: saved.quickButtonMode ?? defaults.quickButtonMode,
    };
}

export const useTaplinkStore = defineStore('taplink', {
    state: () => ({
        config: createDefaultConfig(),


        profile: null,
        links: [],
        currentSlug: null,

        isLoading: false,
        isSaving: false,
        saving: false,
        isHydrated: false,

        lastError: null,
        lastSyncAt: null,
    }),

    getters: {
        getProfile: (state) => state.profile,
        getLinks: (state) => state.links || [],

        activeLinks: (state) =>
            (state.links || []).filter(link => link.is_active !== false),

        profileName: (state) => state.profile?.name || '',
        profileDescription: (state) => state.profile?.description || '',
        profileAvatar: (state) => state.profile?.avatar || null,

        themeColor: (state) =>
            state.config?.style?.accentColor || '#ff8a00',

        socialLinks: (state) =>
            (state.links || []).filter(link => link.is_social),

        mainLinks: (state) =>
            (state.links || []).filter(link => !link.is_social),

        linksCount: (state) => state.links?.length || 0,

        isLoaded: (state) => state.isHydrated,
    },

    actions: {
        async save() {
            this.isSaving = true;
            this.lastError = null;

            try {
                const response = await axios.post(
                    '/tenant/taplink/config',
                    {
                        config: this.config
                    }
                );

                if (response.data?.success) {
                    this.lastSyncAt = new Date().toISOString();
                    return true;
                }

                throw new Error(
                    response.data?.message || 'Не удалось сохранить настройки'
                );
            } catch (error) {
                this.lastError =
                    error.response?.data?.message ||
                    error.message ||
                    'Ошибка сохранения настроек';

                console.error('TapLink save error:', error);
                return false;
            } finally {
                this.isSaving = false;
            }
        },
        // Инициализация из props Vue-компонента
        setInitial(taplink = {}, tapLinks = []) {
            // Laravel может передавать как непосредственно конфигурацию,
            // так и конфигурацию во вложенных объектах.
            const isDirectConfig = taplink &&
                typeof taplink === 'object' &&
                ['profile', 'style', 'buttons', 'blocks', 'contacts']
                    .some(key => Object.prototype.hasOwnProperty.call(taplink, key));

            const savedConfig =
                taplink?.settings?.taplink ||
                taplink?.taplink ||
                taplink?.config ||
                (isDirectConfig ? taplink : {});

            this.config = mergeConfig(savedConfig);

            this.profile = taplink || null;
            this.links = Array.isArray(tapLinks) ? tapLinks : [];

            this.isHydrated = true;
            this.lastError = null;
            this.lastSyncAt = new Date().toISOString();

            console.log('[TapLink Store] Configuration initialized:', this.config);
        },

        // Загрузка настроек с сервера
        async load() {
            this.isLoading = true;
            this.lastError = null;

            try {
                const response = await axios.get('/tenant/taplink/config');

                const data = response.data?.config
                    ?? response.data?.taplink
                    ?? {};

                this.config = mergeConfig(data);

                this.isHydrated = true;
                this.lastSyncAt = new Date().toISOString();

                console.log('[TapLink Store] Configuration loaded:', this.config);

                return true;

            } catch (error) {
                this.lastError =
                    error.response?.data?.message ||
                    error.message ||
                    'Ошибка загрузки конфигурации';

                console.error('[TapLink Store] Load error:', error);

                return false;

            } finally {
                this.isLoading = false;
            }
        },



        // Загрузка публичных данных
        async loadTaplink(slug) {
            if (!slug) {
                throw new Error('Не указан slug TapLink');
            }

            this.isLoading = true;
            this.currentSlug = slug;

            try {
                const response = await axios.get(`${BASE}/${slug}/taplink`);
                const data = response.data || {};

                this.profile = data.tenant || data.profile || null;
                this.links = data.links || [];

                if (data.config) {
                    this.config = mergeConfig(data.config);
                }

                this.isHydrated = true;
                this.lastSyncAt = new Date();

                return data;
            } catch (error) {
                this.lastError =
                    error.response?.data?.message ||
                    'Не удалось загрузить данные TapLink';

                throw error;
            } finally {
                this.isLoading = false;
            }
        },

        shareProfile() {
            if (!navigator.share) {
                throw new Error('Web Share API не поддерживается');
            }

            return navigator.share({
                title: this.profile?.name || 'TapLink',
                text: this.profile?.description || '',
                url: window.location.href,
            });
        },

        async copyLink() {
            await navigator.clipboard.writeText(window.location.href);
            return true;
        },

        $reset() {
            this.config = createDefaultConfig();
            this.profile = null;
            this.links = [];
            this.currentSlug = null;
            this.isLoading = false;
            this.isSaving = false;
            this.saving = false;
            this.isHydrated = false;
            this.lastError = null;
            this.lastSyncAt = null;
        },
    },
});
