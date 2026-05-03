<template>
    <AuthenticatedLayout :header-title="t('my_attendance')">
        <PageHeader
            :title="student.name"
            :sub-title="t('attendance_summary_for') + ' ' + monthValue.format('MMMM YYYY')"
        >
            <template #title>
                <a-space>
                    <span>{{ student.name }}</span>
                    <a-tag color="blue" style="font-weight: bold;">{{ student.code }}</a-tag>
                </a-space>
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
        </PageHeader>

        <div class="p-4 sm:p-6 lg:p-8">
            <!-- 📊 Summary Statistics -->
            <DashboardStats :stats="attendanceStats" style="margin-bottom: 24px;" />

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
import PageHeader from '@/Pages/components/PageHeader.vue';
import DashboardStats from '@/Pages/components/dashboard/DashboardStats.vue';
import { isDarkMode } from '@/theme/store/theme'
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

const attendanceStats = computed(() => [
    {
        title: t('present'),
        value: props.stats.present,
        icon: CheckCircleOutlined,
        color: '#52c41a',
        trend: 'Present',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #162312 0%, #111827 100%)' : 'linear-gradient(135deg, #f6ffed 0%, #ffffff 100%)'
    },
    {
        title: t('absent'),
        value: props.stats.absent,
        icon: CloseCircleOutlined,
        color: '#ff4d4f',
        trend: 'Absent',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #2a1215 0%, #111827 100%)' : 'linear-gradient(135deg, #fff1f0 0%, #ffffff 100%)'
    },
    {
        title: t('late'),
        value: props.stats.late,
        icon: ClockCircleOutlined,
        color: '#faad14',
        trend: 'Late',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #2b2111 0%, #111827 100%)' : 'linear-gradient(135deg, #fffbe6 0%, #ffffff 100%)'
    },
    {
        title: t('permission'),
        value: props.stats.permission,
        icon: FileProtectOutlined,
        color: '#1890ff',
        trend: 'Permission',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #111a2c 0%, #111827 100%)' : 'linear-gradient(135deg, #e6f7ff 0%, #ffffff 100%)'
    }
]);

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

</style>
