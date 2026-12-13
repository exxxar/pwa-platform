
/**
 * API helper
 *
 * Поддерживает:
 * - Path-based tenants: domain.ru/t/{slug}
 * - Subdomain tenants
 * - Custom domains
 * - Глобальные Axios interceptors из bootstrap.js
 */

/**
 * Возвращает префикс тенанта для path-based адреса:
 * domain.ru/t/{slug} -> /t/{slug}
 *
 * Для поддоменов и кастомных доменов возвращает пустую строку.
 */
function getTenantPathPrefix() {
    const match = window.location.pathname.match(/^\/t\/([^/]+)(?:\/|$)/);

    return match ? `/t/${match[1]}` : '';
}

/**
 * Добавляет /t/{slug} к локальным URL запросов.
 *
 * Абсолютные внешние URL и уже дополненные URL не меняются.
 */
function resolveTenantUrl(url) {
    if (typeof url !== 'string' || !url) {
        return url;
    }

    const prefix = getTenantPathPrefix();

    if (!prefix) {
        return url;
    }

    // Не меняем абсолютные и protocol-relative URL.
    if (/^(?:[a-z][a-z\d+.-]*:)?\/\//i.test(url)) {
        return url;
    }

    // Не добавляем префикс повторно.
    if (
        url === prefix ||
        url.startsWith(`${prefix}/`) ||
        url.startsWith(`${prefix}?`) ||
        url.startsWith(`${prefix}#`)
    ) {
        return url;
    }

    // Добавляем префикс тенанта.
    return `${prefix}/${url.replace(/^\/+/, '')}`;
}

/**
 * Выполняет API-запрос.
 *
 * @param {string} url
 * @param {string} method
 * @param {object|FormData} payload
 * @param {object} options
 * @returns {Promise}
 */
export async function apiRequest(
    url,
    method = 'GET',
    payload = {},
    options = {}
) {
    if (!window.axios) {
        throw new Error(
            'Axios не инициализирован. Проверь импорт bootstrap.js.'
        );
    }

    const isFormData = payload instanceof FormData;

    const config = {
        ...options,
        method: method.toUpperCase(),
        url: resolveTenantUrl(url),

        // GET/HEAD не должны отправлять payload в body.
        ...(method.toUpperCase() === 'GET' || method.toUpperCase() === 'HEAD'
            ? { params: { ...(options.params || {}), ...payload } }
            : { data: payload }),

        headers: {
            ...(options.headers || {})
        }
    };

    // Для FormData браузер должен самостоятельно сформировать boundary.
    if (isFormData && config.headers['Content-Type']) {
        delete config.headers['Content-Type'];
    }

    return window.axios(config);
}

/**
 * Вспомогательные методы API.
 */
export const api = {
    get(url, params = {}, options = {}) {
        return apiRequest(url, 'GET', params, options);
    },

    post(url, data = {}, options = {}) {
        return apiRequest(url, 'POST', data, options);
    },

    put(url, data = {}, options = {}) {
        return apiRequest(url, 'PUT', data, options);
    },

    patch(url, data = {}, options = {}) {
        return apiRequest(url, 'PATCH', data, options);
    },

    delete(url, data = {}, options = {}) {
        return apiRequest(url, 'DELETE', data, options);
    }
};

export default apiRequest;
