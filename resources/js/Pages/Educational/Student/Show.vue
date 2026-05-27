<script setup>
    import { ref, computed } from 'vue'
    import { router, useForm, Link } from '@inertiajs/vue3'
    import {
        message,
        Card,
        Descriptions,
        Tag,
        Divider,
        Drawer
    } from 'ant-design-vue'
    import { BankOutlined, HistoryOutlined, ArrowRightOutlined } from '@ant-design/icons-vue'
    import { useI18n } from 'vue-i18n'
    import { usePermission } from '@/Pages/Permissions/usePermission'

    const { t } = useI18n()
    const { hasPermission } = usePermission()

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import PageHeader from '@/Pages/components/PageHeader.vue'
  
    import StudentRegistrationForm from './components/Registration/StudentRegistrationForm.vue'
    import StudentForm from './components/Profile/StudentForm.vue'
    import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue';
    import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue';




    import UserInformationForm from '@/Pages/Educational/UserInformation/Form.vue'
    import TelegramUsersForm from '@/Pages/Educational/UserInformation/telegram_usersForm.vue'

    const selectedTelegramUserInfoId = ref(null)
    const showTelegramUserDrawer = ref(false)
    const openTelegramUserForm = (id) => {
        selectedTelegramUserInfoId.value = id
        showTelegramUserDrawer.value = true
    }

    const selectedUserInfoId = ref(null)
    const showUserInfoDrawer = ref(false)
    const openEditUserInformation = (id) => {
        selectedUserInfoId.value = id
        showUserInfoDrawer.value = true
    }
    const updatesuccess = () => {
        showUserInfoDrawer.value = false
        fetchTeachers()
    }


    const props = defineProps({
        student: Object,
        profile: Object,
        birth_address: Object,
        current_address: Object,
        parents: Array,
        scholarships: Array,
        allScholarships: Array,
        majorDegreeLevels: Array,
        timeline: Array,
        mom: Object,
        dad: Object,
        can_edit_parents: Boolean,
        academic_years: Array,
        activities: { type: Array, default: () => [] },
    })

    const activityDrawer = ref(false)

    // --------------------
    const activeKey = ref('1')


    const printProfile = () => {
        if (props.student?.id) {
            window.open(`/students/${props.student.id}/profile-pdf`, '_blank')
        } else {
            message.warning(t('msg_no_student_data'))
        }
    }

    // --------------------
    // ✏️ Modal (Edit)
    // --------------------
    const modalVisible = ref(false)
    const formMode = ref('edit')
    const selectedStudent = ref(null)

    const modalTitle = computed(() =>
        formMode.value === 'create' ? t('add_student') : t('edit_student')
    )

    function openEditModal() {
        formMode.value = 'edit'
        selectedStudent.value = props.student
        modalVisible.value = true
    }

    function closeModal() {
        modalVisible.value = false
    }

    function onSaved() {
        modalVisible.value = false
        router.reload({
            only: ['student', 'profile', 'parents', 'scholarships', 'timeline'],
        })
    }

    const relationLabel = (type) => {
        switch (type) {
            case 'mom':
                return t('mother')
            case 'dad':
                return t('father')
            default:
                return t('other')
        }
    }

    import StudentEducationForm from '@/Pages/Educational/Student/components/Profile/StudentEducationForm.vue'
    import StudentEducationDocumentForm from '@/Pages/Educational/Student/components/Profile/StudentEducationDocumentForm.vue'

    const showEducationModal = ref(false)
    const showDocumentModal = ref(false)
    const onEducationSaved = () => {
        showEducationModal.value = false
    }

    const onDocumentSaved = () => {
        showDocumentModal.value = false
    }

 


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
    



    const createUserModalVisible = ref(false)
    const creatingUserFor = ref(null)
    const userType = ref('parent')

    const userForm = useForm({
        email: '',
        password: ''
    })

    const openCreateUserModal = (user_information_id, type = 'parent') => {
        creatingUserFor.value = user_information_id
        userType.value = type
        userForm.reset()
        userForm.clearErrors()
        createUserModalVisible.value = true
    }

    const cancelCreateUserModal = () => {
        createUserModalVisible.value = false
        creatingUserFor.value = null
    }

    const createUserSubmit = () => {
        if (!creatingUserFor.value) return;

        const url = userType.value === 'student'
            ? `/students/${creatingUserFor.value}/create-user`
            : `/students/parents/${creatingUserFor.value}/create-user`;

        if (!hasPermission('academic.students.edit')) {
            message.error(t('msg_permission_denied'));
            return;
        }

        userForm.post(url, {
            preserveScroll: true,
            onSuccess: (page) => {
                if (page.props.flash?.success) {
                    message.success(page.props.flash.success)
                    cancelCreateUserModal()
                } else if (page.props.flash?.error) {
                    message.error(page.props.flash.error)
                }
            },
            onError: (errors) => {
                
                
                message.error(t('msg_op_failed'))
            }
        })
    }

    const showRegistrationDrawer = ref(false)
