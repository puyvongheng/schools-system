<script setup>
import { Head, router } from '@inertiajs/vue3';
import { 
    WarningOutlined, 
    SyncOutlined,
    ArrowLeftOutlined,
    DeleteOutlined,
    ReloadOutlined,
    EyeOutlined,
    CloseCircleOutlined,
    CheckCircleOutlined
} from '@ant-design/icons-vue';
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3'
import PageHeader from '@/Pages/components/PageHeader.vue';

const props = defineProps({
    failedJobs: Object,
    filters: Object
});

const searchText = ref(props.filters.search || '');
const activeJob = ref(null);
const detailVisible = ref(false);

const handleSearch = () => {
    router.get(route('system.failed-jobs'), { search: searchText.value }, { preserveState: true });
};

const viewDetail = (record) => {
    activeJob.value = record;
    detailVisible.value = true;
};

const retryJob = (id) => {
    router.post(route('system.failed-jobs.retry', { id }), {}, {
        onSuccess: () => {
            detailVisible.value = false;
        }
    });
};

const deleteJob = (id) => {
    router.delete(route('system.failed-jobs.delete', { id }), {
        onSuccess: () => {
            detailVisible.value = false;
        }
    });
};

const retryAll = () => {
    router.post(route('system.failed-jobs.retry-all'));
};

const clearAll = () => {
    router.delete(route('system.failed-jobs.clear-all'));
};

const formatPayload = (payloadStr) => {
    try {
        const parsed = JSON.parse(payloadStr);
        return JSON.stringify(parsed, null, 2);
    } catch (e) {
        return payloadStr;
    }
};

const columns = [
    { title: 'ID', dataIndex: 'id', key: 'id', width: 80 },
    { title: 'Connection', dataIndex: 'connection', key: 'connection', width: 130 },
    { title: 'Queue', dataIndex: 'queue', key: 'queue', width: 130 },
    { title: 'Failed At', dataIndex: 'failed_at', key: 'failed_at', width: 200 },
    { title: 'UUID / Payload Info', dataIndex: 'uuid', key: 'uuid' },
    { title: 'Actions', key: 'actions', width: 150, align: 'center' }
];
</script>

