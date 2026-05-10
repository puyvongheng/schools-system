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

const userInfo = computed(() => props.record?.user_information);
const telegramUser = computed(() => props.record?.telegram_user);

const handleConnect = () => {
    window.open(props.connect_url, '_blank');
};
</script>

<template>
    <ProfileLayout :title="t('telegram_sync')" :subTitle="t('telegram_notifications_desc')">
        <Head :title="t('telegram_sync')" />

        <div class="flex flex-col gap-6 w-full font-['Kantumruy_Pro']">
            
            <!-- 📱 Status Card -->
            <div class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl dark:border dark:border-slate-800 overflow-hidden transition-all duration-300">
                <div class="p-8">
                    <div class="flex flex-col md:flex-row items-center justify-between gap-8">
                        <div class="flex-1 text-center md:text-left space-y-4">
                            <div class="flex justify-center md:justify-start">
                                <div v-if="telegramUser" class="inline-flex items-center gap-2 px-4 py-1 rounded-full bg-emerald-500/10 text-emerald-500 text-xs font-black uppercase tracking-widest">
                                    <CheckCircleOutlined /> {{ t('connected') }}
                                </div>
                                <div v-else class="inline-flex items-center gap-2 px-4 py-1 rounded-full bg-red-500/10 text-red-500 text-xs font-black uppercase tracking-widest">
                                    <CloseCircleOutlined /> {{ t('not_connected') }}
                                </div>
                            </div>
                            
                            <h3 class="text-2xl font-black text-slate-900 dark:text-white m-0">
                                {{ t('telegram_notifications') }}
                            </h3>
                            <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed max-w-lg">
                                {{ t('telegram_notifications_desc') }}
                            </p>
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
                    <h3 class="text-lg font-black text-slate-900 dark:text-white m-0">
                        {{ t('telegram') + ' ' + t('information') }}
                    </h3>
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-500/10 text-blue-500 text-[10px] font-black uppercase tracking-widest">
                        <CheckCircleOutlined /> {{ t('connected') }}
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
                                <div class="text-[10px] font-black text-blue-500/60 uppercase tracking-widest">TELEGRAM ID</div>
                                <div class="text-xl font-mono font-black text-slate-900 dark:text-white tracking-tight">
                                    {{ telegramUser.telegram_id }}
                                </div>
                            </div>
                        </div>
                        
                        <!-- Username -->
                        <div v-if="telegramUser.username" class="flex items-center gap-5 p-6 rounded-2xl bg-emerald-500/5 border border-emerald-500/10 transition-transform hover:-translate-y-1">
                            <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-2xl bg-emerald-500 text-white shadow-lg shadow-emerald-500/30">
                                <UserOutlined />
                            </div>
                            <div class="space-y-0.5">
                                <div class="text-[10px] font-black text-emerald-500/60 uppercase tracking-widest">USERNAME</div>
                                <div class="text-xl font-mono font-black text-slate-900 dark:text-white tracking-tight">
                                    @{{ telegramUser.username }}
                                </div>
                            </div>
                        </div>
                    </div>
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
                        <h3 class="text-3xl font-black text-slate-900 dark:text-white m-0">{{ t('connect_now') }}</h3>
                        <p class="text-slate-500 dark:text-slate-400 text-base leading-relaxed">
                            {{ t('connect_instr') }}
                            <span class="font-black text-primary" :style="{ color: token.colorPrimary }"> @{{ bot_username }}</span>
                        </p>
                    </div>

                    <Btn @click="handleConnect"
                        gradient="primary"
                        class="!w-full !px-10 !py-6 !rounded-2xl !font-black !text-lg shadow-xl shadow-primary/30"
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
                                    <div class="font-black text-blue-900 dark:text-blue-300">{{ t('how_to_link') }}</div>
                                    <p class="text-sm text-blue-800/70 dark:text-blue-400/70 m-0 leading-relaxed">{{ t('how_to_link_desc') }}</p>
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
    @apply !text-lg !font-black !text-slate-900 dark:!text-white;
}
</style>





