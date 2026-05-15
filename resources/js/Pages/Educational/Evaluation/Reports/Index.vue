<template>
  <PageHeader title="ប្រអប់មតិ និងការរាយការណ៍ (Reports & Suggestion Box)">
    <template #extra>
      <a-space>
        <a-radio-group v-model:value="filterData.status" button-style="solid" @change="handleFilter">
          <a-radio-button value="">ទាំងអស់</a-radio-button>
          <a-radio-button value="pending">រង់ចាំ (Pending)</a-radio-button>
          <a-radio-button value="processing">កំពុងដោះស្រាយ</a-radio-button>
          <a-radio-button value="completed">រួចរាល់</a-radio-button>
        </a-radio-group>
        <a-dropdown>
          <template #overlay>
            <a-menu>
              <a-menu-item key="xlsx" @click="handleExport('xlsx')">
                <FileExcelOutlined /> ទាញយកជា Excel (.xlsx)
              </a-menu-item>
              <a-menu-item key="csv" @click="handleExport('csv')">
                <FileTextOutlined /> ទាញយកជា CSV (.csv)
              </a-menu-item>
              <a-menu-item key="pdf" @click="handleExport('pdf')">
                <FilePdfOutlined /> ទាញយកជា PDF (.pdf)
              </a-menu-item>
            </a-menu>
          </template>
          <a-button type="primary" class="!rounded-2xl shadow-md">
            <template #icon><DownloadOutlined /></template>
            នាំចេញ (Export)
          </a-button>
        </a-dropdown>
        <a-button type="primary" class="!rounded-2xl shadow-md" @click="openCreateModal">
          <template #icon><PlusOutlined /></template>
          បន្ថែមរបាយការណ៍
        </a-button>
      </a-space>
    </template>
  </PageHeader>

  

  <a-table :columns="columns" :data-source="reports.data" :pagination="pagination" row-key="id">
    <template #bodyCell="{ column, record }">
      <template v-if="column.key === 'user'">
        <div class="flex items-center gap-2" v-if="record.user">
          <AvatarTable 
            :avatar="record.user.user_information?.avatar" 
            :first-name="record.user.user_information?.full_name" 
          />
          <a-typography-text class="!text-xs">{{ record.user.user_information?.full_name }}</a-typography-text>
        </div>
        <a-tag v-else color="gray">អនាមិក (Anonymous)</a-tag>
      </template>

      <template v-if="column.key === 'category'">
        <a-tag :color="getCategoryColor(record.category)">{{ record.category }}</a-tag>
      </template>

      <template v-if="column.key === 'priority'">
        <a-tag :color="getPriorityColor(record.priority)">{{ record.priority }}</a-tag>
      </template>

      <template v-if="column.key === 'status'">
        <a-badge :status="getStatusBadge(record.status)" :text="getStatusText(record.status)" />
      </template>

      <template v-if="column.key === 'action'">
        <a-space>
          <a-button type="text" class="!text-blue-500 !flex !items-center !justify-center" @click="openModal(record)">
            <template #icon><EyeOutlined /></template>
          </a-button>
          <a-popconfirm
            title="តើអ្នកប្រាកដជាចង់លុបមែនទេ?"
            ok-text="លុប"
            cancel-text="បោះបង់"
            @confirm="deleteReport(record.id)"
          >
            <a-button type="text" danger class="!flex !items-center !justify-center">
              <template #icon><DeleteOutlined /></template>
            </a-button>
          </a-popconfirm>
        </a-space>
      </template>
    </template>
  </a-table>

  <!-- Status Update Modal -->
  <a-modal v-model:visible="modalVisible" title="ព័ត៌មានលម្អិត និងបច្ចុប្បន្នភាពស្ថានភាព" @ok="updateStatus" :confirm-loading="statusForm.processing" width="600px">
    <div v-if="selectedReport" class="space-y-4">
      <div class="bg-gray-50 p-4 rounded-lg">
        <a-typography-title :level="3" class="!text-lg !text-blue-600 !mb-1">{{ selectedReport.title }}</a-typography-title>
        <p class="text-gray-600 whitespace-pre-wrap">{{ selectedReport.description }}</p>
        <div class="mt-4 flex gap-4 text-xs text-gray-400">
          <span><UserOutlined /> {{ selectedReport.user?.user_information?.full_name || 'អនាមិក' }}</span>
          <span><ClockCircleOutlined /> {{ dayjs(selectedReport.created_at).format('DD-MM-YYYY HH:mm') }}</span>
          <span><EnvironmentOutlined /> IP: {{ selectedReport.ip_address }}</span>
        </div>
      </div>

      <a-form layout="vertical">
        <a-form-item label="ស្ថានភាពថ្មី (New Status)">
          <a-select v-model:value="statusForm.status" size="large">
            <a-select-option value="pending">រង់ចាំ (Pending)</a-select-option>
            <a-select-option value="received">បានទទួល (Received)</a-select-option>
            <a-select-option value="processing">កំពុងដំណើរការ (Processing)</a-select-option>
            <a-select-option value="completed">បញ្ចប់/រួចរាល់ (Completed)</a-select-option>
            <a-select-option value="rejected">បដិសេធ (Rejected)</a-select-option>
          </a-select>
        </a-form-item>
        <a-form-item label="កំណត់ចំណាំ/ដំណោះស្រាយ (Resolution Note)">
          <a-textarea v-model:value="statusForm.resolution_note" placeholder="រៀបរាប់អំពីចំណាត់ការ ឬមូលហេតុ..." :rows="4" />
        </a-form-item>
      </a-form>
    </div>
  </a-modal>

  <!-- Create Report Modal -->
  <a-modal v-model:visible="createModalVisible" title="បន្ថែមរបាយការណ៍ថ្មី (Add New Report)" @ok="submitCreateReport" :confirm-loading="createForm.processing">
    <a-form layout="vertical">
      <a-form-item label="ប្រធានបទ (Title)" required :validate-status="createForm.errors.title ? 'error' : ''" :help="createForm.errors.title">
        <a-input v-model:value="createForm.title" placeholder="បញ្ចូលចំណងជើង..." />
      </a-form-item>
      
      <a-row :gutter="16">
        <a-col :span="12">
          <a-form-item label="ប្រភេទ (Category)" required>
            <a-select v-model:value="createForm.category">
              <a-select-option value="facility">សម្ភារៈបរិក្ខារ</a-select-option>
              <a-select-option value="academic">ការសិក្សា</a-select-option>
              <a-select-option value="teacher">គ្រូបង្រៀន</a-select-option>
              <a-select-option value="general">ទូទៅ</a-select-option>
            </a-select>
          </a-form-item>
        </a-col>
        <a-col :span="12">
          <a-form-item label="អាទិភាព (Priority)" required>
            <a-select v-model:value="createForm.priority">
              <a-select-option value="low">ទាប</a-select-option>
              <a-select-option value="medium">មធ្យម</a-select-option>
              <a-select-option value="high">ខ្ពស់</a-select-option>
            </a-select>
          </a-form-item>
        </a-col>
      </a-row>

      <a-form-item label="ការរៀបរាប់ (Description)" required :validate-status="createForm.errors.description ? 'error' : ''" :help="createForm.errors.description">
        <a-textarea v-model:value="createForm.description" placeholder="រៀបរាប់អំពីបញ្ហា..." :rows="4" />
      </a-form-item>
    </a-form>
  </a-modal>
