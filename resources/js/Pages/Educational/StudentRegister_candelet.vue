<template>
    <a-layout>
    <div class="registration-wrapper">
        <div style=" width: 100%; max-width: 950px;">
            <a-card :bordered="false">

                <!-- 🔹 HEADER -->
                <div class="text-center header-section">
                    <h2 class="form-title mt-3">ចុះឈ្មោះសិស្សថ្មី</h2>
                </div>

                <!-- 🔹 STEPS INDICATOR -->
                <div class="mb-5">
                    
                    <a-steps v-model:current="currentStep" label-placement="vertical" size="small">
                        <a-step title="គណនី">
                            <template #icon>
                                <UserSwitchOutlined />
                            </template>
                        </a-step>
                        <a-step title="ផ្ទាល់ខ្លួន">
                            <template #icon>
                                <UserOutlined />
                            </template>
                        </a-step>
                        <a-step title="អាសយដ្ឋាន">
                            <template #icon>
                                <EnvironmentOutlined />
                            </template>
                        </a-step>
                        <a-step title="គ្រួសារ">
                            <template #icon>
                                <TeamOutlined />
                            </template>
                        </a-step>
                        <a-step title="សិក្សា">
                            <template #icon>
                                <ReadOutlined />
                            </template>
                        </a-step>
                    </a-steps>
                </div>

                <!-- 🔹 FORM AREA -->
                <a-form layout="vertical" @submit.prevent="submitForm" class="form-content" size="large">

                    <!-- STEP 0: ACCOUNT -->
                    <div v-show="currentStep === 0" class="animate-fade">
                        <div class="step-header">
                            <h3>🔐 ព័ត៌មានគណនី (Account)</h3>
                            <p>កំណត់អ៊ីមែលនិងពាក្យសម្ងាត់សម្រាប់ចូលប្រើប្រាស់</p>
                        </div>
                        <a-row :gutter="24" justify="center">
                            <a-col :xs="24" :md="12">
                                <InputField label="អ៊ីមែល (Email)" required v-model="form.email"
                                    :help="getErrorMsg('email')" :validate-status="hasError('email') ? 'error' : ''"
                                    placeholder="student@example.com">
                                    <template #prefix>
                                        <MailOutlined class="text-muted" />
                                    </template>
                                </InputField>
                            </a-col>
                            <a-col :xs="24" :md="12">
                                <a-form-item label="ពាក្យសម្ងាត់ (Password)" required
                                    :validate-status="hasError('password') ? 'error' : ''"
                                    :help="getErrorMsg('password')">
                                    <a-input-password v-model:value="form.password" placeholder="••••••">
                                        <template #prefix>
                                            <LockOutlined class="text-muted" />
                                        </template>
                                    </a-input-password>
                                </a-form-item>
                            </a-col>
                        </a-row>
                    </div>

                    <!-- STEP 1: PERSONAL INFO -->
                    <div v-show="currentStep === 1" class="animate-fade">
                        <div class="step-header">
                            <h3>👤 ព័ត៌មានផ្ទាល់ខ្លួន (Personal Info)</h3>
                        </div>


                        <a-row :gutter="[32, 32]">

            
                            <a-col :xs="12" :sm="12" :md="8" :lg="6" :xl="4" :xxl="3" class="text-center">
                                <a-form-item label="រូបថត (Photo)" class="avatar-wrapper">
                                    <ImageUploader v-model="form.avatar" name-prefix="avatar" :max-width="800"
                                        :quality="0.8" :preview="avatarPreview" @optimized="handleOptimized" />
                                </a-form-item>
                            </a-col>

                            <!-- Inputs -->
                            <a-col :xs="24" :md="18"   >

                                <a-row :gutter="[16, 16]">
                                    <!-- Khmer Names -->
                                    <a-col :xs="24" :md="12">
                                        <a-form-item label="នាមត្រកូល (ខ្មែរ)"
                                            :validate-status="hasError('last_name') ? 'error' : ''"
                                            :help="getErrorMsg('last_name')">
                                            <a-input v-model:value="form.last_name" placeholder="នាមត្រកូល" />
                                        </a-form-item>
                                    </a-col>
                                    <a-col :xs="24" :md="12">
                                        <a-form-item label="នាមខ្លួន (ខ្មែរ)"
                                            :validate-status="hasError('first_name') ? 'error' : ''"
                                            :help="getErrorMsg('first_name')">
                                            <a-input v-model:value="form.first_name" placeholder="នាមខ្លួន" />
                                        </a-form-item>
                                    </a-col>

                                    <!-- Latin Names -->
                                    <a-col :xs="24" :md="12">
                                        <a-form-item label="Latin Last Name">
                                            <a-input v-model:value="form.latin_last_name" class="uppercase"
                                                placeholder="SURNAME" />
                                        </a-form-item>
                                    </a-col>
                                    <a-col :xs="24"  :md="12">
                                        <a-form-item label="Latin First Name">
                                            <a-input v-model:value="form.latin_first_name" class="uppercase"
                                                placeholder="Given Name" />
                                        </a-form-item>
                                    </a-col>

                                    <!-- Details -->
                                    <a-col :xs="12" :md="8">
                                        <a-form-item label="ភេទ (Gender)">
                                            <a-select v-model:value="form.gender">
                                                <a-select-option value="male">ប្រុស (Male)</a-select-option>
                                                <a-select-option value="female">ស្រី (Female)</a-select-option>
                                            </a-select>
                                        </a-form-item>
                                    </a-col>
                                    <a-col :xs="12":md="8">
                                        <a-form-item label="ថ្ងៃកំណើត (DOB)">
                                            <a-date-picker v-model:value="form.dob" class="w-100" format="DD-MM-YYYY"
                                                :disabled-date="disabledDate" />
                                        </a-form-item>
                                    </a-col>
                                    <a-col :xs="24" :md="8">
                                        <a-form-item label="លេខទូរស័ព្ទ (Phone)">
                                            <a-input v-model:value="form.phone" placeholder="012..." />
                                        </a-form-item>
                                    </a-col>
                                </a-row>
                            </a-col>
                        </a-row>
                    </div>

                    <!-- STEP 2: ADDRESS -->
                    <div v-show="currentStep === 2" class="animate-fade">
                        <div class="step-header">
                            <h3>📍 អាសយដ្ឋាន (Address)</h3>
                        </div>

                        <a-row :gutter="24">
                            <a-col      :xs="24" :sm="24" :md="12" :lg="12" :xl="12" :xxl="12">
                                <a-card  :bordered="false">
                                    <template #title><span class="text-primary">ទីកន្លែងកំណើត (POB)</span></template>
                                    <LocationSelector @data="form.birth_address = $event.detail" />
                                    <a-textarea v-model:value="form.birth_address" placeholder="ភូមិ... ឃុំ..."
                                        :rows="3" class="mt-2" />
                                </a-card>
                            </a-col>


                            <a-col :xs="24" :sm="24":md="12" :lg="12" :xl="12" :xxl="12">
                                <a-card  :bordered="false">
                                    <template #title><span class="text-success">អាសយដ្ឋានបច្ចុប្បន្ន
                                            (Current)</span></template>
                                    <LocationSelector @data="form.current_address = $event.detail" />
                                    <a-textarea v-model:value="form.current_address" placeholder="ភូមិ... ឃុំ..."
                                        :rows="3" class="mt-2" />
                                </a-card>
                            </a-col>
                        </a-row>
                    </div>

                    <!-- STEP 3: PARENTS -->
                    <div v-show="currentStep === 3" class="animate-fade">
                        <div class="step-header">
                            <h3>👨‍👩‍👦 ព័ត៌មានអាណាព្យាបាល (Parents)</h3>
                        </div>

                        <a-row :gutter="24">
                            <!-- Father -->
                            <a-col :md="12">
                                <div class="parent-box father">
                                    <div class="box-title">
                                        <ManOutlined /> ឪពុក (Father)
                                    </div>
                                    <a-row :gutter="12">
                                        <a-col :span="24">
                                            <a-form-item label="នាមត្រកូល">
                                                <a-input v-model:value="form.parents.dad.last_name" />
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="24">
                                            <a-form-item label="នាមខ្លួន">
                                                <a-input v-model:value="form.parents.dad.first_name" />
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="24">
                                            <a-form-item label="លេខទូរស័ព្ទ">
                                                <a-input v-model:value="form.parents.dad.phone" prefix="+855" />
                                            </a-form-item>
                                        </a-col>
                                    </a-row>
                                </div>
                            </a-col>
                            <!-- Mother -->
                            <a-col :md="12">
                                <div class="parent-box mother">
                                    <div class="box-title">
                                        <WomanOutlined /> ម្តាយ (Mother)
                                    </div>
                                    <a-row :gutter="12">
                                        <a-col :span="24">
                                            <a-form-item label="នាមត្រកូល">
                                                <a-input v-model:value="form.parents.mom.last_name" />
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="24">
                                            <a-form-item label="នាមខ្លួន">
                                                <a-input v-model:value="form.parents.mom.first_name" />
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="24">
                                            <a-form-item label="លេខទូរស័ព្ទ">
                                                <a-input v-model:value="form.parents.mom.phone" prefix="+855" />
                                            </a-form-item>
                                        </a-col>
                                    </a-row>
                                </div>
                            </a-col>
                        </a-row>
                    </div>

                    <!-- STEP 4: STUDENT INFO -->
                    <div v-show="currentStep === 4" class="animate-fade">
                        <div class="step-header">
                            <h3>🎓 ព័ត៌មានសិក្សា (Academic)</h3>
                        </div>

                        <a-row :gutter="24">
                            <a-col :md="12">
                                <a-form-item label="សាលា (School)" required>
                                    <a-select v-model:value="form.school_id">
                                        <a-select-option :value="1">សាកលវិទ្យាល័យជាតិមានជ័យ</a-select-option>
                                        <a-select-option :value="2">សាកលវិទ្យាល័យបាត់ដំបង</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                            <a-col :md="12">
                                <a-form-item label="ប្រភេទសិស្ស (Type)" required>
                                    <a-radio-group v-model:value="form.student_type" button-style="solid">
                                        <a-radio-button value="normal">បង់ថ្លៃ (Normal)</a-radio-button>
                                        <a-radio-button value="scholarship">អាហារូបករណ៍ (Scholarship)</a-radio-button>
                                    </a-radio-group>
                                </a-form-item>
                            </a-col>
                        </a-row>

                        <!-- Scholarship Section -->
                        <div v-if="form.student_type === 'scholarship'" class="highlight-section mb-4">
                            <a-divider orientation="left">
                                <BankOutlined /> ព័ត៌មានអាហារូបករណ៍
                            </a-divider>
                            <a-row :gutter="16">
                                <a-col :md="8">
                                    <a-form-item label="ប្រភេទ (Type)">
                                        <a-select v-model:value="form.scholarship.type">
                                            <a-select-option value="partial">Partial (50%)</a-select-option>
                                            <a-select-option value="full">Full (100%)</a-select-option>
                                        </a-select>
                                    </a-form-item>
                                </a-col>
                                <a-col :md="8">
                                    <a-form-item label="រយៈពេល (Duration)">
                                        <a-input-number v-model:value="form.scholarship.duration_years" :min="1"
                                            :max="6" addon-after="Years" class="w-100" />
                                    </a-form-item>
                                </a-col>
                                <a-col :md="8">
                                    <a-form-item label="ឆ្នាំសិក្សា (Academic Year)">
                                        <a-input v-model:value="form.scholarship.academic_year"
                                            placeholder="2024-2025" />
                                    </a-form-item>
                                </a-col>
                            </a-row>
                        </div>

                        <!-- Transfer Section -->
                        <a-divider orientation="left">
                            <SwapOutlined /> ប្រវត្តិការសិក្សា (History)
                        </a-divider>
                        <a-row :gutter="16">
                            <a-col :md="8">
                                <a-form-item label="សាលា​ចាស់ (Old School)">
                                    <a-input v-model:value="form.transfer.old_school_name_kh"
                                        placeholder="ឈ្មោះវិទ្យាល័យ..." />
                                </a-form-item>
                            </a-col>
                            <a-col :md="8">
                                <a-form-item label="ឆ្នាំបញ្ចប់ (Graduation Year)">
                                    <a-input-number v-model:value="form.transfer.high_school_graduation_year"
                                        :min="2000" class="w-100" placeholder="2023" />
                                </a-form-item>
                            </a-col>
                            <a-col :md="8">
                                <a-form-item label="ផ្សេងៗ (Remark)">
                                    <a-input v-model:value="form.transfer.reason" />
                                </a-form-item>
                            </a-col>
                        </a-row>
                    </div>

                </a-form>

                <!-- 🔹 ACTION BAR -->
                <div class="action-bar">
                    <a-button v-if="currentStep > 0" @click="prevStep" size="large" class="btn-prev">
                        <ArrowLeftOutlined /> ថយក្រោយ
                    </a-button>
                    <div v-else></div> <!-- Spacer -->

                    <a-button v-if="currentStep < 4" type="primary" @click="nextStep" size="large" class="btn-next">
                        បន្ទាប់
                        <ArrowRightOutlined />
                    </a-button>

                    <a-button v-else type="primary" @click="submitForm" :loading="loading" size="large"
                        class="btn-submit">
                        <SaveOutlined /> ចុះឈ្មោះសិស្ស
                    </a-button>
                </div>

            </a-card>
        </div>
    </div>
    </a-layout>
