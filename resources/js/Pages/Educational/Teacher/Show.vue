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
                                        <span v-if="hasPermission('academic.teachers.edit') && teacher.user_information?.user_id">
                                            <a-typography-text :copyable="{ tooltip: true }">
                                                {{ teacher.user_information.user.email }}
                                            </a-typography-text>
                                            <EmailForm 
                                                :user-id="teacher.user_information.user_id" 
                                                :email="teacher.user_information.user.email"
                                                @success="() => $inertia.reload()" 
                                            />
                                        </span>
                                        <span v-else>
                                            <a-typography-text :copyable="{ tooltip: true }">
                                                {{ teacher.user_information.user.email }}
                                            </a-typography-text>
                                        </span>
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
import { ArrowRightOutlined, BarChartOutlined } from '@ant-design/icons-vue'
import { message } from 'ant-design-vue'
import { useI18n } from 'vue-i18n'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
import UserInformationForm from '@/Pages/Educational/UserInformation/Form.vue'
import EmailForm from '@/Pages/Educational/UserInformation/email.vue'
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