<template>
    <Head title="Failed Jobs Control Center" />
    
    <a-config-provider>
        <PageHeader
            title="Failed Jobs Control Center"
            sub-title="Inspect, debug, retry, or clear background queue jobs that failed during execution."
        >
            <template #extra>
                <a-space>
                    <Link :href="route('system.control')">
                        <a-button type="default">
                            <template #icon><ArrowLeftOutlined /></template>
                            Back
                        </a-button>
                    </Link>
                    <a-input-search
                        v-model:value="searchText"
                        placeholder="Search failed jobs..."
                        style="width: 250px"
                        @search="handleSearch"
                        allowClear
                    />
                    <a-button type="primary" danger @click="clearAll" :disabled="!failedJobs.data.length">
                        <template #icon><DeleteOutlined /></template>
                        Clear All
                    </a-button>
                    <a-button type="primary" style="background-color: #52c41a; border-color: #52c41a" @click="retryAll" :disabled="!failedJobs.data.length">
                        <template #icon><ReloadOutlined /></template>
                        Retry All
                    </a-button>
                    <a-button @click="$inertia.reload()">
                        <template #icon><SyncOutlined /></template>
                        Refresh
                    </a-button>
                </a-space>
            </template>
        </PageHeader>

        <div style="padding: 24px">
            <a-card :bordered="false" class="premium-card">
                <a-table 
                    :columns="columns" 
                    :data-source="failedJobs.data"
                    size="middle"
                    :pagination="{
                        current: failedJobs.current_page,
                        pageSize: failedJobs.per_page,
                        total: failedJobs.total,
                        onChange: (page) => $inertia.visit(route('system.failed-jobs', { page, search: searchText }))
                    }"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'uuid'">
                            <div class="payload-summary">
                                <span class="uuid-badge">{{ record.uuid }}</span>
                                <span class="message-preview">{{ record.exception.substring(0, 120) }}...</span>
                            </div>
                        </template>
                        <template v-if="column.key === 'actions'">
                            <a-space>
                                <a-button type="primary" size="small" @click="viewDetail(record)">
                                    <template #icon><EyeOutlined /></template>
                                </a-button>
                                <a-popconfirm
                                    title="Are you sure you want to retry this job?"
                                    ok-text="Yes"
                                    cancel-text="No"
                                    @confirm="retryJob(record.id)"
                                >
                                    <a-button type="default" size="small" style="color: #52c41a; border-color: #52c41a">
                                        <template #icon><ReloadOutlined /></template>
                                    </a-button>
                                </a-popconfirm>
                                <a-popconfirm
                                    title="Delete this failed job log?"
                                    ok-text="Yes"
                                    cancel-text="No"
                                    @confirm="deleteJob(record.id)"
                                >
                                    <a-button type="primary" danger size="small">
                                        <template #icon><DeleteOutlined /></template>
                                    </a-button>
                                </a-popconfirm>
                            </a-space>
                        </template>
                    </template>
                </a-table>
            </a-card>
        </div>

        <!-- Detail Drawer -->
        <a-drawer
            v-model:visible="detailVisible"
            title="🐞 Failed Job Intelligence details"
            width="800"
            placement="right"
            :closable="true"
        >
            <div v-if="activeJob" class="drawer-content">
                <div class="meta-section">
                    <a-descriptions title="Job Metadata" bordered :column="2">
                        <a-descriptions-item label="Job ID">{{ activeJob.id }}</a-descriptions-item>
                        <a-descriptions-item label="UUID">{{ activeJob.uuid }}</a-descriptions-item>
                        <a-descriptions-item label="Connection">{{ activeJob.connection }}</a-descriptions-item>
                        <a-descriptions-item label="Queue">{{ activeJob.queue }}</a-descriptions-item>
                        <a-descriptions-item label="Failed At" :span="2">{{ activeJob.failed_at }}</a-descriptions-item>
                    </a-descriptions>
                </div>

                <div class="trace-section" style="margin-top: 24px">
                    <h3>Exception stack trace</h3>
                    <div class="exception-box">
                        <code>{{ activeJob.exception }}</code>
                    </div>
                </div>

                <div class="payload-section" style="margin-top: 24px">
                    <h3>Job Payload</h3>
                    <div class="payload-box">
                        <pre><code>{{ formatPayload(activeJob.payload) }}</code></pre>
                    </div>
                </div>

                <div class="drawer-actions" style="margin-top: 32px; text-align: right">
                    <a-space>
                        <a-popconfirm
                            title="Delete this failed job log?"
                            ok-text="Yes"
                            cancel-text="No"
                            @confirm="deleteJob(activeJob.id)"
                        >
                            <a-button type="primary" danger>
                                <template #icon><DeleteOutlined /></template>
                                Delete Log
                            </a-button>
                        </a-popconfirm>
                        <a-popconfirm
                            title="Are you sure you want to retry this job?"
                            ok-text="Yes"
                            cancel-text="No"
                            @confirm="retryJob(activeJob.id)"
                        >
                            <a-button type="primary" style="background-color: #52c41a; border-color: #52c41a">
                                <template #icon><ReloadOutlined /></template>
                                Retry Job
                            </a-button>
                        </a-popconfirm>
                    </a-space>
                </div>
            </div>
        </a-drawer>
    </a-config-provider>
</template>

<style scoped>
.premium-card {
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
}

.payload-summary {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.uuid-badge {
    font-family: monospace;
    font-size: 11px;
    background-color: #f5f5f5;
    padding: 2px 6px;
    border-radius: 4px;
    color: #666;
    width: fit-content;
}

.message-preview {
    font-size: 13px;
    color: #ff4d4f;
    font-family: monospace;
}

.exception-box {
    background-color: #1e1e1e;
    color: #f8f8f2;
    padding: 16px;
    border-radius: 8px;
    max-height: 250px;
    overflow-y: auto;
    font-family: monospace;
    font-size: 12px;
    white-space: pre-wrap;
    word-break: break-all;
}

.payload-box {
    background-color: #2d3748;
    color: #edf2f7;
    padding: 16px;
    border-radius: 8px;
    max-height: 250px;
    overflow-y: auto;
    font-family: monospace;
    font-size: 12px;
}
</style>
