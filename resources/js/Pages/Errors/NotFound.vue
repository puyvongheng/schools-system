<template>
    <AuthenticatedLayout>
        <div class="flex flex-col items-center justify-center h-full text-center py-20">
            <h1 class="text-6xl font-bold mb-4">404</h1>
            <h2 class="text-2xl mb-6">Oops! Page Not Found</h2>
            <p class="mb-6">The page you are looking for does not exist.</p>
            <inertia-link href="/" class="btn btn-primary">
                Go Back Home
            </inertia-link>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
</script>

<style scoped>
/* Optional: styling for your 404 page */
</style>






