<script setup>
import { Head, router } from '@inertiajs/vue3';
import { 
    WarningOutlined, 
    SyncOutlined,
    ArrowLeftOutlined,
    FilterOutlined,
    FileSearchOutlined
} from '@ant-design/icons-vue';
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3'
import PageHeader from '@/Pages/components/PageHeader.vue';
import VueApexCharts from 'vue3-apexcharts';

const props = defineProps({
    logs: Object,
    filters: Object,
    distribution: Array
});

const filterLevel = ref(props.filters.level || '');

const applyFilter = () => {
    router.get(route('system.errors'), { level: filterLevel.value }, { preserveState: true });
};

// --- Error Chart (Donut) ---
const errorOptions = computed(() => ({
    chart: { type: 'donut' },
    labels: Array.isArray(props.distribution) ? props.distribution.map(i => i.type) : [],
    colors: ['#ff4d4f', '#faad14', '#1890ff', '#8c8c8c'],
    legend: { position: 'right' },
    plotOptions: { 
        pie: { 
            donut: { 
                size: '75%', 
                labels: { 
                    show: true, 
                    total: { 
                        show: true, 
                        label: 'Total Errors',
                        formatter: () => props.logs?.total || 0
                    } 
                } 
            } 
        } 
    }
}));
const errorSeries = computed(() => Array.isArray(props.distribution) ? props.distribution.map(i => i.value) : []);

const getLevelColor = (level) => {
    switch (level) {
        case 'ERROR': return 'error';
        case 'WARNING': return 'warning';
        case 'CRITICAL': return 'magenta';
        default: return 'default';
    }
};

const columns = [
    { title: 'Timestamp', dataIndex: 'date', key: 'date', width: 220 },
    { title: 'Level', dataIndex: 'level', key: 'level', width: 120 },
    { title: 'Message', dataIndex: 'message', key: 'message' },
];
</script>

<template>
    <a-config-provider>
        <PageHeader
            title="Error Intelligence Analysis"
            sub-title="In-depth diagnostic view of your system's error logs."
        >
            <template #extra>
                <a-space>
                    <Link :href="route('system.control')">
                        <a-button type="default">
                            <template #icon><ArrowLeftOutlined /></template>
                            Back
                        </a-button>
                    </Link>
                    <a-select v-model:value="filterLevel" placeholder="Filter by Level" style="width: 150px" @change="applyFilter" allowClear>
                        <a-select-option value="ERROR">ERROR</a-select-option>
                        <a-select-option value="WARNING">WARNING</a-select-option>
                        <a-select-option value="CRITICAL">CRITICAL</a-select-option>
                        <a-select-option value="INFO">INFO</a-select-option>
                    </a-select>
                    <a-button @click="$inertia.reload()">
                        <template #icon><SyncOutlined /></template>
                        Refresh Analysis
                    </a-button>
                </a-space>
            </template>
        </PageHeader>

        <div style="padding: 24px">
            <a-row :gutter="[24, 24]">
                <!-- Analysis Section -->
                <a-col :xs="24" :lg="8">
                    <a-card title="Error Distribution" :bordered="false">
                        <template #extra><FilterOutlined /></template>
                        <VueApexCharts height="300" type="donut" :options="errorOptions" :series="errorSeries" />
                    </a-card>
                </a-col>

                <!-- List Section -->
                <a-col :xs="24" :lg="16">
                    <a-card title="Diagnostic Log Stream" :bordered="false">
                        <template #extra><FileSearchOutlined /></template>
                        <a-table 
                            :columns="columns" 
                            :data-source="logs.data"
                            size="middle"
                            :pagination="{
                                current: logs.current_page,
                                pageSize: logs.per_page,
                                total: logs.total,
                                onChange: (page) => $inertia.visit(route('system.errors', { page, level: filterLevel }))
                            }"
                        >
                            <template #bodyCell="{ column, record }">
                                <template v-if="column.key === 'level'">
                                    <a-tag :color="getLevelColor(record.level)">{{ record.level }}</a-tag>
                                </template>
                                <template v-if="column.key === 'message'">
                                    <a-typography-paragraph ellipsis="{ rows: 2, expandable: true, symbol: 'more' }" style="margin: 0">
                                        {{ record.message }}
                                    </a-typography-paragraph>
                                </template>
                            </template>
                        </a-table>
                    </a-card>
                </a-col>
            </a-row>
        </div>
    </a-config-provider>
</template>






