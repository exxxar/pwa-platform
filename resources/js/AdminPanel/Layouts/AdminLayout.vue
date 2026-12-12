<template>
    <div class="admin-layout" :class="{ 'sidebar-collapsed': uiStore.sidebarCollapsed }">
        <Sidebar />
        <div class="admin-main">
            <Header />
            <main class="admin-content">
                <slot/>
            </main>
        </div>
    </div>
</template>

<script setup>
import { useUiStore } from '../stores/ui'
import Sidebar from '../components/Layout/Sidebar.vue'
import Header from '../components/Layout/Header.vue'

const uiStore = useUiStore()
</script>

<style scoped>
.admin-layout{--sidebar-width:264px;--sidebar-collapsed-width:82px;min-height:100vh;width:100%;background:#f4f6fb;color:#172033}
.admin-main{min-height:100vh;min-width:0;margin-left:var(--sidebar-width);display:flex;flex-direction:column;transition:margin-left .28s ease}
.sidebar-collapsed .admin-main{margin-left:var(--sidebar-collapsed-width)}
.admin-content{flex:1;min-width:0;padding:28px clamp(18px,3vw,40px) 40px;overflow-x:auto}
@media(max-width:768px){.admin-main,.sidebar-collapsed .admin-main{margin-left:0}.admin-content{padding:18px 14px 28px}}
@media(prefers-reduced-motion:reduce){.admin-main{transition:none}}
</style>
