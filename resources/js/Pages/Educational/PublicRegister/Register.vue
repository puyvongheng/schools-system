

<script setup>
    import Master from '@/Layouts/Pub/Master.vue'


    import { ref, reactive, onMounted, computed, watch, h } from 'vue'
    import {
        UserOutlined,
        SolutionOutlined,
        LoadingOutlined,
        CheckOutlined
    } from '@ant-design/icons-vue'
    import axios from 'axios'
    import { message } from 'ant-design-vue'
    import ImageUploader from '@/Pages/ImageUploader.vue';
    import LocationSelector from '@/Pages/LocationSelector.vue';
    import Captcha from '@/Pages/components/captcha/captcha.vue'
    import dayjs from 'dayjs'

    const formatDate = (date) => {
        return date ? dayjs(date).format('YYYY-MM') : '-'
    }

    const isCaptchaVerified = ref(false)
    const onCaptchaVerified = () => {
        isCaptchaVerified.value = true
    }

    const onCaptchaFailed = () => {
        isCaptchaVerified.value = false
    }




    // ទាញយកទិន្នន័យ Pricing ដែល User បានរើស
    const getSelectedPricing = computed(() => {
        return props.dropdowns.major_pricing.find(item => item.id === form.major_pricing_id);
    });

    // គណនាចំនួនលុយដែលបានចុះ (Discount Amount)
    const calculateDiscountAmount = computed(() => {
        const item = getSelectedPricing.value;
        if (!item) return 0;
        if (item.discount_type === 'percent') {
            return (item.tuition_fee * item.discount_value / 100).toFixed(2);
        }
        return parseFloat(item.discount_value).toFixed(2);
    });

    // គណនាតម្លៃសុទ្ធ (Net Price)
    const calculateNetPrice = computed(() => {
        const item = getSelectedPricing.value;
        if (!item) return 0;
        const discount = calculateDiscountAmount.value;
        return (item.tuition_fee - discount).toFixed(2);
    });






    // 1. Props from Laravel Controller
    const props = defineProps({
        existingData: Object,
        initialStep: Number,
        dropdowns: Object,
    })





    // 2. State
    const current = ref(0)
    const loading = ref(false)
    const avatarPreview = ref(null);
    const previewIdentityCard = ref(null);
    const previewHighSchoolDiploma = ref(null);



    const dropdowns = props.dropdowns || {}
    const form = reactive({
        // ID Fields
        user_id: null,
        applicant_id: null,

        // Step 0
        email: '',
        password: '',

        // Step 1 step personal info    
        photo: null,
        first_name: '',
        last_name: '',
        latin_first_name: '',
        latin_last_name: '',
        job: '',
        dob: '',

        gender: 'male',
        major_degree_level_id: null,
        shift_id: null,
        major_pricing_id: null,

        father_first_name: '',
        father_last_name: '',

        father_job: '',
        father_phone: '',
        // mother
        mother_first_name: '',
        mother_last_name: '',
        mother_job: '',
        mother_phone: '',


        // upladed files
        high_school_name: '',
        high_school_diploma_image: null,
        high_school_year: null,
        id_card_image: null,



        // pob
        pob_province: '',
        pob_district: '',
        pob_village: '',
        
        pob_address_detail: '',

        // current
        current_province: '',
        current_district: '',
        current_village: '',
        current_address_detail: '',



    })

    // 3. Load Data
    onMounted(() => {
        if (props.existingData) {
            Object.assign(form, props.existingData)
            form.password = '' 
            if (props.existingData.photo) {
                // បង្កើត Full URL សម្រាប់ Preview (ត្រូវប្រាកដថាបាន run 'php artisan storage:link')
                avatarPreview.value = '/storage/' + props.existingData.photo;
            }
            if(props.existingData.identity_card_photo){
                previewIdentityCard.value = '/storage/' + props.existingData.identity_card_photo;
            }
            if(props.existingData.high_school_diploma_image){
                previewHighSchoolDiploma.value = '/storage/' + props.existingData.high_school_diploma_image;
            }
            
        }
        if (props.initialStep) {
            current.value = props.initialStep
        }
    })


    watch(
        () => dropdowns.major_pricing,
        (list) => {
            if (list?.length && form.major_pricing_id) {
                form.major_pricing_id = Number(form.major_pricing_id)
            }
        },
        { immediate: true }
    )



    const saveData = async (isNextStep = false) => {
        loading.value = true
        try {
            const formData = new FormData()
            for (const key in form) {
                // ពិនិត្យកុំឱ្យបញ្ជូនតម្លៃ null ឬ undefined
                if (form[key] !== null && form[key] !== undefined) {
                    // ប្រសិនបើជា File (រូបភាព) យើងដាក់ចូលផ្ទាល់
                    // ប្រសិនបើជាអក្សរធម្មតា យើងដាក់ចូលធម្មតា
                    formData.append(key, form[key])
                }
            }

            // បន្ថែម current_step ទៅក្នុង request
            formData.append('current_step', current.value)

            // ផ្ញើទៅ Backend (Axios នឹងស្គាល់ថាជា Multipart ដោយស្វ័យប្រវត្តិពេលឃើញ FormData)
            const res = await axios.post('/public-register/save', formData)

            // Update IDs to track updates
            if (res.data.user_id) form.user_id = res.data.user_id
            if (res.data.applicant_id) form.applicant_id = res.data.applicant_id
            if (!isNextStep) {
                message.success('Data synced successfully!')
            }
            return true
        } catch (err) {
            console.error(err)
            const msg = err.response?.data?.message || 'Something went wrong.'
            message.error(msg)
            return false
        } finally {
            loading.value = false
        }
    }

    // 5. Handle Next Button
    const handleNext = async () => {
        // Save data first
        const success = await saveData(true)

        if (success) {
            if (current.value < 2) {
                current.value++
            } else {
                current.value = 3

                message.success("Registration Completed! Status: Pending")

            }
        }
    }

    import Ai from '@/Pages/Educational/PublicRegister/Ai.vue'


    import AiChat from './AiChat.vue'
