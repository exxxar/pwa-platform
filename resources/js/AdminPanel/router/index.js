import { createRouter, createWebHashHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const routerBase = window.ADMIN_BASE_URL || '/admin-panel/'

// Страницы
const Login = () => import('../Pages/Auth/Login.vue')
const Dashboard = () => import('../Pages/Dashboard/Index.vue')

const TenantsIndex = () => import('../Pages/Tenants/Index.vue')
const TenantsCreate = () => import('../Pages/Tenants/Create.vue')
const TenantsShow = () => import('../Pages/Tenants/Show.vue')
const TenantsEdit = () => import('../Pages/Tenants/Edit.vue')

const AdminUsersIndex = () => import('../Pages/AdminUsers/Index.vue')
const AdminUsersCreate = () => import('../Pages/AdminUsers/Create.vue')
const AdminUsersEdit = () => import('../Pages/AdminUsers/Edit.vue')

const RolesIndex = () => import('../Pages/Roles/Index.vue')
const RolesCreate = () => import('../Pages/Roles/Create.vue')
const RolesEdit = () => import('../Pages/Roles/Edit.vue')

const PermissionsIndex = () => import('../Pages/Permissions/Index.vue')
const PermissionsCreate = () => import('../Pages/Permissions/Create.vue')
const PermissionsEdit = () => import('../Pages/Permissions/Edit.vue')
const SettingsIndex = () => import('../Pages/Settings/Index.vue')

const TenantUsersIndex = () => import('../Pages/TenantUsers/Index.vue')
const TenantUsersShow = () => import('../Pages/TenantUsers/Show.vue')
const TenantUsersEdit = () => import('../Pages/TenantUsers/Edit.vue')

const OrdersIndex = () => import('../Pages/Orders/Index.vue')
const OrdersShow = () => import('../Pages/Orders/Show.vue')

const ProductsIndex = () => import('../Pages/Products/Index.vue')
const ProductsCreate = () => import('../Pages/Products/Create.vue')
const ProductsEdit = () => import('../Pages/Products/Edit.vue')

const TransactionsIndex = () => import('../Pages/Transactions/Index.vue')
const TransactionsShow = () => import('../Pages/Transactions/Show.vue')

const DialogsIndex = () => import('../Pages/Dialogs/Index.vue')
const DialogsShow = () => import('../Pages/Dialogs/Show.vue')

const CashbackIndex = () => import('../Pages/Cashback/Index.vue')
const ReferralsIndex = () => import('../Pages/Referrals/Index.vue')
const ReferralsChain = () => import('../Pages/Referrals/Chain.vue')
const ReferralsStats = () => import('../Pages/Referrals/Stats.vue')

const ReportsDashboard = () => import('../Pages/Reports/Dashboard.vue')
const ReportsTenantStats = () => import('../Pages/Reports/TenantStats.vue')

const Forbidden = () => import('../Pages/Errors/403.vue')
const NotFound = () => import('../Pages/Errors/404.vue')

// Все маршруты находятся на одном уровне. Layout выбирается через meta.layout.
const routes = [
    { path: '/', redirect: '/admin' },
    { path: '/login', name: 'admin.login', component: Login, meta: { layout: 'auth', guest: true, title: 'Вход в систему' } },

    { path: '/admin', name: 'admin.dashboard', component: Dashboard, meta: { layout: 'admin', requiresAuth: true, title: 'Главная' } },

    {
        path: '/admin/taplink-settings',
        name: 'admin.taplink-settings',
        component: () => import('../Pages/TapLink/Settings.vue'),
        meta: {
            requiresAuth: true,
            title: 'Настройки Taplink',
            permission: 'tap_links.update',
            layout: 'admin',
        },
    },

    {
        path: '/admin/tenant-domains',
        name: 'admin.tenant-domains',
        component: () => import('../Pages/Tenants/TenantDomains.vue'),
        meta: {
            requiresAuth: true,
            title: 'Настройки доменных имен тенантов',
            permission: 'admin.tenants.edit',
            layout: 'admin',
        },
    },

    { path: '/admin/tenants', name: 'admin.tenants.index', component: TenantsIndex, meta: { layout: 'admin', requiresAuth: true, title: 'Тенанты', icon: 'building', permission: 'tenants.view' } },
    { path: '/admin/tenants/create', name: 'admin.tenants.create', component: TenantsCreate, meta: { layout: 'admin', requiresAuth: true, title: 'Создать тенанта', permission: 'tenants.create' } },
    { path: '/admin/tenants/:id', name: 'admin.tenants.show', component: TenantsShow, props: true, meta: { layout: 'admin', requiresAuth: true, title: 'Тенант', permission: 'tenants.view' } },
    { path: '/admin/tenants/:id/edit', name: 'admin.tenants.edit', component: TenantsEdit, props: true, meta: { layout: 'admin', requiresAuth: true, title: 'Редактировать тенанта', permission: 'tenants.update' } },

    { path: '/admin/admin-users', name: 'admin.admin-users.index', component: AdminUsersIndex, meta: { layout: 'admin', requiresAuth: true, title: 'Администраторы', icon: 'users', permission: 'admin_users.view' } },
    { path: '/admin/admin-users/create', name: 'admin.admin-users.create', component: AdminUsersCreate, meta: { layout: 'admin', requiresAuth: true, title: 'Создать администратора', permission: 'admin_users.create' } },
    { path: '/admin/admin-users/:id/edit', name: 'admin.admin-users.edit', component: AdminUsersEdit, props: true, meta: { layout: 'admin', requiresAuth: true, title: 'Редактировать администратора', permission: 'admin_users.update' } },

    { path: '/admin/roles', name: 'admin.roles.index', component: RolesIndex, meta: { layout: 'admin', requiresAuth: true, title: 'Роли', icon: 'shield', permission: 'roles.view' } },
    { path: '/admin/roles/create', name: 'admin.roles.create', component: RolesCreate, meta: { layout: 'admin', requiresAuth: true, title: 'Создать роль', permission: 'roles.create' } },
    { path: '/admin/roles/:id/edit', name: 'admin.roles.edit', component: RolesEdit, props: true, meta: { layout: 'admin', requiresAuth: true, title: 'Редактировать роль', permission: 'roles.update' } },

    { path: '/admin/permissions', name: 'admin.permissions.index', component: PermissionsIndex, meta: { layout: 'admin', requiresAuth: true, title: 'Разрешения', icon: 'key', permission: 'permissions.view' } },
    { path: '/admin/permissions/create', name: 'admin.permissions.create', component: PermissionsCreate, meta: { layout: 'admin', requiresAuth: true, title: 'Создать разрешение', permission: 'permissions.create' } },
    { path: '/admin/permissions/:id/edit', name: 'admin.permissions.edit', component: PermissionsEdit, props: true, meta: { layout: 'admin', requiresAuth: true, title: 'Редактировать разрешение', permission: 'permissions.update' } },

    { path: '/admin/settings', name: 'admin.settings.index', component: SettingsIndex, meta: { layout: 'admin', requiresAuth: true, title: 'Настройки', icon: 'settings', permission: 'settings.view' } },

    { path: '/admin/tenant-users', name: 'admin.tenant-users.index', component: TenantUsersIndex, meta: { layout: 'admin', requiresAuth: true, title: 'Пользователи', icon: 'user', permission: 'tenant_users.view' } },
    { path: '/admin/tenant-users/:id', name: 'admin.tenant-users.show', component: TenantUsersShow, props: true, meta: { layout: 'admin', requiresAuth: true, title: 'Пользователь', permission: 'tenant_users.view' } },
    { path: '/admin/tenant-users/:id/edit', name: 'admin.tenant-users.edit', component: TenantUsersEdit, props: true, meta: { layout: 'admin', requiresAuth: true, title: 'Редактировать пользователя', permission: 'tenant_users.update' } },

    { path: '/admin/orders', name: 'admin.orders.index', component: OrdersIndex, meta: { layout: 'admin', requiresAuth: true, title: 'Заказы', icon: 'shopping-cart', permission: 'orders.view' } },
    { path: '/admin/orders/:id', name: 'admin.orders.show', component: OrdersShow, props: true, meta: { layout: 'admin', requiresAuth: true, title: 'Заказ', permission: 'orders.view' } },

    { path: '/admin/products', name: 'admin.products.index', component: ProductsIndex, meta: { layout: 'admin', requiresAuth: true, title: 'Товары', icon: 'package', permission: 'products.view' } },
    { path: '/admin/products/create', name: 'admin.products.create', component: ProductsCreate, meta: { layout: 'admin', requiresAuth: true, title: 'Создать товар', permission: 'products.create' } },
    { path: '/admin/products/:id/edit', name: 'admin.products.edit', component: ProductsEdit, props: true, meta: { layout: 'admin', requiresAuth: true, title: 'Редактировать товар', permission: 'products.update' } },

    { path: '/admin/transactions', name: 'admin.transactions.index', component: TransactionsIndex, meta: { layout: 'admin', requiresAuth: true, title: 'Транзакции', icon: 'credit-card', permission: 'transactions.view' } },
    { path: '/admin/transactions/:id', name: 'admin.transactions.show', component: TransactionsShow, props: true, meta: { layout: 'admin', requiresAuth: true, title: 'Транзакция', permission: 'transactions.view' } },

    { path: '/admin/dialogs', name: 'admin.dialogs.index', component: DialogsIndex, meta: { layout: 'admin', requiresAuth: true, title: 'Диалоги', icon: 'message-circle', permission: 'dialogs.view' } },
    { path: '/admin/dialogs/:id', name: 'admin.dialogs.show', component: DialogsShow, props: true, meta: { layout: 'admin', requiresAuth: true, title: 'Диалог', permission: 'dialogs.view' } },

    { path: '/admin/cashback', name: 'admin.cashback.index', component: CashbackIndex, meta: { layout: 'admin', requiresAuth: true, title: 'Кэшбэк', icon: 'gift', permission: 'cashback.view' } },
    { path: '/admin/referrals', name: 'admin.referrals.index', component: ReferralsIndex, meta: { layout: 'admin', requiresAuth: true, title: 'Рефералы', icon: 'users', permission: 'referrals.view' } },
    { path: '/admin/referrals/chain/:userId', name: 'admin.referrals.chain', component: ReferralsChain, props: true, meta: { layout: 'admin', requiresAuth: true, title: 'Цепочка рефералов', permission: 'referrals.view' } },
    { path: '/admin/referrals/stats', name: 'admin.referrals.stats', component: ReferralsStats, meta: { layout: 'admin', requiresAuth: true, title: 'Статистика рефералов', permission: 'referrals.view' } },

    { path: '/admin/reports/dashboard', name: 'admin.reports.dashboard', component: ReportsDashboard, meta: { layout: 'admin', requiresAuth: true, title: 'Отчёты', icon: 'bar-chart', permission: 'reports.view' } },
    { path: '/admin/reports/tenant/:tenantId', name: 'admin.reports.tenant-stats', component: ReportsTenantStats, props: true, meta: { layout: 'admin', requiresAuth: true, title: 'Статистика тенанта', permission: 'reports.view' } },

    { path: '/admin/403', name: 'admin.forbidden', component: Forbidden, meta: { layout: 'admin', requiresAuth: true, title: 'Доступ запрещён', allowWithoutPermission: true } },
    { path: '/:pathMatch(.*)*', name: 'admin.not-found', component: NotFound, meta: { layout: 'auth', title: 'Страница не найдена' } },
]

const router = createRouter({
    history: createWebHashHistory(routerBase),
    routes,
    scrollBehavior(to, from, savedPosition) {
        return savedPosition || { top: 0, left: 0 }
    },
})

/*
router.beforeEach(async (to) => {
    document.title = `${to.meta.title || 'Админ-панель'} | Админ-панель`
    const authStore = useAuthStore()

    if (to.meta.requiresAuth || to.meta.guest) {
        try {
            await authStore.fetchUser()
        } catch (error) {
            console.error('Не удалось проверить сессию администратора:', error)
            window.dispatchEvent(new CustomEvent('admin:auth-check-error', { detail: error }))
            return false
        }
    }

    if (to.meta.requiresAuth && !authStore.isAuthenticated) {
        return { name: 'admin.login', query: { redirect: to.fullPath }, replace: true }
    }

    if (to.meta.guest && authStore.isAuthenticated) {
        const redirect = typeof to.query.redirect === 'string' ? to.query.redirect : ''
        const safeRedirect = redirect.startsWith('/') && !redirect.startsWith('//') ? redirect : ''
        return safeRedirect || { name: 'admin.dashboard' }
    }

    if (to.meta.permission && to.meta.requiresAuth && !to.meta.allowWithoutPermission) {
        if (!authStore.hasPermission(to.meta.permission)) {
            return { name: 'admin.forbidden', query: { from: to.fullPath }, replace: true }
        }
    }

    if (to.meta.role && to.meta.requiresAuth && !authStore.hasRole(to.meta.role)) {
        return { name: 'admin.forbidden', replace: true }
    }

    return true
})
*/

router.onError((error, to) => {
    console.error(`Ошибка загрузки маршрута ${to?.fullPath || ''}:`, error)
    window.dispatchEvent(new CustomEvent('admin:route-error', { detail: { error, to } }))
})

export default router
