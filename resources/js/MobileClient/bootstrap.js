import axios from 'axios';

window.axios = axios;

window.axios.defaults.withCredentials = true;
window.axios.defaults.withXSRFToken = true;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

if (csrfToken) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfToken;
}

/**
 * Глобальный контекст тенанта
 */
window.TenantAuth = {
    user: window.TenantUser || null,

    check() {
        return this.user !== null;
    },

    hasRole(role) {
        if (!this.user || !this.user.roles) return false;
        return this.user.roles.some(r => r.name === role);
    },

    hasAnyRole(roles) {
        if (!this.user || !this.user.roles) return false;
        return this.user.roles.some(r => roles.includes(r.name));
    },

    hasPermission(permission) {
        if (!this.user || !this.user.roles) return false;

        return this.user.roles.some(role =>
            role.permissions?.some(p => p.name === permission)
        );
    },

    hasAnyPermission(permissions) {
        if (!this.user || !this.user.roles) return false;

        return this.user.roles.some(role =>
            role.permissions?.some(p => permissions.includes(p.name))
        );
    }
};

/**
 * Информация для идентификации тенанта
 */
window.TenantContext = {
    get tenantId() {
        return window.Tenant?.id ?? null;
    },

    get tenantUserUuid() {
        return window.TenantUser?.uuid ?? null;
    },

    get integrationAuth() {
        const tenantId = this.tenantId;
        const userUuid = this.tenantUserUuid;

        if (!tenantId || !userUuid) return null;

        console.log("tenantId",tenantId)
        return btoa(`${tenantId}:${userUuid}`);
    }
};

/**
 * Автоматическая передача контекста тенанта через Axios
 */
window.axios.interceptors.request.use(
    (config) => {
        const requestUrl = new URL(
            config.url || '',
            config.baseURL || window.location.origin
        );

        // Не передаём данные тенанта на сторонние домены
        if (requestUrl.origin !== window.location.origin) {
            return config;
        }

        const integrationAuth = window.TenantContext.integrationAuth;

        if (integrationAuth) {
            config.headers = config.headers || {};
            config.headers['X-Integration-Auth'] = integrationAuth;
        }

        return config;
    },
    (error) => Promise.reject(error)
);
