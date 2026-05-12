<template>
  <PageHeader :title="event.title">
    <template #extra>
      <a-space>
        <a-dropdown>
          <template #overlay>
            <a-menu>
              <a-menu-item key="lucky" @click="luckyDrawOpen = true">
                <GiftOutlined /> ចាប់ឆ្នោត (Lucky Draw)
              </a-menu-item>
              <a-menu-item key="group" @click="randomizerOpen = true">
                <UsergroupAddOutlined /> បែងចែកក្រុម (Group Randomizer)
              </a-menu-item>
            </a-menu>
          </template>
          <a-button>
            <template #icon><SettingOutlined /></template>
            ឧបករណ៍ជំនួយ (Tools)
          </a-button>
        </a-dropdown>

        <a-button @click="openExport">
          <template #icon><DownloadOutlined /></template>
          ទាញយកទិន្នន័យ (Export)
        </a-button>
        <BtnDelete @click="deleteEvent" text="លុបព្រឹត្តិការណ៍" />
      </a-space>
    </template>
  </PageHeader>

  <div class="row g-4">
    <!-- QR Code & Info Sidebar -->
    <div class="col-lg-3">
      <a-card class="shadow-sm border-0 rounded-4 overflow-hidden position-sticky" style="top: 20px;">
        <div class="bg-primary p-4 text-center text-white">
          <a-typography-title :level="5" class="!text-white !mb-3">ស្កេនដើម្បីចូលរួម</a-typography-title>
          <div class="bg-white p-3 d-inline-block rounded-3 shadow-lg mb-3">
            <qrcode-vue :value="qr_url" :size="150" level="H" />
          </div>
          <div class="text-break" style="font-size: 9px; opacity: 0.7;">{{ qr_url }}</div>
        </div>
        
        <div class="card-body p-4">
          <div class="mb-3">
            <a-typography-text class="!text-slate-400 !text-[10px] !block !mb-1">ទីតាំង</a-typography-text>
            <a-typography-text class="!text-dark !block"><EnvironmentOutlined /> {{ event.location || 'មិនមាន' }}</a-typography-text>
          </div>
          <div class="mb-3">
            <a-typography-text class="!text-slate-400 !text-[10px] !block !mb-1">ពេលវេលា</a-typography-text>
            <a-typography-text class="!text-dark !text-xs !block"><CalendarOutlined /> {{ dayjs(event.start_time).format('DD-MM-YYYY HH:mm') }}</a-typography-text>
            <a-typography-text v-if="event.end_time" class="!text-slate-400 !text-xs !ms-3 !block">ដល់៖ {{ dayjs(event.end_time).format('DD-MM-YYYY HH:mm') }}</a-typography-text>
          </div>

          <hr class="my-3 opacity-10" />

          <div class="d-flex justify-content-between align-items-center bg-light p-3 rounded-3 border">
            <a-typography-text class="!text-slate-500 !text-xs">អ្នកចូលរួមសរុប</a-typography-text>
            <a-typography-text class="!text-primary !text-xl !m-0">{{ participants.length }}</a-typography-text>
          </div>
        </div>
      </a-card>
    </div>

    <!-- Participants List -->
    <div class="col-lg-9">
      <a-card class="shadow-sm border-0 rounded-4" :bodyStyle="{ padding: '20px' }">
        <!-- Toolbar -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
          <div class="d-flex flex-wrap align-items-center gap-2">
            <a-input-search 
              v-model:value="searchQuery" 
              placeholder="ស្វែងរកឈ្មោះ, លេខទូរស័ព្ទ..." 
              style="width: 250px" 
              @search="onSearch"
              allow-clear
            />
            <a-select 
              v-model:value="statusFilter" 
              placeholder="ស្ថានភាព" 
              style="width: 150px" 
              @change="onFilter"
              allow-clear
            >
              <a-select-option value="checked_in">កំពុងចូលរួម</a-select-option>
              <a-select-option value="checked_out">បានចាកចេញ</a-select-option>
            </a-select>
            <a-select 
              v-model:value="typeFilter" 
              placeholder="ប្រភេទ" 
              style="width: 130px" 
              @change="onFilter"
              allow-clear
            >
              <a-select-option value="student">សិស្ស</a-select-option>
              <a-select-option value="external">ភ្ញៀវខាងក្រៅ</a-select-option>
            </a-select>
          </div>

          <!-- Bulk Actions -->
          <div v-if="selectedRowKeys.length > 0" class="d-flex align-items-center gap-2 bg-primary-subtle px-3 py-2 rounded-3 border border-primary-info">
            <a-typography-text class="!text-primary !text-xs">ជ្រើសរើសបាន {{ selectedRowKeys.length }} នាក់</a-typography-text>
            <a-button size="small" type="primary" @click="bulkStatusUpdate('checked_out')">Check-out</a-button>
            <a-button size="small" danger ghost @click="selectedRowKeys = []">បោះបង់</a-button>
          </div>
        </div>

        <a-table 
          :columns="columns" 
          :data-source="participants" 
          row-key="id"
          :row-selection="rowSelection"
          @change="handleTableChange"
          size="middle"
          :pagination="{ pageSize: 15, showSizeChanger: true }"
          class="custom-table"
        >
          <template #bodyCell="{ column, record }">
            <template v-if="column.key === 'user'">
              <div class="d-flex align-items-center gap-3" v-if="record.type === 'student'">
                <AvatarTable 
                  :avatar="record.user?.user_information?.avatar" 
                  :first-name="record.user?.user_information?.full_name" 
                  :size="38" 
                />
                <div class="d-flex flex-column">
                  <a-typography-text class="!text-dark !text-xs">{{ record.user?.user_information?.full_name }}</a-typography-text>
                  <a-typography-text class="!text-primary !text-[8px] !block">Student</a-typography-text>
                </div>
              </div>
              <div class="d-flex align-items-center gap-3" v-else>
                <a-avatar :size="38" class="!bg-warning-subtle !text-warning !border-warning-subtle">{{ record.name.charAt(0) }}</a-avatar>
                <div class="d-flex flex-column">
                  <a-typography-text class="!text-dark !text-xs">{{ record.name }}</a-typography-text>
                  <a-typography-text class="!text-warning !text-[8px] !block">External ({{ record.organization || 'Guest' }})</a-typography-text>
                </div>
              </div>
            </template>

            <template v-if="column.key === 'photo'">
              <a-image 
                v-if="record.attendance?.check_in_photo" 
                :src="'/storage/' + record.attendance.check_in_photo" 
                :width="40"
                class="rounded-2 shadow-sm border"
              />
              <span v-else class="text-muted small" style="font-size: 10px;">No Photo</span>
            </template>

            <template v-if="column.key === 'location'">
              <a v-if="record.attendance?.latitude" :href="'https://www.google.com/maps?q=' + record.attendance.latitude + ',' + record.attendance.longitude" target="_blank">
                <a-tooltip title="មើលលើផែនទី">
                  <a-tag color="orange" class="cursor-pointer border-0 rounded-pill px-2">
                    <CompassOutlined /> Maps
                  </a-tag>
                </a-tooltip>
              </a>
              <span v-else class="text-muted small" style="font-size: 10px;">No GPS</span>
            </template>

            <template v-if="column.key === 'time'">
              <div class="font-monospace small lh-sm">
                <div class="text-success d-flex align-items-center gap-1">
                  <LoginOutlined style="font-size: 10px;" /> {{ dayjs(record.attendance?.check_in_time).format('HH:mm:ss') }}
                </div>
                <div v-if="record.attendance?.check_out_time" class="text-danger d-flex align-items-center gap-1 mt-1">
                  <LogoutOutlined style="font-size: 10px;" /> {{ dayjs(record.attendance?.check_out_time).format('HH:mm:ss') }}
                </div>
              </div>
            </template>

            <template v-if="column.key === 'status'">
              <a-tag :color="record.status === 'checked_in' ? 'processing' : 'success'" class="border-0 rounded-pill px-2 small">
                {{ record.status === 'checked_in' ? 'កំពុងចូលរួម' : 'បានចាកចេញ' }}
              </a-tag>
            </template>
          </template>
        </a-table>
      </a-card>
    </div>
  </div>

  <!-- Tools Modals -->
  <LuckyDrawModal 
    v-model:open="luckyDrawOpen" 
    :students="toolParticipants" 
  />
  <GroupRandomizerModal 
    v-model:open="randomizerOpen" 
    :students="toolParticipants" 
  />

  <!-- Export Modal -->
  <a-modal v-model:visible="exportVisible" title="ទាញយករបាយការណ៍ (Export Data)" :footer="null" centered>
    <div class="row g-3">
      <div class="col-6">
        <a-button block type="primary" ghost class="h-100 d-flex flex-column py-4 gap-2 rounded-3" @click="doExport('xlsx')">
          <FileExcelOutlined style="font-size: 28px" />
          <a-typography-text>Excel (.xlsx)</a-typography-text>
        </a-button>
      </div>
      <div class="col-6">
        <a-button block ghost class="h-100 d-flex flex-column py-4 gap-2 rounded-3" @click="doExport('csv')">
          <FileTextOutlined style="font-size: 28px" />
          <a-typography-text>CSV (.csv)</a-typography-text>
        </a-button>
      </div>
    </div>
  </a-modal>
