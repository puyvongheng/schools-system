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
    <div class="session-management">
        <!-- Header Actions -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div class="d-flex align-items-center gap-2">
                <div class="header-icon-box">
                    <SafetyCertificateOutlined />
                </div>
                <div>
                    <h3 class="m-0 font-bold text-lg text-heading">{{ t('active_login_sessions') }}</h3>
                    <p class="m-0 text-xs text-muted">{{ t('active_sessions_subtitle') || 'Manage devices currently logged into your account' }}</p>
                </div>
            </div>
            
            <a-space>
                <a-button @click="fetchSessions" :loading="loading" shape="round">
                    <template #icon><SyncOutlined /></template>
                    {{ t('action.refresh') }}
                </a-button>
                <a-button danger @click="logoutOtherSessions" type="primary" shape="round" class="signout-others-btn">
                    <template #icon><DisconnectOutlined /></template>
                    {{ t('action.sign_out_others') || 'Sign out other devices' }}
                </a-button>
            </a-space>
        </div>

        <!-- Sessions List -->
        <a-list
            :grid="{ gutter: 20, xs: 1, sm: 1, md: 2, lg: 2, xl: 3 }"
            :data-source="sessions"
            :loading="loading"
            class="sessions-grid"
        >
            <template #renderItem="{ item }">
                <a-list-item class="p-0">
                    <div class="session-card-wrapper" :class="{ 'current-session': item.is_current_device }">
                        <a-card :bordered="false" class="premium-session-card">
                            <!-- Card Ribbon for Current Device -->
                            <div v-if="item.is_current_device" class="current-device-ribbon">
                                <SafetyCertificateOutlined /> {{ t('this_device') }}
                            </div>

                            <div class="card-content">
                                <div class="d-flex align-items-center gap-3 mb-4">
                                    <div class="device-icon-box" :class="item.agent_info?.is_desktop ? 'desktop' : 'mobile'">
                                        <DesktopOutlined v-if="item.agent_info?.is_desktop" />
                                        <MobileOutlined v-else />
                                    </div>
                                    <div class="d-flex flex-column leading-tight">
                                        <span class="font-bold text-sm text-heading">{{ item.agent_info?.platform }}</span>
                                        <span class="text-xs text-muted font-medium">{{ item.agent_info?.browser }}</span>
                                    </div>
                                </div>

                                <div class="session-info-rows">
                                    <div class="info-row">
                                        <div class="info-label">
                                            <EnvironmentOutlined /> {{ t('location') }}
                                        </div>
                                        <div class="info-value">
                                            {{ item.location?.city || 'Unknown' }}, {{ item.location?.country || 'Unknown' }}
                                        </div>
                                    </div>

                                    <div class="info-row">
                                        <div class="info-label">
                                            <CompassOutlined /> {{ t('ip_address') }}
                                        </div>
                                        <div class="info-value">
                                            <a-typography-text code class="ip-text">{{ item.ip_address }}</a-typography-text>
                                        </div>
                                    </div>

                                    <div class="info-row">
                                        <div class="info-label">
                                            <ClockCircleOutlined /> {{ t('last_seen') }}
                                        </div>
                                        <div class="info-value" :class="{ 'text-success': item.is_current_device }">
                                            {{ item.is_current_device ? t('active_now') : (item.last_active_human || 'Just now') }}
                                        </div>
                                    </div>
                                </div>

                                <div class="card-actions mt-4 pt-3">
                                    <template v-if="!item.is_current_device">
                                        <a-popconfirm
                                            :title="t('confirm_terminate_session') || 'Sign out of this device?'"
                                            @confirm="deleteSession(item.id)"
                                            placement="topRight"
                                        >
                                            <a-button danger type="text" block class="terminate-btn">
                                                <template #icon><DeleteOutlined /></template>
                                                {{ t('action.terminate_session') || 'Terminate Session' }}
                                            </a-button>
                                        </a-popconfirm>
                                    </template>
                                    <div v-else class="active-status-box">
                                        <div class="status-indicator animate-pulse"></div>
                                        <span class="text-xs font-bold text-success">{{ t('currently_active') }}</span>
                                    </div>
                                </div>
                            </div>
                        </a-card>
                    </div>
                </a-list-item>
            </template>
        </a-list>

        <a-empty v-if="!sessions.length && !loading" class="my-5" />
    </div>
</template>

<style scoped>
.session-management {
    padding: 8px 0;
}

.header-icon-box {
    width: 42px;
    height: 42px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: v-bind('token.colorPrimaryBg');
    color: v-bind('token.colorPrimary');
    border-radius: 12px;
    font-size: 20px;
    box-shadow: 0 4px 12px v-bind('token.colorPrimary + "15"');
}

.text-heading {
    color: v-bind('token.colorTextHeading');
}

.text-muted {
    color: v-bind('token.colorTextDescription');
}

.signout-others-btn {
    font-weight: 700;
    box-shadow: 0 4px 12px v-bind('token.colorError + "30"');
}

.session-card-wrapper {
    position: relative;
    height: 100%;
}

.premium-session-card {
    border-radius: 20px;
    background: v-bind('token.colorFillQuaternary');
    border: 1px solid v-bind('token.colorBorderSecondary');
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    height: 100%;
}

.premium-session-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 24px rgba(0, 0, 0, 0.08);
    background: v-bind('token.colorBgContainer');
}

.current-session .premium-session-card {
    border: 1px solid v-bind('token.colorSuccess');
    background: v-bind('token.colorBgContainer');
}

.current-device-ribbon {
    position: absolute;
    top: 12px;
    right: 12px;
    background: v-bind('token.colorSuccess');
    color: white;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    display: flex;
    align-items: center;
    gap: 4px;
    z-index: 10;
    box-shadow: 0 4px 8px v-bind('token.colorSuccess + "40"');
}

.card-content {
    padding: 8px 4px;
}

.device-icon-box {
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 14px;
    font-size: 22px;
    transition: all 0.3s ease;
}

.device-icon-box.desktop {
    background: v-bind('token.colorInfoBg');
    color: v-bind('token.colorInfo');
}

.device-icon-box.mobile {
    background: v-bind('token.colorSuccessBg');
    color: v-bind('token.colorSuccess');
}

.session-info-rows {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.info-label {
    font-size: 11px;
    color: v-bind('token.colorTextDescription');
    display: flex;
    align-items: center;
    gap: 6px;
    font-weight: 600;
}

.info-value {
    font-size: 12px;
    font-weight: 700;
    color: v-bind('token.colorText');
}

.ip-text {
    font-size: 10px;
    padding: 2px 6px;
    border-radius: 6px;
    background: v-bind('token.colorFillAlter') !important;
    border: 1px solid v-bind('token.colorBorderSecondary') !important;
}

.card-actions {
    border-top: 1px dashed v-bind('token.colorBorderSecondary');
}

.terminate-btn {
    border-radius: 10px;
    font-weight: 700;
    font-size: 12px;
    transition: all 0.2s ease;
}

.terminate-btn:hover {
    background: v-bind('token.colorErrorActive + "15"') !important;
}

.active-status-box {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: v-bind('token.colorSuccessBg');
    padding: 8px;
    border-radius: 10px;
}

.status-indicator {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: v-bind('token.colorSuccess');
}

.animate-pulse {
    animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: .4; }
}

:deep(.ant-card-body) {
    padding: 20px;
}
</style>
