<script setup>
import ProfileLayout from './ProfileLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import SessionManagement from './Partials/SessionManagement.vue';
import { 
    LockOutlined, 
    SecurityScanOutlined, 
    HistoryOutlined, 
    WarningOutlined 
} from '@ant-design/icons-vue';

const { t } = useI18n();
const activeKey = ref('auth');

const props = defineProps({
    record: Object,
    sessions: Array
});
</script>

<template>
    <ProfileLayout>
        <Head title="Security Settings" />

        <div class="security-page">
            <a-tabs v-model:activeKey="activeKey" type="line" size="large" class="security-tabs">
                <!-- 🔐 Authentication Tab -->
                <a-tab-pane key="auth">
                    <template #tab>
                        <span><LockOutlined />{{ t('authentication') || 'ការផ្ទៀងផ្ទាត់' }}</span>
                    </template>
                    
                    <a-card :bordered="false" class="settings-card shadow-sm" title="ប្តូរពាក្យសម្ងាត់ (Change Password)">
                        <template #extra><LockOutlined /></template>
                        <UpdatePasswordForm class="max-w-xl" />
                    </a-card>
                </a-tab-pane>

                <!-- 💻 Device Sessions Tab -->
                <a-tab-pane key="sessions">
                    <template #tab>
                        <span><HistoryOutlined />{{ t('active_sessions') || 'វគ្គសកម្ម' }}</span>
                    </template>
                    
                    <a-card :bordered="false" class="settings-card shadow-sm">
                        <SessionManagement :initial-sessions="sessions" />
                    </a-card>
                </a-tab-pane>

                <!-- ⚠️ Danger Zone Tab -->
                <a-tab-pane key="danger">
                    <template #tab>
                        <span class="text-red-500"><WarningOutlined />{{ t('danger_zone') || 'តំបន់គ្រោះថ្នាក់' }}</span>
                    </template>
                    
                    <a-card :bordered="false" class="settings-card delete-card shadow-sm" title="លុបគណនី (Delete Account)">
                        <div class="mb-4">
                            <a-alert
                                message="Action is permanent"
                                description="Once you delete your account, there is no going back. Please be certain."
                                type="error"
                                show-icon
                            />
                        </div>
                        <DeleteUserForm class="max-w-xl" />
                    </a-card>
                </a-tab-pane>
            </a-tabs>
        </div>
    </ProfileLayout>
</template>

<style scoped>
.security-page {
    padding: 4px;
}

.security-tabs :deep(.ant-tabs-nav) {
    margin-bottom: 24px;
    background: transparent;
}

.settings-card {
    border-radius: 20px;
    overflow: hidden;
}

.delete-card {
    border-top: 4px solid #ff4d4f;
}

:deep(.ant-card-head-title) {
    font-weight: 700;
    font-size: 18px;
    color: #1a1a1a;
}

:deep(.ant-tabs-tab) {
    font-weight: 600;
    font-size: 16px;
    transition: all 0.3s;
}

:deep(.ant-tabs-tab-active .ant-tabs-tab-btn) {
    color: #1890ff !important;
}

@media (max-width: 768px) {
    .security-tabs :deep(.ant-tabs-tab) {
        margin: 0 12px 0 0 !important;
        padding: 12px 0 !important;
    }
}
</style>

