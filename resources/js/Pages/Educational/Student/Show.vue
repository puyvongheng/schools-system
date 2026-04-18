<script setup>
    import { ref, computed } from 'vue'
    import { Inertia } from '@inertiajs/inertia'
    import { useForm } from '@inertiajs/vue3'
    import {
        message,
        Card,
        Descriptions,
        Tag,
        Divider,
        Drawer
    } from 'ant-design-vue'
    import { BankOutlined } from '@ant-design/icons-vue'
    import { useI18n } from 'vue-i18n'

    const { t } = useI18n()

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    // import StudentHistory from './StudentHistory.vue'
    // import StudentTuitionManager from './StudentTuitionManager.vue'
    import StudentRegistrationForm from './StudentRegistrationForm.vue'
    import StudentForm from './StudentForm.vue'
    import StudentScholarshipManager from './StudentScholarshipManager.vue'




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
    })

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
        Inertia.reload({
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

    import StudentEducationForm from '@/Pages/Educational/Student/StudentEducationForm.vue'
    import StudentEducationDocumentForm from '@/Pages/Educational/Student/StudentEducationDocumentForm.vue'

    const showEducationModal = ref(false)
    const showDocumentModal = ref(false)
    const onEducationSaved = () => {
        showEducationModal.value = false
    }

    const onDocumentSaved = () => {
        showDocumentModal.value = false
    }

    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import { Popup } from 'leaflet'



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

        
        <!-- ✏️ Edit Draw
         er -->
        <a-drawer v-model:open="modalVisible" :title="modalTitle" width="min(100vw, 800px)" destroyOnClose :footer="false">
            <StudentForm :student="selectedStudent" :id="student.id" mode="edit" @saved="onSaved"
                @cancel="closeModal" />
        </a-drawer>

        <!-- ===================== -->
        <!-- 👤 STUDENT PROFILE -->
        <!-- ===================== -->
       <Card :title="t('personal_info')" :bordered="false">
            <template #extra>
                <a-space>


                    <a-button type="primary" size="small" @click="showRegistrationDrawer = true" class="bg-green-600 border-none hover:bg-green-500">
                        <BankOutlined /> ការចុះឈ្មោះ
                    </a-button>

                    <Link :href="route('educational.transcript.show', student.id)">
                        <a-button type="primary" size="small">
                            Transcript
                        </a-button>
                    </Link>

                    <BtnEdit @click="openEditModal" />
                    <a-button type="primary" size="small" @click="printProfile">
                       PDF
                    </a-button>
                </a-space>
            </template>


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
                               <a-card :title="t('information')" :bordered="false">
                                    <template #extra>
                                        <BtnEdit @click="openEditUserInformation(student.user_information_id)" />
                                    </template>

                                    <a-typography>
                                        <a-typography-title :level="5">
                                            {{ t('personal_info') }}
                                        </a-typography-title>

                                        <a-row :gutter="[16, 12]">
                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>{{ t('code') }}៖ </a-typography-text>
                                                <a-typography-text :copyable="{ tooltip: true }">{{ student.code || '................' }}</a-typography-text>
                                            </a-col>


                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>{{ t('email') }} </a-typography-text>
                                                <span v-if="student?.user_information?.email">
                                                    <a-typography-text :copyable="{ tooltip: true }">{{ student.user_information.email }}</a-typography-text>
                                                </span>
                                                <a-button v-else size="small" type="primary" @click="openCreateUserModal(student.user_information_id, 'student')">
                                                    {{ t('create_login') }}
                                                </a-button>
                                            </a-col>

                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>Telegram: </a-typography-text>
                                                <a-button size="small" type="dashed" @click="openTelegramUserForm(student.user_information_id)">
                                                    Telegram ID
                                                </a-button>
                                            </a-col>



                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>{{ t('phone') }} </a-typography-text>
                                                <a-typography-text :copyable="{ tooltip: true }">{{ profile.phone || '................' }}</a-typography-text>
                                            </a-col>

                                            
                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>{{ t('enrolled_year') }}៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ student?.academic_year?.name || '................' }}
                                                </a-typography-text>
                                            </a-col>

                                            


                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>{{ t('generation') }}៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ student?.academic_year?.generations || '................' }}
                                                </a-typography-text>
                                            </a-col>

                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>{{ t('gender') }}៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{
                                                        profile?.gender === 'male'
                                                            ? t('male')
                                                    : profile?.gender === 'female'
                                                    ? t('female')
                                                    : t('other')
                                                    }}
                                                </a-typography-text>
                                            </a-col>

                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>{{ t('name') }} </a-typography-text>
                                                <a-typography-text>
                                                    {{ profile?.full_name || '................' }}
                                                </a-typography-text>
                                            </a-col>

                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>{{ t('latin_name') }}៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ profile?.full_latin_name || '................' }}
                                                </a-typography-text>
                                            </a-col>

                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>{{ t('dob') }}៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ profile?.dob || '................' }}
                                                </a-typography-text>
                                            </a-col>

                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>{{ t('profession') }}៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ profile?.profession || '................' }}
                                                </a-typography-text>
                                            </a-col>

                                            <a-col :xs="24">
                                                <a-typography-text strong>{{ t('birth_address') }}៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ birth_address?.address_line1 || '................' }}

                                                    <BtnEdit  @click="openAddressForm(birth_address?.id)"/>

                                                </a-typography-text>
                                            </a-col>

                                            <a-col :xs="24">
                                                <a-typography-text strong>{{ t('current_address') }}៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ current_address?.address_line1 || '................' }}
                                                    <BtnEdit  @click="openAddressForm(current_address?.id)"/>
                                                </a-typography-text>
                                            </a-col>

                                      

                               
                                        </a-row>
                                    </a-typography>
                                </a-card>



                                <br>
                                                        
                            <a-row :gutter="[10,10]">
                                <a-col :xs="24" :md="12">
                            <a-card :bordered="false" :title="t('mother')">
                                <template #extra>
                                    <a-space>
                                    <BtnEdit @click="openEditUserInformation(props.mom.id)" />
                                        <!-- <BtnDelete /> -->
                                    </a-space>
                                </template>


                                <p><b>{{ t('name') }}:</b> {{ props.mom?.full_name || '................' }} </p>
                                    <p><b>{{ t('latin_name') }} :</b> {{ props.mom?.full_latin_name || '................' }} </p>
                                    
                                    <p><b>{{ t('gender') }} :</b> {{ props.mom?.gender ? t(props.mom.gender) : '................' }}</p>
                                    <p><b>{{ t('profession') }} :</b> {{ props.mom?.profession || '................' }}</p>
                                    <p><b>{{ t('dob') }}:</b> {{ props.mom?.date_of_birth || '................' }}</p>

                                <p><b>{{ t('phone') }} :</b> <a-typography-text :copyable="{ tooltip: true }">{{ props.mom?.phone || '................' }}</a-typography-text></p>

                                <p>
                                    <b>{{ t('account') }} :</b> 
                                    <span v-if="props.mom?.user?.email">
                                        <a-typography-text :copyable="{ tooltip: true }">{{ props.mom.user.email }}</a-typography-text>
                                    </span>
                                    <a-button v-else-if="props.mom?.id" size="small" type="primary" @click="openCreateUserModal(props.mom.id)">
                                        {{ t('create_login') }}
                                    </a-button>
                                    <span v-else>................</span>
                                </p>
                                <p>
                                    <b>Telegram :</b> 
                                    <a-button v-if="props.mom?.id" size="small" type="dashed" @click="openTelegramUserForm(props.mom.id)">
                                        Telegram ID
                                    </a-button>
                                </p>

                            </a-card>
                            </a-col>

                            <a-col :xs="24" :md="12">
                            <a-card :bordered="false" :title="t('father')">
                                <template #extra>
                                    <a-space>
                                    <BtnEdit @click="openEditUserInformation(props.dad.id)" />
                                    </a-space>
                                </template>

                                <p><b>{{ t('name') }}:</b> {{ props.dad?.full_name || '................' }} </p>
                                <p><b>{{ t('latin_name') }} :</b> {{ props.dad?.full_latin_name || '................' }} </p>
                                <p><b>{{ t('gender') }} :</b> {{ props.dad?.gender ? t(props.dad.gender) : '................' }}</p>
                                <p><b>{{ t('profession') }} :</b> {{ props.dad?.profession || '................' }}</p>
                                <p><b>{{ t('dob') }}:</b> {{ props.dad?.date_of_birth || '................' }}</p>
                                <p><b>{{ t('phone') }} :</b> <a-typography-text :copyable="{ tooltip: true }">{{ props.dad?.phone || '................' }}</a-typography-text></p>

                                <p>
                                    <b>{{ t('account') }} :</b> 
                                    <span v-if="props.dad?.user?.email">
                                        <a-typography-text :copyable="{ tooltip: true }">{{ props.dad.user.email }}</a-typography-text>
                                    </span>
                                    <a-button v-else-if="props.dad?.id" size="small" type="primary" @click="openCreateUserModal(props.dad.id)">
                                        {{ t('create_login') }}
                                    </a-button>
                                    <span v-else>................</span>
                                </p>
                                <p>
                                    <b>Telegram :</b> 
                                    <a-button v-if="props.dad?.id" size="small" type="dashed" @click="openTelegramUserForm(props.dad.id)">
                                        Telegram ID
                                    </a-button>
                                </p>
                            

                            </a-card>
                            </a-col>
                            </a-row>



                           </a-tab-pane>




                            <a-tab-pane key="2" :tab="t('academic_history')">


                             <a-card :title="t('academic_history')" :bordered="false">
                                   <template #extra>

                                      <BtnEdit @click="showEducationModal = true" />

                                    </template>


                                        <a-typography-title :level="5">
                                            {{ t('education_info') }}
                                        </a-typography-title>

                                        <div class="grid grid-cols-2 gap-4">

                                          <a-typography-paragraph>
                                                <a-typography-text strong>{{ t('high_school') }}៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ student?.education?.high_school_name || '................' }}
                                               </a-typography-text>
                                            </a-typography-paragraph>

                                          <a-typography-paragraph>
                                                <a-typography-text strong>{{ t('graduation_year') }}៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ student?.education?.high_school_year || '................' }}
                                               </a-typography-text>
                                            </a-typography-paragraph>

                                          <a-typography-paragraph>
                                                <a-typography-text strong>{{ t('grade') }}៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ student?.education?.diploma_grade || '................' }}
                                               </a-typography-text>
                                            </a-typography-paragraph>

                                        </div>
                               </a-card>


                                <a-card :title="t('documents')" :bordered="false">
                                    <template #extra>

                                        <BtnEdit @click="showDocumentModal = true" />


                                 </template>
                                        <a-typography-title :level="5">
                                            {{ t('documents') }}
                                        </a-typography-title>

                                        <div class="grid grid-cols-2 gap-6">

                                          <!-- Diploma -->
                                            <div>
                                                <a-typography-text strong>{{ t('diploma') }}</a-typography-text>

                                              <div class="mt-2">
                                                    <a-image v-if="student?.document?.high_school_diploma_image"
                                                        :src="`/storage/${student.document.high_school_diploma_image}`"
                                                       width="200" />
                                                    <a-typography-text v-else type="secondary">
                                                        {{ t('not_uploaded') }}
                                                   </a-typography-text>
                                                </div>
                                            </div>

                                          <!-- ID Card -->
                                            <div>
                                                <a-typography-text strong>{{ t('id_card') }}</a-typography-text>

                                              <div class="mt-2">
                                                    <a-image v-if="student?.document?.identity_card_photo"
                                                        :src="`/storage/${student.document.identity_card_photo}`"
                                                       width="200" />
                                                    <a-typography-text v-else type="secondary">
                                                        មិនទាន់ upload
                                                   </a-typography-text>
                                                </div>
                                            </div>

                                      </div>

                              </a-card>


                          </a-tab-pane>








                      </a-tabs>
                    </a-col>
               </a-row>

             
           <!-- ===================== -->
            <!-- 📑 TABS -->
            <!-- ===================== -->
            <a-tabs v-model:activeKey="activeKey">
                <!-- <a-tab-pane key="1" :tab="t('academic_history')">
                    <StudentHistory :id="student.id" />
                </a-tab-pane>
                <a-tab-pane key="2" :tab="t('registration_and_payment')">
                    <StudentTuitionManager :id="student.id" />
                </a-tab-pane> -->
                
                 <a-tab-pane key="1" tab="Financial Flow (Registration New)">
                    <StudentRegistrationForm :student-id="student.id" :scholarships="scholarships" />
                </a-tab-pane>

                <a-tab-pane key="2" :tab="t('scholarships')">
                    <StudentScholarshipManager 
                        :student-id="student.id" 
                        :scholarships="scholarships" 
                        :all-scholarships="allScholarships" 
                        :major-degree-levels="majorDegreeLevels"
                    />
                </a-tab-pane>
            </a-tabs>
   
            <Divider />
            <div class="text-center text-gray-500 text-sm">
                {{ t('last_modified') }}៖ {{ student.created_at }}
           </div>
        </div>
       </Card>


    </AuthenticatedLayout>
</template>
