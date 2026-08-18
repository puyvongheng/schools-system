<script setup>
import { router, Link } from '@inertiajs/vue3';
import { Deferred } from '@inertiajs/vue3';
import PageHeader from '@/Pages/components/PageHeader.vue';
import { 
    DashboardOutlined, 
    FileTextOutlined, 
    WarningOutlined, 
    CheckCircleOutlined,
    SyncOutlined,
    DeleteOutlined,
    InfoCircleOutlined,
    CloudServerOutlined,
    DatabaseOutlined,
    UserOutlined,
    TeamOutlined,
    LineChartOutlined,
    PieChartOutlined,
    BarChartOutlined,
    HistoryOutlined,
    RocketOutlined,
    ProjectOutlined,
    BugOutlined,
    SettingOutlined,
    ApiOutlined,
    BookOutlined,
    FileMarkdownOutlined
} from '@ant-design/icons-vue';
import { ref, computed } from 'vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
import { message, Modal } from 'ant-design-vue';
import VueApexCharts from 'vue3-apexcharts';

const props = defineProps({
    stats: Object,
    logs: Array,
    charts: Object,
    recent_users: Array,
    activity_logs: Array,
    queue_stats: Object
});

const refreshing = ref(false);
const runningCommand = ref(null);

const refresh = () => {
    refreshing.value = true;
    router.reload({ onFinish: () => refreshing.value = false });
};

const clearLogs = () => {
    Modal.confirm({
        title: t('system_delete_logs_confirm_title') || 'Delete all system logs?',
        content: t('system_delete_logs_confirm_content') || 'This will clear the laravel.log file.',
        okText: t('system_delete_logs_confirm_ok') || 'Yes, clear logs',
        okType: 'danger',
        onOk() {
            router.delete(route('system.logs.clear'), {
                onSuccess: () => message.success(t('system_logs_cleared') || 'Logs cleared')
            });
        }
    });
};

const executeCommand = (cmd) => {
    runningCommand.value = cmd;
    router.post(route('system.command.run'), { command: cmd }, {
        onSuccess: () => {
            message.success(t('system_command_success', { cmd }) || `Command ${cmd} successful`);
            runningCommand.value = null;
        },
        onError: (err) => {
            message.error(t('system_command_failed', { err: Object.values(err)[0] }) || `Failed: ${Object.values(err)[0]}`);
            runningCommand.value = null;
        }
    });
};

const translateErrorType = (type) => {
    switch (type) {
        case 'ERROR': return t('system_level_error') || 'កំហុស (ERROR)';
        case 'WARNING': return t('system_level_warning') || 'ការព្រមាន (WARNING)';
        case 'INFO': return t('system_level_info') || 'ព័ត៌មាន (INFO)';
        case 'DEBUG': return t('system_level_debug') || 'សាកល្បង (DEBUG)';
        default: return type;
    }
};

const translateTableName = (table) => {
    switch (table) {
        case 'users': return t('system_table_users') || 'អ្នកប្រើប្រាស់ (Users)';
        case 'sessions': return t('system_table_sessions') || 'វគ្គសកម្ម (Sessions)';
        case 'tbl_teachers': return t('system_table_teachers') || 'សាស្រ្តាចារ្យ (Teachers)';
        case 'tbl_students': return t('system_table_students') || 'និស្សិត (Students)';
        default: return table;
    }
};

// --- Charts Logic ---
const activityOptions = computed(() => ({
    chart: { id: 'activity-chart', toolbar: { show: false } },
    xaxis: { categories: Array.isArray(props.charts?.activity) ? props.charts.activity.map(i => i.date) : [] },
    stroke: { curve: 'smooth', width: 3 },
    colors: ['#1890ff'],
    fill: { type: 'gradient', gradient: { opacityFrom: 0.6, opacityTo: 0.1 } }
}));
const activitySeries = computed(() => [{ name: t('system_user_growth'), data: Array.isArray(props.charts?.activity) ? props.charts.activity.map(i => i.users) : [] }]);

const errorOptions = computed(() => ({
    labels: Array.isArray(props.charts?.errors) ? props.charts.errors.map(i => translateErrorType(i.type)) : [],
    colors: ['#ff4d4f', '#faad14', '#1890ff', '#8c8c8c'],
    legend: { position: 'bottom' }
}));
const errorSeries = computed(() => Array.isArray(props.charts?.errors) ? props.charts.errors.map(i => i.value) : []);

