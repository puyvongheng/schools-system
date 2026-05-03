<script setup>
import { reactive, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { Head, router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import { 
    FileSearchOutlined,
    AppstoreOutlined,
    CalendarOutlined,
    CheckCircleOutlined,
    CloseCircleOutlined,
    ClockCircleOutlined,
    InfoCircleOutlined
} from '@ant-design/icons-vue'
import dayjs from 'dayjs'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    attendances: Array,
    classes: Array,
    activeClass: Object,
    filters: Object
})

const filters = reactive({
    curriculum_subject_id: props.filters.curriculum_subject_id ? Number(props.filters.curriculum_subject_id) : (props.classes[0]?.id || null),
    month: props.filters.month || dayjs().format('YYYY-MM')
})

const handleFilter = () => {
    router.get(route('teachers.students.attendance'), filters, {
        preserveState: true,
        preserveScroll: true
    })
}

watch(() => filters.curriculum_subject_id, handleFilter)
watch(() => filters.month, handleFilter)

const columns = [
    { title: t('student'), key: 'student', width: 250 },
    { title: t('date'), dataIndex: 'attendance_date', key: 'date', width: 120 },
    { title: t('session'), dataIndex: 'session', key: 'session', align: 'center', width: 100 },
    { title: t('status'), key: 'status', align: 'center', width: 120 },
    { title: t('remarks'), dataIndex: 'remarks', key: 'remarks' }
]

const getStatusColor = (status) => {
    switch (status) {
        case 'present': return 'success';
        case 'absent': return 'error';
        case 'permission': return 'warning';
        case 'late': return 'processing';
        default: return 'default';
    }
}
</script>

<template>
    <Head :title="t('student_attendance') || 'Student Attendance'" />
    <AuthenticatedLayout :header-title="t('student_attendance') || 'Student Attendance'">
        <PageHeader 
            :title="t('attendance_tracking') || 'Attendance Tracking'" 
            :sub-title="activeClass ? `${activeClass.curriculum?.major_degree_level?.major?.name} - ${activeClass.subject?.name}` : ''"
        >
            <template #title>
                <div class="d-flex align-items-center gap-3">
                    <div class="header-icon">
                        <FileSearchOutlined />
                    </div>
                    <div>
                        <h2 class="m-0 font-bold text-heading">{{ t('student_attendance') || 'Student Attendance' }}</h2>
                    </div>
                </div>
            </template>
        </PageHeader>

        <div class="p-4 p-md-5">
            <a-card :bordered="false" class="filter-card mb-4 shadow-sm rounded-4">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-6">
                        <label class="filter-label"><AppstoreOutlined /> {{ t('select_class_subject') || 'Select Class & Subject' }}</label>
                        <a-select
                            v-model:value="filters.curriculum_subject_id"
                            class="w-100"
                            size="large"
                        >
                            <a-select-option v-for="c in classes" :key="c.id" :value="c.id">
                                {{ c.curriculum?.major_degree_level?.major?.name }} - {{ c.subject?.name }}
                            </a-select-option>
                        </a-select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="filter-label"><CalendarOutlined /> {{ t('month') || 'Month' }}</label>
                        <a-date-picker 
                            v-model:value="filters.month" 
                            picker="month" 
                            value-format="YYYY-MM"
                            class="w-100"
                            size="large"
                        />
                    </div>
                </div>
            </a-card>

            <a-card :bordered="false" class="table-card shadow-sm rounded-4">
                <div v-if="!activeClass" class="text-center py-5">
                    <a-empty :description="t('no_class_selected') || 'Please select a class to view attendance'" />
                </div>
                <a-table 
                    v-else
                    :columns="columns" 
                    :data-source="attendances" 
                    :pagination="{ pageSize: 15 }"
                    :scroll="{ x: 800 }"
                    class="portal-table"
                >
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'student'">
                            <div class="d-flex align-items-center gap-3">
                                <AvatarTable 
                                    :avatar="record.student?.user_information?.avatar" 
                                    :firstName="record.student?.user_information?.full_name"
                                />
                                <div>
                                    <div class="font-bold text-heading">{{ record.student?.user_information?.full_name }}</div>
                                    <div class="text-xs text-muted">{{ record.student?.code }}</div>
                                </div>
                            </div>
                        </template>

                        <template v-if="column.key === 'date'">
                            <span class="text-xs font-semibold">{{ dayjs(record.attendance_date).format('DD MMM YYYY') }}</span>
                        </template>

                        <template v-if="column.key === 'status'">
                            <a-tag :color="getStatusColor(record.status)" class="rounded-pill px-3 text-uppercase font-bold text-xs">
                                {{ record.status }}
                            </a-tag>
                        </template>
                    </template>
                </a-table>
            </a-card>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.header-icon {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, v-bind('token.colorWarning'), v-bind('token.colorWarningActive'));
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
    box-shadow: 0 4px 12px v-bind('token.colorWarning + "40"');
}

.filter-label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 8px;
    color: v-bind('token.colorTextDescription');
}

.portal-table :deep(.ant-table-thead > tr > th) {
    background: v-bind('token.colorFillAlter');
    font-weight: 700;
}

.text-heading { color: v-bind('token.colorTextHeading'); }
.text-muted { color: v-bind('token.colorTextDescription'); }
</style>
