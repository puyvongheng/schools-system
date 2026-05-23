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
    <a-space direction="vertical" size="large" style="width: 100%">
        <!-- Header Actions -->
        <a-row type="flex" justify="space-between" align="middle" :gutter="[16, 16]">
            <a-col>
                <a-space size="middle">
                    <a-avatar :size="48" :style="{ backgroundColor: token.colorPrimary + '15', color: token.colorPrimary }">
                        <template #icon><SafetyCertificateOutlined /></template>
                    </a-avatar>
                    <div>
                        <a-typography-title :level="4" style="margin: 0;">{{ t('active_login_sessions') || 'Active Sessions' }}</a-typography-title>
                        <a-typography-text type="secondary">{{ t('active_sessions_subtitle') || 'Manage devices currently logged into your account' }}</a-typography-text>
                    </div>
                </a-space>
            </a-col>
            
            <a-col>
                <a-space>
                    <a-button @click="fetchSessions" :loading="loading">
                        <template #icon><SyncOutlined /></template>
                        {{ t('action.refresh') || 'Refresh' }}
                    </a-button>
                    <a-button danger type="primary" @click="logoutOtherSessions">
                        <template #icon><DisconnectOutlined /></template>
                        {{ t('action.sign_out_others') || 'Sign out other devices' }}
                    </a-button>
                </a-space>
            </a-col>
        </a-row>

        <!-- Sessions List -->
        <a-row :gutter="[24, 24]" v-if="sessions.length > 0">
            <a-col :xs="24" :md="12" :xl="8" v-for="item in sessions" :key="item.id">
                <a-card hoverable :bordered="true" :class="{'current-device-card': item.is_current_device}" style="height: 100%; border-radius: 12px; overflow: hidden;">
                    
                    <template v-if="item.is_current_device">
                        <div class="current-device-badge">
                            <SafetyCertificateOutlined /> {{ t('this_device') || 'This Device' }}
                        </div>
                    </template>
                    
                    <a-space size="middle" align="center" style="margin-bottom: 24px">
                        <a-avatar :size="56" :style="{ backgroundColor: item.agent_info?.is_desktop ? '#e6f7ff' : '#f6ffed', color: item.agent_info?.is_desktop ? '#1890ff' : '#52c41a' }">
                            <template #icon>
                                <DesktopOutlined v-if="item.agent_info?.is_desktop" />
                                <MobileOutlined v-else />
                            </template>
                        </a-avatar>
                        <div>
                            <div style="font-size: 16px; font-weight: 500;">{{ item.agent_info?.platform || 'Unknown OS' }}</div>
                            <a-typography-text type="secondary">{{ item.agent_info?.browser || 'Unknown Browser' }}</a-typography-text>
                        </div>
                    </a-space>
                    
                    <div style="margin-bottom: 12px">
                        <a-row style="margin-bottom: 12px">
                            <a-col :span="10"><a-typography-text type="secondary"><EnvironmentOutlined /> {{ t('location') || 'Location' }}</a-typography-text></a-col>
                            <a-col :span="14" style="text-align: right"><a-typography-text strong>{{ item.location?.city || 'Unknown' }}, {{ item.location?.country || 'Unknown' }}</a-typography-text></a-col>
                        </a-row>
                        <a-row style="margin-bottom: 12px">
                            <a-col :span="10"><a-typography-text type="secondary"><CompassOutlined /> {{ t('ip_address') || 'IP Address' }}</a-typography-text></a-col>
                            <a-col :span="14" style="text-align: right">
                                <a-typography-text code>{{ item.ip_address }}</a-typography-text>
                            </a-col>
                        </a-row>
                        <a-row>
                            <a-col :span="10"><a-typography-text type="secondary"><ClockCircleOutlined /> {{ t('last_seen') || 'Last Seen' }}</a-typography-text></a-col>
                            <a-col :span="14" style="text-align: right">
                                <a-typography-text :type="item.is_current_device ? 'success' : undefined" :strong="item.is_current_device">
                                    {{ item.is_current_device ? (t('active_now') || 'Active now') : (item.last_active_human || 'Just now') }}
                                </a-typography-text>
                            </a-col>
                        </a-row>
                    </div>

                    <!-- Actions -->
                    <template #actions v-if="!item.is_current_device">
                        <a-popconfirm
                            :title="t('confirm_terminate_session') || 'Sign out of this device?'"
                            @confirm="deleteSession(item.id)"
                            placement="topRight"
                        >
                            <a-button danger type="text" block>
                                <template #icon><DeleteOutlined /></template>
                                {{ t('action.terminate_session') || 'Terminate Session' }}
                            </a-button>
                        </a-popconfirm>
                    </template>
                    <template #actions v-else>
                        <div style="padding: 4px 0; color: #52c41a; display: flex; justify-content: center; align-items: center; gap: 8px;">
                            <div class="active-dot"></div>
                            <span>{{ t('currently_active') || 'Currently Active' }}</span>
                        </div>
                    </template>
                </a-card>
            </a-col>
        </a-row>

        <div v-else-if="!loading" style="padding: 60px 0;">
            <a-empty :description="t('no_active_sessions') || 'No active sessions found'" />
        </div>
    </a-space>
</template>

<style scoped>
.current-device-card {
    border-color: #52c41a !important;
    box-shadow: 0 4px 12px rgba(82, 196, 26, 0.1) !important;
}

.current-device-badge {
    position: absolute;
    top: 12px;
    right: 12px;
    background-color: #52c41a;
    color: white;
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 11px;
    display: flex;
    align-items: center;
    gap: 4px;
    z-index: 10;
    box-shadow: 0 2px 6px rgba(82, 196, 26, 0.3);
}

.active-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background-color: #52c41a;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% {
        box-shadow: 0 0 0 0 rgba(82, 196, 26, 0.7);
    }
    70% {
        box-shadow: 0 0 0 6px rgba(82, 196, 26, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(82, 196, 26, 0);
    }
}
</style>






