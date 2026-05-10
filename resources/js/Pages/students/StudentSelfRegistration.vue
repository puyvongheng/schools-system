<template>
    <!-- ប្រើ a-layout សម្រាប់ស្រោប Background ជំនួសឱ្យ style -->
        <!-- ក្បាលទំព័រប្រើ Typography -->
        <a-space direction="vertical" size="large"  >
          <div>
            <a-typography-title :level="2">
              <star-filled /> ទម្រង់ចុះឈ្មោះចូលរៀន
            </a-typography-title>
            <a-typography-text type="secondary">
              សូមបំពេញព័ត៌មានខាងក្រោមដើម្បីបញ្ចប់ការចុះឈ្មោះសិក្សា
            </a-typography-text>
          </div>

          <a-tabs v-model:activeKey="activeTab" type="card" >
            <!-- ផ្នែកចុះឈ្មោះថ្មី -->
            <a-tab-pane key="new">
              <template #tab>
                <plus-outlined /> ចុះឈ្មោះសិក្សា
              </template>

              <a-form layout="vertical">
                <a-row :gutter="[24, 24]">
                  <!-- ផ្នែកខាងឆ្វេង: បំពេញព័ត៌មាន -->
                  <a-col :xs="24" :lg="15">
                    <a-space direction="vertical" size="middle" fill>
                      
                      <!-- កាតព័ត៌មានសិក្សា -->
                      <a-card title="ព័ត៌មានសិក្សា (Academic Information)">
                        <template #extra><book-outlined /></template>
                        <a-row :gutter="16">
                          <a-col :xs="24" :md="12">
                            <a-form-item label="ឆ្នាំសិក្សា">
                              <a-select
                                v-model:value="regForm.academic_year_id"
                                placeholder="ជ្រើសរើសឆ្នាំសិក្សា"
                                size="large"
                                @change="handleDependencyChange"
                              >
                                <a-select-option v-for="ay in academicYears" :key="ay.id" :value="ay.id">
                                  {{ ay.name }}
                                </a-select-option>
                              </a-select>
                            </a-form-item>
                          </a-col>
                          <a-col :xs="24" :md="12">
                            <a-form-item label="ជំនាញ">
                              <a-select
                                v-model:value="regForm.major_degree_level_id"
                                placeholder="ជ្រើសរើសជំនាញ"
                                size="large"
                                show-search
                                @change="handleDependencyChange"
                              >
                                <a-select-option v-for="mdl in majorDegreeLevels" :key="mdl.id" :value="mdl.id">
                                  {{ mdl.major?.name }} - {{ mdl.degree_level?.name }}
                                </a-select-option>
                              </a-select>
                            </a-form-item>
                          </a-col>
                          <a-col :span="24">
                            <a-form-item label="ឆ្នាំទី">
                              <a-radio-group v-model:value="regForm.year_level" button-style="solid" size="large" @change="handleDependencyChange">
                                <a-radio-button :value="1">ឆ្នាំទី ១</a-radio-button>
                                <a-radio-button :value="2">ឆ្នាំទី ២</a-radio-button>
                                <a-radio-button :value="3">ឆ្នាំទី ៣</a-radio-button>
                                <a-radio-button :value="4">ឆ្នាំទី ៤</a-radio-button>
                              </a-radio-group>
                            </a-form-item>
                          </a-col>
                        </a-row>

                        <!-- បង្ហាញអាហារូបករណ៍ -->
                        <a-alert v-if="activeScholarship" type="success" show-icon>
                          <template #message>អាហារូបករណ៍៖ {{ activeScholarship.scholarship?.name }}</template>
                          <template #description>បញ្ចុះតម្លៃចំនួន {{ activeScholarship.scholarship?.discount_percent }}% ជូនដោយស្វ័យប្រវត្តិ។</template>
                        </a-alert>
                      </a-card>

                      <!-- កាតជ្រើសរើសការបង់ប្រាក់ -->
                      <a-card title="របៀបបង់ប្រាក់ (Payment Selection)">
                        <template #extra><credit-card-outlined /></template>
                        <a-form-item>
                          <a-radio-group v-model:value="regForm.pay_now" button-style="solid" size="large">
                            <a-radio-button :value="true">បង់ប្រាក់ឥឡូវនេះ (Pay Now)</a-radio-button>
                            <a-radio-button :value="false">បង់តាមក្រោយ (Pay Later)</a-radio-button>
                          </a-radio-group>
                        </a-form-item>

                        <div v-if="regForm.pay_now">
                          <a-divider orientation="left">ព័ត៌មានប្រតិបត្តិការ</a-divider>
                          <a-row :gutter="16">
                            <a-col :xs="24" :md="12">
                              <a-form-item label="វិធីសាស្ត្របង់ប្រាក់">
                                <a-select v-model:value="regForm.payment_method" size="large">
                                  <a-select-option v-for="pm in paymentMethods" :key="pm.id" :value="pm.name">
                                    {{ pm.name }}
                                  </a-select-option>
                                </a-select>
                              </a-form-item>
                            </a-col>
                            <a-col :xs="24" :md="12">
                              <a-form-item label="លេខយោង">
                                <a-input v-model:value="regForm.transaction_ref" placeholder="Reference Number" size="large" />
                              </a-form-item>
                            </a-col>
                            <a-col :span="24">
                              <a-form-item label="រូបភាពវិក្កយបត្រ">
                                <a-upload list-type="picture-card" :max-count="1" :before-upload="beforeUpload">
                                  <plus-outlined />
                                  <div>Upload</div>
                                </a-upload>
                              </a-form-item>
                            </a-col>
                          </a-row>
                        </div>
                      </a-card>
                    </a-space>
                  </a-col>

                  <!-- ផ្នែកខាងស្តាំ: សេចក្តីសង្ខេបតម្លៃ -->
                  <a-col :xs="24" :lg="9">
                    <a-card title="សេចក្តីសង្ខេបតម្លៃ">
                      <template #extra><dollar-outlined /></template>
                      
                      <!-- ប្រើ Descriptions សម្រាប់បង្ហាញតម្លៃឱ្យមានរបៀប -->
                      <a-descriptions :column="1" bordered size="small">
                        <a-descriptions-item label="តម្លៃសិក្សាគោល">
                          <a-typography-text strong>${{ regForm.base_fee?.toLocaleString() }}</a-typography-text>
                        </a-descriptions-item>
                        <a-descriptions-item v-if="activeScholarship" label="បញ្ចុះតម្លៃ">
                          <a-typography-text type="success">-{{ regForm.scholarship_percentage }}%</a-typography-text>
                        </a-descriptions-item>
                        <a-descriptions-item v-if="regForm.admin_fee > 0" label="ថ្លៃរដ្ឋបាល">
                          <a-typography-text type="warning">+${{ regForm.admin_fee }}</a-typography-text>
                        </a-descriptions-item>
                        <a-descriptions-item label="តម្លៃសរុប">
                          <a-typography-title :level="3" type="primary" :style="{ margin: 0 }">
                            ${{ regForm.final_fee?.toLocaleString() }}
                          </a-typography-title>
                        </a-descriptions-item>
                      </a-descriptions>

                      <a-divider />

                      <Btn 
                        type="primary" 
                        size="large" 
                        @click="submitAll" 
                        :loading="loading" 
                        :disabled="!regForm.academic_year_id || !regForm.major_degree_level_id"
                        class="!w-full !py-6"
                        :text="regForm.pay_now ? 'ចុះឈ្មោះ និងបង់ប្រាក់' : 'រក្សាទុកការចុះឈ្មោះ'"
                      />
                    </a-card>
                  </a-col>
                </a-row>
              </a-form>
            </a-tab-pane>


            <!-- ផ្នែកប្រវត្តិចុះឈ្មោះ -->
            <a-tab-pane key="history">
              <template #tab>
                <history-outlined /> ប្រវត្តិចុះឈ្មោះ
              </template>
                <StudentSelfRegistrationHistoryStep 
                  :history="registrationHistory" 
                  @open-payment="handleOpenPayment"
                />
            </a-tab-pane>



          </a-tabs>
        </a-space>

    <!-- Modal សម្រាប់បង់ប្រាក់ -->
    <RegistrationPaymentModal 
      v-model:open="paymentModalVisible"
      :registration="selectedRegForPayment"
      :form="paymentForm"
      :payment-methods="paymentMethods"
      :loading="loadingPay"
      :wallet-balance="walletBalance"
      @submit="submitPayment"
    />
