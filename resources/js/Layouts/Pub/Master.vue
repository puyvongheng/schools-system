<template>
   <div class="master-layout app-layout-container">
        <Nav :user="user" />

        <!-- Added padding-top to prevent content from hiding behind fixed nav -->
        <main class="main-content">
            <slot />
        </main>
    </div>
</template>

<script setup>
    import { theme } from 'ant-design-vue'
    import Nav from './nav.vue'

    const props = defineProps({
        user: Object,
    })

    const { useToken } = theme
    const { token } = useToken()
</script>

<style scoped>

    body {
        font-family: 'Kantumruy Pro', 'Noto Sans Khmer', 'Moul', 'Khmer OS', sans-serif;
    }

   .app-layout-container {
        background-color: v-bind("token.colorBgContainer") !important;
        color: v-bind('token.colorText') !important;
        min-height: 100vh;
        background-size: 400% 400%;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    .master-layout {
        display: flex;
        flex-direction: column;
        min-height: 100vh;
        /* Deep dark background */
    }

    .main-content {
        flex: 1;
        width: 100%;
        /* No padding-top needed if your Hero section handles the full height including nav */
    }
</style>