</script>

<template>
    <AuthenticatedLayout :header-title="t('personal_info')">

               <a-drawer v-model:open="showAddressForm" width="min(100vw, 520px)">
                    {{ addressId }}
        
                    <AddressForm v-if="addressId" :id="addressId" />
                </a-drawer>

        <!-- Create Parent User Modal -->
        <a-modal v-model:open="createUserModalVisible" :title="userType === 'student' ? t('create_student_login') : t('create_parent_login')" @ok="createUserSubmit" @cancel="cancelCreateUserModal" :confirmLoading="userForm.processing">
            <a-form layout="vertical">
                <a-form-item :label="t('email')" :validateStatus="userForm.errors.email ? 'error' : ''" :help="userForm.errors.email">
                    <a-input v-model:value="userForm.email" :placeholder="t('ph_enter_email')" />
                </a-form-item>
                <a-form-item :label="t('password')" :validateStatus="userForm.errors.password ? 'error' : ''" :help="userForm.errors.password">
                    <a-input-password v-model:value="userForm.password" :placeholder="t('ph_enter_password_min6')" />
                </a-form-item>
            </a-form>
        </a-modal>

        <!-- Registration Drawer -->
        <a-drawer v-model:open="showRegistrationDrawer" title="ចុះឈ្មោះសិក្សា និងបង់ប្រាក់ (Registration & Payment)" width="min(100vw, 850px)" destroy-on-close>
            <StudentRegistrationForm :student-id="student.id" />
        </a-drawer>

      <!-- ACTION BUTTONS -->


        <!-- EDUCATION MODAL -->
        <a-drawer v-model:open="showEducationModal" :title="t('education_info')" width="min(100vw, 700px)" :footer="null"
            destroy-on-close>
            <StudentEducationForm :student-id="student.id" @saved="onEducationSaved" />
        </a-drawer>

        <!-- DOCUMENT MODAL -->
        <a-drawer v-model:open="showDocumentModal" :title="t('student_documents')" width="min(100vw, 700px)" :footer="null" destroy-on-close>
            <StudentEducationDocumentForm :student-id="student.id" @saved="onDocumentSaved" />
        </a-drawer>
        <!-- <pre>{{ student }}</pre> -->

      <a-drawer v-model:open="showUserInfoDrawer" width="min(100vw, 520px)">
            <UserInformationForm v-if="selectedUserInfoId" :user-information-id="selectedUserInfoId" mode="update"
                @cancel="showUserInfoDrawer = false" @updatesuccess="updatesuccess" />
        </a-drawer>

        <a-drawer v-model:open="showTelegramUserDrawer" width="min(100vw, 520px)">
            <TelegramUsersForm v-if="selectedTelegramUserInfoId" :user-information-id="selectedTelegramUserInfoId" mode="update"
                @cancel="showTelegramUserDrawer = false" @updatesuccess="showTelegramUserDrawer = false" />
        </a-drawer>

        
        <!-- ✏️ Edit Drawer -->
        <StudentForm v-model:open="modalVisible" :student="selectedStudent" :id="student.id" :academic-years="academic_years" mode="edit" @saved="onSaved"
            @cancel="closeModal" />

        <!-- ===================== -->
        <!-- 👤 STUDENT PROFILE -->
        <!-- ===================== -->
        <PageHeader :title="t('personal_info')">
            <template #extra>
                <a-space>
                    <a-button v-if="hasPermission('academic.students.edit')" type="primary"  @click="showRegistrationDrawer = true" class="bg-green-600 border-none hover:bg-green-500">
                        <BankOutlined /> ការចុះឈ្មោះ
                    </a-button>
                    <Link :href="route('educational.transcript.show', student.id)" v-if="hasPermission('academic.students.view')">
                        <a-button type="primary" >
                            Transcript
                        </a-button>
                    </Link>
                    <BtnEdit @click="openEditModal" size="lang" v-if="hasPermission('academic.students.edit')" />
                    <a-button type="primary"  @click="printProfile" v-if="hasPermission('academic.students.view')">
                       PDF
                    </a-button>
                    <BtnActivity @click="activityDrawer = true" v-if="hasPermission('system.activitylogs.view')" />
                </a-space>
            </template>
        </PageHeader>



         <div v-if="student">


            <!-- 👤 Basic Info -->
               <a-row :gutter="[10,10]">

                    <a-col :xs="24" :md="6" align="center">
                       <a-image style="object-fit: cover" :src="profile?.avatar
                            ? `/storage/${profile.avatar}`
                            : '/images/default-avatar.png'" />
                    </a-col>


                    <a-col :xs="24" :md="18">
                       <a-tabs v-model:student_info_tap="student_info_tap">

                          <a-tab-pane key="1" :tab="t('information')">
                               <a-card :title="t('information')" :bordered="false" >
                                    <template #extra>
                                        <BtnEdit @click="openEditUserInformation(student.user_information_id)" v-if="hasPermission('academic.students.edit')" />
                                    </template>

                                    <a-typography>
                                        <a-typography-title :level="5">
                                            {{ t('personal_info') }}
                                        </a-typography-title>

                                        <a-descriptions bordered :column="1">
                                            <a-descriptions-item>
                                                <template #label><span class="text-xs font-semibold">{{ t('code') }}</span></template>
                                                <a-typography-text :copyable="{ tooltip: true }">{{ student.code || '................' }}</a-typography-text>
                                            </a-descriptions-item>
                                            
                                            <a-descriptions-item>
                                                <template #label><span class="text-xs font-semibold">{{ t('email') }}</span></template>

                                                <span v-if="student?.user_information?.email || student?.user_information?.user?.email">
                                                    <Link v-if="student?.user_information?.user_id" :href="`/users/${student.user_information.user_id}`" class="text-primary hover:underline fw-bold me-2">
                                                        <ArrowRightOutlined class="me-1 text-[10px]" /> Profile
                                                    </Link>
                                                    <a-typography-text :copyable="{ tooltip: true }">{{ student.user_information.email || student.user_information.user?.email }}</a-typography-text>
                                                </span>
                                                <a-button v-if="!student?.user_information?.email && !student?.user_information?.user?.email && hasPermission('academic.students.edit')" size="small" type="primary" @click="openCreateUserModal(student.user_information_id, 'student')" class="ms-2">
                                                    {{ t('create_login') }}
                                                </a-button>
                                                
                                            </a-descriptions-item>

                                            <a-descriptions-item>
                                                <template #label><span class="text-xs font-semibold">Telegram</span></template>
                                                <a-button size="small" type="dashed" @click="openTelegramUserForm(student.user_information_id)">
                                                    Telegram ID
                                                </a-button>
                                            </a-descriptions-item>

                                            <a-descriptions-item>
                                                <template #label><span class="text-xs font-semibold">{{ t('phone') }}</span></template>
                                                <a-typography-text :copyable="{ tooltip: true }">{{ profile.phone || '................' }}</a-typography-text>
                                            </a-descriptions-item>

                                            <a-descriptions-item>
                                                <template #label><span class="text-xs font-semibold">{{ t('enrolled_year') }}</span></template>
                                                {{ student?.academic_year?.name || '................' }}
                                            </a-descriptions-item>

                                            <a-descriptions-item>
                                                <template #label><span class="text-xs font-semibold">{{ t('generation') }}</span></template>
                                                {{ student?.academic_year?.generations || '................' }}
                                            </a-descriptions-item>

                                            <a-descriptions-item>
                                                <template #label><span class="text-xs font-semibold">{{ t('gender') }}</span></template>
                                                {{ profile?.gender === 'male' ? t('male') : (profile?.gender === 'female' ? t('female') : '') }}
                                            </a-descriptions-item>

                                            <a-descriptions-item>
                                                <template #label><span class="text-xs font-semibold">{{ t('name') }}</span></template>
                                                {{ profile?.full_name || '................' }}
                                            </a-descriptions-item>

                                            <a-descriptions-item>
                                                <template #label><span class="text-xs font-semibold">{{ t('latin_name') }}</span></template>
                                                {{ profile?.full_latin_name || '................' }}
                                            </a-descriptions-item>

                                            <a-descriptions-item>
                                                <template #label><span class="text-xs font-semibold">{{ t('dob') }}</span></template>
                                                {{ profile?.dob || '................' }}
                                            </a-descriptions-item>

                                            <a-descriptions-item>
                                                <template #label><span class="text-xs font-semibold">{{ t('profession') }}</span></template>
                                                {{ profile?.profession || '................' }}
                                            </a-descriptions-item>

                                            <a-descriptions-item>
                                                <template #label><span class="text-xs font-semibold">{{ t('birth_address') }}</span></template>
                                                {{ birth_address?.address_line1 || '................' }}
                                            </a-descriptions-item>

                                            <a-descriptions-item>
                                                <template #label><span class="text-xs font-semibold">{{ t('current_address') }}</span></template>
                                                {{ current_address?.address_line1 || '................' }}
                                            </a-descriptions-item>
                                        </a-descriptions>
                                    </a-typography>
                                </a-card>



                                <br>
                                                        
                            <a-row :gutter="[10,10]">
                                <a-col :xs="24" :md="12">
                            <a-card :bordered="false" :title="t('mother')">
                                <template #extra>
                                    <a-space>
                                    <BtnEdit @click="openEditUserInformation(props.mom.id)" v-if="hasPermission('academic.students.edit')" />
                                        <!-- <BtnEdit @click="openEditUserInformation(props.mom.id)" /> -->
                                        <!-- <BtnDelete /> -->
                                    </a-space>
                                </template>


                                <a-descriptions bordered :column="1" >
                                    <a-descriptions-item>
                                        <template #label><span class="text-xs font-semibold">{{ t('name') }}</span></template>
                                        {{ props.mom?.full_name || '................' }}
                                    </a-descriptions-item>
                                    <a-descriptions-item>
                                        <template #label><span class="text-xs font-semibold">{{ t('latin_name') }}</span></template>
                                        {{ props.mom?.full_latin_name || '................' }}
                                    </a-descriptions-item>
                                    <a-descriptions-item>
                                        <template #label><span class="text-xs font-semibold">{{ t('gender') }}</span></template>
                                        {{ props.mom?.gender ? t(props.mom.gender) : '................' }}
                                    </a-descriptions-item>
                                    <a-descriptions-item>
                                        <template #label><span class="text-xs font-semibold">{{ t('profession') }}</span></template>
                                        {{ props.mom?.profession || '................' }}
                                    </a-descriptions-item>
                                    <a-descriptions-item>
                                        <template #label><span class="text-xs font-semibold">{{ t('dob') }}</span></template>
                                        {{ props.mom?.date_of_birth || '................' }}
                                    </a-descriptions-item>
                                    <a-descriptions-item>
                                        <template #label><span class="text-xs font-semibold">{{ t('phone') }}</span></template>
                                        <a-typography-text :copyable="{ tooltip: true }">{{ props.mom?.phone || '................' }}</a-typography-text>
                                    </a-descriptions-item>
                                    <a-descriptions-item>
                                        <template #label><span class="text-xs font-semibold">{{ t('account') }}</span></template>
                                        <span v-if="props.mom?.user?.email">
                                            <a-typography-text :copyable="{ tooltip: true }">{{ props.mom.user.email }}</a-typography-text>
                                        </span>
                                        <a-button v-else-if="props.mom?.id && hasPermission('academic.students.edit')" size="small" type="primary" @click="openCreateUserModal(props.mom.id)">
                                            {{ t('create_login') }}
                                        </a-button>
                                        <span v-else>................</span>
                                    </a-descriptions-item>
                                    <a-descriptions-item>
                                        <template #label><span class="text-xs font-semibold">Telegram</span></template>
                                        <a-button v-if="props.mom?.id" size="small" type="dashed" @click="openTelegramUserForm(props.mom.id)">
                                            Telegram ID
                                        </a-button>
                                    </a-descriptions-item>
                                </a-descriptions>

                            </a-card>
                            </a-col>

                            <a-col :xs="24" :md="12">
                            <a-card :bordered="false" :title="t('father')">
                                <template #extra>
                                    <a-space>
                                    <BtnEdit @click="openEditUserInformation(props.dad.id)" v-if="hasPermission('academic.students.edit')" />
                                    </a-space>
                                </template>

                                <a-descriptions bordered :column="1" >
                                    <a-descriptions-item>
                                        <template #label><span class="text-xs font-semibold">{{ t('name') }}</span></template>
                                        {{ props.dad?.full_name || '................' }}
                                    </a-descriptions-item>
                                    <a-descriptions-item>
                                        <template #label><span class="text-xs font-semibold">{{ t('latin_name') }}</span></template>
                                        {{ props.dad?.full_latin_name || '................' }}
                                    </a-descriptions-item>
                                    <a-descriptions-item>
                                        <template #label><span class="text-xs font-semibold">{{ t('gender') }}</span></template>
                                        {{ props.dad?.gender ? t(props.dad.gender) : '................' }}
                                    </a-descriptions-item>
                                    <a-descriptions-item>
                                        <template #label><span class="text-xs font-semibold">{{ t('profession') }}</span></template>
                                        {{ props.dad?.profession || '................' }}
                                    </a-descriptions-item>
                                    <a-descriptions-item>
                                        <template #label><span class="text-xs font-semibold">{{ t('dob') }}</span></template>
                                        {{ props.dad?.date_of_birth || '................' }}
                                    </a-descriptions-item>
                                    <a-descriptions-item>
                                        <template #label><span class="text-xs font-semibold">{{ t('phone') }}</span></template>
                                        <a-typography-text :copyable="{ tooltip: true }">{{ props.dad?.phone || '................' }}</a-typography-text>
                                    </a-descriptions-item>
                                    <a-descriptions-item>
                                        <template #label><span class="text-xs font-semibold">{{ t('account') }}</span></template>
                                        <span v-if="props.dad?.user?.email">
                                            <a-typography-text :copyable="{ tooltip: true }">{{ props.dad.user.email }}</a-typography-text>
                                        </span>
                                        <a-button v-else-if="props.dad?.id && hasPermission('academic.students.edit')" size="small" type="primary" @click="openCreateUserModal(props.dad.id)">
                                            {{ t('create_login') }}
                                        </a-button>
                                        <span v-else>................</span>
                                    </a-descriptions-item>
                                    <a-descriptions-item>
                                        <template #label><span class="text-xs font-semibold">Telegram</span></template>
                                        <a-button v-if="props.dad?.id" size="small" type="dashed" @click="openTelegramUserForm(props.dad.id)">
                                            Telegram ID
                                        </a-button>
                                    </a-descriptions-item>
                                </a-descriptions>
                            

                            </a-card>
                            </a-col>
                            </a-row>



                           </a-tab-pane>




                            <a-tab-pane key="2" :tab="t('academic_history')">


                             <a-card :title="t('academic_history')" :bordered="false" >
                                   <template #extra>

                                      <BtnEdit @click="showEducationModal = true" v-if="hasPermission('academic.students.edit')" />

                                    </template>


                                        <a-typography-title :level="5">
                                            {{ t('education_info') }}
                                        </a-typography-title>

                                        <a-descriptions bordered :column="1">
                                            <a-descriptions-item>
                                                <template #label><span class="text-xs font-semibold">{{ t('high_school') }}</span></template>
                                                {{ student?.education?.high_school_name || '................' }}
                                            </a-descriptions-item>
                                            <a-descriptions-item>
                                                <template #label><span class="text-xs font-semibold">{{ t('graduation_year') }}</span></template>
                                                {{ student?.education?.high_school_year || '................' }}
                                            </a-descriptions-item>
                                            <a-descriptions-item>
                                                <template #label><span class="text-xs font-semibold">{{ t('grade') }}</span></template>
                                                {{ student?.education?.diploma_grade || '................' }}
                                            </a-descriptions-item>
                                        </a-descriptions>
                               </a-card>