</template>

<script setup>
import { ref, reactive, onMounted, computed } from 'vue'
import { message } from 'ant-design-vue'
import axios from 'axios'
import { 
  GiftOutlined, PlusOutlined, WalletOutlined, CreditCardOutlined, 
  HistoryOutlined, DollarOutlined, StarFilled, BookOutlined 
} from '@ant-design/icons-vue'
import StudentSelfRegistrationHistoryStep from './StudentSelfRegistrationHistoryStep.vue'
import RegistrationPaymentModal from '../Educational/Student/components/Registration/RegistrationPaymentModal.vue'
import Btn from '@/Pages/components/buttons/Btn.vue'

const props = defineProps({
  studentId: { type: Number, required: true },
  scholarships: { type: Array, default: () => [] },
  initialTab: { type: String, default: 'new' },
  walletBalance: { type: Number, default: 0 }
})
const emit = defineEmits(['success'])

const activeTab = ref(props.initialTab)
const loading = ref(false)
const academicYears = ref([])
const majorDegreeLevels = ref([])
const paymentMethods = ref([])
const registrationHistory = ref([])
const paymentModalVisible = ref(false)
const loadingPay = ref(false)
const selectedRegForPayment = ref(null)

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

const paymentForm = reactive({ amount_paid: null, payment_method: 'Cash', transaction_ref: '', remarks: '', receipt_image: null })

