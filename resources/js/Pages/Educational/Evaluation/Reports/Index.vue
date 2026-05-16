<script setup>
import { ref, reactive, computed } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import dayjs from 'dayjs'

import PageHeader from '@/Pages/components/PageHeader.vue'
import AvatarTable from '@/Pages/components/AvatarTable.vue'
import Btn from '@/Pages/components/buttons/Btn.vue'

import {
  UserOutlined,
  ClockCircleOutlined,
  EnvironmentOutlined,
  DownloadOutlined,
  FileExcelOutlined,
  FileTextOutlined,
  FilePdfOutlined,
  PlusOutlined,
  EyeOutlined,
  DeleteOutlined,
  InboxOutlined,
  FilterOutlined,
  MessageOutlined,
  CheckCircleOutlined,
  WarningOutlined,
  InfoCircleOutlined
} from '@ant-design/icons-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
  reports: Object,
  filters: Object
})

const filterData = reactive({
  status: props.filters.status || ''
})

const modalVisible = ref(false)
const createModalVisible = ref(false)
const selectedReport = ref(null)

const statusForm = useForm({
  status: '',
  resolution_note: ''
})

const createForm = useForm({
  title: '',
  description: '',
  category: 'general',
  priority: 'medium'
})

const openCreateModal = () => {
  createForm.reset()
  createModalVisible.value = true
}

const submitCreateReport = () => {
  createForm.post(route('evaluation.reports.store'), {
    onSuccess: () => {
      message.success('បន្ថែមរបាយការណ៍ជោគជ័យ')
      createModalVisible.value = false
    }
  })
}

const columns = [
  { title: 'អ្នករាយការណ៍', key: 'user', width: 220 },
  { title: 'ចំណងជើង', dataIndex: 'title', key: 'title' },
  { title: 'ប្រភេទ', key: 'category', width: 120 },
  { title: 'អាទិភាព', key: 'priority', width: 100 },
  { title: 'ស្ថានភាព', key: 'status', width: 140 },
  { title: 'សកម្មភាព', key: 'action', width: 120, align: 'center' }
]

const pagination = computed(() => ({
  total: props.reports.total,
  current: props.reports.current_page,
  pageSize: props.reports.per_page,
  showSizeChanger: false
}))

const handleTableChange = pag => {
  router.get(route('evaluation.issues.index'), { ...filterData, page: pag.current }, { preserveState: true })
}

const handleFilter = () => {
  router.get(route('evaluation.issues.index'), filterData, { preserveState: true })
}

const handleExport = format => {
  window.open(route('evaluation.issues.export', { ...filterData, format }), '_blank')
}

const openModal = report => {
  selectedReport.value = report
  statusForm.status = report.status
  statusForm.resolution_note = report.resolution_note || ''
  modalVisible.value = true
}

const updateStatus = () => {
  statusForm.patch(route('evaluation.issues.update-status', selectedReport.value.id), {
    onSuccess: () => {
      message.success('ស្ថានភាពត្រូវបានធ្វើបច្ចុប្បន្នភាព')
      modalVisible.value = false
    }
  })
}

const deleteReport = id => {
  router.delete(route('evaluation.issues.destroy', id), {
    onSuccess: () => message.success('បានលុបដោយជោគជ័យ')
  })
}

const getCategoryColor = cat => {
  const colors = { facility: 'orange', academic: 'blue', teacher: 'purple', general: 'cyan' }
  return colors[cat] || 'default'
}

const getPriorityColor = prio => {
  const colors = { low: 'success', medium: 'warning', high: 'error' }
  return colors[prio] || 'default'
}

const getStatusBadge = status => {
  const badges = { pending: 'warning', received: 'processing', processing: 'processing', completed: 'success', rejected: 'error' }
  return badges[status] || 'default'
}

const getStatusText = status => {
  const texts = { pending: 'រង់ចាំ', received: 'បានទទួល', processing: 'កំពុងដោះស្រាយ', completed: 'រួចរាល់', rejected: 'បដិសេធ' }
  return texts[status] || status
}
</script>

