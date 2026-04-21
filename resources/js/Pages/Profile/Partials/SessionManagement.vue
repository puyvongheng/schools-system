<script setup>
import { 
    DesktopOutlined, 
    MobileOutlined,
    DeleteOutlined,
    SyncOutlined,
    SafetyCertificateOutlined,
    EnvironmentOutlined,
    CompassOutlined,
    LaptopOutlined,
    ClockCircleOutlined
} from '@ant-design/icons-vue';
import { ref, onMounted } from 'vue';
import { message, Modal } from 'ant-design-vue';
import axios from 'axios';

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
        message.error('Error refreshing sessions');
    } finally {
        loading.value = false;
    }
};

const deleteSession = async (id) => {
    try {
        await axios.delete(route('sessions.destroy', id));
        message.success('Session terminated successfully');
        fetchSessions();
    } catch (error) {
        message.error('Failed to terminate session');
    }
};

const logoutOtherSessions = () => {
    Modal.confirm({
        title: 'Terminate other active sessions?',
        icon: '⚠️',
        content: 'This will log you out of all other devices except this one.',
        okText: 'Yes, log out others',
        okType: 'danger',
        async onOk() {
            try {
                await axios.delete(route('sessions.clear-all'));
                message.success('All other sessions terminated');
                fetchSessions();
            } catch (error) {
                message.error('Failed to clear sessions');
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
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-lg font-semibold m-0">Active Login Sessions</h3>
            <a-space>
                <a-button @click="fetchSessions" :loading="loading">
                    <template #icon><SyncOutlined /></template>
                    Refresh
                </a-button>
                <a-button danger @click="logoutOtherSessions" type="primary">
                    <template #icon><DeleteOutlined /></template>
                    Sign out other devices
                </a-button>
            </a-space>
        </div>

        <a-list
            :grid="{ gutter: 24, xs: 1, sm: 1, md: 2, lg: 2, xl: 3 }"
            :data-source="sessions"
            :loading="loading"
        >
            <template #renderItem="{ item }">
                <a-list-item>
                    <a-badge-ribbon 
                        v-if="item.is_current_device" 
                        text="Active Now" 
                        color="green"
                    >
                        <a-card hoverable class="session-card">
                            <template #title>
                                <a-space size="middle">
                                    <a-avatar 
                                        :size="40" 
                                        :style="{ 
                                            backgroundColor: item.agent_info?.is_desktop ? '#e6f7ff' : '#f6ffed',
                                            color: item.agent_info?.is_desktop ? '#1890ff' : '#52c41a'
                                        }"
                                    >
                                        <template #icon>
                                            <DesktopOutlined v-if="item.agent_info?.is_desktop" />
                                            <MobileOutlined v-else />
                                        </template>
                                    </a-avatar>
                                    <div class="flex flex-col leading-tight">
                                        <span class="font-bold text-sm">{{ item.agent_info?.platform }}</span>
                                        <span class="text-xs text-gray-500">{{ item.agent_info?.browser }}</span>
                                    </div>
                                </a-space>
                            </template>

                            <a-space direction="vertical" size="small" style="display: flex">
                                <div class="info-row">
                                    <EnvironmentOutlined class="text-gray-400" />
                                    <span class="text-xs text-gray-600">Location:</span> 
                                    <span class="text-xs font-medium">{{ item.location?.city || 'Unknown' }}, {{ item.location?.country || 'Unknown' }}</span>
                                </div>
                                <div class="info-row">
                                    <CompassOutlined class="text-gray-400" />
                                    <span class="text-xs text-gray-600">IP:</span> 
                                    <a-typography-text code class="text-[10px]">{{ item.ip_address }}</a-typography-text>
                                </div>
                                <div class="info-row">
                                    <ClockCircleOutlined class="text-gray-400" />
                                    <span class="text-xs text-gray-600">Last Seen:</span> 
                                    <span class="text-xs">{{ item.last_active_human || 'Just now' }}</span>
                                </div>

                                <a-divider class="my-3" />

                                <div v-if="!item.is_current_device">
                                    <a-popconfirm
                                        title="Sign out of this device?"
                                        @confirm="deleteSession(item.id)"
                                    >
                                        <a-button danger type="link" block size="small">
                                            <template #icon><DeleteOutlined /></template>
                                            Terminate Session
                                        </a-button>
                                    </a-popconfirm>
                                </div>
                                <div v-else class="text-center py-1">
                                    <a-typography-text type="success" class="text-xs font-bold">
                                        <SafetyCertificateOutlined /> This Device
                                    </a-typography-text>
                                </div>
                            </a-space>
                        </a-card>
                    </a-badge-ribbon>

                    <a-card v-else hoverable class="session-card">
                         <template #title>
                            <a-space size="middle">
                                <a-avatar 
                                    :size="40" 
                                    :style="{ 
                                        backgroundColor: item.agent_info?.is_desktop ? '#e6f7ff' : '#f6ffed',
                                        color: item.agent_info?.is_desktop ? '#1890ff' : '#52c41a'
                                    }"
                                >
                                    <template #icon>
                                        <DesktopOutlined v-if="item.agent_info?.is_desktop" />
                                        <MobileOutlined v-else />
                                    </template>
                                </a-avatar>
                                <div class="flex flex-col leading-tight">
                                    <span class="font-bold text-sm">{{ item.agent_info?.platform }}</span>
                                    <span class="text-xs text-gray-500">{{ item.agent_info?.browser }}</span>
                                </div>
                            </a-space>
                        </template>

                        <a-space direction="vertical" size="small" style="display: flex">
                            <div class="info-row">
                                <EnvironmentOutlined class="text-gray-400" />
                                <span class="text-xs text-gray-600">Location:</span> 
                                <span class="text-xs font-medium">{{ item.location?.city || 'Unknown' }}, {{ item.location?.country || 'Unknown' }}</span>
                            </div>
                            <div class="info-row">
                                <CompassOutlined class="text-gray-400" />
                                <span class="text-xs text-gray-600">IP:</span> 
                                <a-typography-text code class="text-[10px]">{{ item.ip_address }}</a-typography-text>
                            </div>
                            <div class="info-row">
                                <ClockCircleOutlined class="text-gray-400" />
                                <span class="text-xs text-gray-600">Last Seen:</span> 
                                <span class="text-xs">{{ item.last_active_human || 'Just now' }}</span>
                            </div>

                            <a-divider class="my-3" />

                            <a-popconfirm
                                title="Sign out of this device?"
                                @confirm="deleteSession(item.id)"
                            >
                                <a-button danger type="link" block size="small">
                                    <template #icon><DeleteOutlined /></template>
                                    Terminate Session
                                </a-button>
                            </a-popconfirm>
                        </a-space>
                    </a-card>
                </a-list-item>
            </template>
        </a-list>
        <a-empty v-if="!sessions.length && !loading" />
    </div>
</template>

<style scoped>
.info-row {
    display: flex;
    align-items: center;
    gap: 8px;
}
.session-card {
    border-radius: 12px;
}
:deep(.ant-card-head) {
    min-height: auto;
    padding: 12px 16px;
}
:deep(.ant-card-body) {
    padding: 16px;
}
</style>