const activeScholarship = computed(() => {
  if (!regForm.major_degree_level_id) return null
  return props.scholarships.find(s => s.status === 'active' && (!s.major_degree_level_id || s.major_degree_level_id === regForm.major_degree_level_id))
})

onMounted(async () => {
  fetchHistory()
  try {
    const res = await axios.get('/educational/api/registration-dependencies')
    academicYears.value = res.data.academic_years
    majorDegreeLevels.value = res.data.major_degree_levels
    paymentMethods.value = res.data.payment_methods
  } catch (e) {
    message.error('មានបញ្ហាទាញយកទិន្នន័យ')
  }
})

const fetchHistory = async () => {
  try {
    const res = await axios.get('/educational/api/registrations', { params: { student_id: props.studentId } })
    registrationHistory.value = res.data.data
  } catch (e) { console.error(e) }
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
    if(res.data?.success) {
      regForm.base_fee = Number(res.data.fee)
      regForm.scholarship_percentage = activeScholarship.value ? Number(activeScholarship.value.scholarship?.discount_percent || 0) : 0
      regForm.admin_fee = activeScholarship.value ? Number(activeScholarship.value.scholarship?.admin_fee || 0) : 0
      const discount = regForm.base_fee * (regForm.scholarship_percentage / 100)
      regForm.final_fee = Math.max(0, regForm.base_fee - discount) + Number(regForm.admin_fee || 0)
    }
  } catch(e) { console.error(e) }
}

const beforeUpload = (file) => {
  regForm.receipt_image = file
  return false
}

const submitAll = async () => {
  loading.value = true
  try {
    const regRes = await axios.post('/educational/student-registration', { ...regForm, student_id: props.studentId })
    if(regForm.pay_now && regForm.final_fee > 0) {
      const fd = new FormData()
      fd.append('registration_id', regRes.data.data.id)
      fd.append('amount_paid', regForm.final_fee)
      fd.append('payment_method', regForm.payment_method)
      if(regForm.receipt_image) fd.append('receipt_image', regForm.receipt_image)
      await axios.post('/educational/student-payment', fd)
    }
    message.success('ជោគជ័យ');
    fetchHistory();
    activeTab.value = 'history';
  } catch (e) {
    message.error(e.response?.data?.message || 'បរាជ័យ');
  } finally {
    loading.value = false
  }
}

const handleOpenPayment = (record) => {
  selectedRegForPayment.value = record
  paymentForm.amount_paid = record.balance
  paymentModalVisible.value = true
}

const submitPayment = async () => {
  loadingPay.value = true
  try {
    const fd = new FormData()
    fd.append('registration_id', selectedRegForPayment.value.id)
    fd.append('amount_paid', paymentForm.amount_paid)
    fd.append('payment_method', paymentForm.payment_method)
    await axios.post('/educational/student-payment', fd)
    message.success('បង់ប្រាក់ជោគជ័យ');
    paymentModalVisible.value = false;
    fetchHistory();
  } catch (e) { message.error(e.response?.data?.message || 'បរាជ័យ'); } finally { loadingPay.value = false }
}
</script>