<template>
  <a-space
    direction="vertical"
    :size="24"
    class="w-full"
  >

    <!-- Header -->
    <PageHeader
      title="ប្រអប់មតិ និងការរាយការណ៍ (Reports & Suggestion Box)"
    >
      <template #title>
        <a-space align="center">
          <a-avatar
            :size="48"
            shape="square"
          >
            <template #icon>
              <InboxOutlined />
            </template>
          </a-avatar>
          <a-typography-title
            :level="4"
            class="m-0"
          >
            ប្រអប់មតិ និងការរាយការណ៍
          </a-typography-title>
        </a-space>
      </template>

      <template #extra>
        <a-space wrap>
          <a-dropdown>
            <a-button>
              <template #icon><DownloadOutlined /></template>
              Export
            </a-button>
            <template #overlay>
              <a-menu>
                <a-menu-item @click="handleExport('xlsx')">
                  <FileExcelOutlined /> Excel (.xlsx)
                </a-menu-item>
                <a-menu-item @click="handleExport('csv')">
                  <FileTextOutlined /> CSV (.csv)
                </a-menu-item>
                <a-menu-item @click="handleExport('pdf')">
                  <FilePdfOutlined /> PDF (.pdf)
                </a-menu-item>
              </a-menu>
            </template>
          </a-dropdown>

          <Btn
            @click="openCreateModal"
            gradient="primary"
            :icon-name="PlusOutlined"
            text="បន្ថែមរបាយការណ៍"
          />
        </a-space>
      </template>
    </PageHeader>

    <!-- Filter Card -->
    <a-card :bordered="false">
      <div class="flex items-center justify-between flex-wrap gap-4">
        <a-space>
          <FilterOutlined class="opacity-50" />
          <a-typography-text strong>ស្ថានភាព (Status):</a-typography-text>
          <a-radio-group
            v-model:value="filterData.status"
            button-style="solid"
            @change="handleFilter"
          >
            <a-radio-button value="">ទាំងអស់</a-radio-button>
            <a-radio-button value="pending">Pending</a-radio-button>
            <a-radio-button value="processing">Processing</a-radio-button>
            <a-radio-button value="completed">Completed</a-radio-button>
          </a-radio-group>
        </a-space>

        <a-typography-text type="secondary" class="text-xs">
          Total: {{ reports.total }} reports found
        </a-typography-text>
      </div>
    </a-card>

    <!-- Reports Table -->
    <a-card :bordered="false">
      <a-table
        :columns="columns"
        :data-source="reports.data"
        :pagination="pagination"
        row-key="id"
        @change="handleTableChange"
      >
        <template #bodyCell="{ column, record }">
          <!-- User -->
          <template v-if="column.key === 'user'">
            <div
              v-if="record.user"
              class="flex items-center gap-3"
            >
              <AvatarTable
                :avatar="record.user.user_information?.avatar"
                :first-name="record.user.user_information?.full_name"
                :size="32"
              />
              <div class="flex flex-col">
                <a-typography-text strong class="text-xs">{{ record.user.user_information?.full_name }}</a-typography-text>
                <a-typography-text type="secondary" class="text-[10px]">ID: {{ record.user.id }}</a-typography-text>
              </div>
            </div>
            <a-tag
              v-else
              color="default"
              class="rounded-full"
            >Anonymous</a-tag>
          </template>

          <!-- Category -->
          <template v-else-if="column.key === 'category'">
            <a-tag
              :color="getCategoryColor(record.category)"
              class="rounded-full uppercase text-[9px] font-bold px-3"
            >
              {{ record.category }}
            </a-tag>
          </template>

          <!-- Priority -->
          <template v-else-if="column.key === 'priority'">
            <a-tag
              :color="getPriorityColor(record.priority)"
              class="rounded-full uppercase text-[9px] font-bold px-3"
            >
              {{ record.priority }}
            </a-tag>
          </template>

          <!-- Status -->
          <template v-else-if="column.key === 'status'">
            <a-badge
              :status="getStatusBadge(record.status)"
              :text="getStatusText(record.status)"
              class="premium-badge"
            />
          </template>

          <!-- Action -->
          <template v-else-if="column.key === 'action'">
            <a-space>
              <a-button
                type="text"
                @click="openModal(record)"
              >
                <template #icon><EyeOutlined class="text-primary" /></template>
              </a-button>
              <a-popconfirm
                title="តើអ្នកប្រាកដជាចង់លុបមែនទេ?"
                ok-text="លុប"
                cancel-text="បោះបង់"
                @confirm="deleteReport(record.id)"
              >
                <a-button
                  type="text"
                  danger
                >
                  <template #icon><DeleteOutlined /></template>
                </a-button>
              </a-popconfirm>
            </a-space>
          </template>
        </template>
      </a-table>
    </a-card>

    <!-- Status Update Modal -->
    <a-modal
      v-model:open="modalVisible"
      :title="null"
      :footer="null"
      width="650px"
      centered
    >
      <div
        v-if="selectedReport"
        class="modal-wrapper"
      >
        <div class="report-detail-header">
          <div class="flex items-center gap-4 mb-6">
            <div class="icon-box"><MessageOutlined /></div>
            <div>
              <a-typography-title :level="4" class="m-0">{{ selectedReport.title }}</a-typography-title>
              <a-space class="text-[10px] opacity-50" :size="16">
                <span><UserOutlined /> {{ selectedReport.user?.user_information?.full_name || 'អនាមិក' }}</span>
                <span><ClockCircleOutlined /> {{ dayjs(selectedReport.created_at).format('DD-MM-YYYY HH:mm') }}</span>
              </a-space>
            </div>
          </div>
          
          <div class="description-box">
            {{ selectedReport.description }}
          </div>

          <div class="mt-4 flex items-center gap-2 text-[10px] opacity-40">
            <EnvironmentOutlined /> IP Address: {{ selectedReport.ip_address }}
          </div>
        </div>

        <a-divider />

        <a-form layout="vertical" class="mt-6">
          <a-form-item label="ស្ថានភាពថ្មី (Update Status)">
            <a-select
              v-model:value="statusForm.status"
              size="large"
            >
              <a-select-option value="pending">Pending</a-select-option>
              <a-select-option value="received">Received</a-select-option>
              <a-select-option value="processing">Processing</a-select-option>
              <a-select-option value="completed">Completed</a-select-option>
              <a-select-option value="rejected">Rejected</a-select-option>
            </a-select>
          </a-form-item>
          
          <a-form-item label="កំណត់ចំណាំ/ដំណោះស្រាយ (Resolution Note)">
            <a-textarea
              v-model:value="statusForm.resolution_note"
              placeholder="Describe the action taken or reasoning..."
              :rows="4"
            />
          </a-form-item>

          <div class="flex justify-end gap-3 mt-8">
            <a-button @click="modalVisible = false">បោះបង់</a-button>
            <Btn
              @click="updateStatus"
              gradient="primary"
              text="ធ្វើបច្ចុប្បន្នភាព"
              :loading="statusForm.processing"
            />
          </div>
        </a-form>
      </div>
    </a-modal>

    <!-- Create Report Modal -->
    <a-modal
      v-model:open="createModalVisible"
      title="បន្ថែមរបាយការណ៍ថ្មី"
      @ok="submitCreateReport"
      :confirm-loading="createForm.processing"
      centered
      width="600px"
    >
      <a-form
        layout="vertical"
        class="pt-4"
      >
        <a-form-item
          label="ប្រធានបទ (Title)"
          required
          :validate-status="createForm.errors.title ? 'error' : ''"
          :help="createForm.errors.title"
        >
          <a-input
            v-model:value="createForm.title"
            placeholder="បញ្ចូលចំណងជើង..."
            size="large"
          />
        </a-form-item>

        <a-row :gutter="24">
          <a-col :span="12">
            <a-form-item
              label="ប្រភេទ (Category)"
              required
            >
              <a-select
                v-model:value="createForm.category"
                size="large"
              >
                <a-select-option value="facility">សម្ភារៈបរិក្ខារ</a-select-option>
                <a-select-option value="academic">ការសិក្សា</a-select-option>
                <a-select-option value="teacher">គ្រូបង្រៀន</a-select-option>
                <a-select-option value="general">ទូទៅ</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
          <a-col :span="12">
            <a-form-item
              label="អាទិភាព (Priority)"
              required
            >
              <a-select
                v-model:value="createForm.priority"
                size="large"
              >
                <a-select-option value="low">ទាប (Low)</a-select-option>
                <a-select-option value="medium">មធ្យម (Medium)</a-select-option>
                <a-select-option value="high">ខ្ពស់ (High)</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
        </a-row>

        <a-form-item
          label="ការរៀបរាប់ (Description)"
          required
          :validate-status="createForm.errors.description ? 'error' : ''"
          :help="createForm.errors.description"
        >
          <a-textarea
            v-model:value="createForm.description"
            placeholder="រៀបរាប់អំពីបញ្ហា..."
            :rows="5"
          />
        </a-form-item>
      </a-form>
    </a-modal>

  </a-space>
