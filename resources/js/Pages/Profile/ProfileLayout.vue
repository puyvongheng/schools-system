<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { 
    SettingOutlined,
    ArrowLeftOutlined
} from '@ant-design/icons-vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { theme } from 'ant-design-vue';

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
        <PageHeader :title="title || t('settings') || 'ការកំណត់'" :sub-title="subTitle || t('profile_settings_subtitle') || 'Manage your account settings and preferences'">
            <template #extra v-if="showBack">
                <Link :href="route('profile.edit')">
                    <a-button shape="round">
                        <template #icon><ArrowLeftOutlined /></template>
                        {{ t('back_to_profile') || 'ត្រលប់ក្រោយ' }}
                    </a-button>
                </Link>
            </template>
        </PageHeader>
        
        <Head :title="title || 'Profile Settings'" />

                <slot />
    </AuthenticatedLayout>
</template>

