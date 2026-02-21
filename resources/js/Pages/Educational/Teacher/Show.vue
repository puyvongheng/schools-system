<template>
    <AuthenticatedLayout :header-title="'ប្រវត្តិគ្រូ៖ ' + teacher.user_information?.full_name">
        <a-card title="ព័ត៌មានគ្រូបង្រៀន" :bordered="false">
            <template #extra>
                <BtnEdit @click="openEditUserInformation(teacher.user_information_id)" />
            </template>

            <a-row :gutter="24">
                <!-- AVATAR -->
                <a-col :xs="24" :md="6" class="text-center">
                    <template v-if="teacher.user_information?.avatar">
                        <a-image :src="`/storage/${teacher.user_information.avatar}`" :width="120"
                            style="border-radius: 8px" />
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
                        <!-- INFO -->
                        <a-tab-pane key="info" tab="ព័ត៌មានទូទៅ">
                            <a-typography>
                                <a-typography-paragraph>
                                    <strong>កូដគ្រូ:</strong> {{ teacher.code || '................' }}
                                </a-typography-paragraph>

                                <a-typography-paragraph>
                                    <strong>តួនាទី:</strong>
                                    <a-tag color="blue">
                                        {{ getPositionLabel(teacher.position) }}
                                    </a-tag>
                                </a-typography-paragraph>

                                <a-typography-paragraph>
                                    <strong>ឈ្មោះពេញ:</strong>
                                    {{ teacher.user_information?.full_name || '................' }}
                                </a-typography-paragraph>

                                <a-typography-paragraph>
                                    <strong>ឈ្មោះពេញ (អង់គ្លេស):</strong>
                                    {{ teacher.user_information?.full_latin_name || '................' }}
                                </a-typography-paragraph>

                                <a-typography-paragraph>
                                    <strong>ភេទ:</strong>
                                    {{ getGenderLabel(teacher.user_information?.gender || '................') }}
                                </a-typography-paragraph>

                                <a-typography-paragraph>
                                    <strong>ថ្ងៃខែឆ្នាំកំណើត:</strong>
                                    {{ teacher.user_information?.dob || '................'}}
                                </a-typography-paragraph>

                                <a-typography-paragraph>
                                    <strong>មុខរបរ:</strong>
                                    {{ teacher.user_information?.profession || '................'}}
                                </a-typography-paragraph>
                       


                              <p><b>email :</b> <a-typography-text :copyable="{ tooltip: true }">    {{ teacher.user_information?.user?.email || '................' }}</a-typography-text></p>

                       

                                <p><b>ទូរស័ព្ទ :</b> <a-typography-text :copyable="{ tooltip: true }">    {{ teacher.user_information?.phone || '................' }}</a-typography-text></p>






  
        <a-typography-paragraph>
            <!-- You can combine parts of the address for a more readable line -->
            <strong>អាសយដ្ឋានពេញលេញ:</strong>
            {{ (teacher.user_information?.current_address.address_line1) }}

                        <BtnEdit  @click="openAddressForm(teacher.user_information?.current_address?.id)"/>

        </a-typography-paragraph>


  
        <a-typography-paragraph>
            <strong>អាសយដ្ឋានពេញលេញ:</strong>
            {{ (teacher.user_information?.birth_address.address_line1) }}

            <BtnEdit  @click="openAddressForm(teacher.user_information?.birth_address?.id)"/>
        </a-typography-paragraph>
        



                
                            </a-typography>

                            <!-- <pre>{{ teacher }}</pre> -->
                        </a-tab-pane>

                        <!-- SUBJECTS -->
                        <a-tab-pane key="subjects" tab="មុខវិជ្ជាបង្រៀន">
                            <div class="mb-3 text-right">
                                <a-button type="primary" @click="openAssignSubjects">
                                    កំណត់មុខវិជ្ជា
                                </a-button>
                            </div>

                            <div v-if="teacher.subjects?.length" class="flex flex-wrap gap-2">
                                <a-tag v-for="sub in teacher.subjects" :key="sub.id" color="cyan">
                                    {{ sub.name || '................' }}
                                </a-tag>
                            </div>

                            <a-empty v-else description="មិនមានមុខវិជ្ជាបង្រៀន" />
                        </a-tab-pane>

                        <!-- SCHEDULE -->
                        <a-tab-pane key="schedule" tab="កាលវិភាគបង្រៀន">
                            <a-table :data-source="teacher.time_slots" :columns="scheduleColumns" size="small"
                                pagination="false" />
                            <a-empty v-if="!teacher.time_slots?.length" description="មិនមានកាលវិភាគ" />
                        </a-tab-pane>
                    </a-tabs>
                </a-col>
            </a-row>
        </a-card>

        <!-- EDIT USER INFO -->
        <a-drawer v-model:open="showUserInfoDrawer" width="520">
            <UserInformationForm v-if="selectedUserInfoId" :user-information-id="selectedUserInfoId" mode="update"
                @cancel="showUserInfoDrawer = false" @updatesuccess="showUserInfoDrawer = false" />
        </a-drawer>

        <!-- ASSIGN SUBJECT MODAL -->
        <a-modal v-model:open="showAssignSubjectModal" title="កំណត់មុខវិជ្ជាបង្រៀន" width="600"
            @ok="saveAssignedSubjects">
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



  


        <TeacherTeachingForm :teacher-id="teacher.id" />

        <a-drawer v-model:open="showAddressForm" width="520">
            {{ addressId }}

            <AddressForm v-if="addressId" :id="addressId" />
        </a-drawer>



    </AuthenticatedLayout>
</template>

<script setup>


    import TeacherTeachingForm
        from '@/Pages/Educational/Teacher/TeacherTeachingForm.vue'

    import { ref } from 'vue'
    import axios from 'axios'
    import { message } from 'ant-design-vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import UserInformationForm from '@/Pages/Educational/UserInformation/Form.vue'

    const props = defineProps({
        teacher: Object,

    })

    import AddressForm from '@/Pages/Educational/UserInformation/AddressForm.vue'

    const showAddressForm = ref(false)
    const addressId = ref(null)

    const openAddressForm = (id) => {
        addressId.value = id
        showAddressForm.value = true
    }
    const closeAddressForm = () => {
        showAddressForm.value = false
    }
    




    /* =========================
     | USER INFO DRAWER
     ========================= */
    const selectedUserInfoId = ref(null)
    const showUserInfoDrawer = ref(false)

    const openEditUserInformation = (id) => {
        selectedUserInfoId.value = id
        showUserInfoDrawer.value = true
    }



    /* =========================
     | ASSIGN SUBJECT MODAL
     ========================= */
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
            message.success('កំណត់មុខវិជ្ជារួចរាល់')
            showAssignSubjectModal.value = false
            window.location.reload()
        } catch {
            message.error('បរាជ័យក្នុងការកំណត់មុខវិជ្ជា')
        }
    }

    /* =========================
     | HELPERS
     ========================= */
    const getGenderLabel = (g) =>
        ({ male: 'ប្រុស', female: 'ស្រី' }[g] ?? '-')

    const getPositionLabel = (p) =>
    ({
        teacher: 'គ្រូបង្រៀន',
        principal: 'នាយកសាលា',
        head_of_department: 'ប្រធានផ្នែក',
    }[p] ?? '-')

    const scheduleColumns = [
        { title: 'ថ្ងៃ', dataIndex: 'day_of_week' },
        { title: 'ចាប់ពី', dataIndex: 'start_time' },
        { title: 'ដល់', dataIndex: 'end_time' },
    ]







</script>
