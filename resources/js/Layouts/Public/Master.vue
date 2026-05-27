<template>
    <div class="flex flex-col min-h-screen bg-white dark:bg-antdark transition-colors duration-300">
        <Nav :user="user" />
        <main class="flex-1 w-full">
            <slot />
        </main>
    </div>
</template>

<script setup>
    import Nav from './nav.vue'

    defineProps({
        user: Object,
    })
</script>