<a-card :title="t('documents')" :bordered="false">
  <template #extra>
    <BtnEdit @click="showDocumentModal = true" v-if="hasPermission('academic.students.edit')" />
  </template>



  <a-descriptions bordered :column="1">
    <a-descriptions-item>
        <template #label><span class="text-xs font-semibold">{{ t('diploma') }}</span></template>
        <a-image 
            v-if="student?.document?.high_school_diploma_image"
            :src="`/storage/${student.document.high_school_diploma_image}`"
            style="width: 200px;" 
        />
        <span v-else class="text-gray-400">
            {{ t('not_uploaded') }}
        </span>
    </a-descriptions-item>
    <a-descriptions-item>
        <template #label><span class="text-xs font-semibold">{{ t('id_card') }}</span></template>
        <a-image 
            v-if="student?.document?.identity_card_photo"
            :src="`/storage/${student.document.identity_card_photo}`"
            style="width: 200px;"  
        />
        <span v-else class="text-gray-400">
            {{ t('not_uploaded') }}
        </span>
    </a-descriptions-item>
  </a-descriptions>
</a-card>

                          </a-tab-pane>
                      </a-tabs>
                    </a-col>
               </a-row>

  
            <div class="mt-6 mb-6">
                <Link :href="route('students.registration-scholarship', student.id)">
                    <a-button type="primary" block size="large">
                        <template #icon><BankOutlined /></template>
                        {{ t('manage_registration_scholarship') }}
                    </a-button>
                </Link>
            </div>
   
            <Divider />
            <div class="text-center text-gray-500 text-sm">
                {{ t('last_modified') }}៖ {{ student.created_at }}
           </div>
        </div>

        <!-- ACTIVITY LOG DRAWER -->
        <a-drawer
            :title="t('activity_log')"
            placement="right"
            width="min(100vw, 600px)"
            v-model:open="activityDrawer"
        >
            <ActivityTimeline :activities="activities" :empty-text="t('no_activity')" />
        </a-drawer>
    </AuthenticatedLayout>
</template>






