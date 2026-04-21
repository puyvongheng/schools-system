<template>
    <div class="student-registration-container">
        <a-tabs v-model:activeKey="activeTab" class="premium-tabs">
            <a-tab-pane key="new" tab="ចុះឈ្មោះសិក្សា (New Registration)">
        <!-- 🚀 Hero Selection Section -->
        <div class="registration-header mb-8 animate-fade-in">
            <a-typography-title :level="3" class="!m-0 !font-black !text-slate-800">
                ចុះឈ្មោះចូលរៀនថ្មី <SparklesIcon class="h-6 w-6 inline text-yellow-500" />
            </a-typography-title>
            <a-typography-text type="secondary" class="uppercase tracking-widest text-[11px] font-bold mt-1 block">
                ជ្រើសរើសជំនាញ និងឆ្នាំសិក្សាដែលអ្នកចង់បន្តការសិក្សា
            </a-typography-text>
        </div>

        <!-- 📝 Main Form Section -->
        <a-card :bordered="false" class="registration-card-modern shadow-xl shadow-slate-100/50">
            <a-steps :current="currentStep" class="mb-10 customize-steps" size="small">
                <a-step title="ជ្រើសរើសជំនាញ" />
                <a-step title="ពិនិត្យតម្លៃ" />
                <a-step title="បញ្ជាក់ការចុះឈ្មោះ" />
            </a-steps>

            <div v-if="currentStep === 0" class="step-content">
                <a-row :gutter="[24, 24]">
                    <!-- Academic Year -->
                    <a-col :xs="24" :md="12">
                        <div class="input-group-modern">
                            <label>ឆ្នាំសិក្សា (Academic Year)</label>
                            <a-select
                                v-model:value="regForm.academic_year_id"
                                placeholder="ជ្រើសរើសឆ្នាំសិក្សា"
                                size="large"
                                class="w-full h-14"
                                @change="handleDependencyChange"
                            >
                                <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">
                                    {{ ay.name }}
                                </a-select-option>
                            </a-select>
                        </div>
                    </a-col>

                    <!-- Program -->
                    <a-col :xs="24" :md="12">
                        <div class="input-group-modern">
                            <label>ជំនាញ (Major & Degree)</label>
                            <a-select
                                v-model:value="regForm.major_degree_level_id"
                                placeholder="ជ្រើសរើសជំនាញ"
                                size="large"
                                class="w-full h-14"
                                show-search
                                @change="handleDependencyChange"
                            >
                                <a-select-option v-for="mdl in majorDegreeLevels" :key="mdl.id" :value="mdl.id">
                                    {{ mdl.major?.name }} - {{ mdl.degree_level?.name }}
                                </a-select-option>
                            </a-select>
                        </div>
                    </a-col>

                    <!-- Year Level -->
                    <a-col :xs="24" :md="12">
                        <div class="input-group-modern">
                            <label>ឆ្នាំទី (Year Level)</label>
                             <a-radio-group v-model:value="regForm.year_level" button-style="solid" class="w-full custom-radio-group" @change="handleDependencyChange">
                                <a-radio-button :value="1">ឆ្នាំទី ១</a-radio-button>
                                <a-radio-button :value="2">ឆ្នាំទី ២</a-radio-button>
                                <a-radio-button :value="3">ឆ្នាំទី ៣</a-radio-button>
                                <a-radio-button :value="4">ឆ្នាំទី ៤</a-radio-button>
                            </a-radio-group>
                        </div>
                    </a-col>
                </a-row>

                <div class="flex justify-end mt-12">
                    <a-button type="primary" size="large" :disabled="!regForm.academic_year_id || !regForm.major_degree_level_id" 
                               @click="goToNext" class="px-10 h-14 !rounded-2xl !font-bold">
                        បន្តទៅមុខទៀត
                    </a-button>
                </div>
            </div>

            <div v-else-if="currentStep === 1" class="step-content">
                <!-- Scholarship Applied Alert -->
                <div v-if="activeScholarship" class="mb-6 p-4 rounded-3xl bg-emerald-50 border border-emerald-100 flex items-center gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-white flex items-center justify-center shadow-sm">
                        <GiftOutlined class="text-emerald-500 text-xl" />
                    </div>
                    <div>
                        <div class="font-bold text-emerald-800">អាហារូបករណ៍ត្រូវបានអនុវត្ត!</div>
                        <div class="text-[12px] text-emerald-600">អ្នកទទួលបានការបញ្ចុះតម្លៃ {{ activeScholarship.scholarship?.discount_percent }}% សម្រាប់ឆ្នាំសិក្សានេះ</div>
                    </div>
                </div>

                <div class="calculation-summary-modern p-8 rounded-[32px] bg-slate-50 mb-8">
                    <div class="flex justify-between items-center mb-6">
                        <span class="text-slate-500 font-medium">តម្លៃសិក្សាគោល (Base Tuition)</span>
                        <span class="font-bold text-slate-800">${{ regForm.base_fee?.toLocaleString() }}</span>
                    </div>
                    <div v-if="regForm.scholarship_percentage > 0" class="flex justify-between items-center mb-6 text-emerald-600">
                        <span class="font-medium">បញ្ចុះតម្លៃអាហារូបករណ៍ (Scholarship)</span>
                        <span class="font-bold">-${{ ((regForm.base_fee * regForm.scholarship_percentage) / 100).toLocaleString() }}</span>
                    </div>
                    <div v-if="regForm.admin_fee > 0" class="flex justify-between items-center mb-6 text-orange-600">
                        <span class="font-medium">ថ្លៃរដ្ឋបាល (Administrative Fee)</span>
                        <span class="font-bold">+${{ regForm.admin_fee?.toLocaleString() }}</span>
                    </div>
                    
                    <a-divider class="!my-6 border-slate-200" />
                    
                    <div class="flex justify-between items-center">
                        <span class="text-lg font-black text-slate-800 uppercase tracking-wider">តម្លៃត្រូវបង់សរុប</span>
                        <div class="text-right">
                            <div class="text-3xl font-black text-blue-600">${{ regForm.final_fee?.toLocaleString() }}</div>
                            <div class="text-[11px] font-bold text-slate-400 uppercase">Total Amount Due</div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-between mt-12 pr-4 pl-4">
                    <a-button size="large" @click="currentStep = 0" class="px-10 h-14 !rounded-2xl !font-bold">
                        ត្រឡប់ក្រោយ
                    </a-button>
                    <a-button type="primary" size="large" @click="currentStep = 2" class="px-10 h-14 !rounded-2xl !font-bold">
                        បញ្ជាក់ និងបន្តទៅបង់ប្រាក់
                    </a-button>
                </div>
            </div>

            <div v-else-if="currentStep === 2" class="step-content">
                <div class="max-w-xl mx-auto">
                    <div class="bg-blue-50/50 p-8 rounded-[40px] border border-blue-100 mb-8 text-center">
                        <div class="w-20 h-20 rounded-full bg-white mx-auto flex items-center justify-center shadow-md mb-6">
                            <WalletOutlined class="text-blue-500 text-3xl" />
                        </div>
                        <a-typography-title :level="4" class="!m-0 !mb-2">រើសវិធីបង់ប្រាក់</a-typography-title>
                        <p class="text-slate-500 mb-8">សូមជ្រើសរើសវិធីបង់ប្រាក់ដែលអ្នកពេញចិត្តដើម្បីបញ្ចប់ការចុះឈ្មោះ</p>

                        <a-radio-group v-model:value="regForm.pay_now" class="payment-method-selector w-full">
                            <div class="grid grid-cols-1 gap-4">
                                <a-radio-button :value="true" class="!h-24 !flex !items-center !justify-center !rounded-[24px] !border-2 !font-bold !text-lg">
                                    <div class="flex items-center gap-4">
                                        <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center text-blue-600">
                                            <CreditCardOutlined />
                                        </div>
                                        <span>បង់ប្រាក់ឥឡូវនេះ (Pay Now)</span>
                                    </div>
                                </a-radio-button>
                                <a-radio-button :value="false" class="!h-24 !flex !items-center !justify-center !rounded-[24px] !border-2 !font-bold !text-lg">
                                    <div class="flex items-center gap-4">
                                        <div class="w-10 h-10 bg-slate-100 rounded-xl flex items-center justify-center text-slate-600">
                                            <HistoryOutlined />
                                        </div>
                                        <span>បង់ប្រាក់តាមក្រោយ (Pay Later)</span>
                                    </div>
                                </a-radio-button>
                            </div>
                        </a-radio-group>
                    </div>

                    <div v-if="regForm.pay_now" class="payment-details-expanded animate-slide-up mb-8">
                         <div class="input-group-modern mb-6">
                            <label>វិធីសាស្ត្របង់ប្រាក់</label>
                            <a-select v-model:value="regForm.payment_method" size="large" class="w-full h-14">
                                <a-select-option v-for="pm in paymentMethods" :key="pm.id" :value="pm.name">
                                    {{ pm.name }} ({{ pm.account_info }})
                                </a-select-option>
                            </a-select>
                        </div>

                        <!-- 👛 Wallet Balance Info -->
                        <div v-if="regForm.payment_method?.toLowerCase().includes('wallet')" class="mb-6 animate-fade-in">
                            <div :class="['p-6 rounded-[28px] border flex justify-between items-center', 
                                        walletBalance >= regForm.final_fee ? 'bg-blue-50 border-blue-100' : 'bg-red-50 border-red-100']">
                                <div class="flex items-center gap-4">
                                    <div :class="['w-12 h-12 rounded-2xl flex items-center justify-center text-xl shadow-sm', 
                                                walletBalance >= regForm.final_fee ? 'bg-white text-blue-600' : 'bg-white text-red-600']">
                                        <WalletOutlined />
                                    </div>
                                    <div>
                                        <div class="text-[11px] font-black uppercase tracking-widest opacity-50 mb-1">សមតុល្យកាបូបប្រាក់</div>
                                        <div :class="['text-xl font-black', walletBalance >= regForm.final_fee ? 'text-slate-800' : 'text-red-600']">
                                            ${{ walletBalance?.toLocaleString() }}
                                        </div>
                                    </div>
                                </div>
                                <div v-if="walletBalance < regForm.final_fee" class="text-right">
                                    <div class="text-red-600 font-black text-[10px] uppercase tracking-tighter">សមតុល្យមិនគ្រប់គ្រាន់</div>
                                    <div class="text-red-400 text-[10px]">Short by ${{ (regForm.final_fee - walletBalance).toLocaleString() }}</div>
                                </div>
                                <div v-else class="text-right">
                                    <div class="text-blue-600 font-black text-[10px] uppercase tracking-tighter">សមតុល្យគ្រប់គ្រាន់ ✅</div>
                                    <div class="text-blue-400 text-[10px]">Transaction covered</div>
                                </div>
                            </div>
                        </div>
                        <div class="input-group-modern mb-6">
                            <label>លេខយោងប្រតិបត្តិការ (Transaction ID / Reference)</label>
                            <a-input v-model:value="regForm.transaction_ref" placeholder="បញ្ចូលលេខប្រតិបត្តិការ" size="large" class="h-14" />
                        </div>
                        <div class="input-group-modern">
                            <label>រូបភាពវិក្កយបត្រ (Payment Receipt)</label>
                            <a-upload
                                list-type="picture-card"
                                :file-list="fileList"
                                :before-upload="beforeUpload"
                                @change="handleFileChange"
                                :max-count="1"
                            >
                                <div v-if="fileList.length < 1">
                                    <PlusOutlined />
                                    <div style="margin-top: 8px">អាប់ឡូត</div>
                                </div>
                            </a-upload>
                        </div>
                    </div>

                    <div class="flex flex-col gap-4">
                        <a-button type="primary" size="large" class="!h-16 !rounded-3xl !font-black !text-lg shadow-xl shadow-blue-200" 
                                   @click="submitAll" :loading="loading">
                             {{ regForm.pay_now ? 'ចុះឈ្មោះ និងផ្ញើវិក្កយបត្រ' : 'រក្សាទុកការចុះឈ្មោះ' }}
                        </a-button>
                        <a-button type="text" size="large" @click="currentStep = 1" class="!font-bold !text-slate-400">
                            ត្រឡប់ក្រោយ
                        </a-button>
                    </div>
                </div>
            </div>
        </a-card>
    </a-tab-pane>

            <a-tab-pane key="history" tab="ប្រវត្តិចុះឈ្មោះ (Enrollment History)">
                <StudentSelfRegistrationHistoryStep 
                    :history="registrationHistory" 
                    @open-payment="handleOpenPayment"
                />
            </a-tab-pane>
        </a-tabs>

        <!-- Payment Modal -->
        <RegistrationPaymentModal 
            v-model:open="paymentModalVisible"
            :registration="selectedRegForPayment"
            :form="paymentForm"
            :payment-methods="paymentMethods"
            :loading="loadingPay"
            :wallet-balance="walletBalance"
            @submit="submitPayment"
            @update:file="paymentForm.receipt_image = $event"
        />
    </div>
