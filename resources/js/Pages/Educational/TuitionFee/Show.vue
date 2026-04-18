<template>
    <AuthenticatedLayout :header-title="t_title">
        <div class="tuition-detail-container">
            <!-- Header Section -->
            <a-page-header
                class="detail-header responsive-header"
                @back="() => $inertia.visit(route('educational.structure.tuition-fees.index'))"
                :title="tuitionFee.major_degree_level?.major?.name"
                :sub-title="`${tuitionFee.major_degree_level?.degree_level?.name} - ឆ្នាំទី ${tuitionFee.year_level}`"
            >
                <template #extra>
                    <a-space size="middle" wrap>
                        <div class="fee-display">
                            <span class="fee-label">តម្លៃសិក្សាសរុប:</span>
                            <span class="fee-amount">${{ Number(tuitionFee.fee_amount).toLocaleString(undefined, {minimumFractionDigits: 2}) }}</span>
                        </div>
                        <a-tag :color="tuitionFee.is_active ? 'green' : 'red'" class="status-tag">
                            {{ tuitionFee.is_active ? 'កំពុងប្រើប្រាស់ (Active)' : 'ផ្អាក (Inactive)' }}
                        </a-tag>
                        <a-button type="primary" ghost @click="() => $inertia.visit(route('educational.structure.tuition-fees.index', { edit: tuitionFee.id }))">
                            <EditOutlined /> កែសម្រួល
                        </a-button>
                    </a-space>
                </template>
            </a-page-header>

            <!-- Main Info Cards -->
            <a-row :gutter="[16, 16]">
                <!-- Basic Info -->
                <a-col :span="24">
                    <a-card :bordered="false" class="info-card">
                        <a-descriptions 
                            bordered 
                            title="ព័ត៌មានមូលដ្ឋាន" 
                            :column="{ xxl: 4, xl: 3, lg: 3, md: 3, sm: 2, xs: 1 }"
                        >
                            <a-descriptions-item label="កម្រិតសិក្សា">{{ tuitionFee.major_degree_level?.degree_level?.name }}</a-descriptions-item>
                            <a-descriptions-item label="ជំនាញ">{{ tuitionFee.major_degree_level?.major?.name }}</a-descriptions-item>
                            <a-descriptions-item label="ឆ្នាំសិក្សា">{{ tuitionFee.academic_year?.name }}</a-descriptions-item>
                            <a-descriptions-item label="ឆ្នាំទី">ឆ្នាំទី {{ tuitionFee.year_level }}</a-descriptions-item>
                            <a-descriptions-item label="ការពណ៌នា" :span="2">
                                {{ tuitionFee.description || 'គ្មានការពណ៌នា' }}
                            </a-descriptions-item>
                        </a-descriptions>
                    </a-card>
                </a-col>

                <!-- Statistics Cards -->
                <a-col :xs="24" :md="8">
                    <a-card :bordered="false" class="stat-card blue-border">
                        <a-statistic
                            title="សិស្សសរុប (Total Students)"
                            :value="totalStudents || 0"
                            :value-style="{ color: '#1890ff', fontWeight: '700' }"
                        >
                            <template #prefix>
                                <TeamOutlined />
                            </template>
                            <template #suffix>
                                <small style="font-size: 14px; color: #8c8c8c; margin-left: 8px">នាក់</small>
                            </template>
                        </a-statistic>
                    </a-card>
                </a-col>
                <a-col :xs="24" :md="8">
                    <a-card :bordered="false" class="stat-card gold-border">
                        <a-statistic
                            title="សិស្សអាហារូបករណ៍ (Scholarships)"
                            :value="scholarshipCount || 0"
                            :value-style="{ color: '#faad14', fontWeight: '700' }"
                        >
                            <template #prefix>
                                <TrophyOutlined />
                            </template>
                            <template #suffix>
                                <small style="font-size: 14px; color: #8c8c8c; margin-left: 8px">នាក់</small>
                            </template>
                        </a-statistic>
                    </a-card>
                </a-col>
                <a-col :xs="24" :md="8">
                    <a-card :bordered="false" class="stat-card green-border">
                        <a-statistic
                            title="ទឹកប្រាក់ប្រមូលបាន (Collected)"
                            :value="totalFinancials.paid || 0"
                            :value-style="{ color: '#52c41a', fontWeight: '700' }"
                        >
                            <template #prefix>
                                <DollarOutlined />
                            </template>
                            <template #suffix>
                                <small style="font-size: 11px; color: #8c8c8c; margin-left: 4px">
                                    / ${{ Number(totalFinancials.expected).toLocaleString() }}
                                </small>
                            </template>
                        </a-statistic>
                    </a-card>
                </a-col>

                <!-- Curriculums Table -->
                <a-col :span="24">
                    <a-card 
                        title="កម្មវិធីសិក្សាដែលពាក់ព័ន្ធ (Associated Curriculums)" 
                        :bordered="false"
                    >
                        <template #extra>
                            <BookOutlined style="color: #1890ff" />
                        </template>
                        
                        <a-table 
                            :columns="curriculumColumns" 
                            :data-source="curriculums" 
                            row-key="id" 
                            :pagination="false"
                            size="middle"
                            bordered
                        >
                            <template #bodyCell="{ column, record, index }">
                                <template v-if="column.key === 'index'">{{ index + 1 }}</template>
                                <template v-if="column.key === 'shift'">
                                    <a-tag color="blue" v-if="record.study_shift">{{ record.study_shift.name }}</a-tag>
                                </template>
                                <template v-if="column.key === 'semester'">
                                    <span v-if="record.semester">ឆមាសទី {{ record.semester.name }}</span>
                                </template>
                                <template v-if="column.key === 'status'">
                                    <a-badge :status="record.is_active ? 'success' : 'error'" :text="record.is_active ? 'សកម្ម' : 'អសកម្ម'" />
                                </template>
                            </template>
                        </a-table>
                        <a-empty v-if="!curriculums?.length" :description="'មិនមានកម្មវិធីសិក្សា'" class="my-4" />
                    </a-card>
                </a-col>

                <!-- Students Table -->
                <a-col :span="24">
                    <a-card title="បញ្ជីឈ្មោះសិស្ស (Student List)" :bordered="false">
                        <template #extra>
                            <UserOutlined style="color: #1890ff" />
                        </template>

                        <a-table 
                            :columns="studentColumns" 
                            :data-source="students" 
                            row-key="id" 
                            size="middle"
                            :pagination="{ pageSize: 10, showSizeChanger: true }"
                            bordered
                        >
                            <template #bodyCell="{ column, record, index }">
                                <template v-if="column.key === 'index'">{{ index + 1 }}</template>
                                <template v-if="column.key === 'avatar'">
                                    <a-avatar :size="32" class="avatar-khmer">
                                        {{ record.first_name?.charAt(0) }}
                                    </a-avatar>
                                </template>
                                <template v-if="column.key === 'scholarship'">
                                    <a-tag v-if="record.has_scholarship" color="gold" style="margin: 0">
                                        <TrophyOutlined /> អាហារូបករណ៍
                                    </a-tag>
                                    <span v-else class="text-muted">-</span>
                                </template>
                                <template v-if="column.key === 'enrollment_status'">
                                    <a-tag :color="record.is_enrolled ? 'green' : 'orange'" style="margin: 0">
                                        <component :is="record.is_enrolled ? 'CheckCircleOutlined' : 'ExclamationCircleOutlined'" />
                                        {{ record.is_enrolled ? ' មានថ្នាក់' : ' គ្មានថ្នាក់' }}
                                    </a-tag>
                                </template>
                                <template v-if="column.key === 'paid'">
                                    <span class="font-bold text-blue-600">${{ record.paid?.toLocaleString() }}</span>
                                </template>
                                <template v-if="column.key === 'balance'">
                                    <span class="font-bold" :class="record.balance > 0 ? 'text-red-500' : 'text-emerald-500'">
                                        {{ record.balance > 0 ? '$' + record.balance.toLocaleString() : 'បង់ដាច់' }}
                                    </span>
                                </template>
                                <template v-if="column.key === 'action'">
                                    <a-space>
                                        <Link :href="`/educational/students/${record.id}`">
                                            <a-button type="link" size="small"><EyeOutlined /> មើល</a-button>
                                        </Link>
                                        <Link v-if="!record.is_enrolled" :href="route('educational.batch-enrollment.index', { student_id: record.id })">
                                            <a-button type="primary" size="small" ghost>បញ្ចូលថ្នាក់</a-button>
                                        </Link>
                                    </a-space>
                                </template>
                            </template>
                        </a-table>
                    </a-card>
                </a-col>
            </a-row>

            <!-- Bottom Action -->
            <div class="footer-actions">
                <a-button @click="() => $inertia.visit(route('educational.structure.tuition-fees.index'))">
                    <ArrowLeftOutlined /> ត្រឡប់ក្រោយ
                </a-button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    ArrowLeftOutlined, BookOutlined, TeamOutlined, UserOutlined, 
    TrophyOutlined, CheckCircleOutlined, ExclamationCircleOutlined, EyeOutlined,
    EditOutlined, DollarOutlined
} from '@ant-design/icons-vue';

