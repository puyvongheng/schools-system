<template>
          <a-card     v-for="record in history" :bordered="true" class="mb-4">
            <a-row :gutter="[24, 16]" align="middle">
              
              <!-- Major & Academic Year -->
              <a-col :xs="24" :md="14" :lg="16">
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
              <a-col :xs="12" :md="6" :lg="4">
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

              <!-- Actions -->
              <a-col :xs="12" :md="4" :lg="4" class="text-right">
                  <a-space :size="8" wrap>
                    <a-tooltip title="មើលលម្អិត">
                      <Btn @click="showDetail(record)" text="មើលលម្អិត" />
                    </a-tooltip>
                    <a-tooltip title="ទាញយកពាក្យសុំ">
                      <Btn @click="downloadPdf(record)" :icon-name="PrinterOutlined" text="ទាញយកពាក្យ" />
                    </a-tooltip>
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
        <div class="modal-header flex justify-between items-center border-b pb-2">
          <a-typography-title :level="4" style="margin: 0">ព័ត៌មានលម្អិត</a-typography-title>
          <Btn @click="detailVisible = false" :icon-name="CloseOutlined" class="!border-none !shadow-none !bg-transparent !text-slate-400" />
        </div>
        
        <a-descriptions :column="1" bordered size="small" class="mt-4">
          <a-descriptions-item label="ជំនាញ">{{ selectedReg.major_degree_level?.major?.name }}</a-descriptions-item>
          <a-descriptions-item label="ឆ្នាំសិក្សា">{{ selectedReg.academic_year?.name }}</a-descriptions-item>
          <a-descriptions-item label="កម្រិតឆ្នាំ">ឆ្នាំទី {{ selectedReg.year_level }}</a-descriptions-item>
        </a-descriptions>
      </div>
    </a-modal>
</template>

<script setup>
import { ref } from 'vue'
import { 
  BankOutlined, PrinterOutlined, CloseOutlined 
} from '@ant-design/icons-vue'
import Btn from '@/Pages/components/buttons/Btn.vue'

const props = defineProps({
  history: { type: Array, default: () => [] }
})

const detailVisible = ref(false)
const selectedReg = ref(null)

const showDetail = (record) => {
  selectedReg.value = record
  detailVisible.value = true
}

const getStatusColor = (status) => {
  switch (status) {
    case 'registered': return 'success'
    case 'pending': return 'warning'
    default: return 'processing'
  }
}

const downloadPdf = (record) => {
  window.open(`/educational/registration/${record.id}/pdf`, '_blank')
}
</script>