</template>

<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { 
    GiftOutlined, 
    PlusOutlined, 
    WalletOutlined, 
    CreditCardOutlined, 
    HistoryOutlined as HistoryIcon,
    DollarOutlined
} from '@ant-design/icons-vue'
import StudentSelfRegistrationHistoryStep from './StudentSelfRegistrationHistoryStep.vue'
import RegistrationPaymentModal from '../components/RegistrationPaymentModal.vue'

const props = defineProps({
    studentId: { type: Number, required: true },
    scholarships: { type: Array, default: () => [] },
    initialTab: { type: String, default: 'new' },
    walletBalance: { type: Number, default: 0 }
})

const emit = defineEmits(['success'])

const currentStep = ref(0)
const loading = ref(false)
const academicYears = ref([])
const majorDegreeLevels = ref([])
const paymentMethods = ref([])
const fileList = ref([])
const registrationHistory = ref([])
const activeTab = ref(props.initialTab)

// Payment State
const paymentModalVisible = ref(false)
const loadingPay = ref(false)
const selectedRegForPayment = ref(null)
const paymentForm = reactive({
    amount_paid: null,
    payment_method: 'Cash',
    transaction_ref: '',
    remarks: '',
    receipt_image: null
})

const regForm = reactive({
    academic_year_id: null,
    major_degree_level_id: null,
    year_level: 1,
    base_fee: 0,
    scholarship_percentage: 0,
    admin_fee: 0,
    final_fee: 0,
    pay_now: true,
    payment_method: 'Cash',
    transaction_ref: '',
    receipt_image: null
})

