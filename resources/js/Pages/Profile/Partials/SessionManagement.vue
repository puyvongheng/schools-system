<script setup>
import { 
    DesktopOutlined, 
    MobileOutlined,
    DeleteOutlined,
    SyncOutlined,
    SafetyCertificateOutlined,
    EnvironmentOutlined,
    CompassOutlined,
    ClockCircleOutlined,
    DisconnectOutlined,
    InfoCircleOutlined
} from '@ant-design/icons-vue';
import { h, ref, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import { message, Modal, theme } from 'ant-design-vue';
import axios from 'axios';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const props = defineProps({
    initialSessions: Array
});

const sessions = ref(props.initialSessions || []);
const loading = ref(false);

const fetchSessions = async () => {
    loading.value = true;
    try {
        const response = await axios.get(route('my-sessions'));
        sessions.value = response.data;
    } catch (error) {
        console.error('Error fetching sessions:', error);
        message.error(t('error_refreshing_sessions') || 'Error refreshing sessions');
    } finally {
        loading.value = false;
    }
};

const deleteSession = async (id) => {
    try {
        await axios.delete(route('sessions.destroy', id));
        message.success(t('session_terminated_success') || 'Session terminated successfully');
        fetchSessions();
    } catch (error) {
        message.error(t('failed_to_terminate_session') || 'Failed to terminate session');
    }
};

const logoutOtherSessions = () => {
    Modal.confirm({
        title: t('terminate_other_sessions') || 'Terminate other active sessions?',
        icon: h(InfoCircleOutlined, { style: { color: '#ff4d4f' } }),
        content: t('terminate_sessions_desc') || 'This will log you out of all other devices except this one.',
        okText: t('action.confirm_logout_others') || 'Yes, log out others',
        cancelText: t('action.cancel'),
        okType: 'danger',
        centered: true,
        async onOk() {
            try {
                await axios.delete(route('sessions.clear-all'));
                message.success(t('all_other_sessions_terminated') || 'All other sessions terminated');
                fetchSessions();
            } catch (error) {
                message.error(t('failed_to_clear_sessions') || 'Failed to clear sessions');
            }
        }
    });
};

onMounted(() => {
    if (!sessions.value.length) {
        fetchSessions();
    }
});
</script>

<template>
    <div class="space-y-8 font-['Kantumruy_Pro']">
        <!-- Header Actions -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-6">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl flex items-center justify-center text-xl bg-primary/10 text-primary shrink-0 shadow-lg shadow-primary/5"
                    :style="{ color: token.colorPrimary, backgroundColor: token.colorPrimary + '15' }">
                    <SafetyCertificateOutlined />
                </div>
                <div class="space-y-0.5">
                    <h3 class="text-lg font-black text-slate-900 dark:text-white m-0">{{ t('active_login_sessions') }}</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 m-0">{{ t('active_sessions_subtitle') || 'Manage devices currently logged into your account' }}</p>
                </div>
            </div>
            
            <div class="flex items-center gap-3 w-full sm:w-auto">
                <button @click="fetchSessions" 
                    class="flex-1 sm:flex-none flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-white/5 hover:bg-slate-50 dark:hover:bg-white/10 text-slate-700 dark:text-slate-200 text-xs font-bold transition-all active:scale-95 disabled:opacity-50"
                    :disabled="loading">
                    <SyncOutlined :class="{ 'animate-spin': loading }" />
                    {{ t('action.refresh') }}
                </button>
                <button @click="logoutOtherSessions"
                    class="flex-1 sm:flex-none flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-red-500 hover:bg-red-600 text-white text-xs font-bold transition-all active:scale-95 shadow-lg shadow-red-500/30">
                    <DisconnectOutlined />
                    {{ t('action.sign_out_others') || 'Sign out other devices' }}
                </button>
            </div>
        </div>

        <!-- Sessions List -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
            <div v-for="item in sessions" :key="item.id" 
                class="relative group rounded-[2.5rem] p-6 border transition-all duration-300 hover:-translate-y-1"
                :class="item.is_current_device ? 'bg-white dark:bg-antdark border-emerald-500 shadow-xl shadow-emerald-500/5' : 'bg-white dark:bg-antdark border-slate-100 dark:border-slate-800 hover:shadow-2xl hover:shadow-slate-500/10'">
                
                <!-- Card Ribbon for Current Device -->
                <div v-if="item.is_current_device" 
                    class="absolute top-4 right-4 z-10 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500 text-white text-[10px] font-black uppercase tracking-widest shadow-lg shadow-emerald-500/30">
                    <SafetyCertificateOutlined /> {{ t('this_device') }}
                </div>

                <div class="space-y-6">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-2xl shrink-0"
                            :class="item.agent_info?.is_desktop ? 'bg-blue-500/10 text-blue-500' : 'bg-emerald-500/10 text-emerald-500'">
                            <DesktopOutlined v-if="item.agent_info?.is_desktop" />
                            <MobileOutlined v-else />
                        </div>
                        <div class="space-y-0.5">
                            <div class="text-base font-black text-slate-900 dark:text-white">{{ item.agent_info?.platform }}</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider">{{ item.agent_info?.browser }}</div>
                        </div>
                    </div>

                    <div class="space-y-3 pt-2">
                        <div class="flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2 text-slate-400 font-bold uppercase tracking-widest">
                                <EnvironmentOutlined /> {{ t('location') }}
                            </div>
                            <div class="font-black text-slate-900 dark:text-white">
                                {{ item.location?.city || 'Unknown' }}, {{ item.location?.country || 'Unknown' }}
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2 text-slate-400 font-bold uppercase tracking-widest">
                                <CompassOutlined /> {{ t('ip_address') }}
                            </div>
                            <div class="font-mono bg-slate-100 dark:bg-white/5 px-2 py-1 rounded-md text-slate-600 dark:text-slate-300">
                                {{ item.ip_address }}
                            </div>
                        </div>

                        <div class="flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2 text-slate-400 font-bold uppercase tracking-widest">
                                <ClockCircleOutlined /> {{ t('last_seen') }}
                            </div>
                            <div class="font-black" :class="item.is_current_device ? 'text-emerald-500' : 'text-slate-900 dark:text-white'">
                                {{ item.is_current_device ? t('active_now') : (item.last_active_human || 'Just now') }}
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="pt-6 mt-2 border-t dark:border-slate-800">
                        <template v-if="!item.is_current_device">
                            <a-popconfirm
                                :title="t('confirm_terminate_session') || 'Sign out of this device?'"
                                @confirm="deleteSession(item.id)"
                                placement="topRight"
                            >
                                <button class="w-full py-3 rounded-xl border border-red-200 dark:border-red-900/30 text-red-500 hover:bg-red-50 dark:hover:bg-red-950/20 text-xs font-black transition-all active:scale-95">
                                    <DeleteOutlined class="mr-2" />
                                    {{ t('action.terminate_session') || 'Terminate Session' }}
                                </button>
                            </a-popconfirm>
                        </template>
                        <div v-else class="flex items-center justify-center gap-3 py-3 rounded-xl bg-emerald-500/10 border border-emerald-500/20">
                            <div class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></div>
                            <span class="text-xs font-black text-emerald-500 uppercase tracking-widest">{{ t('currently_active') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="!sessions.length && !loading" class="py-20 flex flex-col items-center justify-center gap-4 opacity-50">
            <a-empty description="No active sessions found" />
        </div>
    </div>
</template>

<style scoped>
</style>






