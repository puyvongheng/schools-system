<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
const props = defineProps({
    title: String,
    subTitle: String,
});
</script>

<template>
        <PageHeader :title="title || t('profile') || 'profile'" :sub-title="subTitle || t('profile_settings_subtitle') || 'Manage your account settings and preferences'">
            <template #extra>
            </template>
        </PageHeader>
        
             <slot />
</template>







