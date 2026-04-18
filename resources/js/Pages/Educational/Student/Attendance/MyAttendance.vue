<template>
    <AuthenticatedLayout :header-title="t('my_attendance')">
        <a-page-header
            class="responsive-header"
            :title="student.name"
            style="padding: 0 0 24px 0;"
        >
            <template #subTitle>
                {{ t('attendance_summary_for') }} {{ monthValue.format('MMMM YYYY') }}
            </template>
            <template #tags>
                <a-tag color="blue" style="font-weight: bold;">{{ student.code }}</a-tag>
            </template>
            <template #extra>
                <a-space wrap>
                    <div class="filter-item">
                        <span class="filter-label">{{ t('month') }}:</span>
                        <a-date-picker v-model:value="monthValue" picker="month" format="YYYY-MM" @change="handleFilterChange" :allowClear="false" />
                    </div>
                    <div class="filter-item">
                        <span class="filter-label">{{ t('subject') }}:</span>
                        <a-select v-model:value="form.subject_id" style="min-width: 180px" :placeholder="t('all_subjects')" @change="handleFilterChange" allowClear>
                            <a-select-option v-for="sub in subjects" :key="sub.id" :value="sub.id">
                                {{ sub.name }}
                            </a-select-option>
                        </a-select>
                    </div>
                </a-space>
            </template>
        </a-page-header>

        <div class="p-4 sm:p-6 lg:p-8">
            <!-- 📊 Summary Statistics -->
            <a-row :gutter="[16, 16]" style="margin-bottom: 24px;">
                <a-col :xs="12" :sm="6">
                    <a-card :bordered="false" class="stat-card present shadow-sm">
                        <a-statistic :title="t('present')" :value="stats.present" :value-style="{ color: '#3f8600' }">
                            <template #prefix><CheckCircleOutlined /></template>
                        </a-statistic>
                    </a-card>
                </a-col>
                <a-col :xs="12" :sm="6">
                    <a-card :bordered="false" class="stat-card absent shadow-sm">
                        <a-statistic :title="t('absent')" :value="stats.absent" :value-style="{ color: '#cf1322' }">
                            <template #prefix><CloseCircleOutlined /></template>
                        </a-statistic>
                    </a-card>
                </a-col>
                <a-col :xs="12" :sm="6">
                    <a-card :bordered="false" class="stat-card late shadow-sm">
                        <a-statistic :title="t('late')" :value="stats.late" :value-style="{ color: '#faad14' }">
                            <template #prefix><ClockCircleOutlined /></template>
                        </a-statistic>
                    </a-card>
                </a-col>
                <a-col :xs="12" :sm="6">
                    <a-card :bordered="false" class="stat-card leave shadow-sm">
                        <a-statistic :title="t('permission')" :value="stats.permission" :value-style="{ color: '#1890ff' }">
                            <template #prefix><FileProtectOutlined /></template>
                        </a-statistic>
                    </a-card>
                </a-col>
            </a-row>

            <!-- 📋 Attendance History -->
            <a-card :bordered="false" style="border-radius: 12px;" class="shadow-sm">
                <template #title>
                    <span style="font-weight: 600; font-size: 18px;">📅 {{ t('attendance_history') }}</span>
                </template>

                <a-table 
                    :dataSource="attendances" 
                    :columns="columns" 
                    :pagination="false" 
                    rowKey="id" 
                    size="middle"
                    :scroll="{ x: 'max-content' }">
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'attendance_date'">
                            <span class="font-medium">{{ dayjs(record.attendance_date).format('DD MMM YYYY') }}</span>
                            <div class="text-xs text-gray-400">{{ dayjs(record.attendance_date).format('dddd') }}</div>
                        </template>
                        <template v-if="column.key === 'status'">
                            <a-tag :color="getStatusColor(record.status)" class="status-tag">
                                {{ t(record.status.toLowerCase()) }}
                            </a-tag>
                        </template>
                    </template>
                </a-table>
            </a-card>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ref, reactive, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { router } from '@inertiajs/vue3';
import dayjs from 'dayjs';
import { 
    CheckCircleOutlined, 
    CloseCircleOutlined, 
    ClockCircleOutlined, 
    FileProtectOutlined 
} from '@ant-design/icons-vue';

const { t } = useI18n();

const props = defineProps({
    attendances: Array,
    subjects: Array,
    filters: Object,
    stats: Object,
    student: Object
});

const form = reactive({
    month: props.filters.month,
    subject_id: props.filters.subject_id ? parseInt(props.filters.subject_id) : undefined
});

const monthValue = ref(dayjs(props.filters.month, 'YYYY-MM'));

const columns = computed(() => [
    { title: t('date'), dataIndex: 'attendance_date', key: 'attendance_date', width: 140 },
    { title: t('subject'), dataIndex: ['subject', 'name'], key: 'subject' },
    { title: t('status'), dataIndex: 'status', key: 'status', align: 'center', width: 100 },
    { title: t('remark'), dataIndex: 'description', key: 'description' },
]);

const handleFilterChange = () => {
    form.month = monthValue.value.format('YYYY-MM');
    router.get(route('student.myAttendance'), form, {
        preserveState: true,
        preserveScroll: true
    });
};

const getStatusColor = (status) => {
    const s = status ? status.toLowerCase() : '';
    switch (s) {
        case 'present': return 'success';
        case 'absent': return 'error';
        case 'late': return 'warning';
        case 'permission':
        case 'excused': return 'processing';
        default: return 'default';
    }
};
</script>

<style scoped>
.stat-card {
    border-radius: 12px;
    transition: transform 0.2s;
}
.stat-card:hover {
    transform: translateY(-2px);
}
.present { border-left: 4px solid #52c41a; }
.absent { border-left: 4px solid #ff4d4f; }
.late { border-left: 4px solid #faad14; }
.leave { border-left: 4px solid #1890ff; }

.filter-item {
    display: flex;
    align-items: center;
    gap: 8px;
}
.filter-label {
    font-weight: 500;
    color: #595959;
}
.status-tag {
    min-width: 80px;
    text-align: center;
    border-radius: 4px;
    font-weight: 500;
}

@media (max-width: 576px) {
  .responsive-header :deep(.ant-page-header-heading) {
    flex-direction: column;
    align-items: flex-start;
  }
  .responsive-header :deep(.ant-page-header-heading-extra) {
    margin-top: 16px;
    width: 100%;
  }
  .responsive-header :deep(.ant-page-header-heading-extra .ant-space) {
    width: 100%;
  }
}
</style>
