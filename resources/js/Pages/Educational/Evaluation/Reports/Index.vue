<script setup>
import { ref, reactive, computed } from 'vue'
import { useI18n } from 'vue-i18n'
const { t } = useI18n()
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
      message.success(t('report_add_success'))
      createModalVisible.value = false
    }
  })
}

const columns = computed(() => [
  { title: t('reporter_label'), key: 'user', width: 220 },
  { title: t('title_label'), dataIndex: 'title', key: 'title' },
  { title: t('category_label'), key: 'category', width: 120 },
  { title: t('priority_label'), key: 'priority', width: 100 },
  { title: t('status'), key: 'status', width: 140 },
  { title: t('actions'), key: 'action', width: 120, align: 'center' }
])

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
      message.success(t('report_status_update_success'))
      modalVisible.value = false
    }
  })
}

const deleteReport = id => {
  router.delete(route('evaluation.issues.destroy', id), {
    onSuccess: () => message.success(t('delete_success_msg'))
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
  const texts = { 
    pending: t('status_pending'), 
    received: t('status_received'), 
    processing: t('status_processing'), 
    completed: t('status_completed'), 
    rejected: t('status_rejected') 
  }
  return texts[status] || status
}
</script>

<template>


    <!-- Header -->
    <PageHeader
      :title="t('suggestion_box_title')"
    >


      <template #extra>
          <a-dropdown>
            <a-button>
              <template #icon><DownloadOutlined /></template>
              {{ t('export') }}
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

  
      </template>
    </PageHeader>

    <!-- Filter Card -->
        <a-space>
          <FilterOutlined class="opacity-50" />
          <a-typography-text strong>{{ t('status') }}:</a-typography-text>
          <a-radio-group
            v-model:value="filterData.status"
            button-style="solid"
            @change="handleFilter"
          >
            <a-radio-button value="">{{ t('all_templates') }}</a-radio-button>
            <a-radio-button value="pending">Pending</a-radio-button>
            <a-radio-button value="processing">Processing</a-radio-button>
            <a-radio-button value="completed">Completed</a-radio-button>
          </a-radio-group>
        </a-space>

        <a-typography-text type="secondary" class="text-xs">
          {{ t('total_reports_found', { count: reports.total }) }}
        </a-typography-text>
 
        <br>
    <!-- Reports Table -->
      <a-table
        :columns="columns"
        :data-source="reports.data"
        :pagination="pagination"
        row-key="id"
         :scroll="{ x: 'max-content' }"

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
            >{{ t('anonymous') }}</a-tag>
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
                :title="t('delete_confirm_title')"
                :ok-text="t('delete')"
                :cancel-text="t('cancel')"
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
                <span><UserOutlined /> {{ selectedReport.user?.user_information?.full_name || t('anonymous') }}</span>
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
          <a-form-item :label="t('update_status_label')">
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
          
          <a-form-item :label="t('resolution_note_label')">
            <a-textarea
              v-model:value="statusForm.resolution_note"
              :placeholder="t('resolution_note_placeholder')"
              :rows="4"
            />
          </a-form-item>

          <div class="flex justify-end gap-3 mt-8">
            <a-button @click="modalVisible = false">{{ t('cancel') }}</a-button>
            <Btn
              @click="updateStatus"
              gradient="primary"
              :text="t('save')"
              :loading="statusForm.processing"
            />
          </div>
        </a-form>
      </div>
    </a-modal>

    <!-- Create Report Modal -->
    <a-modal
      v-model:open="createModalVisible"
      :title="t('add_new_report')"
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
          :label="t('title_label')"
          required
          :validate-status="createForm.errors.title ? 'error' : ''"
          :help="createForm.errors.title"
        >
          <a-input
            v-model:value="createForm.title"
            :placeholder="t('enter_title_placeholder')"
            size="large"
          />
        </a-form-item>

        <a-row :gutter="24">
          <a-col :span="12">
            <a-form-item
              :label="t('category_label')"
              required
            >
              <a-select
                v-model:value="createForm.category"
                size="large"
              >
                <a-select-option value="facility">{{ t('cat_facility') }}</a-select-option>
                <a-select-option value="academic">{{ t('cat_academic') }}</a-select-option>
                <a-select-option value="teacher">{{ t('cat_teacher') }}</a-select-option>
                <a-select-option value="general">{{ t('cat_general') }}</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
          <a-col :span="12">
            <a-form-item
              :label="t('priority_label')"
              required
            >
              <a-select
                v-model:value="createForm.priority"
                size="large"
              >
                <a-select-option value="low">{{ t('priority_low') }}</a-select-option>
                <a-select-option value="medium">{{ t('priority_medium') }}</a-select-option>
                <a-select-option value="high">{{ t('priority_high') }}</a-select-option>
              </a-select>
            </a-form-item>
          </a-col>
        </a-row>

        <a-form-item
          :label="t('description')"
          required
          :validate-status="createForm.errors.description ? 'error' : ''"
          :help="createForm.errors.description"
        >
          <a-textarea
            v-model:value="createForm.description"
            :placeholder="t('description_placeholder')"
            :rows="5"
          />
        </a-form-item>
      </a-form>
    </a-modal>

</template>