</template>

<script setup>
import { ref, reactive, computed } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';
import dayjs from 'dayjs';
import PageHeader from '@/Pages/components/PageHeader.vue';
import AvatarTable from '@/Pages/components/AvatarTable.vue';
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
  DeleteOutlined
} from '@ant-design/icons-vue';

const props = defineProps({
  reports: Object,
  filters: Object,
});

const filterData = reactive({
  status: props.filters.status || '',
});

const modalVisible = ref(false);
const createModalVisible = ref(false);
const selectedReport = ref(null);

const statusForm = useForm({
  status: '',
  resolution_note: '',
});

const createForm = useForm({
  title: '',
  description: '',
  category: 'general',
  priority: 'medium',
});

const openCreateModal = () => {
  createForm.reset();
  createModalVisible.value = true;
};

const submitCreateReport = () => {
  createForm.post(route('evaluation.reports.store'), {
    onSuccess: () => {
      message.success('បន្ថែមរបាយការណ៍ជោគជ័យ');
      createModalVisible.value = false;
    },
  });
};

const columns = [
  { title: 'ID', dataIndex: 'id', key: 'id', width: 60 },
  { title: 'អ្នករាយការណ៍', key: 'user' },
  { title: 'ចំណងជើង', dataIndex: 'title', key: 'title' },
  { title: 'ប្រភេទ', key: 'category' },
  { title: 'អាទិភាព', key: 'priority' },
  { title: 'ស្ថានភាព', key: 'status' },
  { title: 'សកម្មភាព', key: 'action' },
];

const pagination = computed(() => ({
  total: props.reports.total,
  current: props.reports.current_page,
  pageSize: props.reports.per_page,
  onChange: (page) => {
    router.get(route('evaluation.issues.index'), { ...filterData, page }, { preserveState: true });
  },
}));

const handleFilter = () => {
  router.get(route('evaluation.issues.index'), filterData, { preserveState: true });
};

const handleExport = (format) => {
  window.open(route('evaluation.issues.export', { ...filterData, format }), '_blank');
};

const openModal = (report) => {
  selectedReport.value = report;
  statusForm.status = report.status;
  statusForm.resolution_note = report.resolution_note || '';
  modalVisible.value = true;
};

const updateStatus = () => {
  statusForm.patch(route('evaluation.issues.update-status', selectedReport.value.id), {
    onSuccess: () => {
      message.success('ស្ថានភាពត្រូវបានធ្វើបច្ចុប្បន្នភាព');
      modalVisible.value = false;
    },
  });
};

const deleteReport = (id) => {
  router.delete(route('evaluation.issues.destroy', id), {
    onSuccess: () => message.success('បានលុបដោយជោគជ័យ'),
  });
};

const getCategoryColor = (cat) => {
  const colors = { facility: 'orange', academic: 'blue', teacher: 'purple', general: 'cyan' };
  return colors[cat] || 'gray';
};

const getPriorityColor = (prio) => {
  const colors = { low: 'green', medium: 'orange', high: 'red' };
  return colors[prio] || 'blue';
};

const getStatusBadge = (status) => {
  const badges = { pending: 'warning', received: 'processing', processing: 'processing', completed: 'success', rejected: 'error' };
  return badges[status] || 'default';
};

const getStatusText = (status) => {
  const texts = { pending: 'រង់ចាំ', received: 'បានទទួល', processing: 'កំពុងដោះស្រាយ', completed: 'រួចរាល់', rejected: 'បដិសេធ' };
  return texts[status] || status;
};
</script>






