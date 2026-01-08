<template>
    <AuthenticatedLayout :header-title="'Master Session Control'">

        <div class="page-wrapper" :style="{ backgroundColor: token.colorBgLayout }">
            <div class="content-container">

                <!-- 📊 Admin Stats Bar -->
                <a-row :gutter="16" class="mb-4">
                    <a-col :span="8">
                        <a-card size="small" :bordered="false" class="stat-card">
                            <a-statistic title="Total Active Sessions" :value="sessions.length" prefix="🟢" />
                        </a-card>
                    </a-col>
                    <a-col :span="8">
                        <a-card size="small" :bordered="false" class="stat-card">
                            <a-statistic title="Mobile Devices" :value="countMobile" prefix="📱" />
                        </a-card>
                    </a-col>
                    <a-col :span="8">
                        <a-card size="small" :bordered="false" class="stat-card">
                            <a-statistic title="Unique Users" :value="uniqueUsers" prefix="busts_in_silhouette" />
                        </a-card>
                    </a-col>
                </a-row>

                <!-- 🎛️ Control Bar -->
                <div class="control-bar mb-3 p-3 shadow-sm rounded-lg"
                    :style="{ backgroundColor: token.colorBgContainer }">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

                        <!-- Search -->
                        <div class="d-flex gap-2" style="width: 300px;">
                            <a-input v-model:value="searchText" placeholder="Search User, IP, or OS..." allow-clear>
                                <template #prefix>
                                    <SearchOutlined class="text-muted" />
                                </template>
                            </a-input>
                        </div>

                        <!-- Actions -->
                        <div class="d-flex gap-2">
                            <a-button @click="fetchSessions" :loading="loading">
                                <ReloadOutlined /> Refresh
                            </a-button>

                            <a-popconfirm title="Revoke selected sessions?" :disabled="!hasSelected"
                                @confirm="bulkRevoke">
                                <a-button type="primary" danger :disabled="!hasSelected" :loading="bulkLoading">
                                    <DeleteOutlined /> Revoke Selected ({{ selectedRowKeys.length }})
                                </a-button>
                            </a-popconfirm>
                        </div>
                    </div>
                </div>

                <!-- 📋 Master Table -->
                <a-card :bordered="false" class="shadow-sm" :body-style="{ padding: '0' }">
                    <a-table :columns="columns" :data-source="filteredSessions"
                        :row-selection="{ selectedRowKeys: selectedRowKeys, onChange: onSelectChange }"
                        :loading="loading" :pagination="{ pageSize: 10, showSizeChanger: true }" row-key="id"
                        size="middle">
                        <!-- 👤 User Column -->
                        <template #bodyCell="{ column, record }">
                            <template v-if="column.key === 'user'">
                                <div class="d-flex align-items-center gap-2">
                                    <a-avatar :src="record.user?.avatar"
                                        :style="{ backgroundColor: token.colorPrimary }">
                                        {{ record.user?.name?.charAt(0).toUpperCase() || '?' }}
                                    </a-avatar>
                                    <div style="line-height: 1.2;">
                                        <div class="fw-bold">{{ record.user?.name || 'Guest' }}</div>
                                        <small class="text-muted">{{ record.user?.email || 'No Email' }}</small>
                                    </div>
                                </div>
                            </template>

                            <!-- 💻 Device Column -->
                            <template v-else-if="column.key === 'device'">
                                <div class="d-flex align-items-center gap-2">
                                    <component :is="getDeviceIcon(record.agent_info?.platform)"
                                        style="font-size: 18px;" />
                                    <div>
                                        <div>{{ record.agent_info?.platform }}</div>
                                        <a-tag class="m-0 border-0 bg-transparent p-0 text-muted"
                                            style="font-size: 11px;">
                                            {{ record.agent_info?.browser }}
                                        </a-tag>
                                    </div>
                                </div>
                            </template>

                            <!-- 🌍 Location/IP Column -->
                            <template v-else-if="column.key === 'location'">
                                <div>
                                    <a-badge status="processing" :text="record.ip_address"
                                        class="fw-bold font-monospace" />
                                    <div v-if="record.location" class="mt-1" style="font-size: 11px;">
                                        <span>{{ record.location.city }}, {{ record.location.country }}</span>
                                    </div>
                                </div>
                            </template>

                            <!-- ⏰ Last Activity Column -->
                            <template v-else-if="column.key === 'last_activity'">
                                <a-tooltip :title="formatDate(record.last_activity)">
                                    <a-tag :color="getTagColor(record.last_activity)">
                                        {{ formatRelativeTime(record.last_activity) }}
                                    </a-tag>
                                </a-tooltip>
                            </template>

                            <!-- ⚡ Actions -->
                            <template v-else-if="column.key === 'action'">
                                <a-popconfirm title="Kill this session?" @confirm="deleteSession(record.id)">
                                    <a-button type="text" danger size="small">
                                        <PoweroffOutlined />
                                    </a-button>
                                </a-popconfirm>
                            </template>
                        </template>

                        <!-- 📂 Expanded Row (Payload) -->
                        <template #expandedRowRender="{ record }">
                            <div class="p-3 bg-light rounded">
                                <a-descriptions title="Technical Details" size="small" :column="2">
                                    <a-descriptions-item label="Session ID"><a-typography-text copyable>{{ record.id
                                            }}</a-typography-text></a-descriptions-item>
                                    <a-descriptions-item label="User Agent">{{ record.user_agent
                                        }}</a-descriptions-item>
                                    <a-descriptions-item label="Full Payload">
                                        <pre class="mb-0 text-xs"
                                            style="max-height: 100px; overflow: auto;">{{ JSON.stringify(record.decoded_payload, null, 2) }}</pre>
                                    </a-descriptions-item>
                                </a-descriptions>
                            </div>
                        </template>

                    </a-table>
                </a-card>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, computed, onMounted } from 'vue';
    import axios from 'axios';
    import { theme, message } from 'ant-design-vue';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import dayjs from 'dayjs';
    import relativeTime from 'dayjs/plugin/relativeTime';

    // Icons
    import {
        SearchOutlined, ReloadOutlined, DeleteOutlined, PoweroffOutlined,
        WindowsOutlined, AppleOutlined, AndroidOutlined, DesktopOutlined, MobileOutlined
    } from '@ant-design/icons-vue';

    const { useToken } = theme;
    const { token } = useToken();
    dayjs.extend(relativeTime);

    // --- Data ---
    const sessions = ref([]);
    const loading = ref(false);
    const bulkLoading = ref(false);
    const selectedRowKeys = ref([]);
    const searchText = ref('');

    // --- Table Configuration ---
    const columns = [
        { title: 'User', key: 'user', sorter: (a, b) => (a.user?.name || '').localeCompare(b.user?.name || '') },
        { title: 'IP / Location', key: 'location' },
        {
            title: 'Device / Browser', key: 'device', filters: [
                { text: 'Windows', value: 'Windows' },
                { text: 'Mac', value: 'Mac' },
                { text: 'Android', value: 'Android' }
            ], onFilter: (value, record) => record.agent_info?.platform?.includes(value)
        },
        { title: 'Last Seen', key: 'last_activity', sorter: (a, b) => a.last_activity - b.last_activity, defaultSortOrder: 'descend' },
        { title: 'Action', key: 'action', width: 80, align: 'center' },
    ];

    // --- Computed Stats & Search ---
    const filteredSessions = computed(() => {
        if (!searchText.value) return sessions.value;
        const lower = searchText.value.toLowerCase();
        return sessions.value.filter(s =>
            s.user?.name?.toLowerCase().includes(lower) ||
            s.ip_address?.includes(lower) ||
            s.agent_info?.platform?.toLowerCase().includes(lower)
        );
    });

    const countMobile = computed(() => sessions.value.filter(s => s.agent_info?.is_mobile).length);
    const uniqueUsers = computed(() => new Set(sessions.value.map(s => s.user_id)).size);
    const hasSelected = computed(() => selectedRowKeys.value.length > 0);

    // --- Methods ---
    const fetchSessions = async () => {
        loading.value = true;
        try {
            const res = await axios.get('/sessions'); // Ensure this endpoint returns ALL sessions for admin
            sessions.value = res.data;
        } catch (e) {
            message.error('Failed to load data');
        } finally {
            loading.value = false;
        }
    };

    const onSelectChange = (keys) => {
        selectedRowKeys.value = keys;
    };

    const deleteSession = async (id) => {
        try {
            await axios.delete(`/sessions/${id}`);
            sessions.value = sessions.value.filter(s => s.id !== id);
            message.success('Session killed');
        } catch (e) {
            message.error('Failed to revoke');
        }
    };

    const bulkRevoke = async () => {
        bulkLoading.value = true;
        try {
            // Assuming your backend accepts an array of IDs for bulk delete
            await axios.post('/sessions/bulk-delete', { ids: selectedRowKeys.value });
            sessions.value = sessions.value.filter(s => !selectedRowKeys.value.includes(s.id));
            selectedRowKeys.value = [];
            message.success('Selected sessions revoked');
        } catch (e) {
            message.error('Bulk action failed');
        } finally {
            bulkLoading.value = false;
        }
    };

    // --- Helpers ---
    const formatDate = (ts) => dayjs.unix(ts).format('YYYY-MM-DD HH:mm:ss');
    const formatRelativeTime = (ts) => dayjs.unix(ts).fromNow();

    const getTagColor = (ts) => {
        const min = dayjs().diff(dayjs.unix(ts), 'minute');
        if (min < 5) return 'green'; // Online
        if (min < 60) return 'blue';
        return 'default';
    };

    const getDeviceIcon = (platform) => {
        if (!platform) return DesktopOutlined;
        const p = platform.toLowerCase();
        if (p.includes('win')) return WindowsOutlined;
        if (p.includes('mac') || p.includes('ios')) return AppleOutlined;
        if (p.includes('android')) return AndroidOutlined;
        return DesktopOutlined;
    };

    onMounted(fetchSessions);
</script>

<style scoped>
    .page-wrapper {
        min-height: 100vh;
        padding: 24px 0;
    }

    .content-container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 0 16px;
    }

    .stat-card {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
        margin-bottom: 16px;
    }

    .text-xs {
        font-size: 11px;
    }
</style>