</template>
<style scoped>

  
 :deep(.ant-card) {
        box-shadow: none !important;
        border: none !important;
        padding: 0;
        margin: 0;
    }

    .main-card {
        border-radius: 16px;
        overflow: hidden;
    }

    /* --- Header --- */
    .header-section {
        position: relative;
        padding-bottom: 20px;
    }

    .form-title {
        font-family: 'Moul', serif;
        font-size: 1.6rem;
    }

    /* --- Steps & Headers --- */
    .step-header {
        border-bottom: 2px solid #f0f0f0;
        margin-bottom: 25px;
        padding-bottom: 10px;
    }

    .step-header h3 {
        font-family: 'Moul', serif;
        font-size: 1rem;
        margin-bottom: 5px;
    }

    /* --- Forms & Inputs --- */
    .uppercase {
        text-transform: uppercase;
    }

    .sub-card {
        border: 1px solid #e8e8e8;
        border-radius: 8px;
    }

    /* --- Parents Section --- */
    .parent-box {
        border: 1px solid #e8e8e8;
        border-radius: 12px;
        padding: 20px;
        transition: all 0.3s;
        margin-top: 20px;
    }


    .parent-box.father {
        border-top: 4px solid #1890ff;
    }

    .parent-box.mother {
        border-top: 4px solid #eb2f96;
    }

    .box-title {
        font-weight: 700;
        font-size: 1.1rem;
        margin-bottom: 15px;
    }

    .father .box-title {
        color: #1890ff;
    }

    .mother .box-title {
        color: #eb2f96;
    }

    /* --- Highlight Section (Scholarship) --- */
    .highlight-section {
        border: 1px solid #ffe58f;
        padding: 15px;
        border-radius: 8px;
    }

    /* --- Action Bar --- */
    .action-bar {
        margin-top: 30px;
        padding-top: 20px;
        border-top: 1px solid #f0f0f0;
        display: flex;
        justify-content: space-between;
    }

    .btn-next,
    .btn-submit {
        border-radius: 8px;
        font-weight: 600;
        min-width: 140px;
    }

    .btn-prev {
        border-radius: 8px;
        color: #666;
    }

    /* --- Animation --- */
    .animate-fade {
        animation: fadeIn 0.4s ease-in-out;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* --- Font Override --- */
    :deep(.ant-form-item-label > label) {
        font-family: 'Kantumruy Pro', sans-serif;
        font-weight: 500;
    }



    .registration-wrapper {
        min-height: 100vh;
        display: flex;
        justify-content: center;
        padding-bottom: 50px;
        /* horizontal */
        align-items: center;
        /* 👈 vertical (ADD THIS) */
    }


    @media (max-width: 576px) {
        .registration-wrapper {
            align-items: flex-start;
            padding-top: 20px;
        }
    }

</style>

<script setup>
    import InputField from '@/Pages/components/form/InputField.vue'
    import ImageUploader from '@/Pages/ImageUploader.vue'
    import LocationSelector from '@/Pages/components/LocationSelector.vue'
    import { ref, nextTick } from 'vue'
    import axios from 'axios'
    import { message } from 'ant-design-vue'
    import dayjs from 'dayjs'
    import {
        UserOutlined, UserSwitchOutlined, EnvironmentOutlined, TeamOutlined, ReadOutlined,
        MailOutlined, LockOutlined, ManOutlined, WomanOutlined, BankOutlined, SwapOutlined,
        ArrowLeftOutlined, ArrowRightOutlined, SaveOutlined, UserAddOutlined
    } from '@ant-design/icons-vue'

    // --- State ---
    const loading = ref(false)
    const currentStep = ref(0)
    const nextStep = () => currentStep.value++
    const prevStep = () => currentStep.value--

    // --- Form Data ---
    const form = ref({
        email: '', password: '',
        first_name: '', last_name: '', latin_first_name: '', latin_last_name: '',
        gender: 'male', dob: null, phone: '', avatar: null,
        birth_address: '', current_address: '',

        // Fixed Structure for Parents
        parents: {
            dad: { first_name: '', last_name: '', phone: '' },
            mom: { first_name: '', last_name: '', phone: '' }
        },

        school_id: 1,
        student_type: 'normal',

        scholarship: { type: 'none', duration_years: 4, academic_year: '' },
        transfer: { old_school_name_kh: '', new_school_name_kh: '', reason: '', high_school_graduation_year: '' },

        error: {}
    })

    const avatarPreview = ref(null)

    // --- Helpers ---
    const hasError = (field) => !!form.value.error[field]
    const getErrorMsg = (field) => form.value.error[field]?.[0]

    const handleOptimized = (file) => {
        form.value.avatar = file
        avatarPreview.value = URL.createObjectURL(file)
    }

    const disabledDate = (current) => {
        // Disable dates that are not at least 10 years ago
        return current && current > dayjs().subtract(10, 'year')
    }

    // --- Step Mapping for Errors ---
    const fieldStepMap = {
        email: 0, password: 0,
        first_name: 1, last_name: 1, latin_first_name: 1, latin_last_name: 1, gender: 1, dob: 1, phone: 1, avatar: 1,
        birth_address: 2, current_address: 2,
        "parents.dad.first_name": 3, "parents.mom.first_name": 3,
        school_id: 4, student_type: 4
    }

    const handleErrorStepScroll = (errors) => {
        const fields = Object.keys(errors)
        if (!fields.length) return

        let field = fields[0]
        let step = 0

        // Check direct match or startsWith for nested keys
        if (fieldStepMap[field] !== undefined) {
            step = fieldStepMap[field]
        } else {
            for (const key in fieldStepMap) {
                if (field.includes(key) || field.startsWith(key)) {
                    step = fieldStepMap[key]
                    break
                }
            }
        }

        nextTick(() => {
            currentStep.value = step
            window.scrollTo({ top: 0, behavior: 'smooth' })
            message.error('សូមពិនិត្យព័ត៌មានដែលខ្វះខាត!')
        })
    }

    // --- Submit Logic ---
    const submitForm = async () => {
        loading.value = true
        form.value.error = {}

        try {
            const fd = new FormData()

            // 1. Simple Fields
            const simple = [
                'email', 'password', 'first_name', 'last_name',
                'latin_first_name', 'latin_last_name', 'gender', 'phone',
                'birth_address', 'current_address', 'school_id', 'student_type'
            ]
            simple.forEach(f => fd.append(f, form.value[f] ?? ''))

            // 2. Date Formatting (Crucial for Laravel)
            if (form.value.dob) {
                fd.append('dob', dayjs(form.value.dob).format('YYYY-MM-DD'))
            }

            // 3. Avatar
            if (form.value.avatar instanceof File) {
                fd.append('avatar', form.value.avatar)
            }

            // 4. Parents (Map explicit structure)
            fd.append("parents[dad][first_name]", form.value.parents.dad.first_name)
            fd.append("parents[dad][last_name]", form.value.parents.dad.last_name)
            fd.append("parents[dad][phone]", form.value.parents.dad.phone)

            fd.append("parents[mom][first_name]", form.value.parents.mom.first_name)
            fd.append("parents[mom][last_name]", form.value.parents.mom.last_name)
            fd.append("parents[mom][phone]", form.value.parents.mom.phone)

            // 5. Scholarship & Transfer
            Object.entries(form.value.scholarship).forEach(([k, v]) => fd.append(`scholarship[${k}]`, v ?? ''))
            Object.entries(form.value.transfer).forEach(([k, v]) => fd.append(`transfer[${k}]`, v ?? ''))

            // 6. Send Request
            const response = await axios.post('/students/register', fd)

            if (response.data.success) {
                message.success("🎉 ចុះឈ្មោះដោយជោគជ័យ!")
                // Redirect to dashboard or login
                window.location.href = '/' // Ensure route '/' exists in web.php
            }

        } catch (err) {
            console.error(err)
            if (err.response?.status === 422) {
                form.value.error = err.response.data.errors
                handleErrorStepScroll(form.value.error)
            } else {
                message.error(err.response?.data?.message || 'Server Error ❌')
            }
        } finally {
            loading.value = false
        }
    }
</script>

