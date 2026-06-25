<template>
        <PageHeader :title="t('teacher_info')">
            <template #extra>
                <Link :href="route('evaluation.reports.teacher', teacher.id)">
                    <a-button type="primary" ghost>
                        <template #icon><BarChartOutlined /></template>
                        ការវាយតម្លៃ (Evaluation)
                    </a-button>
                </Link>
                <BtnEdit size="lang" @click="isModalOpen = true" v-if="hasPermission('academic.teachers.edit')" />
                <BtnActivity @click="activityDrawer = true" v-if="hasPermission('system.activitylogs.view')" />
            </template>
        </PageHeader>

            <a-row :gutter="24">
                <!-- AVATAR -->
                <a-col :xs="24" :md="6" class="text-center">
                    <template v-if="teacher.user_information?.avatar">
                        <a-image :src="`/storage/${teacher.user_information.avatar}`" :width="120" style="border-radius: 8px" />
                    </template>
                    <template v-else>
                        <a-avatar :size="120">
                            {{ teacher.user_information?.first_name?.[0] ?? '?' }}
                        </a-avatar>
                    </template>
                    
                    <div class="mt-4 px-4" v-if="profileCompletion < 100">
                        <a-progress :percent="profileCompletion" size="small" status="active" />
                        <div class="text-xs text-slate-500 mt-1">{{ t('profile_completion') || 'Profile Completion' }}</div>
                    </div>
                    <div class="mt-4 px-4" v-else>
                        <a-progress :percent="100" size="small" status="success" />
                        <div class="text-xs text-emerald-600 font-semibold mt-1">{{ t('profile_complete') || 'Profile Complete!' }}</div>
                    </div>
                </a-col>

                
                <!-- CONTENT -->
                <a-col :xs="24" :md="18">
                    <a-tabs default-active-key="info">
                        <a-tab-pane key="info" :tab="t('general_info')">
                            <a-descriptions bordered :column="1" >
                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('teacher_code') }}</span></template>
                                    {{ teacher.code || '................' }}
                                </a-descriptions-item>

                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('position') }}</span></template>
                                    <a-tag color="blue">
                                        {{ t(teacher.position) }}
                                    </a-tag>
                                </a-descriptions-item>

                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('department') }}</span></template>
                                    <a-tag color="purple" v-if="teacher.department">
                                        {{ teacher.department.name }}
                                    </a-tag>
                                    <span v-else>................</span>
                                </a-descriptions-item>

                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('full_name_kh') }}</span></template>
                                    {{ teacher.user_information?.full_name || '................' }}
                                </a-descriptions-item>

                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('full_name_en') }}</span></template>
                                    {{ teacher.user_information?.full_latin_name || '................' }}
                                </a-descriptions-item>

                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('gender') }}</span></template>
                                    {{ teacher.user_information?.gender ? t(teacher.user_information.gender) : '................' }}
                                </a-descriptions-item>

                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('dob') }}</span></template>
                                    {{ teacher.user_information?.dob || '................'}}
                                </a-descriptions-item>

                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('job') }}</span></template>
                                    {{ teacher.user_information?.profession || '................'}}
                                </a-descriptions-item>

                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">Email</span></template>
                                    <span v-if="teacher.user_information?.user?.email">
                                        <Link v-if="teacher.user_information?.user_id" :href="`/users/${teacher.user_information.user_id}`" class="text-primary hover:underline fw-bold me-2">
                                            <ArrowRightOutlined class="me-1 text-[10px]" /> Profile
                                        </Link>
                                        <a-typography-text :copyable="{ tooltip: true }">
                                            {{ teacher.user_information.user.email }}
                                        </a-typography-text>
                                    </span>
                                    <span v-else>................</span>
                                </a-descriptions-item>

                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('phone') }}</span></template>
                                    <a-typography-text :copyable="{ tooltip: true }">
                                        {{ teacher.user_information?.phone || '................' }}
                                    </a-typography-text>
                                </a-descriptions-item>

                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('current_address') }}</span></template>
                                    {{ teacher.user_information?.current_address?.address_line1 || '................' }}
                                </a-descriptions-item>

                                <a-descriptions-item>
                                    <template #label><span class="text-xs font-semibold">{{ t('birth_address') }}</span></template>
                                    {{ teacher.user_information?.birth_address?.address_line1 || '................' }}
                                </a-descriptions-item>
                            </a-descriptions>
                        </a-tab-pane>

                        <a-tab-pane key="subjects" :tab="t('taught_subjects')">
                            <div class="mb-3 text-right" v-if="hasPermission('academic.teachers.edit')">
                                <a-button type="primary" @click="openAssignSubjects">
                                    {{ t('assign_taught_subjects') }}
                                </a-button>
                            </div>

                            <div v-if="teacher.subjects?.length" class="flex flex-wrap gap-2">
                                <a-tag v-for="sub in teacher.subjects" :key="sub.id" color="cyan">
                                    {{ sub.name || '................' }}
                                </a-tag>
                            </div>
                            <a-empty v-else :description="t('no_taught_subjects')" />
                        </a-tab-pane>

