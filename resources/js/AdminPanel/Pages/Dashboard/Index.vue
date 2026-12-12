<template>
    <section class="dashboard">
        <header class="page-heading">
            <div>
                <div class="eyebrow">ОБЗОР ПЛАТФОРМЫ</div>
                <h1>Главная</h1>
                <p>Ключевые показатели и состояние системы</p>
            </div>
            <div class="heading-meta">
                <span class="status-dot"></span>
                <span>Панель управления</span>
            </div>
        </header>

        <div class="stats-grid">
            <article class="stat-card">
                <div class="stat-topline"><span class="stat-icon icon-violet"><i class="fas fa-buildings"></i></span><span class="stat-caption">ОРГАНИЗАЦИИ</span></div>
                <div class="stat-value">{{ number(stats.tenants?.total) }}</div>
                <div class="stat-foot"><span class="positive-dot"></span>{{ number(stats.tenants?.active) }} активных</div>
            </article>
            <article class="stat-card">
                <div class="stat-topline"><span class="stat-icon icon-blue"><i class="fas fa-people"></i></span><span class="stat-caption">ПОЛЬЗОВАТЕЛИ</span></div>
                <div class="stat-value">{{ number(stats.users?.total) }}</div>
                <div class="stat-foot"><span>{{ number(stats.users?.active) }} активных</span><span class="foot-divider">/</span><span class="vip-label">{{ number(stats.users?.vip) }} VIP</span></div>
            </article>
            <article class="stat-card">
                <div class="stat-topline"><span class="stat-icon icon-cyan"><i class="fas fa-bag-check"></i></span><span class="stat-caption">ЗАКАЗЫ</span></div>
                <div class="stat-value">{{ number(stats.orders?.total) }}</div>
                <div class="stat-foot"><span>{{ number(stats.orders?.today) }} сегодня</span><span class="foot-divider">/</span><span class="positive-text">{{ number(stats.orders?.paid) }} оплачено</span></div>
            </article>
            <article class="stat-card stat-card-revenue">
                <div class="stat-topline"><span class="stat-icon icon-green"><i class="fas fa-wallet2"></i></span><span class="stat-caption">ОБОРОТ</span></div>
                <div class="stat-value">{{ formatCurrency(stats.revenue?.total || 0) }}</div>
                <div class="stat-foot"><span>{{ formatCurrency(stats.revenue?.today || 0) }} сегодня</span><span class="foot-divider">/</span><span>{{ formatCurrency(stats.revenue?.month || 0) }} за месяц</span></div>
            </article>
        </div>

        <div class="content-grid">
            <section class="panel tenants-panel">
                <div class="panel-heading">
                    <div><div class="panel-kicker">ФИНАНСОВАЯ АКТИВНОСТЬ</div><h2>Топ организаций</h2><p>Рейтинг по объёму выручки</p></div>
                    <select v-model="topTenantsPeriod" class="period-select" @change="loadTopTenants">
                        <option value="month">За месяц</option><option value="year">За год</option><option value="all">За всё время</option>
                    </select>
                </div>

                <div v-if="loadingTopTenants" class="state-block"><span class="spinner"></span><span>Загружаем данные…</span></div>
                <div v-else-if="topTenants.length === 0" class="state-block empty-state"><i class="fas fa-bar-chart-line"></i><span>Пока нет данных для отображения</span></div>
                <div v-else class="tenant-list">
                    <div v-for="(tenant, index) in topTenants" :key="tenant.tenant_id" class="tenant-row">
                        <div class="tenant-rank" :class="{ 'rank-top': index < 3 }">{{ String(index + 1).padStart(2, '0') }}</div>
                        <div class="tenant-main"><div class="tenant-name">{{ tenant.tenant_name }}</div><div class="progress-track"><div class="progress-value" :style="{ width: getBarWidth(tenant.total_revenue) + '%' }"></div></div></div>
                        <div class="tenant-revenue">{{ formatCurrency(tenant.total_revenue) }}</div>
                    </div>
                </div>
            </section>

            <section class="panel actions-panel">
                <div class="panel-heading"><div><div class="panel-kicker">БЫСТРЫЙ ДОСТУП</div><h2>Действия</h2><p>Часто используемые разделы</p></div></div>
                <div class="action-list">
                    <router-link v-if="authStore.hasPermission('tenants.create')" :to="{ name: 'admin.tenants.create' }" class="action-link"><span class="action-icon icon-violet"><i class="fas fa-plus-lg"></i></span><span><b>Создать организацию</b><small>Подключить нового тенанта</small></span><i class="fas fa-arrow-up-right action-arrow"></i></router-link>
                    <router-link v-if="authStore.hasPermission('admin_users.create')" :to="{ name: 'admin.admin-users.create' }" class="action-link"><span class="action-icon icon-blue"><i class="fas fa-person-plus"></i></span><span><b>Добавить администратора</b><small>Выдать доступ сотруднику</small></span><i class="fas fa-arrow-up-right action-arrow"></i></router-link>
                    <router-link v-if="authStore.hasPermission('reports.view')" :to="{ name: 'admin.reports.dashboard' }" class="action-link"><span class="action-icon icon-green"><i class="fas fa-graph-up-arrow"></i></span><span><b>Открыть отчёты</b><small>Аналитика и показатели</small></span><i class="fas fa-arrow-up-right action-arrow"></i></router-link>
                    <div v-if="!hasQuickActions" class="no-actions">Нет доступных быстрых действий</div>
                </div>
            </section>
        </div>

        <div v-if="loadingStats" class="refresh-note"><span class="spinner spinner-small"></span>Обновляем показатели…</div>
    </section>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useApi } from '../../composables/useApi'
