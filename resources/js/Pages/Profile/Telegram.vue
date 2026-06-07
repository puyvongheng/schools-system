<script setup>
import ProfileLayout from './ProfileLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
    import TelegramUsersForm from '@/Pages/Educational/UserInformation/telegram_usersForm.vue';
    import Btn from '@/Pages/components/buttons/Btn.vue';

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

            
            <!-- 📱 Status Card -->
           <div v-if="telegramUser"
                class="inline-flex items-center gap-2 px-4 py-1 rounded-full bg-emerald-500/10 text-emerald-500 text-xs">
                <CheckCircleOutlined /> <a-typography-text class="!text-emerald-500 !text-xs">{{ t('connected')
                    }}</a-typography-text>
            </div>
            <div v-else
                class="inline-flex items-center gap-2 px-4 py-1 rounded-full bg-red-500/10 text-red-500 text-xs">
                <CloseCircleOutlined /> <a-typography-text class="!text-red-500 !text-xs">{{ t('not_connected')
                    }}</a-typography-text>
            </div>


            <!-- 🔗 Connected Info -->
            <div v-if="telegramUser">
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
                    <Btn 
                    gradient="primary" :loading="isTesting" @click="testNotification">
                        <SendOutlined /> 
                        <span v-if="!isTesting">Test Notification</span>
                        <span v-else>Sending...</span>
                    </Btn>


            </div>

            <!-- 🔌 Connect Action -->
            <div v-else>
                <div class="p-12 text-center flex flex-col items-center gap-8 max-w-xl mx-auto">
           

                    <div class="space-y-3">
                        <a-typography-title :level="3" class="!text-3xl !text-slate-900 dark:!text-white !m-0">{{ t('connect_now') }}</a-typography-title>
                        <a-typography-paragraph class="text-slate-500 dark:text-slate-400 text-base leading-relaxed">
                            {{ t('connect_instr') }}
                            <a-typography-text class="!text-primary" :style="{ color: token.colorPrimary }"> @{{ bot_username }}</a-typography-text>
                        </a-typography-paragraph>
                    </div>

                    <Btn @click="handleConnect"
                    gradient="primary"
                        :icon-name="SendOutlined"
                        :text="t('connect_now')"
                    />
                </div>
            </div>


            <!-- 🛠️ Manual Entry -->
                <a-collapse  expand-icon-position="right">
                    <a-collapse-panel key="manual" :header="t('manual_entry')">
                     

                        
                            <TelegramUsersForm 
                                v-if="userInfo?.id"
                                :user-information-id="userInfo.id" 
                                mode="update"
                            />
                    </a-collapse-panel>
                </a-collapse>
    </ProfileLayout>
</template>