// Compute active scholarship based on selected program
const activeScholarship = computed(() => {
    if (!regForm.major_degree_level_id) return null
    return props.scholarships.find(s => 
        s.status === 'active' && 
        (!s.major_degree_level_id || s.major_degree_level_id === regForm.major_degree_level_id)
    )
})

onMounted(async () => {
    fetchHistory()
    try {
        const res = await axios.get('/educational/api/registration-dependencies')
        academicYears.value = res.data.academic_years
        majorDegreeLevels.value = res.data.major_degree_levels
        paymentMethods.value = res.data.payment_methods
    } catch (e) {
        message.error('មានបញ្ហាក្នុងការទាញយកទិន្នន័យ')
    }
})

const fetchHistory = async () => {
    try {
        const res = await axios.get('/educational/api/registrations', { 
            params: { student_id: props.studentId } 
        })
        registrationHistory.value = res.data.data
    } catch (e) {
        console.error('Failed to fetch history', e)
    }
}

const handleOpenPayment = (record) => {
    selectedRegForPayment.value = record
    paymentForm.amount_paid = record.balance
    paymentModalVisible.value = true
}

const submitPayment = async () => {
    if (!selectedRegForPayment.value) return;
    loadingPay.value = true
    try {
        const formData = new FormData()
        formData.append('registration_id', selectedRegForPayment.value.id)
        formData.append('amount_paid', paymentForm.amount_paid)
        formData.append('payment_method', paymentForm.payment_method)
        formData.append('transaction_ref', paymentForm.transaction_ref || '')
        formData.append('remarks', paymentForm.remarks || '')
        if(paymentForm.receipt_image) {
            formData.append('receipt_image', paymentForm.receipt_image)
        }

        await axios.post('/educational/student-payment', formData)
        
        message.success('ការបង់ប្រាក់បានជោគជ័យ ✅')
        paymentModalVisible.value = false
        
        // Reset form
        paymentForm.amount_paid = null;
        paymentForm.transaction_ref = '';
        paymentForm.remarks = '';
        paymentForm.receipt_image = null;
        
        fetchHistory() 
    } catch (error) {
        message.error('មានបញ្ហាក្នុងការបង់ប្រាក់')
    } finally {
        loadingPay.value = false
    }
}

