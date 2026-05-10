<script setup>
    defineProps({
        subjects: { type: Array, required: true }
    })
</script>

<template>
    <a-typography-text>
        មុខវិជ្ជា
        <blockquote v-for="s in subjects" :key="s.id" class="border-l-4 pl-3 mb-2 text-gray-700">
            {{ s.name }}
        </blockquote>
    </a-typography-text>
</template>