import AiRecommend from './AiRecommend.vue'
import AiIdPhoto from './AiIdPhoto.vue'

// Drawer/Modal visibility
const aiModalVisible = ref(false)
const aiActiveTab = ref('recommend') // or 'chart'

// Show modal when AI Recommend or Chart button clicked
const openAiModal = (tab) => {
  // Only change active tab if modal is not open. If already open, don't reset state.
  if (!aiModalVisible.value) {
    aiActiveTab.value = tab;
  }
  aiModalVisible.value = true;
}

// Close modal handler
const closeAiModal = () => {
  aiModalVisible.value = false
  // Do NOT reset aiActiveTab here, so the tab state persists
}

</script>

<template>

    <a-modal
      v-model:visible="aiModalVisible"
      :footer="null"
      centered
      :destroy-on-close="false"
      @cancel="closeAiModal"
      style="width: 100%; height: 100%;max-width: 800px"
      >

      <template #title>
        <a-tabs v-model:activeKey="aiActiveTab" size="large" centered>
          <a-tab-pane key="recommend" tab="AI ផ្តល់អនុសាសន៍ជំនាញ"></a-tab-pane>
          <a-tab-pane key="chat" tab="AI Chat"></a-tab-pane>
          <a-tab-pane key="idphoto" tab="AI ពិនិត្យរូបថត"></a-tab-pane>
        </a-tabs>
      </template>

      <div v-if="aiActiveTab === 'recommend'">
        <AiRecommend />
      </div>
      <div v-else-if="aiActiveTab === 'chat'">
        <AiChat />
      </div>
      <div v-else-if="aiActiveTab === 'idphoto'">
        <AiIdPhoto />
      </div>
    </a-modal>

    <a-affix
      :offset-top="120"
      
      style="position: fixed; right: 24px; z-index: 1000"
    >
      <a-space direction="vertical">

        <!-- AI Recommend Button -->
        <a-button
          type="text"
          shape="circle"
          size="large"
          @click="openAiModal('recommend')"
          title="AI ផ្តល់អនុសាសន៍ជំនាញ"
        >
          <template #icon>
            <!-- Modern 3D-style Line Chart SVG icon -->
            <svg width="26" height="26" viewBox="0 0 54 54" fill="none" xmlns="http://www.w3.org/2000/svg">
              <defs>
                <linearGradient id="chartblue3d" x1="3" y1="3" x2="51" y2="51" gradientUnits="userSpaceOnUse">
                  <stop stop-color="#4f8cff"/>
                  <stop offset="1" stop-color="#1ebaef"/>
                </linearGradient>
                <filter id="shadow1" x="0" y="0" width="60" height="60" filterUnits="userSpaceOnUse">
                  <feDropShadow dx="0" dy="3" stdDeviation="3" flood-color="#175ba8" flood-opacity="0.17"/>
                </filter>
              </defs>
              <rect x="3" y="3" width="48" height="48" rx="14" fill="url(#chartblue3d)" filter="url(#shadow1)" />
              <path d="M15 39L23 31L32.5 40L40 25" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
              <circle cx="15" cy="39" r="2" fill="#fff" />
              <circle cx="23" cy="31" r="2" fill="#fff" />
              <circle cx="32.5" cy="40" r="2" fill="#fff" />
              <circle cx="40" cy="25" r="2" fill="#fff" />
            </svg>

            
          </template>
        </a-button>

        


        <!-- AI Chat Button -->
        <a-button
        type="text"
        shape="circle"
          size="large"
          @click="openAiModal('chat')"
          style="box-shadow: 0 4px 16px rgba(0,0,0,0.10)"
          title="AI Chat"
        >
          <template #icon>
     

            <a-avatar
      src="https://cdn-icons-png.flaticon.com/512/4712/4712027.png"
    />


          </template>
        </a-button>

        <!-- AI ID Photo Button -->
        <a-button
        type="text"
        shape="circle"
          size="large"
          @click="openAiModal('idphoto')"
          style="box-shadow: 0 4px 16px rgba(0,0,0,0.10)"
          title="AI ពិនិត្យរូបថត"
        >
          <template #icon>
            <!-- Modern 3D-style Camera SVG icon -->
            <svg width="26" height="26" viewBox="0 0 54 54" fill="none" xmlns="http://www.w3.org/2000/svg">
              <defs>
                <linearGradient id="cam3d" x1="3" y1="3" x2="51" y2="51" gradientUnits="userSpaceOnUse">
                  <stop stop-color="#fdbe52"/>
                  <stop offset="1" stop-color="#fff08e"/>
                </linearGradient>
                <filter id="shadow3" x="0" y="0" width="60" height="60" filterUnits="userSpaceOnUse">
                  <feDropShadow dx="0" dy="3" stdDeviation="3" flood-color="#b78129" flood-opacity="0.16"/>
                </filter>
              </defs>
              <rect x="3" y="3" width="48" height="48" rx="14" fill="url(#cam3d)" filter="url(#shadow3)" />
              <rect x="15" y="20" width="24" height="14" rx="4" stroke="#fff" stroke-width="2.7" fill="none"/>
              <circle cx="27" cy="27" r="5" stroke="#fff" stroke-width="2.7" fill="none"/>
              <rect x="25" y="17" width="4" height="6" rx="2" fill="#fff" />
            </svg>
          </template>
        </a-button>
      </a-space>
    </a-affix>






    
    <Master>

        
        
        <div class="register-page">
            <!-- Hero -->
            <section class="register-hero">
                <div class="content-limit">
                    <div class="hero-inner" data-aos="fade-down">
                        <span class="badge">Admissions 2026</span>
                        <h1>ការដាក់ពាក្យចុះឈ្មោះសិក្សា</h1>
                        <p>ចាប់ផ្តើមដំណើរការអប់រំរបស់អ្នកជាមួយសាកលវិទ្យាល័យជាតិមានជ័យ។ សូមបំពេញព័ត៌មានតាមដំណាក់កាលខាងក្រោម។</p>
                    </div>
                </div>
            </section>

            <div class="main-content content-limit">
                <a-card :bordered="false" class="form-card shadow-2xl" data-aos="fade-up">

                    <a-steps :current="current">
                    <a-step title="គណនី" :icon="h(UserOutlined)" />
                    <a-step title="ព័មានផ្ទាល់ខ្លូន" :icon="h(SolutionOutlined)" />
                    <a-step title="កាចុះឈ្មោះជំនាញ" :icon="h(SolutionOutlined)" />
                    <a-step title="ពិនិត្យ" :icon="h(CheckOutlined)" />
                    </a-steps>
                <br>


                <a-form layout="vertical" :model="form" @finish="handleNext">
                        <div v-if="current === 0">
                            <a-row :gutter="16">
                                <a-col :span="24">
                                    <a-form-item label="Email Address" required name="email"
                                        :rules="[{ required: true, type: 'email' }]">
                                        <a-input v-model:value="form.email" size="large" />
                                    </a-form-item>
                                </a-col>
                                <a-col :span="24">
                                    <a-form-item label="Password" name="password"
                                        :rules="[{ required: !form.user_id, min: 6 }]">
                                        <a-input-password v-model:value="form.password" size="large" placeholder="******" />
                                        <span v-if="form.user_id" class="text-xs text-gray-400">Leave blank to keep current
                                            password</span>
                                    </a-form-item>
                                </a-col>
                            <Captcha @verified="onCaptchaVerified" @failed="onCaptchaFailed" />
                            </a-row>
                        </div>

                        <div v-if="current === 1">
                        <a-row :gutter="[24, 24]">

                            <!-- 🖼️ LEFT COLUMN: AVATAR CARD -->
                            <a-col :xs="24" :lg="8" align="center">
                            <div style="max-width: 250px; width: 100%; ">
                                    <a-form-item label="រូបភាព (Photo) 4*6" required name="photo"
                                            :rules="[{ required: true }]">
            
                                    <ImageUploader v-model="form.photo" :label="'Photo'" name-prefix="avatar" :max-width="800"
                                        :quality="0.8" :preview="avatarPreview" @optimized="(file) => (form.photo = file)" />
                                    </a-form-item>

                                </div>
                    
                            </a-col>

                                
                            <a-col :xs="24" :lg="16">


                                    <!-- name  -->
                        <a-row :gutter="16">

                                        <!-- <a-col :span="12">
            
                                            <a-form-item label="Full Name (KH)" required name="full_name_kh"
                                                :rules="[{ required: true }]">
                                                <a-input v-model:value="form.full_name_kh" size="large" />
                                            </a-form-item>

                                                </a-col> -->

                                    <a-col :span="12">
                                        <a-form-item label="first_name" name="first_name" :rules="[
                                                { required: true, message: 'សូមបញ្ចូលឈ្មោះជាភាសាខ្មែរ' },
                                                {
                                                    pattern: /^[\u1780-\u17D3\s]+$/,
                                                    message: 'អនុញ្ញាតតែអក្សរខ្មែរ ប៉ុណ្ណោះ (គ្មានលេខ)'
                                                }
                                            ]">
                                            <a-input v-model:value="form.first_name" size="large" />
                                            </a-form-item>
                                        </a-col>
        
                                    <a-col :span="12">
                                        <a-form-item label="last_name" name="last_name" :rules="[
                                                { required: true, message: 'សូមបញ្ចូលឈ្មោះជាភាសាខ្មែរ' },
                                                {
                                                    pattern: /^[\u1780-\u17D3\s]+$/,
                                                    message: 'អនុញ្ញាតតែអក្សរខ្មែរ ប៉ុណ្ណោះ (គ្មានលេខ)'
                                                }
                                            ]">
                                            <a-input v-model:value="form.last_name" size="large" />
                                            </a-form-item>
                                    </a-col>



                                    <a-col :span="12">
                                        <a-form-item label="latin_first_name" name="latin_first_name" :rules="[
                                                { required: true, message: 'Please enter full name in English' },
                                                {
                                                    pattern: /^[A-Z\s]+$/,
                                                    message: 'Use ENGLISH CAPITAL LETTERS only (A–Z)'
                                                }
                                            ]">
                                            <a-input v-model:value="form.latin_first_name" size="large"
                                                    @input="toUppercaseEN"
                                                    placeholder="FULL NAME IN ENGLISH" />
                                            </a-form-item>
                                    </a-col>


        

                                    <a-col :span="12">
                                        <a-form-item label="latin_last_name" name="latin_last_name" :rules="[
                                                { required: true, message: 'Please enter full name in English' },
                                                {
                                                    pattern: /^[A-Z\s]+$/,
                                                    message: 'Use ENGLISH CAPITAL LETTERS only (A–Z)'
                                                }
                                            ]">
                                            <a-input v-model:value="form.latin_last_name" size="large"
                                                    @input="toUppercaseEN"
                                                    placeholder="FULL NAME IN ENGLISH" />
                                            </a-form-item>
                                    </a-col>



                                <a-col :span="12">
                                        <a-form-item label="មុខរបរ (Job)" required name="job">
                                            <a-select v-model:value="form.job" size="large" placeholder="ជ្រើសរើសមុខរបរ"
                                                show-search allow-clear>
                                                <a-select-option value="student">សិស្ស/និស្សិត (Student)</a-select-option>
                                                <a-select-option value="private_sector">បុគ្គលិកឯកជន (Private
                                                    Sector)</a-select-option>
                                                <a-select-option value="government_officer">មន្ត្រីរាជការ (Government
                                                    Officer)</a-select-option>
                                                <a-select-option value="self_employed">អាជីវករ/ម្ចាស់អាជីវកម្ម
                                                    (Self-Employed)</a-select-option>
                                                <a-select-option value="unemployed">នៅផ្ទះ/មិនទាន់មានការងារ
                                                    (Unemployed)</a-select-option>
                                                <a-select-option value="other">ផ្សេងៗ (Other)</a-select-option>
                                            </a-select>
                                        </a-form-item>
                                    </a-col>
                    


            <a-col :span="6">

                                      <a-form-item label="Gender" required name="gender" :rules="[{ required: true, message: 'សូមជ្រើសរើសភេទ' }
                                        ]">



                                            <a-radio-group v-model:value="form.gender" size="large" class="w-100">




  
                                            <a-radio value="male">Male</a-radio>
                                            <a-radio value="        female">Female</a-radio>
                                        </a-radio-group>
                                    </a-form-item>
                                   </a-col>


                                 <a-col :span="6">
                                        <a-form-item label="Date of Birth " name="dob" :rules="[
    { required: true, message: 'សូមជ្រើសរើសថ្ងៃកំណើត' }                       
                                        ]"
                                        
                                        >
                                        <a-date-picker v-model:value="form.dob" value-format="YYYY-MM-DD"
                                               class="w-100"
                                                :disabled-date="d => d && d > dayjs().subtract(17, 'year')" />
  
                                        <template #extra>
                                                <span class="text-gray-500">
                                                    (១៧ ឆ្នាំឡើងទៅ)
                                                    <span v-if="form.dob !== null">
                                                        អាយុ៖ {{ dayjs().diff(dayjs(form.dob), 'year') }} ឆ្នាំ

                                                </span>
                                                </span>
                                           </template>

 
                                    </a-form-item>
                                   </a-col>



                                <a-col :span="12">

     
                                <a-form-item label="Phone" required name="phone" :rules="[
                                        { required: true, message: 'សូមបញ្ចូលលេខទូរសព្ទ!' },
                                        { min: 7, message: 'លេខទូរសព្ទយ៉ាងតិច ៧ ខ្ទង់!' },
                                        { max: 10, message: 'លេខទូរសព្ទមិនអាចលើស ១០ ខ្ទង់!' },
                                        {
                                            pattern: /^[1-9][0-9]*$/,
                                            message: 'មិនបាច់បញ្ចូលលេខ 0 នៅខាងមុខទេ!'
                                        }
                                    ]">
                                           <a-input v-model:value="form.phone" size="large" prefix="+855"
                                                placeholder="69717070" allow-clear
            
                                            @input="form.phone = form.phone.replace(/[^0-9]/g, '').replace(/^0+/, '')" />
                                       </a-form-item>
                                    </a-col>

                                    </a-row>
                           </a-col>


                     </a-row>
                    </div>

                  <div v-if="current === 2">
                        <a-row :gutter="[24, 24]">


                         <a-col :xs="24" :lg="12">

                              <a-card>
                                    <a-divider style="border-color: #7cb305" dashed>ឳពុក</a-divider>
                                    <a-row :gutter="[24, 24]">

                                      <a-col :span="12">







                                        <a-form-item label="father_first_name" required name="father_first_name"
                                                :rules="[{ required: true }]">
                                                <a-input v-model:value="form.father_first_name" size="large" />
                                            </a-form-item>
                                       </a-col>

                                      <a-col :span="12">
                                            <a-form-item label="father_last_name" required name="father_last_name"
                                                :rules="[{ required: true }]">
                                                <a-input v-model:value="form.father_last_name" size="large" />
                                            </a-form-item>
                                       </a-col>
                                       <a-col :span="12">
















  
                                        <a-form-item label="មុខរបរ" name="father_job" :rules="[{ required: true }]">
                                                <a-input v-model:value="form.father_job" size="large" />
                                            </a-form-item>
                                                </a-col>
                                       <a-col :span="12">















  
                                        <a-form-item label="លេខទូរស័ព្ទ" name="father_phone" :rules="[{ required: true }]">
                                            <a-input v-model:value="form.father_phone" size="large" prefix="+855"
                                                    placeholder="69717070" allow-clear
                                                    @input="form.father_phone = form.father_phone.replace(/[^0-9]/g, '').replace(/^0+/, '')" />
                                            </a-form-item>
                                                </a-col>
                                   </a-row>
                                    </a-card>
                                </a-col>


                            <a-col :xs="24" :lg="12">
                                    <a-card>
                                    <a-divider style="border-color: #7cb305" dashed>ម្តាយ</a-divider>

                                  <a-row :gutter="[24, 24]">

                                        <a-col :span="12">





                                     <a-form-item label="ឈ្មោះ" name="mother_first_name"
                                                :rules="[{ required: true }]">





                                            <a-input v-model:value="form.mother_first_name" size="large" />
                                        </a-form-item>
                                       </a-col>




                                        <a-col :span="12">

                                        <a-form-item label="ឈ្មោះ" name="mother_last_name"
                                                :rules="[{ required: true }]">




                                            <a-input v-model:value="form.mother_last_name" size="large" />
                                        </a-form-item>
                                       </a-col>




                                        <a-col :span="12">


    
                                    <a-form-item label="មុខរបរ"
                                        name="mother_job" :rules="[{ required: true }]">
                                        <a-input v-model:value="form.mother_job" size="large" />
                                    </a-form-item>
                                       </a-col>

                                        <a-col :span="12">




















    

                                    <a-form-item label="លេខទូរស័ព្ទ"
                                        name="mother_phone" :rules="[{ required: true }]"   >
                                        <a-input v-model:value="form.mother_phone" size="large" prefix="+855" placeholder="69717070" allow-clear
                                            @input="form.mother_phone = form.mother_phone.replace(/[^0-9]/g, '').replace(/^0+/, '')" />
                                    </a-form-item>
                                       </a-col>

                                  </a-row>

                                    </a-card>

                                </a-col>
                            


        <a-col :xs="24" :lg="12">
                                    <a-card>

                                    <a-divider style="border-color: #7cb305" dashed>High School /វិទ្យាល័យ</a-divider>
                                    