const dbOptions = computed(() => ({
    chart: { toolbar: { show: false } },
    xaxis: { categories: Array.isArray(props.charts?.db_stats) ? props.charts.db_stats.map(i => translateTableName(i.table)) : [] },
    colors: ['#52c41a'],
    plotOptions: { bar: { borderRadius: 4, horizontal: true } }
}));
const dbSeries = computed(() => [{ name: t('system_db_rows'), data: Array.isArray(props.charts?.db_stats) ? props.charts.db_stats.map(i => i.count) : [] }]);

const getLevelColor = (level) => {
    switch (level) {
        case 'ERROR': return 'error';
        case 'WARNING': return 'warning';
        case 'CRITICAL': return 'magenta';
        default: return 'default';
    }
};
</script>

<template>
    <a-config-provider>
        <PageHeader
            :title="t('system_command_center')"
            :sub-title="t('system_monitoring_desc')"
        >
            <template #extra>
                <a-space>
                    <a-button @click="refresh" :loading="refreshing" type="primary" shape="round">
                        <template #icon><SyncOutlined /></template>
                        {{ t('refresh_intelligence') }}
                    </a-button>
               
                </a-space>
            </template>
        </PageHeader>

        <Deferred :data="['stats', 'logs', 'charts', 'recent_users', 'activity_logs', 'queue_stats']">
            <template #fallback>
                <div style="padding: 24px">
                    <a-row :gutter="[24, 24]" style="margin-bottom: 24px">
                        <a-col v-for="i in 4" :key="i" :xs="24" :md="6">
                            <a-skeleton active :paragraph="{ rows: 2 }" />
                        </a-col>
                    </a-row>
                    <a-row :gutter="[24, 24]">
                        <a-col :xs="24" :lg="16">
                            <a-skeleton active :paragraph="{ rows: 15 }" />
                        </a-col>
                        <a-col :xs="24" :lg="8">
                            <a-skeleton active :paragraph="{ rows: 15 }" />
                        </a-col>
                    </a-row>
                </div>
            </template>




            <!-- Row 1: System Stats & Queue -->
            <a-row :gutter="[24, 24]" style="margin-bottom: 24px">
                <a-col :xs="24" :md="6">
                    <a-card hoverable>
                        <a-statistic :title="t('system_total_users')" :value="stats.total_users">
                            <template #prefix><TeamOutlined style="color: #1890ff" /></template>
                        </a-statistic>
                    </a-card>
                </a-col>
                <a-col :xs="24" :md="6">
                    <a-card hoverable>
                        <a-statistic :title="t('system_queue_pending')" :value="queue_stats.pending">
                            <template #prefix><RocketOutlined style="color: #faad14" /></template>
                        </a-statistic>
                    </a-card>
                </a-col>
                <a-col :xs="24" :md="6">
                    <Link :href="route('system.failed-jobs')">
                        <a-card hoverable>
                            <a-statistic :title="t('system_failed_jobs')" :value="queue_stats.failed">
                                <template #prefix><BugOutlined style="color: #f5222d;" /></template>
                            </a-statistic>
                        </a-card>
                    </Link>
                </a-col>
                 <a-col :xs="24" :md="6">
                    <a-card hoverable>
                        <a-typography-text type="secondary">{{ t('system_storage_usage') }}</a-typography-text>
                        <a-progress :percent="stats.disk_used_percent" status="active" />
                        <div style="font-size: 11px; color: #8c8c8c">{{ stats.disk_free }} {{ t('system_available') }}</div>
                    </a-card>
                </a-col>
            </a-row>

            <a-row :gutter="[24, 24]">
                <!-- Left Column: Activity & Command -->
                <a-col :xs="24" :lg="16">
                    <a-space direction="vertical" style="width: 100%" size="large">
                        

                        <a-card :title="t('system_logs_activity')">
                            <template #extra>
                                <a-space>
                                    <HistoryOutlined />
                                    <a-button type="link" size="small" @click="$inertia.visit(route('system.activities.index'))">{{ t('system_view_all') }}</a-button>

                                
                                </a-space>
                            </template>
                            <a-list size="small" :data-source="activity_logs">
                                <template #renderItem="{ item }">
                                    <a-list-item>
                                        <a-list-item-meta>
                                            <template #title>
                                                <a-typography-text strong>{{ item.causer }}</a-typography-text>
                                                <a-typography-text type="secondary"> {{ item.description }} </a-typography-text>
                                                <a-tag color="blue" style="margin-left: 8px">{{ item.subject_type }}</a-tag>
                                            </template>
                                            <template #description>
                                                {{ item.created_at }}
                                            </template>
                                        </a-list-item-meta>
                                    </a-list-item>
                                </template>
                            </a-list>
                        </a-card>

                        <!-- Syste
                         
                    m Charts -->
                        <a-row :gutter="[24, 24]">
                            <a-col :span="12">
                                <a-card :title="t('log')">
                                    <template #extra>
                                        <a-space>

                                                   <a-button danger @click="clearLogs" size="small" shape="round">
                        <template #icon><DeleteOutlined /></template>
                        {{ t('flush_logs') }}
                    </a-button>
                                            <a-button type="link" size="small" @click="$inertia.visit(route('system.errors'))">{{ t('system_view_details') }}</a-button>
                                        </a-space>
                                    </template>
                                    <VueApexCharts height="200" type="donut" :options="errorOptions" :series="errorSeries" />
                                </a-card>
                            </a-col>
                            <a-col :span="12">
                                <a-card :title="t('system_database_health')">
                                    <template #extra><DatabaseOutlined /></template>
                                    <VueApexCharts height="200" type="bar" :options="dbOptions" :series="dbSeries" />
                                </a-card>
                            </a-col>
                        </a-row>

                        <!-- Event Logs -->
                        <a-card :title="t('system_recent_events')">
                            <a-list size="small" :data-source="logs" :pagination="{ pageSize: 5 }">
                                <template #renderItem="{ item }">
                                    <a-list-item>
                                        <a-list-item-meta>
                                            <template #title>
                                                <a-tag :color="getLevelColor(item.level)">{{ item.level }}</a-tag>
                                                <a-typography-text type="secondary">{{ item.date }}</a-typography-text>
                                            </template>
                                            <template #description>
                                                <a-typography-paragraph ellipsis="{ rows: 1, expandable: true, symbol: 'more' }">
                                                    {{ item.message }}
                                                </a-typography-paragraph>
                                            </template>
                                        </a-list-item-meta>
                                    </a-list-item>
                                </template>
                            </a-list>
                        </a-card>

                    </a-space>
                </a-col>

                <!-- Right Column: Commands & Stats -->
                <a-col :xs="24" :lg="8">
                    <a-space direction="vertical" style="width: 100%" size="large">
                        
                      
 
                        <!-- Artisan Commands -->
                        <a-card :title="t('system_maintenance_commands')">
                            <template #extra><RocketOutlined /></template>
                            <a-space direction="vertical" style="width: 100%">
                                <a-button block @click="executeCommand('cache:clear')" :loading="runningCommand === 'cache:clear'">{{ t('system_clear_all_cache') }}</a-button>
                                <a-button block @click="executeCommand('optimize')" :loading="runningCommand === 'optimize'">{{ t('system_optimize') }}</a-button>
                                <a-button block @click="executeCommand('route:clear')" :loading="runningCommand === 'route:clear'">{{ t('system_clear_routes') }}</a-button>
                                <a-button block @click="executeCommand('view:clear')" :loading="runningCommand === 'view:clear'">{{ t('system_clear_view_cache') }}</a-button>
                            </a-space>
                        </a-card>

                        <!-- System Snapshot -->
                        <a-card :title="t('system_app_environment')">
                            <template #extra>
                                <a-space>
                                    <SettingOutlined />
                                    <a-button type="link" size="small" @click="$inertia.visit(route('system.env'))">{{ t('system_view_overview') }}</a-button>
                                </a-space>
                            </template>
                            <a-descriptions :column="1" size="small" bordered>
                                <a-descriptions-item :label="t('system_environment')"><a-tag color="blue">{{ stats.environment }}</a-tag></a-descriptions-item>
                                <a-descriptions-item :label="t('system_debug_mode')">
                                    <a-tag :color="stats.debug_mode ? 'orange' : 'green'">{{ stats.debug_mode ? t('system_enabled') : t('system_disabled') }}</a-tag>
                                </a-descriptions-item>
                                <a-descriptions-item :label="t('system_php_version')">{{ stats.php_version }}</a-descriptions-item>
                                <a-descriptions-item :label="t('system_laravel_version')">{{ stats.laravel_version }}</a-descriptions-item>
                            </a-descriptions>
                        </a-card>

                    </a-space>
                </a-col>
            </a-row>
        </Deferred>
    </a-config-provider>
</template>