<!-- 
                        <a-tab-pane key="schedule" :tab="t('teaching_schedule')">
                            <a-table :data-source="teacher.time_slots" :columns="scheduleColumns" size="small" :pagination="false" />
                            <a-empty v-if="!teacher.time_slots?.length" :description="t('no_schedule')" />
                        </a-tab-pane> -->

                        <a-tab-pane key="classes" :tab="t('assigned_classes')">
                            <TeacherClasses :teacher-id="teacher.id" />
                        </a-tab-pane>

                        <a-tab-pane key="evaluation" tab="លទ្ធផលវាយតម្លៃ & អនុសាសន៍">
                            <div v-if="evaluationData.has_evaluations">
                                <a-row :gutter="[24, 24]">
                                    <!-- Left Panel: Group Averages -->
                                    <a-col :xs="24" :lg="14">
                                        <a-card :bordered="false" class="shadow-sm rounded-lg" style="background: #fafafa">
                                            <div class="flex justify-between items-center mb-4">
                                                <h3 class="text-sm font-bold text-slate-700 m-0">
                                                    មធ្យមភាគពិន្ទុតាមក្រុមលក្ខណៈវិនិច្ឆ័យ (Average Score by Group)
                                                </h3>
                                                <a-badge :count="`សរុប៖ ${evaluationData.total_responses} មតិ`" :number-style="{ backgroundColor: '#52c41a' }" />
                                            </div>
                                            
                                            <div class="space-y-4">
                                                <div v-for="group in evaluationData.groups" :key="group.group_id" class="p-3 bg-white rounded border border-slate-100 shadow-2xs">
                                                    <div class="flex justify-between items-center mb-1">
                                                        <span class="font-semibold text-xs text-slate-700">{{ group.name }}</span>
                                                        <div class="flex items-center gap-2">
                                                            <a-tag :color="getScoreGrade(group.average_score).color" class="!text-[10px] rounded border-0">
                                                                {{ getScoreGrade(group.average_score).label }}
                                                            </a-tag>
                                                            <span class="font-bold text-xs text-slate-800">{{ parseFloat(group.average_score).toFixed(2) }} / 5.00</span>
                                                        </div>
                                                    </div>
                                                    <a-progress 
                                                        :percent="parseFloat(group.average_score) * 20" 
                                                        :show-info="false" 
                                                        :stroke-color="getProgressColor(group.average_score)"
                                                        status="active"
                                                        size="small"
                                                    />
                                                </div>
                                            </div>
                                        </a-card>
                                    </a-col>

                                    <!-- Right Panel: Smart Recommendations -->
                                    <a-col :xs="24" :lg="10">
                                        <div class="space-y-4">
                                            <!-- Strengths (ចំណុចខ្លាំង) -->
                                            <a-card :bordered="false" class="shadow-sm rounded-lg border-l-4 border-emerald-500" style="background: #f6ffed">
                                                <div class="flex items-center mb-3">
                                                    <LikeOutlined class="text-emerald-600 text-lg mr-2" />
                                                    <h3 class="text-sm font-bold text-emerald-800 m-0">ល្អត្រង់ណា (ចំណុចខ្លាំង / Strengths)</h3>
                                                </div>
                                                <div class="space-y-2">
                                                    <div v-for="(item, idx) in evaluationData.strengths" :key="idx" class="flex items-start text-xs text-emerald-900 leading-relaxed">
                                                        <CheckCircleFilled class="text-emerald-500 mr-2 mt-0.5 shrink-0" />
                                                        <span>{{ item.feedback }}</span>
                                                    </div>
                                                    <div v-if="!evaluationData.strengths.length" class="text-xs text-slate-500 italic">
                                                        មិនមានចំណុចលេចធ្លោពិន្ទុខ្ពស់ (>= 4.0) នៅឡើយទេ។
                                                    </div>
                                                </div>
                                            </a-card>

                                            <!-- Areas for Improvement (ចំណុចត្រូវកែលម្អ) -->
                                            <a-card :bordered="false" class="shadow-sm rounded-lg border-l-4 border-amber-500" style="background: #fffbe6">
                                                <div class="flex items-center mb-3">
                                                    <BulbOutlined class="text-amber-600 text-lg mr-2" />
                                                    <h3 class="text-sm font-bold text-amber-800 m-0">ត្រូវកែលម្អត្រង់ណា (Areas for Improvement)</h3>
                                                </div>
                                                <div class="space-y-2">
                                                    <div v-for="(item, idx) in evaluationData.improvements" :key="idx" class="flex items-start text-xs text-amber-900 leading-relaxed">
                                                        <InfoCircleFilled class="text-amber-500 mr-2 mt-0.5 shrink-0" />
                                                        <span>{{ item.feedback }}</span>
                                                    </div>
                                                    <div v-if="!evaluationData.improvements.length" class="text-xs text-slate-500 italic">
                                                        គ្រូទទួលបានពិន្ទុខ្ពស់គ្រប់ផ្នែកទាំងអស់! (រក្សាគុណភាពបង្រៀនឱ្យបានល្អបន្តទៀត)
                                                    </div>
                                                </div>
                                            </a-card>
                                        </div>
                                    </a-col>
                                </a-row>
                            </div>
                            <div v-else>
                                <a-empty description="មិនទាន់មានលទ្ធផលវាយតម្លៃសម្រាប់គ្រូបង្រៀននេះនៅឡើយទេ" />
                            </div>
                        </a-tab-pane>
                    </a-tabs>
                </a-col>
            </a-row>

        <!-- <TeacherTeachingForm v-if="hasPermission('academic.teachers.edit')" :teacher-id="teacher.id" /> -->

        <!-- DRAWERS & MODALS -->
        <TeacherFormModal v-model:open="isModalOpen" :teacher-data="teacher" :departments="departments" @success="() => $inertia.reload()" />
        <a-drawer v-model:open="showUserInfoDrawer" width="min(100vw, 520px)" destroyOnClose>
            <UserInformationForm v-if="selectedUserInfoId" :user-information-id="selectedUserInfoId" mode="update"
                @cancel="showUserInfoDrawer = false" @updatesuccess="showUserInfoDrawer = false" />
        </a-drawer>

        <a-drawer v-model:open="showAddressForm" width="min(100vw, 520px)" destroyOnClose>
            <AddressForm v-if="addressId" :id="addressId" />
        </a-drawer>

        <SubjectModal 
            v-model:open="showAssignSubjectModal" 
            :teacher-id="teacher.id"
            @success="() => $inertia.reload()" 
        />

        <!-- ACTIVITY LOG DRAWER -->
        <a-drawer
            :title="t('activity_log')"
            placement="right"
            width="min(100vw, 600px)"
            v-model:open="activityDrawer"
        >
            <ActivityTimeline :activities="activities" :empty-text="t('no_activity')" />
        </a-drawer>
