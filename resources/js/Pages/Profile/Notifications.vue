<script setup>
import ProfileLayout from './ProfileLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { 
    BellOutlined, 
    MailOutlined, 
    SendOutlined, 
    AppstoreOutlined,
    SecurityScanOutlined,
    LockOutlined
} from '@ant-design/icons-vue';
import { message, theme } from 'ant-design-vue';

const { useToken } = theme;
const { token } = useToken();

const { t } = useI18n();

const props = defineProps({
    record: Object
});

const form = useForm({
    notify_telegram: props.record.notify_telegram ?? false,
    notify_email: props.record.notify_email ?? false,
    notify_system: props.record.notify_system ?? false,
    notify_login_email: props.record.notify_login_email ?? false,
    notify_login_telegram: props.record.notify_login_telegram ?? false,
    notify_login_system: props.record.notify_login_system ?? false,
});

const updateSetting = (key) => {
    form.patch(route('profile.notifications.update'), {
        preserveScroll: true,
        onSuccess: () => message.success(t('notification_updated')),
    });
};
</script>

<template>
    <ProfileLayout :title="t('notification_settings')" :subTitle="t('manage_notification_desc') || 'Choose how you want to be notified about important events'">
        <Head :title="t('notification_settings')" />

        <a-space direction="vertical" :size="24" style="width: 100%;">
            <!-- 📢 General Notifications -->
            <a-card :bordered="false" :title="t('general_notifications') || 'ការជូនដំណឹងទូទៅ'">
                <template #extra><BellOutlined /></template>
                
                <!-- Telegram -->
                <a-row justify="space-between" align="middle" style="padding: 12px 0;">
                    <a-col>
                        <a-space :size="16" align="center">
                            <a-avatar :size="40" :style="{ background: token.colorInfoBg, color: token.colorInfo, borderRadius: '12px' }" shape="square">
                                <template #icon><SendOutlined /></template>
                            </a-avatar>
                            <a-space direction="vertical" :size="0">
                                <a-typography-text strong>{{ t('telegram_notification') }}</a-typography-text>
                                <a-typography-text type="secondary" style="font-size: 13px;">{{ t('telegram_notification_desc') }}</a-typography-text>
                            </a-space>
                        </a-space>
                    </a-col>
                    <a-col>
                        <a-switch v-model:checked="form.notify_telegram" @change="updateSetting('notify_telegram')" />
                    </a-col>
                </a-row>

                <a-divider style="margin: 8px 0;" />

                <!-- Email -->
                <a-row justify="space-between" align="middle" style="padding: 12px 0;">
                    <a-col>
                        <a-space :size="16" align="center">
                            <a-avatar :size="40" :style="{ background: token.colorSuccessBg, color: token.colorSuccess, borderRadius: '12px' }" shape="square">
                                <template #icon><MailOutlined /></template>
                            </a-avatar>
                            <a-space direction="vertical" :size="0">
                                <a-typography-text strong>{{ t('email_notification') }}</a-typography-text>
                                <a-typography-text type="secondary" style="font-size: 13px;">{{ t('email_notification_desc') }}</a-typography-text>
                            </a-space>
                        </a-space>
                    </a-col>
                    <a-col>
                        <a-switch v-model:checked="form.notify_email" @change="updateSetting('notify_email')" />
                    </a-col>
                </a-row>

                <a-divider style="margin: 8px 0;" />

                <!-- System -->
                <a-row justify="space-between" align="middle" style="padding: 12px 0;">
                    <a-col>
                        <a-space :size="16" align="center">
                            <a-avatar :size="40" :style="{ background: token.colorWarningBg, color: token.colorWarning, borderRadius: '12px' }" shape="square">
                                <template #icon><AppstoreOutlined /></template>
                            </a-avatar>
                            <a-space direction="vertical" :size="0">
                                <a-typography-text strong>{{ t('system_notification') }}</a-typography-text>
                                <a-typography-text type="secondary" style="font-size: 13px;">{{ t('system_notification_desc') }}</a-typography-text>
                            </a-space>
                        </a-space>
                    </a-col>
                    <a-col>
                        <a-switch v-model:checked="form.notify_system" @change="updateSetting('notify_system')" />
                    </a-col>
                </a-row>
            </a-card>

            <!-- 🛡️ Security Alerts -->
            <a-card :bordered="false" :title="t('security_alerts')">
                <template #extra><SecurityScanOutlined /></template>
                
                <!-- Login Email -->
                <a-row justify="space-between" align="middle" style="padding: 12px 0;">
                    <a-col>
                        <a-space :size="16" align="center">
                            <a-avatar :size="40" :style="{ background: token.colorErrorBg, color: token.colorError, borderRadius: '12px' }" shape="square">
                                <template #icon><LockOutlined /></template>
                            </a-avatar>
                            <a-space direction="vertical" :size="0">
                                <a-typography-text strong>{{ t('login_alert_email') }}</a-typography-text>
                                <a-typography-text type="secondary" style="font-size: 13px;">ទទួលបានការជូនដំណឹងតាម Email រាល់ពេលមានការចូលប្រើប្រាស់ថ្មី។</a-typography-text>
                            </a-space>
                        </a-space>
                    </a-col>
                    <a-col>
                        <a-switch v-model:checked="form.notify_login_email" @change="updateSetting('notify_login_email')" />
                    </a-col>
                </a-row>

                <a-divider style="margin: 8px 0;" />

                <!-- Login Telegram -->
                <a-row justify="space-between" align="middle" style="padding: 12px 0;">
                    <a-col>
                        <a-space :size="16" align="center">
                            <a-avatar :size="40" :style="{ background: token.colorErrorBg, color: token.colorError, borderRadius: '12px' }" shape="square">
                                <template #icon><LockOutlined /></template>
                            </a-avatar>
                            <a-space direction="vertical" :size="0">
                                <a-typography-text strong>{{ t('login_alert_telegram') }}</a-typography-text>
                                <a-typography-text type="secondary" style="font-size: 13px;">ទទួលបានការជូនដំណឹងតាម Telegram រាល់ពេលមានការចូលប្រើប្រាស់ថ្មី។</a-typography-text>
                            </a-space>
                        </a-space>
                    </a-col>
                    <a-col>
                        <a-switch v-model:checked="form.notify_login_telegram" @change="updateSetting('notify_login_telegram')" />
                    </a-col>
                </a-row>

                <a-divider style="margin: 8px 0;" />

                <!-- Login System -->
                <a-row justify="space-between" align="middle" style="padding: 12px 0;">
                    <a-col>
                        <a-space :size="16" align="center">
                            <a-avatar :size="40" :style="{ background: token.colorErrorBg, color: token.colorError, borderRadius: '12px' }" shape="square">
                                <template #icon><LockOutlined /></template>
                            </a-avatar>
                            <a-space direction="vertical" :size="0">
                                <a-typography-text strong>{{ t('login_alert_system') }}</a-typography-text>
                                <a-typography-text type="secondary" style="font-size: 13px;">ទទួលបានការជូនដំណឹងក្នុងប្រព័ន្ធរាល់ពេលមានការចូលប្រើប្រាស់ថ្មី។</a-typography-text>
                            </a-space>
                        </a-space>
                    </a-col>
                    <a-col>
                        <a-switch v-model:checked="form.notify_login_system" @change="updateSetting('notify_login_system')" />
                    </a-col>
                </a-row>
            </a-card>
        </a-space>
    </ProfileLayout>
</template>