</template>

<style scoped>
:deep(.ant-card) {
  border-radius: 24px;
}

:deep(.ant-table-thead > tr > th) {
  background: transparent !important;
  font-size: 11px;
  text-transform: uppercase;
  color: #94a3b8;
}

:deep(.ant-radio-button-wrapper) {
  border-radius: 10px !important;
  margin: 0 4px;
  border: 1px solid transparent !important;
  box-shadow: none !important;
}

:deep(.ant-radio-button-wrapper:first-child) {
  border-radius: 10px !important;
}

:deep(.ant-radio-button-wrapper-checked) {
  background: v-bind('token.colorPrimary') !important;
  color: white !important;
}

.premium-badge :deep(.ant-badge-status-text) {
  font-size: 11px;
  font-weight: 700;
  color: #64748b;
}

.modal-wrapper {
  padding: 1rem;
}

.report-detail-header {
  padding: 1.5rem;
  background: rgba(0, 0, 0, 0.02);
  border-radius: 24px;
}

.icon-box {
  width: 3rem;
  height: 3rem;
  border-radius: 16px;
  background: v-bind('token.colorPrimary + "10"');
  color: v-bind('token.colorPrimary');
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.25rem;
}

.description-box {
  font-size: 0.9rem;
  color: #475569;
  line-height: 1.6;
  white-space: pre-wrap;
  padding: 1rem;
  background: white;
  border-radius: 16px;
  border: 1px solid #f1f5f9;
}

.dark .report-detail-header { background: rgba(255, 255, 255, 0.05); }
.dark .description-box { background: rgba(0, 0, 0, 0.2); border-color: rgba(255, 255, 255, 0.05); color: #94a3b8; }
</style>