</template>

<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { 
  EnvironmentOutlined, 
  CalendarOutlined, 
  LoginOutlined, 
  LogoutOutlined,
  CompassOutlined,
  DownloadOutlined,
  FileExcelOutlined,
  FileTextOutlined,
  SettingOutlined,
  GiftOutlined,
  UsergroupAddOutlined
} from '@ant-design/icons-vue';
import dayjs from 'dayjs';
import QrcodeVue from 'qrcode.vue';
import { message, Modal } from 'ant-design-vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import AvatarTable from '@/Pages/components/AvatarTable.vue';

// Tools Components
import LuckyDrawModal from '../Student/components/tools/LuckyDrawModal.vue';
import GroupRandomizerModal from '../Student/components/tools/GroupRandomizerModal.vue';

const props = defineProps({
  event: Object,
  participants: Array,
  filters: Object,
  qr_url: String,
});

const searchQuery = ref(props.filters?.search || '');
const statusFilter = ref(props.filters?.status || null);
const typeFilter = ref(props.filters?.type || null);
const exportVisible = ref(false);
const selectedRowKeys = ref([]);

// Tools State
const luckyDrawOpen = ref(false);
const randomizerOpen = ref(false);

const columns = [
  { title: 'អ្នកចូលរួម', key: 'user', sorter: true },
  { title: 'លេខទូរស័ព្ទ', dataIndex: 'phone', key: 'phone' },
  { title: 'រូបថត', key: 'photo' },
  { title: 'ទីតាំង', key: 'location' },
  { title: 'ពេលវេលា', key: 'time', sorter: (a, b) => dayjs(a.attendance?.check_in_time).unix() - dayjs(b.attendance?.check_in_time).unix() },
  { title: 'ស្ថានភាព', key: 'status', filters: [
    { text: 'កំពុងចូលរួម', value: 'checked_in' },
    { text: 'បានចាកចេញ', value: 'checked_out' }
  ], onFilter: (value, record) => record.status === value },
];

