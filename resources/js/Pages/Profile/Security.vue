<script setup>
import ProfileLayout from './ProfileLayout.vue';
import { Head } from '@inertiajs/vue3';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import { LockOutlined, SecurityScanOutlined } from '@ant-design/icons-vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({
    record: Object
});
</script>

<template>
    <ProfileLayout>
        <Head title="Security Settings" />

        <div class="security-page">
            <h2 class="page-title">
                <SecurityScanOutlined /> {{ t('security') || 'សុវត្ថិភាព (Security)' }}
            </h2>
            
            <a-card :bordered="false" class="settings-card mb-4" title="ប្តូរពាក្យសម្ងាត់ (Change Password)">
                <template #extra><LockOutlined /></template>
                <UpdatePasswordForm class="max-w-xl" />
            </a-card>

            <a-card :bordered="false" class="settings-card delete-card" title="លុបគណនី (Danger Zone)">
                <DeleteUserForm class="max-w-xl" />
            </a-card>
        </div>
    </ProfileLayout>
</template>

<style scoped>
.security-page {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.page-title {
    margin-bottom: 24px;
    font-size: 24px;
    font-weight: 700;
    color: #1a1a1a;
    display: flex;
    align-items: center;
    gap: 10px;
}

.settings-card {
    border-radius: 16px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
}

.delete-card {
    border-top: 4px solid #ff4d4f;
}

:deep(.ant-card-head-title) {
    font-weight: 600;
    font-size: 18px;
}
</style>
