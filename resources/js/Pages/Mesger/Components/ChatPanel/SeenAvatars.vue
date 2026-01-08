<template>
    <a-avatar-group :max-count="4" max-style="background-color: #f0f0f0; color:#333; font-size:12px;" size="small">
        <a-tooltip v-for="u in seenList" :key="u.id" :title="u.name" placement="top">
            <a-avatar :src="u.avatar" :style="{
                width: '20px',
                height: '20px',
                border: '1px solid #fff',
                boxShadow: '0 0 4px rgba(0,0,0,0.15)'
            }" />
        </a-tooltip>
    </a-avatar-group>
</template>

<script setup>
    defineProps({
        seenList: Array
    });
</script>
