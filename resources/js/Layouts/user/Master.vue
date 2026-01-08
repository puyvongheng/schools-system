<template>
    <div>
        <Nav />
        <a-card class="master-layout no-space-card" :bordered="false">
            <main>
                <slot />
            </main>
        </a-card>
    </div>
</template>

<script setup>
    import Nav from './nav.vue'
</script>

<style scoped>
    .master-layout {
        display: flex;
        flex-direction: column;
        min-height: 100vh;
        border-radius: 0;
    }


</style>
