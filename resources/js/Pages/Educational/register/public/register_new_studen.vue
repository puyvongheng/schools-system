<template>



    <div class="student-registration">
        <!-- Header -->
        <div class="header text-center mb-4">
            <h2 class="fw-bold ant-color-primary">📘 ការចុះឈ្មោះសិស្សថ្មី</h2>
            <p class="text-secondary">សូមបញ្ចូលព័ត៌មានរបស់អ្នកតាមជំហានខាងក្រោម</p>
        </div>

        <!-- Steps -->
        <a-steps :current="currentStep" :items="items" class="modern-steps" />

        <!-- Step Content -->
        <transition name="fade-slide" mode="out-in">
            <div class="step-content mt-4" :key="currentStep">
                <!-- Step 1 -->


                {{ studentForm }}
                <div v-if="currentStep === 0">
                    <a-card class="ant-card-custom" title="ព័ត៌មានផ្ទាល់ខ្លួន 🧍‍♂️">
                        <a-form layout="vertical" :model="studentForm">

                            <!-- 📸 Upload 4x6 Photo -->
                            <a-form-item label="រូបសិស្ស (ទំហំ 4x6)">
                                <div class="photo-upload-container">
                                    <a-upload :before-upload="handleBeforeUpload" :show-upload-list="false"
                                        accept="image/*">
                                        <div class="upload-box">
                                            <template v-if="studentForm.photoPreview">
                                                <img :src="studentForm.photoPreview" alt="Student Photo"
                                                    class="preview-image" />
                                            </template>
                                            <template v-else>
                                                <div class="upload-placeholder">
                                                    <i class="ri-image-add-line"></i>
                                                    <p>ជ្រើសរើសរូបភាព</p>
                                                </div>
                                            </template>
                                        </div>
                                    </a-upload>
                                </div>
                            </a-form-item>

                            <!-- 📧 Email និង 🔒 Password -->
                            <a-row :gutter="16">
                                <a-col :span="12">
                                    <a-form-item label="អ៊ីមែល">
                                        <a-input v-model="studentForm.email" placeholder="example@email.com"
                                            type="email" allow-clear>
                                            <template #prefix>
                                                <i class="ri-mail-line"></i>
                                            </template>
                                        </a-input>
                                    </a-form-item>
                                </a-col>

                                <a-col :span="12">
                                    <a-form-item label="ពាក្យសម្ងាត់">
                                        <a-input-password v-model="studentForm.password"
                                            placeholder="បញ្ចូលពាក្យសម្ងាត់" allow-clear>
                                            <template #prefix>
                                                <i class="ri-lock-line"></i>
                                            </template>
                                        </a-input-password>
                                    </a-form-item>
                                </a-col>
                            </a-row>

                            <a-row :gutter="16">
                                <a-col :span="12">
                                    <a-form-item label="ឈ្មោះជាអក្សរខ្មែរ">
                                        <a-input v-model="studentForm.khName" placeholder="ឧ. ហេង ពុយវ៉ុង" />
                                    </a-form-item>
                                </a-col>

                                <a-col :span="12">
                                    <a-form-item label="ឈ្មោះជាឡាតាំង">
                                        <a-input v-model="studentForm.latName" placeholder="Lydia L. Banks" />
                                    </a-form-item>
                                </a-col>
                            </a-row>



                            <!-- Continue the rest of your form... -->
                        </a-form>
                    </a-card>

                    <!-- ✅ CAPTCHA -->
                    <CaptchaBox v-if="!captchaPassed" @verified="onCaptchaVerified" @failed="onCaptchaFailed" />
                </div>

                <!-- Step 2 -->
                <div v-else-if="currentStep === 1">
                    <a-card class="ant-card-custom" title="ព័ត៌មានសាកលវិទ្យាល័យ 🎓">
                        <p class="text-secondary mb-3">សូមជ្រើសរើសមហាវិទ្យាល័យ កម្រិតសិក្សា និងជំនាញដែលអ្នកចង់ចុះឈ្មោះ។
                        </p>

                        <a-form layout="vertical" :model="studentForm">
                            <!-- 🏫 Faculty -->
                            <a-row :gutter="16">
                                <a-col :span="12">
                                    <a-form-item label="មហាវិទ្យាល័យ">
                                        <a-select v-model="studentForm.faculty" placeholder="ជ្រើសរើសមហាវិទ្យាល័យ">
                                            <a-select-option value="Science">វិទ្យាសាស្ត្រ
                                                និងបច្ចេកវិទ្យា</a-select-option>
                                            <a-select-option value="Education">អប់រំ និងសិល្បៈ</a-select-option>
                                            <a-select-option value="Business">អាជីវកម្ម និងសេដ្ឋកិច្ច</a-select-option>
                                            <a-select-option value="Law">ច្បាប់ និងសង្គម</a-select-option>
                                        </a-select>
                                    </a-form-item>
                                </a-col>

                                <!-- 🎓 Level -->
                                <a-col :span="12">
                                    <a-form-item label="កម្រិតសិក្សា">
                                        <a-select v-model="studentForm.studyLevel" placeholder="ជ្រើសរើសកម្រិតសិក្សា">
                                            <a-select-option value="Bachelor">បរិញ្ញាបត្រ (Bachelor)</a-select-option>
                                            <a-select-option value="Master">បរិញ្ញាបត្រទោល (Master)</a-select-option>
                                            <a-select-option value="PhD">បណ្ឌិត (PhD)</a-select-option>
                                        </a-select>
                                    </a-form-item>
                                </a-col>
                            </a-row>

                            <!-- 🧭 Department + Major -->
                            <a-row :gutter="16">
                                <a-col :span="12">
                                    <a-form-item label="ដេប៉ាតឺម៉ង់">
                                        <a-select v-model="studentForm.department" placeholder="ជ្រើសរើសដេប៉ាតឺម៉ង់">
                                            <a-select-option value="Computer">វិទ្យាសាស្ត្រកុំព្យូទ័រ</a-select-option>
                                            <a-select-option value="Math">គណិតវិទ្យា និងស្ថិតិវិទ្យា</a-select-option>
                                            <a-select-option value="Physics">រូបវិទ្យា</a-select-option>
                                            <a-select-option value="Chemistry">គីមីវិទ្យា</a-select-option>
                                        </a-select>
                                    </a-form-item>
                                </a-col>

                                <a-col :span="12">
                                    <a-form-item label="ជំនាញ">
                                        <a-select v-model="studentForm.major" placeholder="ជ្រើសរើសជំនាញសិក្សា">
                                            <a-select-option value="Software">សូហ្វវែរសិក្សា</a-select-option>
                                            <a-select-option value="Network">បណ្ដាញកុំព្យូទ័រ</a-select-option>
                                            <a-select-option value="DataScience">វិទ្យាសាស្ត្រទិន្នន័យ</a-select-option>
                                            <a-select-option value="AI">បញ្ញាសិប្បនិម្មិត (AI)</a-select-option>
                                        </a-select>
                                    </a-form-item>
                                </a-col>
                            </a-row>

                            <!-- 📅 Academic Year + Semester -->
                            <a-row :gutter="16">
                                <a-col :span="12">
                                    <a-form-item label="ឆ្នាំសិក្សា">
                                        <a-select v-model="studentForm.academicYear" placeholder="ជ្រើសរើសឆ្នាំសិក្សា">
                                            <a-select-option value="2024-2025">២០២៤ - ២០២៥</a-select-option>
                                            <a-select-option value="2025-2026">២០២៥ - ២០២៦</a-select-option>
                                            <a-select-option value="2026-2027">២០២៦ - ២០២៧</a-select-option>
                                        </a-select>
                                    </a-form-item>
                                </a-col>

                                <a-col :span="12">
                                    <a-form-item label="ឆមាស">
                                        <a-select v-model="studentForm.semester" placeholder="ជ្រើសរើសឆមាស">
                                            <a-select-option value="1">ឆមាសទី ១</a-select-option>
                                            <a-select-option value="2">ឆមាសទី ២</a-select-option>
                                        </a-select>
                                    </a-form-item>
                                </a-col>
                            </a-row>

                            <!-- 🕒 Study Shift -->
                            <a-form-item label="ម៉ោងសិក្សា">
                                <a-select v-model="studentForm.shift" placeholder="ជ្រើសរើសម៉ោងសិក្សា">
                                    <a-select-option value="Morning">ពេលព្រឹក</a-select-option>
                                    <a-select-option value="Afternoon">ពេលរសៀល</a-select-option>
                                    <a-select-option value="Evening">ពេលល្ងាច</a-select-option>
                                </a-select>
                            </a-form-item>





                            <!-- 🎓 Scholarship Section -->
                            <a-divider>ព័ត៌មានអាហារូបករណ៍</a-divider>

                            <a-row :gutter="16">
                                <a-col :span="12">
                                    <a-form-item label="ប្រភេទអាហារូបករណ៍">
                                        <a-select v-model="studentForm.scholarshipType"
                                            placeholder="ជ្រើសរើសប្រភេទអាហារូបករណ៍">
                                            <a-select-option value="full">អាហារូបករណ៍ពេញ (100%)</a-select-option>
                                            <a-select-option value="half">អាហារូបករណ៍កន្លះ (50%)</a-select-option>
                                            <a-select-option value="quarter">អាហារូបករណ៍តិចតួច (25%)</a-select-option>
                                            <a-select-option value="none">គ្មានអាហារូបករណ៍ (0%)</a-select-option>
                                        </a-select>
                                    </a-form-item>
                                </a-col>

                                <a-col :span="12">
                                    <a-form-item label="ស្ថាប័ន/អង្គភាពផ្តល់អាហារូបករណ៍">
                                        <a-select v-model="studentForm.scholarshipOrg" placeholder="ជ្រើសរើសអង្គភាព">
                                            <a-select-option value="MOEYS">ក្រសួងអប់រំ យុវជន និងកីឡា</a-select-option>
                                            <a-select-option value="University">សាកលវិទ្យាល័យផ្ទាល់</a-select-option>
                                            <a-select-option value="Private">ក្រុមហ៊ុនឯកជន / NGO</a-select-option>
                                            <a-select-option value="Other">ផ្សេងៗ...</a-select-option>
                                        </a-select>
                                    </a-form-item>
                                </a-col>
                            </a-row>

                            <!-- បើជ្រើស Other បញ្ចូលឈ្មោះផ្ទាល់ -->
                            <a-form-item v-if="studentForm.scholarshipOrg === 'Other'" label="បញ្ជាក់ឈ្មោះអង្គភាព">
                                <a-input v-model="studentForm.scholarshipOrgName"
                                    placeholder="ឧ. ជំនួយពី Toyota Cambodia" />
                            </a-form-item>



                            
                        </a-form>
                    </a-card>
                </div>

                <!-- Step 3 -->
                <div v-else-if="currentStep === 2">
                    <a-card class="ant-card-custom" title="ការបង់ប្រាក់ 💰">
                        <p class="text-secondary mb-3">សូមជ្រើសរើសវិធីបង់ប្រាក់របស់អ្នក។</p>

                        <a-radio-group v-model:value="studentForm.paymentOption" class="payment-options">
                            <!-- Option 1: បង់ប្រាក់ឥឡូវនេះ -->
                            <div class="payment-card" :class="{ active: studentForm.paymentOption === 'now' }"
                                @click="studentForm.paymentOption = 'now'">
                                <a-radio value="now">
                                    <div class="card-content">
                                        <i class="ri-bank-card-line icon"></i>
                                        <div>
                                            <h4>💳 បង់ប្រាក់ឥឡូវនេះ</h4>
                                            <p class="text-secondary small">
                                                បង់តាមធនាគារ / ABA / ACLEDA / Wing ឬ QR Code
                                            </p>
                                        </div>
                                    </div>
                                </a-radio>
                            </div>

                            <!-- Option 2: បង់ដោយផ្ទាល់ក្រោយមក -->
                            <div class="payment-card" :class="{ active: studentForm.paymentOption === 'later' }"
                                @click="studentForm.paymentOption = 'later'">
                                <a-radio value="later">
                                    <div class="card-content">
                                        <i class="ri-cash-line icon"></i>
                                        <div>
                                            <h4>💵 បង់ដោយផ្ទាល់ក្រោយមក</h4>
                                            <p class="text-secondary small">
                                                បង់ប្រាក់នៅសាខាសាកលវិទ្យាល័យ (ផ្ទាល់កន្លែង)
                                            </p>
                                        </div>
                                    </div>
                                </a-radio>
                            </div>
                        </a-radio-group>

                        <a-divider />

                        <!-- 🔹 បង្ហាញបន្ថែម form ផ្ទាល់តាមការជ្រើស -->
                        <div v-if="studentForm.paymentOption === 'now'" class="payment-form">
                            <h5 class="mb-2">ព័ត៌មានបង់ប្រាក់តាមធនាគារ</h5>

                            <a-form layout="vertical">
                                <a-form-item label="ជ្រើសរើសធនាគារ">
                                    <a-select v-model="studentForm.bank" placeholder="ជ្រើសរើសធនាគារ">
                                        <a-select-option value="ABA">ABA Bank</a-select-option>
                                        <a-select-option value="ACLEDA">ACLEDA Bank</a-select-option>
                                        <a-select-option value="Wing">Wing</a-select-option>
                                        <a-select-option value="TrueMoney">TrueMoney</a-select-option>
                                    </a-select>
                                </a-form-item>

                                <a-form-item label="លេខប្រតិបត្តិ (Transaction ID)">
                                    <a-input v-model="studentForm.transactionId" placeholder="បញ្ចូលលេខប្រតិបត្តិ" />
                                </a-form-item>

                                <a-form-item label="ភ្ជាប់រូបបង្កាន់ដៃ">
                                    <a-upload :before-upload="handlePaymentSlip" :show-upload-list="false"
                                        accept="image/*">
                                        <div class="upload-slip">
                                            <template v-if="studentForm.slipPreview">
                                                <img :src="studentForm.slipPreview" class="slip-img" />
                                            </template>
                                            <template v-else>
                                                <i class="ri-upload-2-line"></i>
                                                <p>ជ្រើសរើសរូបបង្កាន់ដៃ</p>
                                            </template>
                                        </div>
                                    </a-upload>
                                </a-form-item>
                            </a-form>
                        </div>

                        <div v-else-if="studentForm.paymentOption === 'later'" class="payment-form">
                            <h5 class="mb-2">ការបង់ប្រាក់ដោយផ្ទាល់ក្រោយមក</h5>
                            <p class="text-secondary">
                                សូមមកបង់ប្រាក់ដោយផ្ទាល់នៅសាខាសាកលវិទ្យាល័យជិតបំផុត។
                                យើងនឹងផ្ញើសារជូនដំណឹងបន្ថែមក្រោយពីការចុះឈ្មោះ។
                            </p>
                            <a-form-item label="សាខាដែលអ្នកចង់បង់ប្រាក់">
                                <a-select v-model="studentForm.branch" placeholder="ជ្រើសរើសសាខា">
                                    <a-select-option value="PhnomPenh">ភ្នំពេញ</a-select-option>
                                    <a-select-option value="SiemReap">សៀមរាប</a-select-option>
                                    <a-select-option value="Battambang">បាត់ដំបង</a-select-option>
                                </a-select>
                            </a-form-item>


                            <div class="text-center mt-4">
                                <a-button type="primary" shape="round">
                                    📥 ទាញយកបង្កាន់ដៃបង់ប្រាក់
                                </a-button>
                            </div>

                        </div>
                    </a-card>
                </div>



                <!-- Step 4 -->
                <div v-else-if="currentStep === 3">
                    <a-card class="ant-card-custom text-center">
                        <h3 class="text-success mb-3">🎉 ការចុះឈ្មោះបានជោគជ័យ!</h3>
                        <img v-if="studentForm.photoPreview" :src="studentForm.photoPreview" alt="Student ID"
                            class="preview-final" />
                        <p>សូមអរគុណដែលបានចុះឈ្មោះជាមួយសាកលវិទ្យាល័យជាតិមានជ័យ។</p>
                    </a-card>
                </div>
            </div>
        </transition>

        <!-- Buttons -->
        <div class="step-buttons mt-4 d-flex justify-content-between">
            <a-button shape="round" :disabled="currentStep === 0" @click="prevStep">
                ⬅ ថយក្រោយ
            </a-button>
            <a-button type="primary" shape="round" @click="nextStep">
                {{ currentStep === items.length - 1 ? 'បញ្ចប់' : 'បន្ត ➡' }}
            </a-button>
        </div>
    </div>
