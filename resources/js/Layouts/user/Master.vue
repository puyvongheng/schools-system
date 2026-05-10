<template>
    <div class="min-h-screen bg-gray-50 dark:bg-antdark">
        <Nav />
        <main class="w-full">
            <slot />
        </main>
    </div>
</template>

<script setup>
    import Nav from './nav.vue'
</script>