const handleDependencyChange = async () => {
    if(!regForm.academic_year_id || !regForm.major_degree_level_id) return
    
    try {
        const res = await axios.get('/educational/tuition-fees/lookup', { 
            params: {
                academic_year_id: regForm.academic_year_id,
                major_degree_level_id: regForm.major_degree_level_id,
                year_level: regForm.year_level
            } 
        })
        
        if(res.data && res.data.success) {
            regForm.base_fee = Number(res.data.fee)
            
            // Apply Scholarship
            if (activeScholarship.value) {
                regForm.scholarship_percentage = Number(activeScholarship.value.scholarship?.discount_percent || 0)
                regForm.admin_fee = Number(activeScholarship.value.scholarship?.admin_fee || 0)
            } else {
                regForm.scholarship_percentage = 0
                regForm.admin_fee = 0
            }
            
            calculateTotal()
        }
    } catch(e) {
        console.error(e)
    }
}

const calculateTotal = () => {
    const discount = regForm.base_fee * (regForm.scholarship_percentage / 100)
    regForm.final_fee = Math.max(0, regForm.base_fee - discount) + Number(regForm.admin_fee || 0)
}

const goToNext = () => {
    if(currentStep.value === 0) {
        handleDependencyChange()
        currentStep.value = 1
    }
}