import { useAuthStore } from '../../stores/auth'
import { useNotifications } from '../../composables/useNotifications'

const api = useApi()
const authStore = useAuthStore()
const notifications = useNotifications()
const stats = ref({})
const topTenants = ref([])
const topTenantsPeriod = ref('month')
const loadingStats = ref(false)
const loadingTopTenants = ref(false)
const hasQuickActions = computed(() => authStore.hasPermission('tenants.create') || authStore.hasPermission('admin_users.create') || authStore.hasPermission('reports.view'))

const number = value => new Intl.NumberFormat('ru-RU').format(Number(value || 0))
const formatCurrency = value => new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB', minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(Number(value || 0))

const loadStats = async () => {
    loadingStats.value = true
    try {
        const response = await api.get('/reports/dashboard')
        stats.value = response?.data ?? response ?? {}
    } catch (error) {
        console.error('Ошибка загрузки статистики:', error)
        notifications.error('Не удалось загрузить статистику')
    } finally { loadingStats.value = false }
}

const loadTopTenants = async () => {
    loadingTopTenants.value = true
    try {
        const response = await api.get('/reports/top-tenants', { period: topTenantsPeriod.value, limit: 10 })
        topTenants.value = response?.data ?? response ?? []
    } catch (error) {
        console.error('Ошибка загрузки рейтинга организаций:', error)
        notifications.error('Не удалось загрузить рейтинг организаций')
    } finally { loadingTopTenants.value = false }
}

const getBarWidth = value => {
    const maxValue = Math.max(0, ...topTenants.value.map(item => Number(item.total_revenue || 0)))
    return maxValue > 0 ? Math.max(0, Math.min(100, Number(value || 0) / maxValue * 100)) : 0
}

onMounted(() => { loadStats(); loadTopTenants() })
</script>

