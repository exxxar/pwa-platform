<template>
    <Layout>
        <template #default>
            <router-view v-slot="{ Component }">
                <transition name="page-fade" mode="out-in">
                    <component :is="Component" />
                </transition>
            </router-view>
        </template>
    </Layout>
</template>
<script>
import Layout from "@/AdminPanel/Layouts/AdminLayout.vue";


export default {
    name: "App",

    components: {
        Layout,

    },
}
</script>

<style>
.page-fade-enter-active,
.page-fade-leave-active {
    transition: opacity 0.2s ease;
}
.page-fade-enter-from,
.page-fade-leave-to {
    opacity: 0;
}
</style>
