<script setup>
    import { ref, computed } from 'vue'
    import { router, useForm, Link } from '@inertiajs/vue3'
    import {
        message,
        Divider,
        
    } from 'ant-design-vue'
    import { BankOutlined, HistoryOutlined, ArrowRightOutlined } from '@ant-design/icons-vue'
    import { useI18n } from 'vue-i18n'
    import { usePermission } from '@/Pages/Permissions/usePermission'
    import A_log from '@/Pages/components/drawerActivity_log.vue'

    const { t } = useI18n()
    const { hasPermission } = usePermission()

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import PageHeader from '@/Pages/components/PageHeader.vue'

    import StudentRegistrationForm from './components/Registration/StudentRegistrationForm.vue'
    import StudentForm from './components/Profile/StudentForm.vue'
    import UserInformationForm from '@/Pages/Educational/UserInformation/Form.vue'
    import TelegramUsersForm from '@/Pages/Educational/UserInformation/telegram_usersForm.vue'
    import StudentHistory from './components/Profile/StudentHistory.vue'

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
        majorDegreeLevels: Array,
        timeline: Array,
        mom: Object,
        dad: Object,
        can_edit_parents: Boolean,
        academic_years: Array,
        activities: { type: Array, default: () => [] },
    })

    const activityDrawer = ref(false)

    const profileCompletion = computed(() => {
        if (!props.student || !props.profile) return 0;
        
        const fields = [
            props.student.code,
            props.student.academic_year?.id,
            props.profile.first_name,
            props.profile.last_name,
            props.profile.latin_first_name,
            props.profile.latin_last_name,
            props.profile.gender,
            props.profile.dob,
            props.profile.phone,
            props.profile.email || props.profile.user?.email,
            props.profile.avatar,
            props.birth_address?.address_line1,
            props.current_address?.address_line1,
            props.mom?.id,
            props.dad?.id,
        ];
        
        const filled = fields.filter(f => f !== null && f !== undefined && f !== '').length;
        return Math.round((filled / fields.length) * 100);
    });

    const missingFields = computed(() => {
        if (!props.student || !props.profile) return [];
        
        const fields = [
            { value: props.student.code, label: t('code') },
            { value: props.student.academic_year?.id, label: t('academic_year') },
            { value: props.profile.first_name, label: t('name') },
            { value: props.profile.latin_first_name, label: t('latin_name') },
            { value: props.profile.gender, label: t('gender') },
            { value: props.profile.dob, label: t('dob') },
            { value: props.profile.phone, label: t('phone') },
            { value: props.profile.email || props.profile.user?.email, label: t('email') },
            { value: props.profile.avatar, label: t('avatar') },
            { value: props.birth_address?.address_line1, label: t('birth_address') },
            { value: props.current_address?.address_line1, label: t('current_address') },
            { value: props.mom?.id, label: t('mother') },
            { value: props.dad?.id, label: t('father') },
        ];
        
        return fields.filter(f => f.value === null || f.value === undefined || f.value === '').map(f => f.label || 'Unknown field');
    });

    const getPercent = (fields) => {
        const filled = fields.filter(f => f !== null && f !== undefined && f !== '').length;
        return fields.length === 0 ? 0 : Math.round((filled / fields.length) * 100);
    };

    const infoCompletion = computed(() => {
        if (!props.student || !props.profile) return 0;
        return getPercent([
            props.student.code, props.student.academic_year?.id,
            props.profile.first_name, props.profile.last_name,
            props.profile.latin_first_name, props.profile.latin_last_name,
            props.profile.gender, props.profile.dob, props.profile.phone,
            props.profile.email || props.profile.user?.email, props.profile.avatar,
            props.birth_address?.address_line1, props.current_address?.address_line1
        ]);
    });

    const momCompletion = computed(() => {
        if (!props.mom) return 0;
        return getPercent([
            props.mom.first_name, props.mom.last_name,
            props.mom.gender, props.mom.phone,
            props.mom.profession, props.mom.date_of_birth || props.mom.dob
        ]);
    });

    const dadCompletion = computed(() => {
        if (!props.dad) return 0;
        return getPercent([
            props.dad.first_name, props.dad.last_name,
            props.dad.gender, props.dad.phone,
            props.dad.profession, props.dad.date_of_birth || props.dad.dob
        ]);
    });

    const academicCompletion = computed(() => 0);
    const docsCompletion = computed(() => 0);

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


            <PageHeader :title="t('personal_info')">
            <template #extra>
                    <a-button v-if="hasPermission('academic.students.edit') || hasPermission('academic.registrations.create')" type="primary"  @click="showRegistrationDrawer = true" class="bg-green-600 border-none hover:bg-green-500">
                        <BankOutlined /> ការចុះឈ្មោះ
                    </a-button>
                    <Link :href="route('educational.transcript.show', student.id)" v-if="hasPermission('academic.students.view')">
                        <a-button type="primary" >
                            Transcript
                        </a-button>
                    </Link>
                    <BtnEdit @click="openEditModal" size="lang" v-if="hasPermission('academic.students.edit')" />
                    <!-- <a-button type="primary"  @click="printProfile" v-if="hasPermission('academic.students.view')">
                       PDF
                    </a-button> -->
            <A_log :activities="activities" />
            </template>
        </PageHeader>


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
        <a-drawer v-model:open="showRegistrationDrawer" title="ចុះឈ្មោះសិក្សា (Registration)" width="min(100vw, 850px)" destroy-on-close>
            <StudentRegistrationForm :student-id="student.id" />
        </a-drawer>


      <!-- ACTION BUTTONS -->



        <!-- UserInformation Drawer -->
        <UserInformationForm
            :open="showUserInfoDrawer"
            :user-information-id="selectedUserInfoId"
            mode="update"
            @cancel="showUserInfoDrawer = false"
            @updatesuccess="showUserInfoDrawer = false; $inertia.reload()"/>

        <a-drawer v-model:open="showTelegramUserDrawer" :width="'min(100vw, 520px)'">
            <TelegramUsersForm v-if="selectedTelegramUserInfoId" :user-information-id="selectedTelegramUserInfoId" mode="update"
                @cancel="showTelegramUserDrawer = false" @updatesuccess="showTelegramUserDrawer = false" />
        </a-drawer>
        <!-- ✏️ Edit Drawer -->
        <StudentForm v-model:open="modalVisible" :student="selectedStudent" :id="student.id" :academic-years="academic_years" mode="edit" @saved="onSaved"
            @cancel="closeModal" />
         <div v-if="student">
                <a-row :gutter="[10,10]">

                     <a-col :xs="24" :md="6" align="center">
                        <a-image style="object-fit: cover" :src="profile?.avatar
                             ? `/storage/${profile.avatar}`
                             : '/images/default-avatar.png'" />
                        
                        <div class="mt-4 px-4" v-if="profileCompletion < 100">
                            <a-progress :percent="profileCompletion" size="small" status="active" />
                            <div class="text-left text-xs bg-red-50 text-red-600 p-2 rounded border border-red-100" v-if="missingFields.length > 0">
                                <div class="font-bold mb-1">⚠️ ព័ត៌មានដែលខ្វះ៖</div>
                                <ul class="list-disc pl-4 mb-0 space-y-1">
                                    <li v-for="(field, index) in missingFields" :key="index">{{ field }}</li>
                                </ul>
                            </div>
                        </div>
                        <div class="mt-4 px-4" v-else>
                            <a-progress :percent="100" size="small" status="success" />
                        </div>
                        <div class="mt-6 mb-6">
                            <a-button type="primary" block size="large" @click="showRegistrationDrawer = true" v-if="hasPermission('academic.students.edit') || hasPermission('academic.registrations.create')">
                                <template #icon><BankOutlined /></template>
                                ការចុះឈ្មោះ
                            </a-button>
                        </div>
                     </a-col>

                     <a-col :xs="24" :md="18">
                        <a-tabs v-model:activeKey="activeKey">
                            <a-tab-pane key="1" :tab="t('personal_info') || 'ព័ត៌មានផ្ទាល់ខ្លួន'">
                               <a-card :bordered="false" >
                                    <template #title>
                                        <a-space>
                                            {{ t('information') }}
                            <a-progress type="dashboard"  :percent="infoCompletion" :size="20" />

                                        </a-space>
                                    </template>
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

                                           
                                                <a-button v-if="!student?.user_information?.email && !student?.user_information?.user?.email && hasPermission('academic.students.edit')" size="small" type="primary" @click="openCreateUserModal(student.user_information_id, 'student')" >
                                                    {{ t('create_login') }}
                                                </a-button>

                                                        <span
                                                        v-if="student?.user_information?.email || student?.user_information?.user?.email">
                                                        <Link v-if="student?.user_information?.user_id"
                                                            :href="`/users/${student.user_information.user_id}`"
                                                            class="text-primary hover:underline fw-bold me-2">
                                                            <ArrowRightOutlined class="me-1 text-[10px]" /> Profile
                                                        </Link>
                                                        <a-typography-text :copyable="{ tooltip: true }">{{
                                                            student.user_information.email ||
                                                            student.user_information.user?.email }}</a-typography-text>
                                                    </span>



                                                
                                            </a-descriptions-item>

                                            <a-descriptions-item>
                                                <template #label><span class="text-xs font-semibold">Telegram</span></template>
                                                <a-button size="small" type="primary"
                                                @click="openTelegramUserForm(student.user_information_id)">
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
                            <a-card :bordered="false">
                                <template #title>
                                    <a-space>
                                        {{ t('mother') }}
                                              <a-progress type="dashboard"  :percent="momCompletion" :size="20" />

                                    </a-space>
                                </template>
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
                                        <a-button v-if="props.mom?.id" size="small" type="primary"
                                                    @click="openTelegramUserForm(props.mom.id)">
                                            Telegram ID
                                        </a-button>
                                    </a-descriptions-item>
                                </a-descriptions>

                            </a-card>
                            </a-col>

                            <a-col :xs="24" :md="12">
                            <a-card :bordered="false">
                                <template #title>
                                    <a-space>
                                        {{ t('father') }}
                                    <a-progress type="dashboard"  :percent="dadCompletion" :size="20" />

                                    </a-space>
                                </template>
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
                                        <a-button v-if="props.dad?.id" size="small" type="primary"
                                                    @click="openTelegramUserForm(props.dad.id)">
                                            Telegram ID
                                        </a-button>
                                    </a-descriptions-item>
                                </a-descriptions>
                            

                            </a-card>
                            </a-col>
                            </a-row>







                            </a-tab-pane>
                            <a-tab-pane key="2" :tab="t('academic_history') || 'ប្រវត្តិសិក្សា'">
                                <StudentHistory :id="student.id" />
                            </a-tab-pane>
                        </a-tabs>
                     </a-col>
                </a-row>



  
       
   
            <Divider />
            <div class="text-center text-gray-500 text-sm">
                {{ t('last_modified') }}៖ {{ student.created_at }}
           </div>
        </div>


   
</template>






