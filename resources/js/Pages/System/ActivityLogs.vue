<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { 
    HistoryOutlined, 
    InfoCircleOutlined,
    UserOutlined,
    ClockCircleOutlined,
    ArrowLeftOutlined,
    EyeOutlined
} from '@ant-design/icons-vue';
import { ref } from 'vue';
import PageHeader from '@/Pages/components/PageHeader.vue';

const props = defineProps({
    logs: Object
});

const columns = [
    { title: 'Time', dataIndex: 'created_at', key: 'time', width: 180 },
    { title: 'User', dataIndex: 'causer', key: 'causer', width: 150 },
    { title: 'Action', dataIndex: 'description', key: 'description' },
    { title: 'Resource', dataIndex: 'subject_type', key: 'resource', width: 150 },
    { title: 'ID', dataIndex: 'subject_id', key: 'subject_id', width: 80 },
    { title: 'Details', key: 'details', fixed: 'right', width: 100 },
];

const selectedProperties = ref(null);
const modalVisible = ref(false);

const showDetails = (record) => {
    selectedProperties.value = record.properties;
    modalVisible.value = true;
};
</script>

<template>
    <a-config-provider>
        <PageHeader
            title="System Activity History"
            sub-title="Detailed audit logs of who did what within the system."
        >
            <template #extra>
                <a-space>
                    <Link :href="route('system.control')">
                        <a-button type="default">
                            <template #icon><ArrowLeftOutlined /></template>
                            Back
                        </a-button>
                    </Link>
                    <a-button type="primary" @click="$inertia.reload()">
                        <template #icon><HistoryOutlined /></template>
                        Refresh
                    </a-button>
                </a-space>
            </template>
        </PageHeader>

        <div style="padding: 24px">
            <a-card :bordered="false">
                <a-table 
                    :columns="columns" 
                    :data-source="logs.data" 
                    :pagination="{
                        current: logs.current_page,
                        pageSize: logs.per_page,
                        total: logs.total,
                        onChange: (page) => $inertia.visit(route('system.activity', { page }))
                    }"
                    size="middle"
                >
                    <!-- Custom Render for User -->
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'causer'">
                            <a-space>
                                <a-avatar size="small"><template #icon><UserOutlined /></template></a-avatar>
                                <a-typography-text strong>{{ record.causer }}</a-typography-text>
                            </a-space>
                        </template>

                        <template v-if="column.key === 'time'">
                            <a-space direction="vertical" :size="0">
                                <a-typography-text>{{ record.created_at_human }}</a-typography-text>
                                <a-typography-text type="secondary" style="font-size: 11px">{{ record.created_at }}</a-typography-text>
                            </a-space>
                        </template>

                        <template v-if="column.key === 'resource'">
                            <a-tag color="blue">{{ record.subject_type }}</a-tag>
                        </template>

                        <template v-if="column.key === 'description'">
                            <a-typography-text>{{ record.description }}</a-typography-text>
                        </template>

                        <template v-if="column.key === 'details'">
                            <a-button type="link" size="small" @click="showDetails(record)">
                                <template #icon><EyeOutlined /></template>
                                View
                            </a-button>
                        </template>
                    </template>
                </a-table>
            </a-card>
        </div>

        <!-- Details Modal -->
        <a-modal v-model:visible="modalVisible" title="Activity Details" :footer="null" width="600px">
            <pre style="background: #f5f5f5; padding: 16px; border-radius: 8px; overflow: auto">
                {{ JSON.stringify(selectedProperties, null, 2) }}
            </pre>
        </a-modal>
    </a-config-provider>
</template>






