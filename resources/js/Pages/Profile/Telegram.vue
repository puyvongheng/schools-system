<script setup>
import ProfileLayout from './ProfileLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import TelegramUsersForm from '@/Pages/Educational/UserInformation/telegram_usersForm.vue';
import { 
    SendOutlined, 
    InfoCircleOutlined, 
    CheckCircleOutlined,
    CloseCircleOutlined,
    UserOutlined,
    IdcardOutlined,
    LinkOutlined
} from '@ant-design/icons-vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { theme } from 'ant-design-vue';

const { useToken } = theme;
const { token } = useToken();

const { t } = useI18n();
const page = usePage();

const props = defineProps({
    record: Object,
    bot_username: String,
    connect_url: String
});

const userInfo = computed(() => props.record?.user_information || props.record?.userInformation);
const telegramUser = computed(() => userInfo.value?.telegram_chat || userInfo.value?.telegramChat);

const handleConnect = () => {
    window.open(props.connect_url, '_blank');
};

import { router } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';
import { ref } from 'vue';

const isTesting = ref(false);

const testNotification = () => {
    isTesting.value = true;
    router.post(route('profile.telegram.test'), {}, {
        preserveScroll: true,
        onSuccess: (page) => {
            isTesting.value = false;
            if (page.props.flash?.success) {
                message.success(page.props.flash.success);
            } else if (page.props.flash?.error) {
                message.error(page.props.flash.error);
            }
        },
        onError: () => {
            isTesting.value = false;
            message.error('Timeout or failed to send test message.');
        }
    });
};
</script>