</template>

<script setup>
import { ref, computed } from 'vue'
import axios from 'axios'
import { Link } from '@inertiajs/vue3'
import { ArrowRightOutlined, BarChartOutlined, CheckCircleFilled, InfoCircleFilled, LikeOutlined, BulbOutlined } from '@ant-design/icons-vue'
import { message } from 'ant-design-vue'
import { useI18n } from 'vue-i18n'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
import UserInformationForm from '@/Pages/Educational/UserInformation/Form.vue'
import TeacherTeachingForm from '@/Pages/Educational/Teacher/Partials/TeacherTeachingForm.vue'
import AddressForm from '@/Pages/Educational/UserInformation/AddressForm.vue'
import SubjectModal from '@/Pages/Educational/Teacher/Partials/SubjectModal.vue'
import TeacherClasses from '@/Pages/Educational/Teacher/Partials/TeacherClasses.vue'
import TeacherFormModal from '@/Pages/Educational/Teacher/Partials/TeacherForm.vue'
import { usePermission } from '@/Pages/Permissions/usePermission'
import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue';
import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue';

const { hasPermission } = usePermission()

const props = defineProps({
    teacher: Object,
    departments: {
        type: Array,
        default: () => []
    },
    activities: { type: Array, default: () => [] },
    evaluationData: {
        type: Object,
        default: () => ({
            has_evaluations: false,
            groups: [],
            strengths: [],
            improvements: [],
            total_responses: 0
        })
    }
})