</template>

<script setup>




 


    import { ref, reactive, h } from 'vue'
    import CaptchaBox from '@/Pages/captcha.vue'
    import { UserOutlined, SolutionOutlined, LoadingOutlined, SmileOutlined } from '@ant-design/icons-vue'

    const captchaPassed = ref(false)
    const onCaptchaVerified = () => (captchaPassed.value = true)
    const onCaptchaFailed = () => (captchaPassed.value = false)

    const studentForm = reactive({
        khName: '',
        latName: '',
        email: '',
        password: '',
        photoPreview: '', // ⬅ រូប preview
        age: '',
        gender: '',
        birthDate: null,
        schoolKh: '',
        schoolLat: '',
        studentType: '',
        fatherName: '',
        fatherPhone: '',
        motherName: '',
        motherPhone: '',
    })

    // 📸 Preview Image Before Upload
    const handleBeforeUpload = file => {
        const reader = new FileReader()
        reader.onload = e => {
            studentForm.photoPreview = e.target.result
        }
        reader.readAsDataURL(file)
        return false // បញ្ឈប់ការបញ្ជូន auto
    }

    const items = [
        { title: 'ព័ត៌មានផ្ទាល់ខ្លួន', icon: h(UserOutlined) },
        { title: 'កម្មវិធីសិក្សា', icon: h(SolutionOutlined) },
        { title: 'ការបង់ប្រាក់', icon: h(LoadingOutlined) },
        { title: 'បញ្ចប់', icon: h(SmileOutlined) },
    ]

    const currentStep = ref(0)
    const nextStep = () => {
        if (currentStep.value === 0 && !captchaPassed.value) {
            alert('⚠️ សូមបញ្ចូល CAPTCHA មុនចូលជំហានបន្ទាប់!')
            return
        }
        if (currentStep.value < items.length - 1) currentStep.value++
        else submitForm()
    }
    const prevStep = () => {
        if (currentStep.value > 0) currentStep.value--
    }

    const submitForm = () => {
        alert('✅ ការចុះឈ្មោះបានបញ្ចប់!')
        console.log('🎓 Student Data:', studentForm)
    }









    
</script>

<style scoped>
    .student-registration {
        max-width: 850px;
        margin: 50px auto;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    }

    /* Upload 4x6 Image */
    .photo-upload-container {
        display: flex;
        justify-content: center;
    }

    .upload-box {
        width: 160px;
        height: 240px;
        /* 4x6 aspect ratio */
        border: 2px dashed #cbd5e1;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        transition: all 0.3s ease;
        background-color: #fafafa;
        cursor: pointer;
    }

    .upload-box:hover {
        border-color: #1677ff;
        background-color: #f0f9ff;
    }

    .preview-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .upload-placeholder {
        text-align: center;
        color: #9ca3af;
    }

    .upload-placeholder i {
        font-size: 36px;
    }

    .preview-final {
        width: 160px;
        height: 240px;
        border-radius: 10px;
        object-fit: cover;
        border: 2px solid #1677ff;
        margin-bottom: 12px;
    }

    /* ... existing styles remain ... */
</style>
