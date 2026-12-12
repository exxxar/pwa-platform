import axios from 'axios'

/**
 * Возвращает префикс тенанта для path-based адреса:
 * mypwa.ru/t/{slug} -> /t/{slug}
 * Для поддоменов и кастомных доменов возвращает пустую строку.
 */
function getTenantPathPrefix() {
    const match = window.location.pathname.match(/^\/t\/([^/]+)(?:\/|$)/)
    return match ? `/t/${match[1]}` : ''
}

/**
 * Добавляет /t/{slug} к локальным URL запросов.
 * Абсолютные внешние URL и уже дополненные URL не меняются.
 */
function resolveTenantUrl(url) {
    if (typeof url !== 'string' || !url) return url

    const prefix = getTenantPathPrefix()
    if (!prefix) return url

    // Не меняем абсолютные и protocol-relative URL.
    if (/^(?:[a-z][a-z\d+.-]*:)?\/\//i.test(url)) return url

    // Не добавляем префикс повторно.
    if (url === prefix || url.startsWith(`${prefix}/`) || url.startsWith(`${prefix}?`) || url.startsWith(`${prefix}#`)) {
        return url
    }

    // Все root-relative и обычные относительные локальные URL направляем в тенанта.
    return `${prefix}/${url.replace(/^\/+/, '')}`
}

export async function apiRequest(url, method, payload = {}, options = {}) {
    const data = { ...payload }

    // Интеграционная авторизация — добавляем заголовок, только если данные доступны.
    const tenantId = window.Tenant?.id
    const tenantUserUuid = window.TenantUser?.uuid
    const integrationHeaders = {}

    if (tenantId != null && tenantUserUuid) {
        integrationHeaders['X-Integration-Auth'] = btoa(`${tenantId}:${tenantUserUuid}`)
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
    const headers = {
        ...(options.headers || {}),
        ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
        ...integrationHeaders,
    }

    return axios({
        ...options,
        method,
        url: resolveTenantUrl(url),
        data,
        headers,
    })
}
