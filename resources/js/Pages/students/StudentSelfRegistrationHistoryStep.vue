<template>
      
      <!-- Header with Responsive Layout -->
 

   
          <a-card     v-for="record in history":bordered="true" >
            <a-row :gutter="[24, 16]" align="middle">
              
              <!-- Major & Academic Year -->
              <a-col :xs="24" :md="10" :lg="9">
                <a-space size="middle" align="start">
                  <div class="card-icon-wrapper">
                    <BankOutlined />
                  </div>
                  <div class="info-content">
                    <a-typography-text strong class="major-name">
                      {{ record.major_degree_level?.major?.name }}
                    </a-typography-text>
                    <div class="meta-row">
                      <a-typography-text class="academic-year-text">
                        {{ record.academic_year?.name }}
                      </a-typography-text>
                      <a-divider type="vertical" />
                      <a-typography-text type="danger" strong>
                        ឆ្នាំទី {{ record.year_level }}
                      </a-typography-text>
                    </div>
                  </div>
                </a-space>
              </a-col>

              <!-- Status & Classes -->
              <a-col :xs="12" :md="6">
                <div class="status-section">
                  <a-tag :color="getStatusColor(record.status)" class="premium-status-tag">
                    {{ record.status?.replace('_', ' ').toUpperCase() }}
                  </a-tag>
                  <div class="curriculum-badges" v-if="record.enrollments?.length">
                    <a-space wrap :size="4">
                      <a-badge 
                        v-for="en in record.enrollments" 
                        :key="en.id" 
                        :count="en.curriculum?.name" 
                        class="mini-badge"
                      />
                    </a-space>
                  </div>
                </div>
              </a-col>

              <!-- Balance -->
              <a-col :xs="12" :md="4" :lg="5">
                <a-statistic 
                  title="សមតុល្យជំពាក់" 
                  :value="record.balance" 
                  :precision="2"
                  prefix="$"
                  class="balance-statistic"
                  :value-style="{ color: record.balance > 0 ? '#ff4d4f' : '#52c41a', fontWeight: '900' }"
                />
              </a-col>

              <!-- Actions -->
              <a-col :xs="24" :md="4">
                  <a-space :size="8" wrap>
                    <a-tooltip title="មើលលម្អិត">
                      <a-button @click="showDetail(record)">
                        មើលលម្អិត
                      </a-button>
                    </a-tooltip>
                    <a-tooltip title="ទាញយកពាក្យសុំ">
                      <a-button @click="downloadPdf(record)">
                        <template #icon><PrinterOutlined /></template>
                        ទាញយកពាក្យ
                      </a-button>
                    </a-tooltip>
                    <a-tooltip title="ប្រវត្តិបង់ប្រាក់">
                      <a-button @click="showPaymentHistory(record)">
                        ប្រវត្តិបង់ប្រាក់
                      </a-button>
                    </a-tooltip>
                    <a-button 
                      v-if="record.balance > 0" 
                      type="primary" 
                      shape="round" 
                      class="quick-pay-btn"
                      @click="$emit('open-payment', record)"
                    >
                      បង់ប្រាក់
                    </a-button>
                  </a-space>
              </a-col>
            </a-row>
          </a-card>
   
      <!-- Empty State -->
      <div v-if="!history?.length" class="empty-state-container">
        <a-card :bordered="false" class="empty-card">
          <a-empty description="មិនទាន់មានទិន្នន័យនៃការចុះឈ្មោះនៅឡើយទេ" />
        </a-card>
      </div>


    <!-- Registration Detail Modal -->
    <a-modal 
      v-model:open="detailVisible" 
      centered 
      :footer="null" 
      :width="420"
      class="premium-detail-modal"
    >
      <div v-if="selectedReg" class="modal-inner">
        <div class="modal-header">
          <a-typography-title :level="4" style="margin: 0">ព័ត៌មានលម្អិត</a-typography-title>
          <a-button type="text" shape="circle" @click="detailVisible = false">
            <template #icon><CloseOutlined /></template>
          </a-button>
        </div>
        
        <a-descriptions :column="1" bordered size="small" class="mt-4">
          <a-descriptions-item label="ជំនាញ">{{ selectedReg.major_degree_level?.major?.name }}</a-descriptions-item>
          <a-descriptions-item label="ឆ្នាំសិក្សា">{{ selectedReg.academic_year?.name }}</a-descriptions-item>
          <a-descriptions-item label="កម្រិតឆ្នាំ">ឆ្នាំទី {{ selectedReg.year_level }}</a-descriptions-item>
        </a-descriptions>

        <div class="pricing-summary">
          <div class="price-row">
            <span>តម្លៃសិក្សាសរុប</span>
            <span class="original-price">{{ formatCurrency(selectedReg.total_fee) }}</span>
          </div>
          <div v-if="selectedReg.scholarship_percentage > 0" class="price-row scholarship">
            <span>អាហារូបករណ៍ ({{ selectedReg.scholarship_percentage }}%)</span>
            <span class="discount-text">-{{ formatCurrency((selectedReg.total_fee * selectedReg.scholarship_percentage) / 100) }}</span>
          </div>
          <a-divider dashed style="margin: 12px 0" />
          <div class="price-row final-total">
            <span class="label">តម្លៃត្រូវបង់ស្អាត</span>
            <span class="value">{{ formatCurrency(selectedReg.final_fee) }}</span>
          </div>
        </div>
      </div>
    </a-modal>

    <!-- Payment History Modal -->
    <a-modal 
      v-model:open="historyVisible" 
      title="ប្រវត្តិនៃការបង់ប្រាក់ទាំងអស់"
      :footer="null" 
      :width="900"
      class="payment-history-modal"
    >
      <div v-if="selectedReg" class="history-table-wrapper">
        <a-table 
          :columns="paymentColumns" 
          :data-source="selectedReg.payments" 
          :pagination="false"
          size="middle"
          row-key="id"
          :scroll="{ x: 700 }"
        >
          <template #bodyCell="{ column, record }">
            <template v-if="column.key === 'amount'">
              <a-typography-text strong>{{ formatCurrency(record.amount_paid) }}</a-typography-text>
            </template>
            <template v-if="column.key === 'receipt'">
              <a-image 
                v-if="record.receipt_image" 
                :width="40" 
                :src="`/storage/${record.receipt_image}`" 
                class="receipt-thumb"
              />
              <a-typography-text type="secondary" v-else>N/A</a-typography-text>
            </template>
            <template v-if="column.key === 'verify'">
              <a-tag :color="record.verify_status === 'verified' ? 'success' : 'warning'">
                {{ record.verify_status === 'verified' ? 'ជោគជ័យ' : 'រង់ចាំពិនិត្យ' }}
              </a-tag>
            </template>
            <template v-if="column.key === 'action'">
              <a-button type="link" size="small" @click="printInvoice(record.id)">
                <template #icon><PrinterOutlined /></template> បោះពុម្ព
              </a-button>
            </template>
          </template>
        </a-table>
      </div>
    </a-modal>
