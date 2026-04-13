<script setup>
import ProfileLayout from './ProfileLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import TelegramUsersForm from '@/Pages/Educational/UserInformation/telegram_usersForm.vue';
import { SendOutlined, InfoCircleOutlined, CheckCircleOutlined } from '@ant-design/icons-vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
const page = usePage();

const props = defineProps({
    record: Object
});

const userInfo = computed(() => props.record?.user_information);
const telegramUser = computed(() => props.record?.telegram_user);
</script>

<template>
    <ProfileLayout>
        <Head title="Telegram Sync" />

        <div class="telegram-page">
            <h2 class="page-title">
                <SendOutlined /> Telegram ID
            </h2>

            <!-- Status Card -->
            <a-card :bordered="false" class="settings-card mb-4">
                <div class="sync-status">
                    <div v-if="telegramUser" class="status-badge connected">
                        <CheckCircleOutlined /> ភ្ជាប់រួចហើយ (Connected)
                    </div>
                    <div v-else class="status-badge disconnected">
                         មិនទាន់ភ្ជាប់ (Not Connected)
                    </div>
                    
                    <div v-if="telegramUser" class="telegram-details mt-4">
                        <div class="detail-row">
                            <span class="label">Telegram ID:</span>
                            <span class="value">{{ telegramUser.telegram_id }}</span>
                        </div>
                        <div v-if="telegramUser.username" class="detail-row">
                            <span class="label">Username:</span>
                            <span class="value">@{{ telegramUser.username }}</span>
                        </div>
                    </div>
                </div>
            </a-card>

            <!-- Telegram Form -->
            <div class="telegram-form-wrapper">
                <a-alert
                    v-if="!telegramUser"
                    message="របៀបភ្ជាប់ Telegram (How to link)"
                    description="សូមស្វែងរកប៊្លូ (Bot) របស់យើងនៅលើ Telegram ហើយប្រើប្រាស់ Mini App ឬផ្តល់លេខទូរស័ព្ទរបស់អ្នកដើម្បីភ្ជាប់ដោយស្វ័យប្រវត្តិ។ ឬអ្នកអាចបញ្ចូលព័ត៌មានដោយដៃខាងក្រោម។"
                    type="info"
                    show-icon
                    class="mb-4"
                >
                    <template #icon><InfoCircleOutlined /></template>
                </a-alert>

                <TelegramUsersForm 
                    v-if="userInfo?.id"
                    :user-information-id="userInfo.id" 
                    mode="update"
                />
            </div>
        </div>
    </ProfileLayout>
</template>

<style scoped>
.telegram-page {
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

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border-radius: 10px;
    font-weight: 600;
    font-size: 15px;
}

.connected {
    background: #e6f7ff;
    color: #1890ff;
}

.disconnected {
    background: #fff1f0;
    color: #ff4d4f;
}

.telegram-details {
    padding: 16px;
    background: #f9f9f9;
    border-radius: 12px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px dashed #eee;
}

.detail-row:last-child {
    border-bottom: none;
}

.label {
    color: #666;
    font-weight: 500;
}

.value {
    color: #1a1a1a;
    font-family: monospace;
    font-size: 16px;
}

:deep(.ant-card-head-title) {
    font-weight: 600;
}
</style>
