
    <template>
        <button v-if="mobileOpen" class="sidebar-backdrop" type="button" aria-label="Закрыть меню" @click="closeMobileMenu" />
        <aside class="sidebar" :class="{ collapsed: uiStore.sidebarCollapsed, 'mobile-open': mobileOpen }">
            <div class="sidebar-header">
                <div class="brand-mark">A</div>
                <div v-if="!uiStore.sidebarCollapsed" class="brand-copy"><strong>Control Center</strong><span>Панель управления</span></div>
                <button class="mobile-close" type="button" @click="closeMobileMenu" aria-label="Закрыть меню">×</button>
            </div>
            <nav class="sidebar-nav">
                <div class="nav-section">
                    <div v-if="!uiStore.sidebarCollapsed" class="nav-section-title">Рабочая область</div>
                    <RouterLink :to="{ name: 'admin.dashboard' }" class="nav-item" :class="{ active: route.name === 'admin.dashboard' }" @click="closeMobileMenu">
                        <span class="nav-icon">▦</span><span v-if="!uiStore.sidebarCollapsed" class="nav-label">Главная</span>
                    </RouterLink>
                </div>

                <div v-if="hasAnyGlobalPermission" class="nav-section">
                    <div v-if="!uiStore.sidebarCollapsed" class="nav-section-title">Управление</div>
                    <RouterLink v-for="item in globalItems" v-show="authStore.hasPermission(item.permission)" :key="item.name" :to="{ name: item.name }" class="nav-item" :class="{ active: route.path.startsWith(item.path) }" @click="closeMobileMenu">
                        <span class="nav-icon">{{ item.icon }}</span><span v-if="!uiStore.sidebarCollapsed" class="nav-label">{{ item.label }}</span>
                    </RouterLink>
                </div>

                <div v-if="hasAnyTenantDataPermission" class="nav-section">
                    <div v-if="!uiStore.sidebarCollapsed" class="nav-section-title">Данные тенантов</div>
                    <RouterLink v-for="item in tenantItems" v-show="authStore.hasPermission(item.permission)" :key="item.name" :to="{ name: item.name }" class="nav-item" :class="{ active: route.path.startsWith(item.path) }" @click="closeMobileMenu">
                        <span class="nav-icon">{{ item.icon }}</span><span v-if="!uiStore.sidebarCollapsed" class="nav-label">{{ item.label }}</span>
                    </RouterLink>
                </div>

                <div v-if="authStore.hasPermission('reports.view')" class="nav-section">
                    <div v-if="!uiStore.sidebarCollapsed" class="nav-section-title">Аналитика</div>
                    <RouterLink :to="{ name: 'admin.reports.dashboard' }" class="nav-item" :class="{ active: route.path.startsWith('/admin/reports') }" @click="closeMobileMenu">
                        <span class="nav-icon">⌁</span><span v-if="!uiStore.sidebarCollapsed" class="nav-label">Отчёты</span>
                    </RouterLink>
                </div>
            </nav>
            <div class="sidebar-footer">
                <button class="collapse-btn" type="button" @click="uiStore.toggleSidebar()">
                    <span>{{ uiStore.sidebarCollapsed ? '⇥' : '⇤' }}</span><span v-if="!uiStore.sidebarCollapsed">Свернуть меню</span>
                </button>
            </div>
        </aside>
    </template>


<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { useUiStore } from '../../stores/ui'
import { useAuthStore } from '../../stores/auth'

const uiStore = useUiStore()
const authStore = useAuthStore()
const route = useRoute()
const mobileOpen = ref(false)

const globalItems = [
    { name:'admin.tenants.index', path:'/admin/tenants', permission:'tenants.view', label:'Тенанты', icon:'▤' },
    { name:'admin.admin-users.index', path:'/admin/admin-users', permission:'admin_users.view', label:'Администраторы', icon:'♙' },
    { name:'admin.roles.index', path:'/admin/roles', permission:'roles.view', label:'Роли', icon:'◈' },
    { name:'admin.permissions.index', path:'/admin/permissions', permission:'permissions.view', label:'Разрешения', icon:'⌑' },
    { name:'admin.settings.index', path:'/admin/settings', permission:'settings.view', label:'Настройки', icon:'⚙' },
    { name:'admin.taplink-settings', path:'/admin/taplink-settings', permission:'settings.view', label:'Настройки ТапЛинк', icon:'⚙' },
    { name:'admin.tenant-domains', path:'/admin/tenant-domains', permission:'settings.view', label:'Настройки Доменов', icon:'⚙' },
]
const tenantItems = [
    { name:'admin.tenant-users.index', path:'/admin/tenant-users', permission:'tenant_users.view', label:'Пользователи', icon:'♧' },
    { name:'admin.orders.index', path:'/admin/orders', permission:'orders.view', label:'Заказы', icon:'▣' },
    { name:'admin.products.index', path:'/admin/products', permission:'products.view', label:'Товары', icon:'⬡' },
    { name:'admin.transactions.index', path:'/admin/transactions', permission:'transactions.view', label:'Транзакции', icon:'⇄' },
    { name:'admin.dialogs.index', path:'/admin/dialogs', permission:'dialogs.view', label:'Диалоги', icon:'▤' },
    { name:'admin.cashback.index', path:'/admin/cashback', permission:'cashback.view', label:'Кэшбэк', icon:'✧' },
    { name:'admin.referrals.index', path:'/admin/referrals', permission:'referrals.view', label:'Рефералы', icon:'↗' },
]
const hasAnyGlobalPermission = computed(() => globalItems.some(item => authStore.hasPermission(item.permission)))
const hasAnyTenantDataPermission = computed(() => tenantItems.some(item => authStore.hasPermission(item.permission)))
const toggleMobileMenu = () => { mobileOpen.value = !mobileOpen.value }
const closeMobileMenu = () => { mobileOpen.value = false }
onMounted(() => window.addEventListener('admin:toggle-mobile-menu', toggleMobileMenu))
onUnmounted(() => window.removeEventListener('admin:toggle-mobile-menu', toggleMobileMenu))
</script>