const toolParticipants = computed(() => {
  return props.participants.map(p => ({
    id: p.id,
    code: p.type === 'student' ? (p.user?.student_id || 'ID: ' + p.id) : (p.organization || 'External'),
    user_information: p.type === 'student' ? {
      first_name: p.user?.user_information?.first_name || '',
      last_name: p.user?.user_information?.last_name || '',
      avatar: p.user?.user_information?.avatar,
      full_name: p.user?.user_information?.full_name,
    } : {
      first_name: p.name,
      last_name: '',
      avatar: null,
      full_name: p.name,
    }
  }));
});

const onSearch = () => {
  onFilter();
};

const onFilter = () => {
  router.get(route('events.show', props.event.id), {
    search: searchQuery.value,
    status: statusFilter.value,
    type: typeFilter.value,
  }, {
    preserveState: true,
    preserveScroll: true,
  });
};

const handleTableChange = (pagination, filters, sorter) => {
  router.get(route('events.show', props.event.id), {
    search: searchQuery.value,
    status: statusFilter.value,
    type: typeFilter.value,
    sort_field: sorter.field === 'user' ? 'name' : sorter.field,
    sort_order: sorter.order === 'ascend' ? 'asc' : 'desc',
  }, {
    preserveState: true,
    preserveScroll: true,
  });
};

const rowSelection = {
  onChange: (keys) => {
    selectedRowKeys.value = keys;
  },
};

const bulkStatusUpdate = (status) => {
  Modal.confirm({
    title: 'បញ្ជាក់ការកែប្រែ',
    content: `តើអ្នកចង់ប្តូរស្ថានភាពអ្នកចូលរួមទាំង ${selectedRowKeys.value.length} នាក់ទៅជា "បានចាកចេញ" មែនទេ?`,
    onOk() {
      router.post(route('events.participants.bulk-update'), {
        ids: selectedRowKeys.value,
        status: status,
      }, {
        onSuccess: () => {
          message.success('បានប្តូរស្ថានភាពជោគជ័យ');
          selectedRowKeys.value = [];
        }
      });
    }
  });
};

const openExport = () => {
  exportVisible.value = true;
};

const doExport = (format) => {
  window.open(route('events.export', { event: props.event.id, format }), '_blank');
  exportVisible.value = false;
};

const deleteEvent = () => {
  Modal.confirm({
    title: 'តើអ្នកប្រាកដថាចង់លុបព្រឹត្តិការណ៍នេះមែនទេ?',
    content: 'រាល់ទិន្នន័យអ្នកចូលរួមនឹងត្រូវបានលុបទាំងអស់។',
    okText: 'លុប',
    cancelText: 'បោះបង់',
    okType: 'danger',
    onOk() {
      router.delete(route('events.destroy', props.event.id), {
        onSuccess: () => {
          message.success('បានលុបជោគជ័យ');
          router.get(route('events.index'));
        },
      });
    }
  });
};
</script>

<style scoped>
:deep(.ant-table-thead > tr > th) {
  background: #f8fafc;
  font-size: 11px;
  color: #64748b;
}
:deep(.ant-card-body) {
  padding: 0 !important;
}
</style>







