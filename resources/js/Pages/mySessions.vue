<template>
    <AuthenticatedLayout :header-title="'Active Sessions'">

        <!-- 🟢 Main Wrapper -->
        <div class="page-wrapper" :style="{ backgroundColor: token.colorBgLayout }">
            <div class="content-container">

                <!-- 🔹 Header Section -->
                <div class="header-section mb-6 d-flex justify-content-between align-items-center">
                    <div>
                        <a-typography-title :level="3" style="margin-bottom: 0;">
                            <SafetyCertificateOutlined /> Active Sessions
                        </a-typography-title>
                        <a-typography-text type="secondary">
                            View and manage your active sessions on other devices.
                        </a-typography-text>
                    </div>

                    <a-popconfirm title="Log out of all other devices?" @confirm="clearAllSessions"
                        placement="bottomRight">
                        <a-button type="primary" danger :loading="clearingAll" :disabled="sessions.length <= 1">
                            <DeleteOutlined /> Log Out All Devices
                        </a-button>
                    </a-popconfirm>
                </div>

                <!-- ⏳ Loading State -->
                <a-row v-if="loading" :gutter="[16, 16]">
                    <a-col v-for="n in 3" :key="n" :xs="24" :md="12" :lg="8">
                        <a-card :bordered="false" class="shadow-card">
                            <a-skeleton active :paragraph="{ rows: 3 }" />
                        </a-card>
                    </a-col>
                </a-row>

                <!-- 💠 Sessions List -->
                <a-row v-else :gutter="[16, 16]">
                    <a-col v-for="session in sessions" :key="session.id" :xs="24" :md="12" :lg="8">
                        <a-card class="session-card shadow-card" :bordered="false"
                            :class="{ 'current-device-card': session.is_current_device }"
                            :style="{ borderColor: session.is_current_device ? token.colorPrimary : 'transparent' }">
                            <!-- Header: OS & Icon -->
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="device-icon-box"
                                        :style="{ backgroundColor: token.colorFillAlter, color: token.colorPrimary }">
                                        <component :is="getDeviceIcon(session.agent_info?.platform)" />
                                    </div>
                                    <div>
                                        <a-typography-text strong class="d-block">
                                            {{ session.agent_info?.platform || 'Unknown OS' }}
                                        </a-typography-text>
                                        <a-typography-text type="secondary" style="font-size: 12px;">
                                            {{ session.agent_info?.browser || 'Browser' }}
                                        </a-typography-text>
                                    </div>
                                </div>

                                <a-tag v-if="session.is_current_device" color="success">
                                    <template #icon>
                                        <CheckCircleOutlined />
                                    </template> This Device
                                </a-tag>
                            </div>

                            <!-- Details -->
                            <div class="session-details mb-3">
                                <div class="detail-row">
                                    <GlobalOutlined class="text-muted" />
                                    <span>IP: <a-typography-text code>{{ session.ip_address
                                            }}</a-typography-text></span>
                                </div>
                                <div class="detail-row">
                                    <ClockCircleOutlined class="text-muted" />
                                    <a-tooltip :title="dayjs.unix(session.last_activity).format('YYYY-MM-DD HH:mm:ss')">
                                        <span>Active {{ formatRelativeTime(session.last_activity) }}</span>
                                    </a-tooltip>
                                </div>
                            </div>

                            <!-- Technical Details (Collapsible) -->
                            <a-collapse ghost expand-icon-position="right">
                                <a-collapse-panel key="1" header="Technical Details">
                                    <div class="payload-box"
                                        :style="{ backgroundColor: token.colorFillQuaternary, borderRadius: token.borderRadius + 'px' }">
                                        <pre
                                            class="payload-text">{{ session.agent_info?.device || 'Unknown Device' }}</pre>
                                    </div>
                                </a-collapse-panel>
                            </a-collapse>

                            <!-- Actions -->
                            <div class="mt-3 text-end" v-if="!session.is_current_device">
                                <a-popconfirm title="Log out this device?" ok-text="Log Out" cancel-text="Cancel"
                                    @confirm="deleteSession(session.id)">
                                    <a-button type="text" danger size="small">
                                        Remove Session
                                    </a-button>
                                </a-popconfirm>
                            </div>
                        </a-card>
                    </a-col>
                </a-row>

                <!-- 📭 Empty State -->
                <div v-if="!loading && sessions.length === 0" class="text-center mt-5">
                    <a-empty description="No active sessions found" />
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, onMounted } from 'vue';
    import axios from 'axios';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import dayjs from 'dayjs';
    import relativeTime from 'dayjs/plugin/relativeTime';
    import { theme, message } from 'ant-design-vue';

    // Icons
    import {
        DeleteOutlined, SafetyCertificateOutlined,
        WindowsOutlined, AppleOutlined, AndroidOutlined,
        DesktopOutlined, MobileOutlined, CheckCircleOutlined,
        GlobalOutlined, ClockCircleOutlined
    } from '@ant-design/icons-vue';

    // Setup Token
    const { useToken } = theme;
    const { token } = useToken();

    dayjs.extend(relativeTime);

    // State
    const sessions = ref([]);
    const loading = ref(true);
    const clearingAll = ref(false);

    // 🔹 Device Icon Logic
    const getDeviceIcon = (platform) => {
        if (!platform) return DesktopOutlined;
        const p = platform.toLowerCase();
        if (p.includes('win')) return WindowsOutlined;
        if (p.includes('mac') || p.includes('ios') || p.includes('iphone')) return AppleOutlined;
        if (p.includes('android')) return AndroidOutlined;
        return DesktopOutlined;
    };

    // 🔹 Fetch Data
    const fetchSessions = async () => {
        loading.value = true;
        try {
            const res = await axios.get('/my-sessions');
            sessions.value = res.data;
        } catch (e) {
            message.error('Failed to load sessions');
        } finally {
            loading.value = false;
        }
    };

    // 🔹 Delete Single
    const deleteSession = async (id) => {
        try {
            await axios.delete(`/sessions/${id}`);
            sessions.value = sessions.value.filter(s => s.id !== id);
            message.success('Device logged out');
        } catch (e) {
            message.error('Failed to remove session');
        }
    };

    // 🔹 Clear All
    const clearAllSessions = async () => {
        clearingAll.value = true;
        try {
            await axios.delete('/sessions');
            // Keep only current session locally or refresh
            await fetchSessions();
            message.success('All other devices logged out');
        } catch (e) {
            message.error('Action failed');
        } finally {
            clearingAll.value = false;
        }
    };

    const formatRelativeTime = (timestamp) => dayjs.unix(timestamp).fromNow();

    onMounted(fetchSessions);
</script>

<style scoped>
    .page-wrapper {
        min-height: 100vh;
        padding: 24px 0;
    }

    .content-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 16px;
    }

    .shadow-card {
        border-radius: 12px;
        transition: all 0.3s ease;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    }

    .shadow-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
    }

    .current-device-card {
        border: 1px solid transparent;
        /* Border color set via inline style */
        box-shadow: 0 4px 12px rgba(24, 144, 255, 0.15);
    }

    .device-icon-box {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    .session-details {
        display: flex;
        flex-direction: column;
        gap: 8px;
        font-size: 13px;
    }

    .detail-row {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .text-muted {
        opacity: 0.5;
    }

    .payload-box {
        padding: 10px;
        font-size: 11px;
        overflow-x: auto;
    }

    .payload-text {
        margin: 0;
        white-space: pre-wrap;
        word-break: break-all;
        font-family: monospace;
    }
</style>