<template>
<a-form layout="vertical">
  <a-row :gutter="[12, 12]">
    
    <!-- Academic Year -->
    <a-col :xs="24" :sm="24" :md="12" :lg="8">
      <a-form-item label="Academic Year (ឆ្នាំសិក្សា)">
        <a-select
          v-model:value="modelValue.academic_year_id"
          placeholder="ជ្រើសរើស"
          @change="$emit('change-fee')"
        >
          <a-select-option
            v-for="ay in academicYears"
            :key="ay.id"
            :value="ay.id"
          >
            {{ ay.name }}
          </a-select-option>
        </a-select>
      </a-form-item>
    </a-col>

    <!-- Program -->
    <a-col :xs="24" :sm="24" :md="12" :lg="8">
      <a-form-item label="Program (ជំនាញ + កម្រិត)">
        <a-select
          v-model:value="modelValue.major_degree_level_id"
          placeholder="ជ្រើសរើស"
          @change="$emit('change-fee')"
          show-search
        >
          <a-select-option
            v-for="mdl in majorDegreeLevels"
            :key="mdl.id"
            :value="mdl.id"
          >
            {{ mdl.major?.name }} - {{ mdl.degree_level?.name }}
          </a-select-option>
        </a-select>
      </a-form-item>
    </a-col>

    <!-- Year Level -->
    <a-col :xs="24" :sm="24" :md="12" :lg="8">
      <a-form-item label="Year Level (ឆ្នាំទី)">
        <a-input-number
          v-model:value="modelValue.year_level"
          :min="1"
          style="width: 100%"
          @change="$emit('change-fee')"
        />
      </a-form-item>
    </a-col>

    <!-- Scholarship Alert -->
    <a-col :xs="24" v-if="activeScholarship">
      <a-alert
        type="success"
        show-icon
        style="border: 1px dashed #52c41a"
      >
        <template #icon><GiftOutlined /></template>

        <template #message>
          <span class="font-bold text-green-700">
            សិស្សមានអាហារូបករណ៍៖ {{ activeScholarship.scholarship?.name }}
          </span>
        </template>

        <template #description>
          បញ្ចុះតម្លៃចំនួន
          <span class="font-bold">
            {{ activeScholarship.scholarship?.discount_percent }}%
          </span>
          ជូននិស្សិតដោយស្វ័យប្រវត្តិ។
        </template>
      </a-alert>
    </a-col>

  </a-row>

            <a-divider style="margin: 12px 0" />

            <!-- Financial Calculation Preview -->
 <a-row :gutter="[12, 12]" align="bottom">
  
  <!-- Base Fee -->
  <a-col :xs="24" :sm="24" :md="12" :lg="8">
    <a-form-item>
      <template #label>
        <div class="flex items-center gap-2">
            <span>Base Fee ($)</span>
            <a-switch v-model:checked="modelValue.is_custom_fee" size="small" />
            <span class="text-xs text-gray-500">{{ modelValue.is_custom_fee ? 'Custom Input' : 'Default' }}</span>
        </div>
      </template>
      <a-input-number
        v-model:value="modelValue.base_fee"
        :disabled="!modelValue.is_custom_fee"
        style="width: 100%"
        @change="$emit('calculate-fee')"
      />
    </a-form-item>
  </a-col>

  <!-- Discount -->
  <a-col :xs="24" :sm="24" :md="12" :lg="8">
    <a-form-item label="Discount ($) / (%)">
      <a-input-group compact style="width: 100%">
        <a-input-number
          v-model:value="modelValue.scholarship_percentage"
          :min="0"
          :max="100"
          placeholder="%"
          style="width: 50%"
          @change="$emit('calculate-fee')"
        />
        <a-input-number
          v-model:value="modelValue.discount_amount"
          :min="0"
          placeholder="$"
          style="width: 50%"
          @change="$emit('calculate-fee')"
        />
      </a-input-group>
    </a-form-item>
  </a-col>

  <!-- Admin Fee -->
  <a-col :xs="24" :sm="24" :md="12" :lg="6" v-if="modelValue.admin_fee > 0">
    <a-form-item label="Admin Fee ($) (ថ្លៃរដ្ឋបាល)">
      <a-input-number
        v-model:value="modelValue.admin_fee"
        disabled
        style="width: 100%"
      />
    </a-form-item>
  </a-col>

  <!-- Final Fee -->
  <a-col :xs="24" :sm="24" :md="24" :lg="10">
    <a-form-item label="Final Fee ($) (ត្រូវបង់សរុប)">
      <a-input-number
        v-model:value="modelValue.final_fee"
        disabled
        style="width: 100%"
        size="large"
        class="final-fee-input"
      />
    </a-form-item>
  </a-col>

</a-row>


<!-- Calculation Summary Card -->
<div class="calculation-card mt-4 mb-4">
    <div class="card-header">
        <CalculatorOutlined />
        <span>គណនា តម្លៃ (Fee Calculation)</span>
    </div>
    <div class="card-body">
        <div class="summary-row">
            <span class="label">តម្លៃសិក្សាមូលដ្ឋាន (Base Fee):</span>
            <span class="value">${{ modelValue.base_fee?.toLocaleString() }}</span>
        </div>
        <div class="summary-row text-green-600" v-if="modelValue.scholarship_percentage > 0 || modelValue.discount_amount > 0">
            <span class="label">បញ្ចុះតម្លៃអាហារូបករណ៍ (Discount):</span>
            <span class="value">- ${{ ((modelValue.base_fee * (modelValue.scholarship_percentage / 100)) + (modelValue.discount_amount || 0)).toLocaleString() }}</span>
        </div>
        <div class="summary-row text-orange-600" v-if="modelValue.admin_fee > 0">
            <span class="label">ថ្លៃរដ្ឋបាល (Admin Fee):</span>
            <span class="value">+ ${{ modelValue.admin_fee?.toLocaleString() }}</span>
        </div>
        <a-divider style="margin: 8px 0; border-color: rgba(0,0,0,0.06)" />
        <div class="summary-row total">
            <span class="label">ត្រូវបង់សរុប (Total to Pay):</span>
            <span class="value">${{ modelValue.final_fee?.toLocaleString() }}</span>
        </div>
    </div>