<style scoped>
.sidebar-backdrop{display:none}.sidebar{position:fixed;inset:0 auto 0 0;z-index:1040;display:flex;flex-direction:column;width:264px;color:#e8ecf7;background:#151b2d;border-right:1px solid rgba(255,255,255,.07);transition:width .25s ease,transform .25s ease;overflow:hidden}
.sidebar.collapsed{width:82px}.sidebar-header{min-height:78px;display:flex;align-items:center;gap:12px;padding:16px 18px;border-bottom:1px solid rgba(255,255,255,.08)}
.brand-mark{width:40px;height:40px;flex:0 0 40px;display:grid;place-items:center;border-radius:13px;color:#fff;font-size:19px;font-weight:800;background:linear-gradient(140deg,#6577ee,#8a5ce6);box-shadow:0 7px 20px rgba(101,119,238,.28)}
.brand-copy{min-width:0;display:flex;flex-direction:column;gap:3px;white-space:nowrap}.brand-copy strong{font-size:14px;letter-spacing:.01em;color:#fff}.brand-copy span{font-size:11px;color:#8993ad}
.mobile-close{display:none;margin-left:auto;border:0;color:#aeb8d0;background:transparent;font-size:25px}.sidebar-nav{flex:1;overflow-y:auto;padding:18px 12px}.nav-section{margin-bottom:22px}
.nav-section-title{padding:0 12px 9px;color:#75809d;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.12em}
.nav-item{min-height:44px;display:flex;align-items:center;gap:13px;margin:3px 0;padding:0 12px;border:1px solid transparent;border-radius:10px;color:#aeb8d0;text-decoration:none;transition:.18s ease}
.nav-item:hover{color:#fff;background:rgba(255,255,255,.06)}.nav-item.active{color:#fff;border-color:rgba(122,139,255,.18);background:linear-gradient(100deg,rgba(101,119,238,.24),rgba(101,119,238,.08));box-shadow:inset 3px 0 #8290ff}
.nav-icon{width:25px;flex:0 0 25px;display:grid;place-items:center;color:#9daafc;font-size:19px}.nav-label{overflow:hidden;font-size:13px;font-weight:550;white-space:nowrap}
.sidebar.collapsed .sidebar-header{justify-content:center;padding-inline:10px}.sidebar.collapsed .nav-item{justify-content:center;padding-inline:0}.sidebar.collapsed .nav-section{margin-bottom:14px}
.sidebar-footer{padding:13px 12px 16px;border-top:1px solid rgba(255,255,255,.08)}.collapse-btn{width:100%;min-height:40px;display:flex;align-items:center;justify-content:center;gap:10px;border:1px solid rgba(255,255,255,.08);border-radius:9px;color:#aeb8d0;background:rgba(255,255,255,.04);cursor:pointer;font-size:12px}
.collapse-btn:hover{color:#fff;background:rgba(255,255,255,.09)}.sidebar-nav::-webkit-scrollbar{width:5px}.sidebar-nav::-webkit-scrollbar-thumb{border-radius:5px;background:rgba(255,255,255,.13)}
@media(max-width:768px){.sidebar{width:280px;max-width:86vw;transform:translateX(-105%);box-shadow:18px 0 45px rgba(12,18,35,.25)}.sidebar.collapsed{width:280px}.sidebar.mobile-open{transform:translateX(0)}.sidebar .mobile-close{display:block}.sidebar .brand-copy,.sidebar .nav-section-title,.sidebar .nav-label,.sidebar .collapse-btn span:last-child{display:initial!important}.sidebar .sidebar-header{justify-content:flex-start}.sidebar .nav-item{justify-content:flex-start;padding-inline:12px}.sidebar-backdrop{display:block;position:fixed;inset:0;z-index:1030;border:0;background:rgba(12,18,35,.48)}}
@media(prefers-reduced-motion:reduce){.sidebar,.nav-item{transition:none}}
</style>