const getScoreGrade = (score) => {
    const val = parseFloat(score);
    if (val < 3.0) return { label: 'ខ្សោយ', color: 'error' };
    if (val < 3.6) return { label: 'មធ្យម', color: 'warning' };
    if (val < 4.2) return { label: 'ល្អបង្គួរ', color: 'processing' };
    if (val < 4.9) return { label: 'ល្អ', color: 'success' };
    return { label: 'ល្អណាស់', color: 'success' };
};

const getProgressColor = (score) => {
    const val = parseFloat(score);
    if (val < 3.0) return '#ff4d4f'; // Red
    if (val < 3.6) return '#faad14'; // Amber
    if (val < 4.2) return '#1890ff'; // Blue
    if (val < 4.9) return '#52c41a'; // Green
    return '#13c2c2'; // Teal
};

const activityDrawer = ref(false)
const isModalOpen = ref(false)
const { t } = useI18n()

const profileCompletion = computed(() => {
    if (!props.teacher) return 0;
    
    // Define the list of fields that count towards a "complete" profile
    const fields = [
        props.teacher.code,
        props.teacher.position,
        props.teacher.departments_id,
        props.teacher.user_information?.first_name,
        props.teacher.user_information?.last_name,
        props.teacher.user_information?.latin_first_name,
        props.teacher.user_information?.latin_last_name,
        props.teacher.user_information?.gender,
        props.teacher.user_information?.dob,
        props.teacher.user_information?.profession,
        props.teacher.user_information?.user?.email,
        props.teacher.user_information?.phone,
        props.teacher.user_information?.current_address?.address_line1,
        props.teacher.user_information?.birth_address?.address_line1,
        props.teacher.user_information?.avatar,
    ];
    
    // Calculate how many are filled
    const filled = fields.filter(f => f !== null && f !== undefined && f !== '').length;
    
    // Return percentage rounded to nearest whole number
    return Math.round((filled / fields.length) * 100);
});

// Address Form
const showAddressForm = ref(false)
const addressId = ref(null)

const openAddressForm = (id) => {
    addressId.value = id
    showAddressForm.value = true
}

// User Info Drawer
const selectedUserInfoId = ref(null)
const showUserInfoDrawer = ref(false)

const openEditUserInformation = (id) => {
    selectedUserInfoId.value = id
    showUserInfoDrawer.value = true
}

// Assign Subject Modal
const showAssignSubjectModal = ref(false)

const openAssignSubjects = () => {
    showAssignSubjectModal.value = true
}

const scheduleColumns = [
    { title: t('day'), dataIndex: 'day_of_week' },
    { title: t('from'), dataIndex: 'start_time' },
    { title: t('to'), dataIndex: 'end_time' },
]
</script>