</div>


            <a-divider style="margin: 12px 0" />
            
            <div class="flex items-center justify-between mb-4 p-3">
                <div class="flex items-center gap-2">
                    <DollarOutlined class="text-blue-600 font-bold" />
                    <span class="font-bold text-blue-800 text-sm">បង់ប្រាក់ភ្លាមៗ (Pay Immediately)</span>
                </div>
                <a-switch v-model:checked="modelValue.pay_now" checked-children="បាទ/ចាស" un-checked-children="ទេ" @change="onPayNowChange" />
            </div>

            <!-- Optional Quick Payment Fields -->
            <transition name="fade">
                <div v-if="modelValue.pay_now">
                  <a-row :gutter="[12, 12]">

  <!-- Amount Paid -->
  <a-col :xs="24" :sm="24" :md="12">
    <a-form-item label="ចំនួនទឹកប្រាក់បង់">
      <a-input-number
        v-model:value="modelValue.amount_paid"
        :min="0"
        style="width: 100%"
        placeholder="បញ្ចូលទឹកប្រាក់"
        size="large"
      />
    </a-form-item>
  </a-col>

  <!-- Payment Method -->
  <a-col :xs="24" :sm="24" :md="12">
    <a-form-item label="វិធីសាស្ត្របង់ប្រាក់">
      <a-select
        v-model:value="modelValue.payment_method_id"
        placeholder="ជ្រើសរើស"
        size="large"
        show-search
      >
        <a-select-option
          v-for="pm in paymentMethods"
          :key="pm.id"
          :value="pm.id"
        >
          {{ pm.name }} ({{ pm.account_info }})
        </a-select-option>
      </a-select>
    </a-form-item>
  </a-col>

  <!-- Reference -->
  <a-col :xs="24" :sm="24" :md="12">
    <a-form-item label="លេខយោង (Reference)">
      <a-input
        v-model:value="modelValue.transaction_ref"
        placeholder="ឧ. ABA-12345"
        size="large"
      />
    </a-form-item>
  </a-col>

  <!-- Receipt Upload -->
  <a-col :xs="24" :sm="24" :md="12">
    <a-form-item label="រូបភាពវិក្កយបត្រ (Receipt)">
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
    </a-form-item>
  </a-col>

</a-row>
                </div>
            </transition>

            <div class="text-right mt-2">
                <a-button type="primary" size="large" @click="$emit('submit')" :loading="loading" :disabled="!modelValue.academic_year_id || !modelValue.major_degree_level_id">
                    <template #icon><SaveOutlined v-if="!modelValue.pay_now"/><DollarOutlined v-else /></template>
                    {{ modelValue.pay_now ? 'ចុះឈ្មោះ និងបញ្ជាក់ការបង់ប្រាក់' : 'រក្សាទុកកិច្ចសន្យា' }}
                </a-button>
            </div>
        </a-form>
</template>

<script setup>
import { ref } from 'vue'
import { SaveOutlined, DollarOutlined, PlusOutlined, GiftOutlined, CalculatorOutlined } from '@ant-design/icons-vue'

const props = defineProps({
    modelValue: { type: Object, required: true },
    academicYears: { type: Array, default: () => [] },
    majorDegreeLevels: { type: Array, default: () => [] },
    paymentMethods: { type: Array, default: () => [] },
    loading: { type: Boolean, default: false },
    activeScholarship: { type: Object, default: null }
})

const emit = defineEmits(['submit', 'calculate-fee', 'change-fee', 'update:file'])

const fileList = ref([])

const handleFileChange = (info) => {
    fileList.value = info.fileList
    if(info.file.status === 'removed') {
        emit('update:file', null)
    }
}

const beforeUpload = (file) => {
    emit('update:file', file)
    return false // Prevent auto upload
}

const onPayNowChange = (val) => {
    if(val) {
        props.modelValue.amount_paid = props.modelValue.final_fee
    }
}

</script>

<style scoped>
.financial-step {
    position: relative;
}
.step-header {
    display: flex;
    align-items: center;
    gap: 12px;
}
.step-badge {
    width: 28px;
    height: 28px;
    background: #1890ff;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}
.fade-enter-active, .fade-leave-active {
    transition: opacity 0.5s, transform 0.5s;
}
.fade-enter-from, .fade-leave-to {
    opacity: 0;
    transform: translateY(-10px);
}

.calculation-card {
    border: 1px solid #bae7ff;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(24, 144, 255, 0.08);
}

.calculation-card .card-header {
    padding: 10px 16px;
    font-weight: bold;
    display: flex;
    align-items: center;
    gap: 8px;
    border-bottom: 1px solid #bae7ff;
}

.calculation-card .card-body {
    padding: 16px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
    font-size: 14px;
}

.summary-row.total {
    font-weight: 800;
    font-size: 18px;
    margin-top: 4px;
}

.final-fee-input :deep(input) {
    color: #1d4ed8 !important;
    font-weight: bold !important;
}
</style>