<template>
    <ProfileLayout :title="t('telegram_sync')" :subTitle="t('telegram_notifications_desc')">
        <Head :title="t('telegram_sync')" />

        <div class="flex flex-col gap-6 w-full">
            
            <!-- 📱 Status Card -->
            <div class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl dark:border dark:border-slate-800 overflow-hidden transition-all duration-300">
                <div class="p-8">
                    <div class="flex flex-col md:flex-row items-center justify-between gap-8">
                        <div class="flex-1 text-center md:text-left space-y-4">
                            <div class="flex justify-center md:justify-start">
                                <div v-if="telegramUser" class="inline-flex items-center gap-2 px-4 py-1 rounded-full bg-emerald-500/10 text-emerald-500 text-xs">
                                    <CheckCircleOutlined /> <a-typography-text class="!text-emerald-500 !text-xs">{{ t('connected') }}</a-typography-text>
                                </div>
                                <div v-else class="inline-flex items-center gap-2 px-4 py-1 rounded-full bg-red-500/10 text-red-500 text-xs">
                                    <CloseCircleOutlined /> <a-typography-text class="!text-red-500 !text-xs">{{ t('not_connected') }}</a-typography-text>
                                </div>
                            </div>
                            
                            <a-typography-title :level="3" class="!text-2xl !text-slate-900 dark:!text-white !m-0">
                                {{ t('telegram_notifications') }}
                            </a-typography-title>
                            <a-typography-paragraph class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed max-w-lg">
                                {{ t('telegram_notifications_desc') }}
                            </a-typography-paragraph>
                        </div>
                        <div class="shrink-0">
                            <div class="w-24 h-24 rounded-[2rem] bg-slate-50 dark:bg-white/5 border dark:border-slate-800 p-5 flex items-center justify-center shadow-inner">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/8/82/Telegram_logo.svg" 
                                    class="w-full h-full object-contain" alt="Telegram" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 🔗 Connected Info -->
            <div v-if="telegramUser" class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl dark:border dark:border-slate-800 overflow-hidden transition-all duration-300">
                <div class="px-8 py-6 border-b dark:border-slate-800 flex items-center justify-between">
                    <a-typography-title :level="3" class="!text-lg !text-slate-900 dark:!text-white !m-0">
                        {{ t('telegram') + ' ' + t('information') }}
                    </a-typography-title>
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-500/10 text-blue-500 text-[10px]">
                        <CheckCircleOutlined /> <a-typography-text class="!text-blue-500 !text-[10px]">{{ t('connected') }}</a-typography-text>
                    </div>
                </div>
                <div class="p-8">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <!-- Telegram ID -->
                        <div class="flex items-center gap-5 p-6 rounded-2xl bg-blue-500/5 border border-blue-500/10 transition-transform hover:-translate-y-1">
                            <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-2xl bg-blue-500 text-white shadow-lg shadow-blue-500/30">
                                <IdcardOutlined />
                            </div>
                            <div class="space-y-0.5">
                                <a-typography-text class="!text-[10px] !text-blue-500/60">TELEGRAM ID</a-typography-text>
                                <a-typography-text class="!text-xl !font-mono !text-slate-900 dark:!text-white !block">
                                    {{ telegramUser.telegram_id }}
                                </a-typography-text>
                            </div>
                        </div>
                        
                        <!-- Username -->
                        <div v-if="telegramUser.username" class="flex items-center gap-5 p-6 rounded-2xl bg-emerald-500/5 border border-emerald-500/10 transition-transform hover:-translate-y-1">
                            <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-2xl bg-emerald-500 text-white shadow-lg shadow-emerald-500/30">
                                <UserOutlined />
                            </div>
                            <div class="space-y-0.5">
                                <a-typography-text class="!text-[10px] !text-emerald-500/60">USERNAME</a-typography-text>
                                <a-typography-text class="!text-xl !font-mono !text-slate-900 dark:!text-white !block">
                                    @{{ telegramUser.username }}
                                </a-typography-text>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Test Notification Button -->
                <div class="px-8 py-6 border-t dark:border-slate-800 bg-slate-50 dark:bg-white/5 flex justify-end">
                    <a-button type="primary" :loading="isTesting" @click="testNotification" class="bg-blue-500 shadow-lg shadow-blue-500/30 border-0 flex items-center gap-2 h-10 px-6 rounded-xl">
                        <SendOutlined /> 
                        <span v-if="!isTesting">Test Notification</span>
                        <span v-else>Sending...</span>
                    </a-button>
                </div>
            </div>

            <!-- 🔌 Connect Action -->
            <div v-else class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl dark:border dark:border-slate-800 overflow-hidden transition-all duration-300">
                <div class="p-12 text-center flex flex-col items-center gap-8 max-w-xl mx-auto">
                    <div class="w-24 h-24 rounded-[2.5rem] bg-primary flex items-center justify-center text-5xl text-white shadow-2xl shadow-primary/40 animate-pulse"
                        :style="{ background: token.colorPrimary }">
                        <SendOutlined />
                    </div>

                    <div class="space-y-3">
                        <a-typography-title :level="3" class="!text-3xl !text-slate-900 dark:!text-white !m-0">{{ t('connect_now') }}</a-typography-title>
                        <a-typography-paragraph class="text-slate-500 dark:text-slate-400 text-base leading-relaxed">
                            {{ t('connect_instr') }}
                            <a-typography-text class="!text-primary" :style="{ color: token.colorPrimary }"> @{{ bot_username }}</a-typography-text>
                        </a-typography-paragraph>
                    </div>

                    <Btn @click="handleConnect"
                        gradient="primary"
                        class="!w-full !px-10 !py-6 !rounded-2xl !text-lg shadow-xl shadow-primary/30"
                        :icon-name="LinkOutlined"
                        :text="t('connect_now')"
                    />
                </div>
            </div>

            <!-- 🛠️ Manual Entry -->
            <div class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl dark:border dark:border-slate-800 overflow-hidden transition-all duration-300">
                <a-collapse ghost expand-icon-position="right">
                    <a-collapse-panel key="manual" :header="t('manual_entry')" class="!p-4">
                        <template #extra>
                            <InfoCircleOutlined class="text-slate-400" />
                        </template>

                        <div class="space-y-6 pt-4">
                            <div v-if="!telegramUser" class="p-6 rounded-2xl bg-blue-50 dark:bg-blue-500/5 border border-blue-100 dark:border-blue-500/20 flex gap-4">
                                <InfoCircleOutlined class="text-xl text-blue-500 mt-1" />
                                <div class="space-y-1">
                                    <a-typography-text class="!text-blue-900 dark:!text-blue-300">{{ t('how_to_link') }}</a-typography-text>
                                    <a-typography-paragraph class="text-sm text-blue-800/70 dark:text-blue-400/70 !m-0 leading-relaxed">{{ t('how_to_link_desc') }}</a-typography-paragraph>
                                </div>
                            </div>

                            <TelegramUsersForm 
                                v-if="userInfo?.id"
                                :user-information-id="userInfo.id" 
                                mode="update"
                            />
                        </div>
                    </a-collapse-panel>
                </a-collapse>
            </div>
        </div>
    </ProfileLayout>
</template>

<style scoped>
:deep(.ant-collapse-header) {
    @apply !px-4 !py-4;
}
:deep(.ant-collapse-header-text) {
    @apply !text-lg !text-slate-900 dark:!text-white;
}
</style>





