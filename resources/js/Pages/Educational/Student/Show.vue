<script setup>
    import { ref, computed } from 'vue'
    import { Inertia } from '@inertiajs/inertia'
    import { useForm } from '@inertiajs/vue3'
    import {
        message,
        Card,
        Descriptions,
        Tag,
        Divider
    } from 'ant-design-vue'

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import StudentHistory from './StudentHistory.vue'
    import StudentTuitionManager from './StudentTuitionManager.vue'
    import StudentForm from './StudentForm.vue'




    import UserInformationForm from '@/Pages/Educational/UserInformation/Form.vue'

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
            message.warning('មិនទាន់មានទិន្នន័យសិស្ស')
        }
    }

    // --------------------
    // ✏️ Modal (Edit)
    // --------------------
    const modalVisible = ref(false)
    const formMode = ref('edit')
    const selectedStudent = ref(null)

    const modalTitle = computed(() =>
        formMode.value === 'create' ? 'Create Student' : 'Edit Student'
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
                return 'ម្តាយ'
            case 'dad':
                return 'ឪពុក'
            default:
                return 'ផ្សេងទៀត'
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
                if(page.props.flash?.success) {
                    message.success(page.props.flash.success)
                    cancelCreateUserModal()
                }
            },
            onError: (errors) => {
                message.error('មានបញ្ហាក្នុងការបង្កើតគណនី')
            }
        })
    }

</script>