const props = defineProps({
    tuitionFee: Object,
    curriculums: Array,
    students: Array,
    totalStudents: Number,
    scholarshipCount: Number,
    totalFinancials: Object
});

const t_title = computed(() => `ព័ត៌មានលម្អិតតម្លៃសិក្សា - ${props.tuitionFee.major_degree_level?.major?.name}`);

const curriculumColumns = [
    { title: '#', key: 'index', width: 60 },
    { title: 'ឈ្មោះកម្មវិធី', dataIndex: 'name', key: 'name' },
    { title: 'វេនសិក្សា', key: 'shift' },
    { title: 'ឆមាស', key: 'semester' },
    { title: 'ជំនាន់', customRender: ({record}) => record.generation?.name || 'N/A' },
    { title: 'ក្រុម', dataIndex: 'group', key: 'group' },
    { title: 'ស្ថានភាព', key: 'status', align: 'center' },
];

const studentColumns = [
    { title: '#', key: 'index', width: 60 },
    { title: 'អត្តលេខ', dataIndex: 'code', key: 'code' },
    { title: 'រូបភាព', key: 'avatar', align: 'center', width: 70 },
    { title: 'នាមត្រកូល', dataIndex: 'first_name', key: 'first_name' },
    { title: 'នាមខ្លួន', dataIndex: 'last_name', key: 'last_name' },
    { title: 'ភេទ', dataIndex: 'gender', key: 'gender', align: 'center' },
    { title: 'បានបង់', key: 'paid', align: 'right' },
    { title: 'សមតុល្យ', key: 'balance', align: 'right' },
    { title: 'អាហារូបករណ៍', key: 'scholarship', align: 'center' },
    { title: 'ស្ថានភាពថ្នាក់', key: 'enrollment_status', align: 'center' },
    { title: 'សកម្មភាព', key: 'action', align: 'center' },
];
</script>