</template>

<script setup>
import { ref } from 'vue'
import { 
  BankOutlined, HistoryOutlined, PrinterOutlined, 
  EyeOutlined, ReloadOutlined, CloseOutlined 
} from '@ant-design/icons-vue'

const props = defineProps({
  history: { type: Array, default: () => [] }
})

const emit = defineEmits(['open-payment'])

const detailVisible = ref(false)
const historyVisible = ref(false)
const selectedReg = ref(null)

const paymentColumns = [
  { title: 'កាលបរិច្ឆេទ', dataIndex: 'payment_date', key: 'date' },
  { title: 'ចំនួនទឹកប្រាក់', key: 'amount' },
  { title: 'វិធីសាស្ត្រ', dataIndex: 'payment_method' },
  { title: 'លេខយោង', dataIndex: 'transaction_ref' },
  { title: 'វិក្កយបត្រ', key: 'receipt' },
  { title: 'ស្ថានភាព', key: 'verify' },
  { title: 'សកម្មភាព', key: 'action', align: 'center' }
]

const showDetail = (record) => {
  selectedReg.value = record
  detailVisible.value = true
}

const showPaymentHistory = (record) => {
  selectedReg.value = record
  historyVisible.value = true
}

const getStatusColor = (status) => {
  switch (status) {
    case 'paid': return 'success'
    case 'partially_paid': return 'processing'
    default: return 'warning'
  }
}

const printInvoice = (paymentId) => {
  window.open(`/invoice/pdf?student_payment_id=${paymentId}`, '_blank')
}

const downloadPdf = (record) => {
  window.open(`/educational/registration/${record.id}/pdf`, '_blank')
}

const formatCurrency = (val) => {
  return new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD'
  }).format(val || 0)
}
</script>