<template>
    <AuthenticatedLayout header-title="ព័ត៌មានផ្ទាល់ខ្លួន">

               <a-drawer v-model:open="showAddressForm" width="520">
                    {{ addressId }}
        
                    <AddressForm v-if="addressId" :id="addressId" />
                </a-drawer>

        <!-- Create Parent User Modal -->
        <a-modal v-model:open="createUserModalVisible" :title="userType === 'student' ? 'បង្កើតគណនីសិស្ស (Create Student Login)' : 'បង្កើតគណនីឪពុកម្តាយ (Create User Login)'" @ok="createUserSubmit" @cancel="cancelCreateUserModal" :confirmLoading="userForm.processing">
            <a-form layout="vertical">
                <a-form-item label="អ៊ីមែល (Email)" :validateStatus="userForm.errors.email ? 'error' : ''" :help="userForm.errors.email">
                    <a-input v-model:value="userForm.email" placeholder="បញ្ចូលអ៊ីមែល" />
                </a-form-item>
                <a-form-item label="ពាក្យសម្ងាត់ (Password)" :validateStatus="userForm.errors.password ? 'error' : ''" :help="userForm.errors.password">
                    <a-input-password v-model:value="userForm.password" placeholder="បញ្ចូលពាក្យសម្ងាត់ (យ៉ាងតិច ៦ ខ្ទង់)" />
                </a-form-item>
            </a-form>
        </a-modal>

      <!-- ACTION BUTTONS -->


        <!-- EDUCATION MODAL -->
        <a-drawer v-model:open="showEducationModal" title="ព័ត៌មានការសិក្សា" width="700px" :footer="null"
            destroy-on-close>
            <StudentEducationForm :student-id="student.id" @saved="onEducationSaved" />
        </a-drawer>

        <!-- DOCUMENT MODAL -->
        <a-drawer v-model:open="showDocumentModal" title="ឯកសារសិស្ស" width="700px" :footer="null" destroy-on-close>
            <StudentEducationDocumentForm :student-id="student.id" @saved="onDocumentSaved" />
        </a-drawer>
        <!-- <pre>{{ student }}</pre> -->

      <a-drawer v-model:open="showUserInfoDrawer" width="520">
            <UserInformationForm v-if="selectedUserInfoId" :user-information-id="selectedUserInfoId" mode="update"
                @cancel="showUserInfoDrawer = false" @updatesuccess="updatesuccess" />
        </a-drawer>

        
        <!-- ✏️ Edit Draw
         er -->
        <a-drawer v-model:open="modalVisible" :title="modalTitle" width="800px" destroyOnClose :footer="false">
            <StudentForm :student="selectedStudent" :id="student.id" mode="edit" @saved="onSaved"
                @cancel="closeModal" />
        </a-drawer>

        <!-- ===================== -->
        <!-- 👤 STUDENT PROFILE -->
        <!-- ===================== -->
       <Card title="ព័ត៌មានផ្ទាល់ខ្លួន" :bordered="false">
            <template #extra>
                <a-space>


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
               <a-row :gutter="[16, 16]">

                    <a-col :xs="24" :md="6" align="center">
                       <a-image style="object-fit: cover" :src="profile?.avatar
                            ? `/storage/${profile.avatar}`
                            : '/images/default-avatar.png'" />
                    </a-col>


                    <a-col :xs="24" :md="18">
                       <a-tabs v-model:student_info_tap="student_info_tap">

                          <a-tab-pane key="1" tab="ព័ត៌មាន">
                               <a-card title="ព័ត៌មាន" :bordered="false">
                                    <template #extra>
                                        <BtnEdit @click="openEditUserInformation(student.user_information_id)" />
                                    </template>

                                    <a-typography>
                                        <a-typography-title :level="5">
                                            ព័ត៌មានផ្ទាល់ខ្លួន
                                        </a-typography-title>

                                        <a-row :gutter="[16, 12]">
                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>កូដ៖ </a-typography-text>
                                                <a-typography-text :copyable="{ tooltip: true }">{{ student.code || '................' }}</a-typography-text>
                                            </a-col>


                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>អ៊ីមែល </a-typography-text>
                                                <span v-if="student?.user_information?.email">
                                                    <a-typography-text :copyable="{ tooltip: true }">{{ student.user_information.email }}</a-typography-text>
                                                </span>
                                                <a-button v-else size="small" type="primary" @click="openCreateUserModal(student.user_information_id, 'student')">
                                                    បង្កើតគណនីចូលប្រើ (Create Login)
                                                </a-button>
                                            </a-col>



                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>លេខទូរស័ព្ទ </a-typography-text>
                                                <a-typography-text :copyable="{ tooltip: true }">{{ profile.phone || '................' }}</a-typography-text>
                                            </a-col>

                                            
                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>ចុះឈ្មោះនៅឆ្នាំ៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ student?.academic_year?.name || '................' }}
                                                </a-typography-text>
                                            </a-col>

                                            


                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>ជំនាន់៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ student?.academic_year?.generations || '................' }}
                                                </a-typography-text>
                                            </a-col>

                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>ភេទ៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{
                                                        profile?.gender === 'male'
                                                            ? 'ប្រុស'
                                                    : profile?.gender === 'female'
                                                    ? 'ស្រី'
                                                    : 'ផ្សេងទៀត'
                                                    }}
                                                </a-typography-text>
                                            </a-col>

                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>ឈ្មោះ </a-typography-text>
                                                <a-typography-text>
                                                    {{ profile?.full_name || '................' }}
                                                </a-typography-text>
                                            </a-col>

                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>ឈ្មោះឡាតាំង៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ profile?.full_latin_name || '................' }}
                                                </a-typography-text>
                                            </a-col>

                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>ថ្ងៃកំណើត៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ profile?.dob || '................' }}
                                                </a-typography-text>
                                            </a-col>

                                            <a-col :xs="24" :sm="12">
                                                <a-typography-text strong>មុខរបរ៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ profile?.profession || '................' }}
                                                </a-typography-text>
                                            </a-col>

                                            <a-col :xs="24">
                                                <a-typography-text strong>អាសយដ្ឋានកំណើត៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ birth_address?.address_line1 || '................' }}

                                                    <BtnEdit  @click="openAddressForm(birth_address?.id)"/>

                                                </a-typography-text>
                                            </a-col>

                                            <a-col :xs="24">
                                                <a-typography-text strong>អាសយដ្ឋានបច្ចុប្បន្ន៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ current_address?.address_line1 || '................' }}
                                                    <BtnEdit  @click="openAddressForm(current_address?.id)"/>
                                                </a-typography-text>
                                            </a-col>

                                      

                               
                                        </a-row>
                                    </a-typography>
                                </a-card>



                                
    <a-row :gutter="[16, 16]">
        <a-col :xs="24" :md="12">
    <a-card :bordered="false" :title="'ម្តាយ'">
        <template #extra>
            <a-space>
             <BtnEdit @click="openEditUserInformation(props.mom.id)" />
                <!-- <BtnDelete /> -->
            </a-space>
        </template>


        <p><b>ឈ្មោះ:</b> {{ props.mom?.full_name || '................' }} </p>
            <p><b>ឈ្មោះឡាតាំង :</b> {{ props.mom?.full_latin_name || '................' }} </p>
               
            <p><b>ភេទ :</b> {{ props.mom?.gender || '................' }}</p>
            <p><b>មុខរបរ :</b> {{ props.mom?.profession || '................' }}</p>
            <p><b>ថ្ងៃខែឆ្នាំកំណើត:</b> {{ props.mom?.date_of_birth || '................' }}</p>



        <p><b>ទូរស័ព្ទ :</b> <a-typography-text :copyable="{ tooltip: true }">{{ props.mom?.phone || '................' }}</a-typography-text></p>

        <p>
            <b>គណនី :</b> 
            <span v-if="props.mom?.user?.email">
                <a-typography-text :copyable="{ tooltip: true }">{{ props.mom.user.email }}</a-typography-text>
            </span>
            <a-button v-else-if="props.mom?.id" size="small" type="primary" @click="openCreateUserModal(props.mom.id)">
                Create User Login
            </a-button>
            <span v-else>................</span>
        </p>

    </a-card>
    </a-col>
    <a-col :xs="24" :md="12">
    <a-card :bordered="false" :title="'ឪពុក'">
        <template #extra>
            <a-space>
             <BtnEdit @click="openEditUserInformation(props.dad.id)" />
            </a-space>
        </template>

        <p><b>ឈ្មោះ:</b> {{ props.dad?.full_name || '................' }} </p>
        <p><b>ឈ្មោះឡាតាំង :</b> {{ props.dad?.full_latin_name || '................' }} </p>
        <p><b>ភេទ :</b> {{ props.dad?.gender || '................' }}</p>
        <p><b>មុខរបរ :</b> {{ props.dad?.profession || '................' }}</p>
        <p><b>ថ្ងៃខែឆ្នាំកំណើត:</b> {{ props.dad?.date_of_birth || '................' }}</p>
        <p><b>ទូរស័ព្ទ :</b> <a-typography-text :copyable="{ tooltip: true }">{{ props.dad?.phone || '................' }}</a-typography-text></p>

        <p>
            <b>គណនី :</b> 
            <span v-if="props.dad?.user?.email">
                <a-typography-text :copyable="{ tooltip: true }">{{ props.dad.user.email }}</a-typography-text>
            </span>
            <a-button v-else-if="props.dad?.id" size="small" type="primary" @click="openCreateUserModal(props.dad.id)">
                Create User Login
            </a-button>
            <span v-else>................</span>
        </p>
     

    </a-card>
    </a-col>
    </a-row>


                           </a-tab-pane>




                            <a-tab-pane key="2" tab="ប្រវត្តិសិក្សា">


                             <a-card title="ប្រវត្តិសិក្សា" :bordered="false">
                                   <template #extra>

                                      <BtnEdit @click="showEducationModal = true" />

                                    </template>


                                        <a-typography-title :level="5">
                                            ព័ត៌មានការសិក្សា
                                        </a-typography-title>

                                        <div class="grid grid-cols-2 gap-4">

                                          <a-typography-paragraph>
                                                <a-typography-text strong>វិទ្យាល័យ៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ student?.education?.high_school_name || '................' }}
                                               </a-typography-text>
                                            </a-typography-paragraph>

                                          <a-typography-paragraph>
                                                <a-typography-text strong>ឆ្នាំបញ្ចប់៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ student?.education?.high_school_year || '................' }}
                                               </a-typography-text>
                                            </a-typography-paragraph>

                                          <a-typography-paragraph>
                                                <a-typography-text strong>និទ្ទេស៖ </a-typography-text>
                                                <a-typography-text>
                                                    {{ student?.education?.diploma_grade || '................' }}
                                               </a-typography-text>
                                            </a-typography-paragraph>

                                        </div>
                               </a-card>


                                <a-card title="ឯកសារ" :bordered="false">
                                    <template #extra>

                                        <BtnEdit @click="showDocumentModal = true" />


                                 </template>
                                        <a-typography-title :level="5">
                                            ឯកសារ
                                        </a-typography-title>

                                        <div class="grid grid-cols-2 gap-6">

                                          <!-- Diploma -->
                                            <div>
                                                <a-typography-text strong>សញ្ញាបត្រ</a-typography-text>

                                              <div class="mt-2">
                                                    <a-image v-if="student?.document?.high_school_diploma_image"
                                                        :src="`/storage/${student.document.high_school_diploma_image}`"
                                                       width="200" />
                                                    <a-typography-text v-else type="secondary">
                                                        មិនទាន់ upload
                                                   </a-typography-text>
                                                </div>
                                            </div>

                                          <!-- ID Card -->
                                            <div>
                                                <a-typography-text strong>អត្តសញ្ញាណប័ណ្ណ</a-typography-text>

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






                         <!-- <a-tab-pane key="4" tab="ឪពុកម្តាយ">
                               <span v-if="parents?.length" title="ព័ត៌មានឪពុកម្តាយ" :bordered="false">
                                    <a-row :gutter="[16, 16]">
                                        <a-col v-for="(p, i) in parents" :key="i" :xs="24" :md="12">
                                           <a-card :bordered="false" :title="relationLabel(p.type)">
                                                <template #extra>
                                                   <a-space>

                                                            <BtnEdit
                                                            @click="openEditUserInformation(p.user_information.id)" />
                                                    </a-space>
                                                </template>
                                                <p><b>ឈ្មោះ:</b> {{ p.user_information?.full_name || '-' }}</p>
                                                <p><b>ទូរស័ព្ទ:</b> {{ p.user_information?.phone || '-' }}</p>
                                               {{ p.type }}
                                           </a-card>
                                        </a-col>
                                    </a-row>
                               </span>
                            </a-tab-pane> -->


                      </a-tabs>
                    </a-col>
               </a-row>
   
           <!-- ===================== -->
            <!-- 📑 TABS -->
            <!-- ===================== -->
            <a-tabs v-model:activeKey="activeKey">
                <a-tab-pane key="1" tab="ប្រវត្តិសិក្សា">
                    <StudentHistory :id="student.id" />
                </a-tab-pane>
               <a-tab-pane key="2" tab="ចុះឈ្មោះ & បង់ប្រាក់">
                    <StudentTuitionManager :id="student.id" />
                </a-tab-pane>
            </a-tabs>
   
           <Divider />
            <div class="text-center text-gray-500 text-sm">
                កែប្រែចុងក្រោយ៖ {{ student.created_at }}
           </div>
        </div>
       </Card>
    </AuthenticatedLayout>
</template>