<a-row :gutter="[24, 24]">


















                            

        <!-- <a-form-item label="High School/ឈ្មោះ វិទ្យាល័យ "
                                        name="high_school_name" :rules="[{ required: true }]">
                                        <a-input v-model:value="form.high_school_name" size="large" />
                                </a-form-item> -->


                                     <a-col :xs="24">


















    

                                    <a-form-item label="High School / ឈ្មោះវិទ្យាល័យ"
                                        name="high_school_name" :rules="[{ required: true }]">
                                        <a-auto-complete v-model:value="form.high_school_name" size="large"
                                            placeholder="វាយបញ្ចូល ឬជ្រើសរើសវិទ្យាល័យក្នុងខេត្តបន្ទាយមានជ័យ" :options="[
                                                { value: 'វិទ្យាល័យ សិរីសោភ័ណ' },
                                                { value: 'វិទ្យាល័យ ម៉ុងរឺទ្ធី និមិត្ត' },
                                                { value: 'វិទ្យាល័យ ភ្នំស្រុក' },
                                                { value: 'វិទ្យាល័យ ព្រះនេត្រព្រះ' },
                                                { value: 'វិទ្យាល័យ ទឹកជោរ' },
                                                { value: 'វិទ្យាល័យ កូប' },
                                                { value: 'វិទ្យាល័យ ម៉ាឡៃ' },
                                                { value: 'វិទ្យាល័យ អូរជម្រៅ' },
                                                { value: 'វិទ្យាល័យ និមិត្ត' },
                                                { value: 'វិទ្យាល័យ បន្ទាយឆ្មារ' },
                                                { value: 'វិទ្យាល័យ ថ្មពួក' }
                                            ]" filter-option />
                                    </a-form-item>
                                       </a-col>

                                        <a-col :lg="12">


















        

                                <a-form-item label="Graduation Year/​ ឆ្នាំបញ្ចប់បាក់ឌុប"
                                        name="high_school_year" :rules="[{ required: true }]">
                                        <a-date-picker v-model:value="form.high_school_year" picker="year"
                                                   class="w-100"
                                            size="large" value-format="YYYY" placeholder="Select graduation year" />
                                    </a-form-item>
                                       </a-col>























                                    <!-- make to option slect  -->

                                      <a-col :lg="12">



















    

                                    <a-form-item label="Diploma Grade/និទ្ទេស"
                                        name="diploma_grade" :rules="[{ required: true }]">
                                        <a-select v-model:value="form.diploma_grade" size="large" placeholder="Select Grade">
                                            <a-select-option value="A">A</a-select-option>
                                            <a-select-option value="B">B</a-select-option>
                                            <a-select-option value="C">C</a-select-option>
                                            <a-select-option value="D">D</a-select-option>
                                            <a-select-option value="F">F</a-select-option>
                                        </a-select>
                                    </a-form-item>
                                       </a-col>




                                   </a-row>
                                    </a-card>

                                </a-col>

                            <a-col :xs="24" :lg="12">








                                <a-card>

                                    <a-divider style="border-color: #7cb305" dashed>អែកសា/document</a-divider>
                                    
                                    <a-row align="middle" justify="center">

                                    <a-col :xs="24" :lg="12">
                                            <a-form-item label="អត្តញ្ញាណប័ណ្ធ">








                
                                        <ImageUploader v-model="form.identity_card_photo" :preview="previewIdentityCard" :label="'ID Card Photo'" name-prefix="id_card"
                                            :max-width="1200" :quality="0.8"
                                            @optimized="(file) => (form.identity_card_photo = file)" />
                                    </a-form-item>
                                        </a-col>
                                            <a-col :xs="24" :lg="12">
                                                <a-form-item label="សញ្ញាបាត់ទុតិយ្យភូមិ">


                                        <ImageUploader v-model="form.high_school_diploma_image"
                                                        :preview="previewHighSchoolDiploma" :label="'High School Diploma Photo'"
                                                        name-prefix="diploma" :max-width="1200" :quality="0.8"
                                                        @optimized="(file) => (form.high_school_diploma_image = file)" />
                                                </a-form-item>
        
                                        </a-col>

                                    </a-row>

                              </a-card>
                                </a-col>

                            <a-col :span="24">






        
                                <a-card>

                                    <a-divider style="border-color: #7cb305" dashed>កំណើត</a-divider>



                                    <pre>
                                        {{ props.existingData }}
                                    </pre>
                                    <a-form-item label="Current Address"
                                        name="current_address_detail" :rules="[{ required: true }]">
                                    <LocationSelector @data="
                                        form.current_province = $event.province,
                                        form.current_district = $event.district,
                                        form.current_commune = $event.commune,
                                        form.current_village = $event.village,
                                        form.current_address_detail = $event.detail"



                                        :province="props.existingData.current_province"
                                        :district="props.existingData.current_district"
                                        :commune="props.existingData.current_commune"
                                        :village="props.existingData.current_village"

                                        :hide-detail="ture"


                                        
                                        />
                                        <span v-if="form.current_address_detail">
                                            {{ form.current_address_detail }}
                                        </span>
                                    </a-form-item>

  
                                <a-divider style="border-color: #7cb305" dashed>បច្ខុបន្ន</a-divider>
                                    <a-form-item label="Place of Birth"
                                        name="pob_address_detail" :rules="[{ required: true }]">
                                    <LocationSelector @data="
                                        form.pob_province = $event.province,
                                        form.pob_district = $event.district,
                                        form.pob_village = $event.village,
                                        form.pob_address_detail = $event.detail" 

                                        :province="props.existingData.pob_province"
                                        :district="props.existingData.pob_district"
                                        :commune="props.existingData.pob_commune"
                                        :village="props.existingData.pob_village"

                                        :hide-detail="ture"
                                        
                                        />
                                    </a-form-item>

                                    <span v-if="form.pob_address_detail">
                                        {{ form.pob_address_detail }}
                                    </span>
            
                  </a-card>

 
                        </a-col>


                                        <a-col :span="24">
                                                    <a-card :bordered="false" class="shadow-sm">

                                                        <a-divider style="border-color: #7cb305" dashed>ចងចុះឈ្មោញចូលរៀន</a-divider>
                                                        
                                                        <a-form-item label="ជ្រើសរើសវេន"
                                                            name="shift_id" :rules="[{ required: true }]">
                                                        <a-select v-model:value="form.shift_id"  size="large" style="width: 100%"
                                                            placeholder="ជ្រើសរើសវេន">
                                                            <a-select-option v-for="item in dropdowns.shifts" :key="item.id" :value="item.id">
                                                                {{ item.name_kh }}
                                                            </a-select-option>
                                                        </a-select>
                                                        </a-form-item>


                                                    <a-divider style="border-color: #7cb305" dashed>ជំនាញ និងតម្លៃសិក្សា</a-divider>


                                                    <a-form-item label="ជំនាញ និងតម្លៃសិក្សា" required name="major_pricing_id"
                                                    :rules="[{ required: true }]">
                                                    


                                                        <a-select v-model:value="form.major_pricing_id" label="ជំនាញ"  style="width: 100% ;" placeholder="--- ជ្រើសរើសជំនាញ ---" show-search option-filter-prop="label"
                                                class="major-select-custom"       
                                                    >


                                                            <a-select-option v-for="item in dropdowns.major_pricing" :key="item.id"

                                                                :value="item.id" 
                                                                :label="item.major_degree_level?.major?.name"
                                                style="padding: 5px;"
                                                :disabled="item.max_students <= 0"
                                                                >

                                                <div
                                                        style="display: flex; justify-content: space-between; align-items: center; width: 100%; ">

                                              
                                              
                                                        <a-space direction="vertical">

                                                            <a-space direction="horizontal" :size="[8, 16]">
                                                                <a-typography-text type="secondary"> ជំនាញ </a-typography-text>
                                                                <a-typography-text> {{ item.major_degree_level?.major?.name
                                                                }}</a-typography-text>
                                                            </a-space>

                                                      
                                                            <!-- Academic Year -->
                                                       <a-typography-text type="secondary" style="font-size: 12px">
                                                            {{ item.academic_year?.name }}
                                                            • {{ formatDate(item.academic_year?.start_date) }}
                                                            → {{ formatDate(item.academic_year?.end_date) }}
                                                        </a-typography-text>
                                                     

                                                            
                                                            <a-space direction="horizontal" :size="[8, 16]">
                                                                <a-typography-text type="secondary"> កម្រិត៖</a-typography-text>
                                                                <a-tag :bordered="false" color="processing"> {{
                                                                    item.major_degree_level?.degree_level?.name }}
                                                                </a-tag>
                                                            </a-space>
                                                        </a-space>

                                                                    <div style="text-align: right;">
                                                                        <div :style="{
                                                                            fontSize: parseFloat(item.discount_value) > 0 ? '11px' : '15px',
                                                                            color: parseFloat(item.discount_value) > 0 ? '#8c8c8c' : '#52c41a',
                                                                            textDecoration: parseFloat(item.discount_value) > 0 ? 'line-through' : 'none',
                                                                            fontWeight: 'bold'
                                                                        }">
                                                                            ${{ parseFloat(item.tuition_fee).toFixed(2) }}
                                                                        </div>

                                                                        <div v-if="parseFloat(item.discount_value) > 0"
                                                                            style="font-size: 11px; color: #f5222d;">
                                                                            ចុះ -{{ item.discount_value }}{{ item.discount_type === 'percent' ?
                                                                            '%' : '$' }}
                                                                        </div>

                                                                        <div v-if="parseFloat(item.discount_value) > 0"
                                                                            style="font-weight: bold; color: #52c41a; font-size: 15px;">
                                                                            ${{
                                                                                (item.discount_type === 'percent'
                                                                                    ? (item.tuition_fee - (item.tuition_fee * item.discount_value /
                                                                            100))
                                                                            : (item.tuition_fee - item.discount_value)
                                                                            ).toFixed(2)
                                                                            }}
                                                                        </div>
                                                                    </div>
                                                                </div>

                                                            </a-select-option>
                                                        </a-select>
                                                    </a-form-item>


                                    <a-divider style="margin: 10px 0;" />



                                

        <div v-if="form.major_pricing_id">


                                            <a-typography-title :level="4">សេចក្តីសង្ខេបនៃការចុះឈ្មោះ</a-typography-title>













                                            <a-row justify="space-between" align="middle" class="mb-1">
                                                <a-col>
                                                    <span>តម្លៃសិក្សាដើម:</span>
                                            </a-col>

                                                <a-col>
                                                    <span style="font-weight: 600;">
                                                        ${{ getSelectedPricing?.tuition_fee }}
                                                    </span>
                                                </a-col>
                                            </a-row>





                                            <a-row v-if="parseFloat(getSelectedPricing?.discount_value) > 0"
                                                justify="space-between" align="middle" class="mb-1">
                                                <a-col>
                                                    <span style="color: #f5222d;">
                                                        បញ្ចុះតម្លៃ (
                                                        {{
                                                            getSelectedPricing?.discount_type === 'percent'
                                                                ? getSelectedPricing?.discount_value + '%'
                                                                : '$' + getSelectedPricing?.discount_value
                                                        }}
                                                        ):
                                                    </span>
                                                </a-col>

                                                <a-col>
                                                    <span style="color: #f5222d; font-weight: 600;">
                                                        -${{ calculateDiscountAmount }}
                                                    </span>
                                                </a-col>
                                            </a-row>






                                            <a-row justify="space-between" align="middle" class="mb-2">
                                                <a-col>
                                                    <span style="font-size: 16px; font-weight: 600; color: #1f2937;">
                                                        តម្លៃដែលត្រូវបង់សរុប:
                                                    </span>
                                                </a-col>

                                                <a-col>
                                                    <span style="font-size: 16px; font-weight: 700; color: #52c41a;">
                                                        ${{ calculateNetPrice }}
                                                    </span>
                                                </a-col>
                                            </a-row>


                                            <a-alert message="ចំណាំ៖" description="បន្ទាប់ពីចុចចុះឈ្មោះ សូមរង់ចាំរហូតដល់ Admin
                                                    ធ្វើការពិនិត្យ (Verify) លើទិន្នន័យ
                                                    ដើម្បីសម្រេចការចុះឈ្មោះជាផ្លូវការ។ បនទាប់មកចាំបងប្រាក់។" type="info" />




                                    </div>



                                                    </a-card>
                                                </a-col>



                
                                
                            </a-row>
                        </div>


                 <div v-if="current === 3">



                      <a-result status="success" title="ការចុះឈ្មោះបានជោគជ័យ"
                            sub-title="ព័ត៌មានរបស់អ្នកត្រូវបានបញ្ជូនដោយជោគជ័យ។ សូមរង់ចាំការពិនិត្យ និងបញ្ជាក់ពីប្រព័ន្ធ ដែលអាចចំណាយពេលបន្តិច។">
                            <template #extra>
                                <!-- <a-button type="primary">
                                    ត្រឡប់ទៅទំព័រដើម
                                </a-button>
                                <a-button>
                                    ចុះឈ្មោះម្ដងទៀត
                                </a-button> -->

                                <a-button type="primary" :href="route(
                                    'applicants.registration.pdf',
                                    existingData.applicant_id
                                )" target="_blank">
                                     ទាញយកពាក្យចុះឈ្មោះ
                                </a-button>
                                <br>
                                <a-alert type="info"  message="កំពុងដំណើរការ"
                                    description="សូមរង់ចាំបន្តិច ខណៈពេលប្រព័ន្ធកំពុងពិនិត្យ និងបញ្ជាក់ព័ត៌មាន។" />
                            </template>
                        </a-result>


                        <a-alert v-if="existingData?.note" type="warning" show-icon>
                            <template #message>
                                សូមពិនិត្យម្តងទៀត
                            </template>

                            <template #description>
                                <p>
                                    សូមពិនិត្យព័ត៌មានដែលអ្នកបានបញ្ចូលឲ្យបានត្រឹមត្រូវ មុនពេលបញ្ជាក់ចុងក្រោយ។
                                    ប្រសិនបើមានកំហុស ឬព័ត៌មានមិនត្រឹមត្រូវ សូមត្រឡប់ទៅកែសម្រួលវិញ
                                    ដើម្បីជៀសវាងបញ្ហាក្នុងការដំណើរការបន្ទាប់។
                                </p>

                                <p v-if="existingData.note">
                                    <strong>កំណត់ចំណាំពីប្រព័ន្ធ៖</strong><br />
                                    {{ existingData.note }}
                                </p>
                            </template>
                        </a-alert>
                    </div>

                        <div class="flex justify-between mt-8 pt-4 border-t border-gray-100">

                            <a-button v-if="current > 0" @click="current--" size="large">
                                Back
                            </a-button>
                            <div v-else></div>

                            <a-space>
                           <div v-if="current <= 2">


                                <a-button v-if="form.user_id && current < 2" type="dashed" size="large"
                                    @click="saveData(false)"
                                    :loading="loading">
                                    Sync Update
                                </a-button>

                              <a-button type="primary" html-type="submit" :loading="loading" size="large"
                                    :disabled="current === 0 && !isCaptchaVerified">
                                    {{ current === 2 ? 'Finish Registration' : 'Next Step' }}
                                </a-button>
                           </div>
                            </a-space>
                        </div>

                    <br>
                        <br>
                    </a-form>
                </a-card>
            </div>
        </div>
    </Master>