<style scoped>
.tuition-detail-container {
    padding: 24px;
    min-height: 100vh;
}

.detail-header {
    border-radius: 8px;
    margin-bottom: 24px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.03);
}

.info-card {
    border-radius: 8px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.03);
}

.stat-card {
    border-radius: 8px;
    transition: transform 0.3s;
}

.stat-card:hover {
    transform: translateY(-2px);
}

.blue-border { border-left: 4px solid #1890ff; }
.gold-border { border-left: 4px solid #faad14; }
.green-border { border-left: 4px solid #52c41a; }

.fee-display {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
}

.fee-label {
    font-size: 12px;
    color: #8c8c8c;
}

.fee-amount {
    font-size: 22px;
    font-weight: 700;
    color: #1890ff;
}

.status-tag {
    margin: 0;
    padding: 4px 12px;
}

.avatar-khmer {
    background-color: #e6f7ff;
    color: #1890ff;
    font-weight: bold;
}

.footer-actions {
    margin-top: 24px;
    padding-bottom: 24px;
}

.text-muted {
    color: #bfbfbf;
}

:deep(.ant-card-head-title) {
    font-weight: 700;
    color: #262626;
}

:deep(.ant-descriptions-title) {
    font-weight: 700;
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
    flex-direction: column;
    align-items: flex-start;
  }
  .fee-display {
    align-items: flex-start;
  }
}
</style>