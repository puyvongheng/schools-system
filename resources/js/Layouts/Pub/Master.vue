<template>
    <div class="master-layout">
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
    .master-layout {
        display: flex;
        flex-direction: column;
        min-height: 100vh;
        background-color: #050505;
        /* Deep dark background */
    }

    .main-content {
        flex: 1;
        width: 100%;
        /* No padding-top needed if your Hero section handles the full height including nav */
    }
</style>