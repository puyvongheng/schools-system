<template>
    <AuthenticatedLayout :header-title="t('teacher_profile') + '៖ ' + teacher.user_information?.full_name">
        <PageHeader :title="t('teacher_info')">
            <template #extra v-if="hasPermission('edit_teacher')">
                <BtnEdit @click="openEditUserInformation(teacher.user_information_id)" />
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
                </a-col>

                <!-- CONTENT -->
                <a-col :xs="24" :md="18">
                    <a-tabs default-active-key="info">
                        <a-tab-pane key="info" :tab="t('general_info')">
                            <a-typography>
                                <a-typography-paragraph>
                                    <strong>{{ t('teacher_code') }}:</strong> {{ teacher.code || '................' }}
                                </a-typography-paragraph>

                                <a-typography-paragraph>
                                    <strong>{{ t('position') }}:</strong>
                                    <a-tag color="blue">
                                        {{ t(teacher.position) }}
                                    </a-tag>
                                </a-typography-paragraph>

                                <a-typography-paragraph>
                                    <strong>{{ t('full_name_kh') }}:</strong>
                                    {{ teacher.user_information?.full_name || '................' }}
                                </a-typography-paragraph>

                                <a-typography-paragraph>
                                    <strong>{{ t('full_name_en') }}:</strong>
                                    {{ teacher.user_information?.full_latin_name || '................' }}
                                </a-typography-paragraph>

                                <a-typography-paragraph>
                                    <strong>{{ t('gender') }}:</strong>
                                    {{ t(teacher.user_information?.gender) }}
                                </a-typography-paragraph>

                                <a-typography-paragraph>
                                    <strong>{{ t('dob') }}:</strong>
                                    {{ teacher.user_information?.dob || '................'}}
                                </a-typography-paragraph>

                                <a-typography-paragraph>
                                    <strong>{{ t('job') }}:</strong>
                                    {{ teacher.user_information?.profession || '................'}}
                                </a-typography-paragraph>

                                <p>
                                    <b>Email :</b> 
                                    <a-typography-text :copyable="{ tooltip: true }">
                                        {{ teacher.user_information?.user?.email || '................' }}
                                    </a-typography-text>
                                </p>

                                <p>
                                    <b>{{ t('phone') }} :</b> 
                                    <a-typography-text :copyable="{ tooltip: true }">
                                        {{ teacher.user_information?.phone || '................' }}
                                    </a-typography-text>
                                </p>

                                <a-typography-paragraph>
                                    <strong>{{ t('current_address') }}:</strong>
                                    {{ teacher.user_information?.current_address?.address_line1 || '................' }}
                                    <BtnEdit v-if="hasPermission('edit_teacher')" class="ml-2" @click="openAddressForm(teacher.user_information?.current_address?.id)" />
                                </a-typography-paragraph>

                                <a-typography-paragraph>
                                    <strong>{{ t('birth_address') }}:</strong>
                                    {{ teacher.user_information?.birth_address?.address_line1 || '................' }}
                                    <BtnEdit v-if="hasPermission('edit_teacher')" class="ml-2" @click="openAddressForm(teacher.user_information?.birth_address?.id)" />
                                </a-typography-paragraph>
                            </a-typography>
                        </a-tab-pane>

                        <a-tab-pane key="subjects" :tab="t('taught_subjects')">
                            <div class="mb-3 text-right" v-if="hasPermission('edit_teacher')">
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

                        <a-tab-pane key="schedule" :tab="t('teaching_schedule')">
                            <a-table :data-source="teacher.time_slots" :columns="scheduleColumns" size="small" :pagination="false" />
                            <a-empty v-if="!teacher.time_slots?.length" :description="t('no_schedule')" />
                        </a-tab-pane>
                    </a-tabs>
                </a-col>
            </a-row>

        <TeacherTeachingForm v-if="hasPermission('edit_teacher')" :teacher-id="teacher.id" />

        <!-- DRAWERS & MODALS -->
        <a-drawer v-model:open="showUserInfoDrawer" width="min(100vw, 520px)" destroyOnClose>
            <UserInformationForm v-if="selectedUserInfoId" :user-information-id="selectedUserInfoId" mode="update"
                @cancel="showUserInfoDrawer = false" @updatesuccess="showUserInfoDrawer = false" />
        </a-drawer>

        <a-drawer v-model:open="showAddressForm" width="min(100vw, 520px)" destroyOnClose>
            <AddressForm v-if="addressId" :id="addressId" />
        </a-drawer>

        <a-modal v-model:open="showAssignSubjectModal" :title="t('assign_taught_subjects')" width="600"
            @ok="saveAssignedSubjects" :ok-text="t('save')" :cancel-text="t('cancel')">
            <a-list :data-source="allSubjects" bordered>
                <template #renderItem="{ item }">
                    <a-list-item>
                        <template #actions>
                            <a-switch v-model:checked="item.assigned" />
                        </template>
                        <a-list-item-meta :title="item.name" :description="item.code" />
                    </a-list-item>
                </template>
            </a-list>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue'
import axios from 'axios'
import { message } from 'ant-design-vue'
import { useI18n } from 'vue-i18n'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
import UserInformationForm from '@/Pages/Educational/UserInformation/Form.vue'
import TeacherTeachingForm from '@/Pages/Educational/Teacher/TeacherTeachingForm.vue'
import AddressForm from '@/Pages/Educational/UserInformation/AddressForm.vue'
import { usePermission } from '@/Pages/Permissions/usePermission'

const { hasPermission } = usePermission()

const props = defineProps({
    teacher: Object
})

const { t } = useI18n()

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
const allSubjects = ref([])

const openAssignSubjects = async () => {
    showAssignSubjectModal.value = true
    const res = await axios.get(`/teachers/${props.teacher.id}/subjects`)
    allSubjects.value = res.data.subjects
}

const saveAssignedSubjects = async () => {
    const subjectIds = allSubjects.value
        .filter(s => s.assigned)
        .map(s => s.id)

    try {
        await axios.post(
            route('teachers.assign-subjects', props.teacher.id),
            { subject_ids: subjectIds }
        )
        message.success(t('msg_op_success'))
        showAssignSubjectModal.value = false
        window.location.reload()
    } catch {
        message.error(t('msg_op_failed'))
    }
}

const scheduleColumns = [
    { title: t('day'), dataIndex: 'day_of_week' },
    { title: t('from'), dataIndex: 'start_time' },
    { title: t('to'), dataIndex: 'end_time' },
]
</script>

