<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import { usePage } from '@inertiajs/vue3';

import { useI18n } from 'vue-i18n';
import { theme } from 'ant-design-vue';
import BtnBack from '@/Pages/components/buttons/BtnBack.vue';

const { useToken } = theme;
const { token } = useToken();

const props = defineProps({
    title: String,
    subTitle: String,
    showBack: {
        type: Boolean,
        default: true
    }
});

const { t } = useI18n();
const page = usePage();
</script>

<template>
    <AuthenticatedLayout :headerTitle="title || t('settings') || 'ការកំណត់'">
        <PageHeader :title="title || t('profile') || 'profile'" :sub-title="subTitle || t('profile_settings_subtitle') || 'Manage your account settings and preferences'">
            <template #extra v-if="showBack">
                <BtnBack route-name="profile.edit" :text="t('back_to_profile') || 'ត្រលប់ក្រោយ'" />
            </template>
        </PageHeader>
             <slot />
    </AuthenticatedLayout>
</template>







