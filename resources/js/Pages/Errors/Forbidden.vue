<template>
    <div class="flex flex-col items-center justify-center h-screen text-center px-4">
        <h1 class="text-9xl font-bold text-red-500 mb-4">403</h1>
        <h2 class="text-3xl font-semibold mb-2 text-gray-800">
            {{ message || 'គ្មានសិទ្ធិចូលប្រើប្រាស់ (Unauthorized)' }}
        </h2>
        <p class="text-gray-600 mb-6">
            {{ message ? 'តំណភ្ជាប់នេះមិនត្រឹមត្រូវ ឬបានផុតកំណត់ហើយ។' : 'អ្នកមិនមានសិទ្ធិក្នុងការចូលមើលទំព័រនេះទេ។ (You don’t have permission to access this page.)' }}
        </p>
        <Link href="/"
            class="px-6 py-3 bg-red-600 text-white font-bold rounded-lg hover:bg-red-700 transition shadow-lg">
            ត្រឡប់ទៅទំព័រដើម (Go to Home)
        </Link>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'

defineProps({
    message: String
})
</script>

<style scoped>
    /* Optional: add a bit of custom styling */
</style>






