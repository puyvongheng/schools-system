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

        <div class="flex flex-col gap-6 w-full font-['Kantumruy_Pro']">
            
            <!-- 📢 General Notifications -->
            <div class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl dark:border dark:border-slate-800 overflow-hidden transition-all duration-300">
                <div class="px-8 py-6 border-b dark:border-slate-800 flex items-center justify-between">
                    <h3 class="text-lg font-black text-slate-900 dark:text-white m-0">
                        {{ t('general_notifications') || 'ការជូនដំណឹងទូទៅ' }}
                    </h3>
                    <BellOutlined class="text-xl text-slate-400" />
                </div>
                
                <div class="p-4 sm:p-8 space-y-4">
                    <!-- Telegram -->
                    <div class="flex items-center justify-between gap-4 p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800 transition-colors">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-xl bg-blue-500/10 text-blue-500 shrink-0">
                                <SendOutlined />
                            </div>
                            <div class="space-y-0.5">
                                <div class="text-sm font-black text-slate-900 dark:text-white">{{ t('telegram_notification') }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">{{ t('telegram_notification_desc') }}</div>
                            </div>
                        </div>
                        <a-switch v-model:checked="form.notify_telegram" @change="updateSetting('notify_telegram')" />
                    </div>

                    <!-- Email -->
                    <div class="flex items-center justify-between gap-4 p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800 transition-colors">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-xl bg-emerald-500/10 text-emerald-500 shrink-0">
                                <MailOutlined />
                            </div>
                            <div class="space-y-0.5">
                                <div class="text-sm font-black text-slate-900 dark:text-white">{{ t('email_notification') }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">{{ t('email_notification_desc') }}</div>
                            </div>
                        </div>
                        <a-switch v-model:checked="form.notify_email" @change="updateSetting('notify_email')" />
                    </div>

                    <!-- System -->
                    <div class="flex items-center justify-between gap-4 p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800 transition-colors">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-xl bg-amber-500/10 text-amber-500 shrink-0">
                                <AppstoreOutlined />
                            </div>
                            <div class="space-y-0.5">
                                <div class="text-sm font-black text-slate-900 dark:text-white">{{ t('system_notification') }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">{{ t('system_notification_desc') }}</div>
                            </div>
                        </div>
                        <a-switch v-model:checked="form.notify_system" @change="updateSetting('notify_system')" />
                    </div>
                </div>
            </div>

            <!-- 🛡️ Security Alerts -->
            <div class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl dark:border dark:border-slate-800 overflow-hidden transition-all duration-300">
                <div class="px-8 py-6 border-b dark:border-slate-800 flex items-center justify-between">
                    <h3 class="text-lg font-black text-slate-900 dark:text-white m-0">
                        {{ t('security_alerts') }}
                    </h3>
                    <SecurityScanOutlined class="text-xl text-slate-400" />
                </div>
                
                <div class="p-4 sm:p-8 space-y-4">
                    <!-- Login Email -->
                    <div class="flex items-center justify-between gap-4 p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800 transition-colors">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-xl bg-red-500/10 text-red-500 shrink-0">
                                <LockOutlined />
                            </div>
                            <div class="space-y-0.5">
                                <div class="text-sm font-black text-slate-900 dark:text-white">{{ t('login_alert_email') }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">ទទួលបានការជូនដំណឹងតាម Email រាល់ពេលមានការចូលប្រើប្រាស់ថ្មី។</div>
                            </div>
                        </div>
                        <a-switch v-model:checked="form.notify_login_email" @change="updateSetting('notify_login_email')" />
                    </div>

                    <!-- Login Telegram -->
                    <div class="flex items-center justify-between gap-4 p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800 transition-colors">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-xl bg-red-500/10 text-red-500 shrink-0">
                                <LockOutlined />
                            </div>
                            <div class="space-y-0.5">
                                <div class="text-sm font-black text-slate-900 dark:text-white">{{ t('login_alert_telegram') }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">ទទួលបានការជូនដំណឹងតាម Telegram រាល់ពេលមានការចូលប្រើប្រាស់ថ្មី។</div>
                            </div>
                        </div>
                        <a-switch v-model:checked="form.notify_login_telegram" @change="updateSetting('notify_login_telegram')" />
                    </div>

                    <!-- Login System -->
                    <div class="flex items-center justify-between gap-4 p-4 rounded-2xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800 transition-colors">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center text-xl bg-red-500/10 text-red-500 shrink-0">
                                <LockOutlined />
                            </div>
                            <div class="space-y-0.5">
                                <div class="text-sm font-black text-slate-900 dark:text-white">{{ t('login_alert_system') }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">ទទួលបានការជូនដំណឹងក្នុងប្រព័ន្ធរាល់ពេលមានការចូលប្រើប្រាស់ថ្មី។</div>
                            </div>
                        </div>
                        <a-switch v-model:checked="form.notify_login_system" @change="updateSetting('notify_login_system')" />
                    </div>
                </div>
            </div>
        </div>
    </ProfileLayout>
</template>

<style scoped>
</style>