<style scoped>
.dashboard { max-width: 1500px; margin: 0 auto; color: #172033; }
.page-heading { display:flex; align-items:flex-end; justify-content:space-between; gap:20px; margin-bottom:28px; }
.eyebrow,.panel-kicker { color:#8791a5; font-size:10px; font-weight:800; letter-spacing:.13em; margin-bottom:8px; }
.page-heading h1 { margin:0; font-size:clamp(27px,3vw,34px); line-height:1.15; font-weight:750; letter-spacing:-.04em; color:#172033; }
.page-heading p,.panel-heading p { margin:7px 0 0; color:#8993a6; font-size:13px; }
.heading-meta { display:flex; align-items:center; gap:9px; color:#778298; font-size:12px; padding:9px 13px; background:#fff; border:1px solid #e9edf5; border-radius:30px; box-shadow:0 3px 12px rgba(27,39,70,.03); }
.status-dot,.positive-dot { width:7px; height:7px; border-radius:50%; background:#20bf83; box-shadow:0 0 0 4px rgba(32,191,131,.11); }
.stats-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:16px; margin-bottom:20px; }
.stat-card,.panel { background:#fff; border:1px solid #e9edf5; border-radius:17px; box-shadow:0 5px 22px rgba(28,42,76,.035); }
.stat-card { min-width:0; padding:20px 21px 18px; transition:transform .2s ease,box-shadow .2s ease; }
.stat-card:hover { transform:translateY(-3px); box-shadow:0 12px 28px rgba(28,42,76,.075); }
.stat-topline { display:flex; align-items:center; justify-content:space-between; gap:10px; margin-bottom:18px; }
.stat-icon,.action-icon { width:39px; height:39px; flex:0 0 39px; display:grid; place-items:center; border-radius:12px; font-size:17px; }
.icon-violet { color:#7259d8; background:#f0edff; }.icon-blue { color:#3979df; background:#eaf2ff; }.icon-cyan { color:#139bb4; background:#e6f8fb; }.icon-green { color:#159b70; background:#e7f8f1; }
.stat-caption { color:#9aa3b4; font-size:9px; font-weight:800; letter-spacing:.12em; }
.stat-value { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; color:#182238; font-size:clamp(25px,2.4vw,31px); font-weight:750; letter-spacing:-.045em; line-height:1.2; }
.stat-foot { display:flex; align-items:center; flex-wrap:wrap; gap:7px; margin-top:11px; color:#8791a4; font-size:11px; }
.foot-divider { color:#d5dae4; }.vip-label { color:#c58b35; }.positive-text { color:#159b70; }.positive-dot { width:6px; height:6px; box-shadow:none; }
.content-grid { display:grid; grid-template-columns:minmax(0,1.55fr) minmax(300px,.85fr); gap:18px; align-items:start; }
.panel { padding:23px; min-width:0; }.panel-heading { display:flex; justify-content:space-between; align-items:flex-start; gap:16px; margin-bottom:22px; }.panel-heading h2 { margin:0; color:#1b263b; font-size:18px; font-weight:720; letter-spacing:-.025em; }
.panel-heading p { font-size:12px; }.period-select { max-width:145px; padding:9px 30px 9px 12px; border:1px solid #e7ebf3; border-radius:10px; outline:none; background:#fbfcfe; color:#59657b; font:inherit; font-size:11px; cursor:pointer; }.period-select:focus { border-color:#8c7ae8; box-shadow:0 0 0 3px rgba(114,89,216,.1); }
.tenant-list { display:flex; flex-direction:column; }.tenant-row { display:flex; align-items:center; gap:13px; padding:13px 0; border-top:1px solid #f0f2f7; }.tenant-row:first-child { border-top:0; padding-top:0; }.tenant-rank { width:31px; height:31px; flex:0 0 31px; display:grid; place-items:center; border-radius:9px; background:#f3f5f9; color:#8791a5; font-size:10px; font-weight:800; }.tenant-rank.rank-top { background:#efedff; color:#7058d5; }.tenant-main { min-width:0; flex:1; }.tenant-name { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; margin-bottom:8px; color:#364157; font-size:12px; font-weight:650; }.progress-track { height:5px; overflow:hidden; border-radius:8px; background:#f0f2f7; }.progress-value { height:100%; border-radius:8px; background:linear-gradient(90deg,#7865df,#9c8bf0); transition:width .35s ease; }.tenant-revenue { min-width:110px; text-align:right; color:#26334a; font-size:12px; font-weight:700; }
.action-list { display:flex; flex-direction:column; }.action-link { display:flex; align-items:center; gap:12px; padding:14px 0; color:inherit; text-decoration:none; border-top:1px solid #f0f2f7; transition:transform .18s ease; }.action-link:first-child { border-top:0; padding-top:0; }.action-link:hover { transform:translateX(3px); }.action-link>span:nth-child(2) { min-width:0; flex:1; }.action-link b,.action-link small { display:block; }.action-link b { color:#344057; font-size:12px; font-weight:700; }.action-link small { margin-top:4px; color:#98a1b1; font-size:10px; }.action-arrow { color:#aab2c0; font-size:13px; }.no-actions { padding:22px 0; color:#9aa3b4; font-size:12px; }
.state-block { min-height:160px; display:flex; align-items:center; justify-content:center; gap:11px; color:#929bad; font-size:12px; }.empty-state { flex-direction:column; gap:8px; }.empty-state i { font-size:27px; color:#bdc5d3; }.spinner { width:19px; height:19px; border:2px solid #e8eaf2; border-top-color:#7865df; border-radius:50%; animation:spin .7s linear infinite; }.spinner-small { width:13px; height:13px; }.refresh-note { display:flex; align-items:center; gap:8px; margin-top:14px; color:#929bad; font-size:11px; }
@keyframes spin { to { transform:rotate(360deg); } }
@media(max-width:1100px) { .stats-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }.content-grid { grid-template-columns:1fr; } }
@media(max-width:600px) { .page-heading { align-items:flex-start; flex-direction:column; margin-bottom:20px; }.heading-meta { display:none; }.stats-grid { gap:10px; }.stat-card { padding:15px; border-radius:14px; }.stat-topline { margin-bottom:13px; }.stat-icon { width:34px; height:34px; flex-basis:34px; }.stat-caption { font-size:8px; }.stat-value { font-size:24px; }.stat-foot { font-size:10px; gap:5px; }.panel { padding:17px; border-radius:14px; }.panel-heading { flex-direction:column; }.period-select { max-width:none; width:100%; }.tenant-row { gap:9px; }.tenant-revenue { min-width:90px; font-size:11px; } }
@media(prefers-reduced-motion:reduce) { *,*::before,*::after { animation-duration:.01ms!important; transition-duration:.01ms!important; } }
</style>
