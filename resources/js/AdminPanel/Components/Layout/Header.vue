<template>
    <header class="header">
        <div class="header-left">
            <button class="mobile-menu-btn" type="button" @click="toggleMobileMenu" aria-label="Открыть меню">☰</button>
            <nav class="breadcrumbs" aria-label="Навигация">
                <template v-for="(crumb, index) in breadcrumbs" :key="`${crumb.label}-${index}`">
                    <RouterLink v-if="crumb.to" :to="crumb.to" class="breadcrumb-link">{{ crumb.label }}</RouterLink>
                    <span v-else class="breadcrumb-current">{{ crumb.label }}</span>
                    <span v-if="index < breadcrumbs.length - 1" class="breadcrumb-separator">/</span>
                </template>
            </nav>
        </div>
        <div class="header-right">
            <div ref="userMenuRef" class="user-menu">
                <button class="user-btn" type="button" @click="showUserMenu = !showUserMenu">
                    <span class="user-avatar">{{ userInitials }}</span>
                    <span class="user-info"><strong>{{
                            authStore.user?.name || 'Администратор'
                        }}</strong><small>{{ authStore.user?.email || '' }}</small></span>
                    <span class="dropdown-arrow">⌄</span>
                </button>
                <div v-if="showUserMenu" class="user-dropdown">
                    <div class="dropdown-heading"><strong>{{ authStore.user?.name || 'Администратор' }}</strong><small>{{
                            authStore.user?.email || ''
                        }}</small></div>
                    <RouterLink :to="{ name: 'admin.settings.index' }" class="dropdown-item"
                                @click="showUserMenu = false">Настройки
                    </RouterLink>
                    <button class="dropdown-item logout-item" type="button" @click="handleLogout">Выйти из системы
                    </button>
                </div>
            </div>
        </div>
    </header>
</template>

<script setup>
import {computed, onMounted, onUnmounted, ref} from 'vue'
import {useRoute, useRouter, RouterLink} from 'vue-router'
import {useAuthStore} from '../../stores/auth'

const authStore = useAuthStore()
const route = useRoute()
const router = useRouter()
const showUserMenu = ref(false)
const userMenuRef = ref(null)

const labels = {
    admin: 'Главная', tenants: 'Тенанты', 'admin-users': 'Администраторы',
    roles: 'Роли', permissions: 'Разрешения', settings: 'Настройки',
    'tenant-users': 'Пользователи', orders: 'Заказы', products: 'Товары',
    transactions: 'Транзакции', dialogs: 'Диалоги', cashback: 'Кэшбэк',
    referrals: 'Рефералы', reports: 'Отчёты',
}

const userInitials = computed(() => {
    const name = String(authStore.user?.name || 'Администратор').trim()
    const parts = name.split(/\s+/).filter(Boolean)
    return (parts.length > 1 ? parts[0][0] + parts[1][0] : name.slice(0, 2)).toUpperCase()
})

const breadcrumbs = computed(() => {
    const segments = route.path.split('/').filter(Boolean)
    const crumbs = [{label: 'Главная', to: {name: 'admin.dashboard'}}]
    let accumulated = '/admin'
    segments.slice(1).forEach((part, index, list) => {
        accumulated += `/${part}`
        const numeric = /^\d+$/.test(part)
        crumbs.push({
            label: numeric ? 'Просмотр' : (labels[part] || part),
            to: index === list.length - 1 ? null : {path: accumulated},
        })
    })
    if (segments.length <= 1) return [{label: 'Главная', to: null}]
    return crumbs
})

const toggleMobileMenu = () => window.dispatchEvent(new Event('admin:toggle-mobile-menu'))
const handleLogout = async () => {
    showUserMenu.value = false
    try {
        await authStore.logout()
        await router.replace({name: 'admin.login'})
    } catch (error) {
        console.error('Ошибка выхода:', error)
    }
}
const handleClickOutside = (event) => {
    if (userMenuRef.value && !userMenuRef.value.contains(event.target)) showUserMenu.value = false
}
onMounted(() => document.addEventListener('click', handleClickOutside))
onUnmounted(() => document.removeEventListener('click', handleClickOutside))
</script>


<style scoped>
.header {
    height: 70px;
    flex: 0 0 70px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    padding: 0 28px;
    background: rgba(255, 255, 255, .94);
    border-bottom: 1px solid #e8ebf3;
    position: sticky;
    top: 0;
    z-index: 100;
    backdrop-filter: blur(12px)
}

.header-left, .header-right, .breadcrumbs {
    display: flex;
    align-items: center;
    min-width: 0
}

.breadcrumbs {
    gap: 10px;
    flex-wrap: wrap;
    font-size: 13px
}

.breadcrumb-link {
    color: #7a849a;
    text-decoration: none
}

.breadcrumb-link:hover {
    color: #596be8
}

.breadcrumb-current {
    color: #202a40;
    font-weight: 650
}

.breadcrumb-separator {
    color: #c1c7d4
}

.mobile-menu-btn {
    display: none;
    width: 38px;
    height: 38px;
    margin-right: 12px;
    border: 1px solid #e6e9f1;
    border-radius: 10px;
    color: #29334b;
    background: #fff;
    font-size: 18px
}

.user-menu {
    position: relative
}

.user-btn {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 5px 8px;
    border: 0;
    border-radius: 12px;
    background: transparent;
    cursor: pointer;
    text-align: left
}

.user-btn:hover {
    background: #f5f6fb
}

.user-avatar {
    width: 39px;
    height: 39px;
    display: grid;
    place-items: center;
    border-radius: 12px;
    color: #fff;
    background: linear-gradient(140deg, #6577ee, #8a5ce6);
    font-size: 13px;
    font-weight: 750
}

.user-info {
    display: flex;
    flex-direction: column;
    gap: 3px
}

.user-info strong {
    color: #202a40;
    font-size: 12px
}

.user-info small {
    color: #8a93a7;
    font-size: 11px
}

.dropdown-arrow {
    color: #8790a4
}

.user-dropdown {
    position: absolute;
    top: calc(100% + 10px);
    right: 0;
    z-index: 120;
    width: 230px;
    padding: 8px;
    border: 1px solid #e9ecf3;
    border-radius: 13px;
    background: #fff;
    box-shadow: 0 16px 45px rgba(25, 35, 60, .14)
}

.dropdown-heading {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 10px;
    border-bottom: 1px solid #edf0f5;
    margin-bottom: 5px
}

.dropdown-heading strong {
    color: #202a40;
    font-size: 13px
}

.dropdown-heading small {
    color: #8992a5;
    font-size: 11px
}

.dropdown-item {
    width: 100%;
    display: block;
    padding: 10px;
    border: 0;
    border-radius: 8px;
    color: #46516a;
    background: transparent;
    text-decoration: none;
    text-align: left;
    font-size: 12px;
    cursor: pointer
}

.dropdown-item:hover {
    color: #5366e8;
    background: #f4f5ff
}

.logout-item {
    color: #d34d61
}

@media (max-width: 768px) {
    .header {
        height: 60px;
        flex-basis: 60px;
        padding: 0 14px
    }

    .mobile-menu-btn {
        display: block
    }

    .user-info, .dropdown-arrow {
        display: none
    }

    .breadcrumbs {
        font-size: 12px;
        gap: 7px
    }
}
</style>