</template>


<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&display=swap');

.register-page {
    background: #f8fafc;
    font-family: 'Kantumruy Pro', sans-serif;
    padding-bottom: 120px;
    min-height: 100vh;
}

.content-limit {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 40px;
}

.register-hero {
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    padding: 140px 0 160px;
    text-align: center;
    color: white;
}

.badge {
    background: rgba(59, 130, 246, 0.1);
    color: #60a5fa;
    padding: 8px 20px;
    border-radius: 30px;
    font-weight: 700;
    font-size: 14px;
    border: 1px solid rgba(59, 130, 246, 0.2);
    display: inline-block;
    margin-bottom: 24px;
}

.register-hero h1 {
    font-size: 48px;
    font-weight: 800;
    color: white;
    margin-bottom: 20px;
}

.register-hero p {
    font-size: 18px;
    color: #94a3b8;
    max-width: 700px;
    margin: 0 auto;
}

.main-content {
    margin-top: -80px;
    position: relative;
    z-index: 10;
}

.form-card {
    border-radius: 32px;
    padding: 24px;
}

:deep(.ant-steps-item-title) {
    font-family: 'Kantumruy Pro', sans-serif;
    font-weight: 700;
}

@media (max-width: 768px) {
    .content-limit { padding: 0 24px; }
    .register-hero h1 { font-size: 32px; }
    .form-card { padding: 12px; }
}
</style>
