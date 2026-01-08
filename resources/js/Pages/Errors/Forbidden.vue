<template>
    <div class="flex flex-col items-center justify-center h-screen text-center px-4">
        <h1 class="text-9xl font-bold text-red-500 mb-4">403</h1>
        <h2 class="text-3xl font-semibold mb-2">Unauthorized</h2>
        <p class="text-gray-600 mb-6">
            You don’t have permission to access this page.
        </p>
        <inertia-link href="/dashboard"
            class="px-6 py-3 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition">
            Go to Dashboard
        </inertia-link>
    </div>
</template>

<script setup>
</script>

<style scoped>
    /* Optional: add a bit of custom styling */
</style>