const beforeUpload = (file) => {
    regForm.receipt_image = file
    return false
}

const handleFileChange = (info) => {
    fileList.value = info.fileList
}

const submitAll = async () => {
    loading.value = true
    try {
        // 1. Create Registration
        const regRes = await axios.post('/educational/student-registration', {
            ...regForm,
            student_id: props.studentId,
            discount_amount: 0 // Student can't set extra discount
        })
        
        const registration = regRes.data.data
        
        // 2. Handle Payment if requested
        if(regForm.pay_now && regForm.final_fee > 0) {
            const formData = new FormData()
            formData.append('registration_id', registration.id)
            formData.append('amount_paid', regForm.final_fee)
            formData.append('payment_method', regForm.payment_method)
            formData.append('transaction_ref', regForm.transaction_ref)
            if(regForm.receipt_image) formData.append('receipt_image', regForm.receipt_image)
            
            await axios.post('/educational/student-payment', formData)
        }
        
        message.success('ចុះឈ្មោះបានជោគជ័យ ✅')
        fetchHistory()
        activeTab.value = 'history'
        emit('success')
    } catch (e) {
        message.error('មានបញ្ហាពេលរក្សាទុក')
    } finally {
        loading.value = false
    }
}
</script>

<style scoped>
.registration-card-modern {
    background: #ffffff;
    border-radius: 40px;
    padding: 24px;
}

.input-group-modern label {
    display: block;
    font-size: 11px;
    font-weight: 800;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 8px;
    margin-left: 4px;
}

.customize-steps :deep(.ant-steps-item-title) {
    font-weight: 700 !important;
    color: #475569 !important;
}

.customize-steps :deep(.ant-steps-item-active .ant-steps-item-title) {
    color: #2563eb !important;
}

.custom-radio-group :deep(.ant-radio-button-wrapper) {
    height: 56px;
    line-height: 54px;
    border-radius: 16px !important;
    margin-right: 8px;
    border: 1px solid #e2e8f0 !important;
    font-weight: 700;
}

.custom-radio-group :deep(.ant-radio-button-wrapper-checked) {
    background: #eff6ff !important;
    border-color: #3b82f6 !important;
    color: #2563eb !important;
}

.payment-method-selector :deep(.ant-radio-button-wrapper) {
    border-color: #e2e8f0;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.payment-method-selector :deep(.ant-radio-button-wrapper-checked) {
    border-color: #3b82f6;
    background: #eff6ff;
    transform: scale(1.02);
}

.animate-fade-in {
    animation: fadeIn 0.6s ease-out;
}

.animate-slide-up {
    animation: slideUp 0.5s ease-out;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes slideUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.premium-tabs :deep(.ant-tabs-nav) {
    margin-bottom: 24px;
}

.premium-tabs :deep(.ant-tabs-tab) {
    font-weight: 800;
    text-transform: uppercase;
    font-size: 11px;
    letter-spacing: 1px;
}
</style>
