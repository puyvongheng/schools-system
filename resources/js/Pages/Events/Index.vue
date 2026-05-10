<template>
  <AuthenticatedLayout :title="t('event_management') || 'Event Management'">
    <div class="font-['Kantumruy_Pro'] space-y-8 pb-12">
      <PageHeader :title="t('event_management_kh') || 'គ្រប់គ្រងព្រឹត្តិការណ៍ (Event Management)'">
        <template #extra>
          <button @click="openCreateModal"
            class="flex items-center gap-2 px-6 py-2.5 rounded-xl bg-primary text-white font-black text-sm transition-all hover:scale-105 active:scale-95 shadow-lg shadow-primary/30"
            :style="{ background: token.colorPrimary }">
            <PlusOutlined />
            {{ t('create_event') || 'បង្កើតព្រឹត្តិការណ៍ថ្មី' }}
          </button>
        </template>
      </PageHeader>

      <div class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl border dark:border-slate-800 overflow-hidden">
        <a-table :columns="columns" :data-source="events.data" :pagination="pagination" row-key="id" class="premium-table">
          <template #bodyCell="{ column, record }">
            <template v-if="column.key === 'thumbnail'">
              <div class="relative w-16 h-10 rounded-lg overflow-hidden shadow-sm group">
                <a-image 
                  v-if="record.thumbnail_path" 
                  :src="'/storage/' + record.thumbnail_path" 
                  class="w-full h-full object-cover transition-transform group-hover:scale-110"
                />
                <div v-else class="w-full h-full bg-slate-100 dark:bg-white/5 flex items-center justify-center text-slate-300">
                  <PictureOutlined />
                </div>
              </div>
            </template>

            <template v-if="column.key === 'title'">
              <div class="flex flex-col gap-0.5">
                <span class="text-sm font-black text-slate-900 dark:text-white">{{ record.title }}</span>
                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-1">
                  <EnvironmentOutlined class="text-primary" :style="{ color: token.colorPrimary }" /> 
                  {{ record.location || 'No Location' }}
                </span>
              </div>
            </template>

            <template v-if="column.key === 'time'">
              <div class="flex flex-col gap-1">
                <div class="text-[10px] font-black text-slate-600 dark:text-slate-300 flex items-center gap-1">
                  <CalendarOutlined class="text-primary" :style="{ color: token.colorPrimary }" /> 
                  {{ dayjs(record.start_time).format('DD-MM-YYYY HH:mm') }}
                </div>
                <div v-if="record.end_time" class="text-[9px] font-bold text-slate-400 uppercase tracking-wider pl-4">
                  ដល់៖ {{ dayjs(record.end_time).format('DD-MM-YYYY HH:mm') }}
                </div>
              </div>
            </template>

            <template v-if="column.key === 'participants'">
              <div class="flex flex-col gap-1 items-center">
                <span class="px-2.5 py-1 rounded-full bg-blue-500/10 text-blue-500 text-[10px] font-black uppercase tracking-widest">
                  {{ record.participants_count }} នាក់
                </span>
                <span v-if="record.participant_limit" class="text-[9px] font-bold text-slate-400">Limit: {{ record.participant_limit }}</span>
              </div>
            </template>

            <template v-if="column.key === 'attachment'">
              <a v-if="record.attachment_path" :href="'/storage/' + record.attachment_path" target="_blank"
                class="flex items-center gap-1.5 text-[10px] font-black text-primary hover:gap-2 transition-all"
                :style="{ color: token.colorPrimary }">
                <FilePdfOutlined /> DOWNLOAD
              </a>
              <span v-else class="text-slate-300 dark:text-slate-700 text-xs">—</span>
            </template>

            <template v-if="column.key === 'status'">
              <a-switch 
                :checked="record.is_active === 1" 
                @change="checked => toggleStatus(record, checked)"
                size="small"
              />
            </template>

            <template v-if="column.key === 'action'">
              <div class="flex justify-center gap-2">
                <button @click="router.get(route('events.show', record.id))"
                  class="p-2 rounded-xl bg-slate-100 dark:bg-white/5 text-slate-500 hover:bg-primary hover:text-white transition-all active:scale-95"
                  :style="{ '--tw-hover-bg': token.colorPrimary }">
                  <EyeOutlined />
                </button>
                <button @click="openEditModal(record)"
                  class="p-2 rounded-xl bg-blue-500/10 text-blue-500 hover:bg-blue-500 hover:text-white transition-all active:scale-95">
                  <EditOutlined />
                </button>
                <a-popconfirm :title="t('confirm_delete') || 'Delete this event?'" @confirm="deleteEvent(record.id)" placement="topRight">
                  <button class="p-2 rounded-xl bg-red-500/10 text-red-500 hover:bg-red-500 hover:text-white transition-all active:scale-95">
                    <DeleteOutlined />
                  </button>
                </a-popconfirm>
              </div>
            </template>
          </template>
        </a-table>
      </div>

      <!-- Create/Edit Modal -->
      <a-modal v-model:open="showModal" :title="isEdit ? 'កែប្រែព្រឹត្តិការណ៍' : 'បង្កើតព្រឹត្តិការណ៍ថ្មី'" @ok="submitForm" :confirm-loading="form.processing" centered class="premium-modal" width="700px">
        <div class="py-6 space-y-8">
          <a-form layout="vertical">
            <a-form-item label="ចំណងជើងព្រឹត្តិការណ៍" required>
              <a-input v-model:value="form.title" placeholder="បញ្ចូលចំណងជើង..." class="!rounded-xl" size="large" />
            </a-form-item>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <a-form-item label="ទីតាំង">
                <a-input v-model:value="form.location" placeholder="ឧទាហរណ៍៖ សាលប្រជុំ A" class="!rounded-xl" size="large" />
              </a-form-item>
              
              <a-form-item v-if="isEdit" label="ស្ថានភាព">
                <div class="p-4 rounded-xl bg-slate-50 dark:bg-white/5 border dark:border-slate-800 flex items-center justify-between">
                  <span class="text-xs font-bold text-slate-500">សកម្មភាព</span>
                  <a-switch v-model:checked="form.is_active" size="small" />
                </div>
              </a-form-item>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <a-form-item label="ថ្ងៃចាប់ផ្តើម" required>
                <a-input type="datetime-local" v-model:value="form.start_time" class="!rounded-xl" size="large" />
              </a-form-item>
              <a-form-item label="ថ្ងៃបញ្ចប់">
                <a-input type="datetime-local" v-model:value="form.end_time" class="!rounded-xl" size="large" />
              </a-form-item>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
              <a-form-item label="អ្នកចូលរួមអតិបរមា">
                <a-input-number v-model:value="form.participant_limit" :min="1" class="w-full !rounded-xl" size="large" placeholder="មិនកំណត់" />
              </a-form-item>
              <a-form-item label="ឯកសារភ្ជាប់ (PDF/PPT)">
                <div class="relative">
                  <input type="file" @change="e => form.attachment = e.target.files[0]" accept=".pdf,.ppt,.pptx"
                    class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-[10px] file:font-black file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer"
                    :style="{ '--tw-file-bg': token.colorPrimary + '15', '--tw-file-text': token.colorPrimary }" />
                </div>
              </a-form-item>
              <a-form-item label="រូបភាព Thumbnail">
                <div class="relative">
                  <input type="file" @change="e => form.thumbnail = e.target.files[0]" accept="image/*"
                    class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-[10px] file:font-black file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer" />
                </div>
              </a-form-item>
            </div>

            <a-form-item label="ការរៀបរាប់">
              <a-textarea v-model:value="form.description" :rows="4" class="!rounded-[2rem] !p-6" placeholder="បញ្ចូលការរៀបរាប់លម្អិត..." />
            </a-form-item>
          </a-form>
        </div>
      </a-modal>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { 
  CalendarOutlined, 
  EnvironmentOutlined, 
  PictureOutlined, 
  FilePdfOutlined,
  PlusOutlined,
  EditOutlined,
  DeleteOutlined,
  EyeOutlined
} from '@ant-design/icons-vue';
import dayjs from 'dayjs';
import { message, theme } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const props = defineProps({
  events: Object,
});

const showModal = ref(false);
const isEdit = ref(false);
const editingId = ref(null);

const form = useForm({
  title: '',
  description: '',
  location: '',
  start_time: '',
  end_time: '',
  participant_limit: null,
  attachment: null,
  thumbnail: null,
  is_active: true,
});

const openCreateModal = () => {
  isEdit.value = false;
  editingId.value = null;
  form.reset();
  showModal.value = true;
};

const openEditModal = (record) => {
  isEdit.value = true;
  editingId.value = record.id;
  form.title = record.title;
  form.description = record.description;
  form.location = record.location;
  form.start_time = dayjs(record.start_time).format('YYYY-MM-DDTHH:mm');
  form.end_time = record.end_time ? dayjs(record.end_time).format('YYYY-MM-DDTHH:mm') : '';
  form.participant_limit = record.participant_limit;
  form.is_active = record.is_active === 1;
  showModal.value = true;
};

const columns = [
  { title: 'ID', dataIndex: 'id', key: 'id', width: 60, align: 'center' },
  { title: 'Thumbnail', key: 'thumbnail', align: 'center' },
  { title: 'ព្រឹត្តិការណ៍', key: 'title' },
  { title: 'ពេលវេលា', key: 'time' },
  { title: 'អ្នកចូលរួម', key: 'participants', align: 'center' },
  { title: 'ឯកសារ', key: 'attachment', align: 'center' },
  { title: 'ស្ថានភាព', key: 'status', align: 'center' },
  { title: 'សកម្មភាព', key: 'action', width: 180, align: 'center' },
];

const pagination = computed(() => ({
  total: props.events.total,
  current: props.events.current_page,
  pageSize: props.events.per_page,
  showSizeChanger: false,
  onChange: (page) => router.get(route('events.index'), { page }, { preserveState: true }),
}));

const submitForm = () => {
  const url = isEdit.value 
    ? route('events.update', editingId.value) 
    : route('events.store');

  form.post(url, {
    onSuccess: () => {
      message.success(isEdit.value ? 'កែប្រែជោគជ័យ' : 'បង្កើតជោគជ័យ');
      showModal.value = false;
      form.reset();
    },
  });
};

const toggleStatus = (record, checked) => {
  router.post(route('events.update', record.id), {
    ...record,
    is_active: checked ? 1 : 0
  }, {
    preserveScroll: true,
    onSuccess: () => message.success('បានប្តូរស្ថានភាពជោគជ័យ'),
  });
};

const deleteEvent = (id) => {
  router.delete(route('events.destroy', id), {
    onSuccess: () => message.success('លុបជោគជ័យ'),
  });
};
</script>

<style scoped>
:deep(.ant-table-thead > tr > th) {
    @apply !bg-slate-50 dark:!bg-slate-800/50 !text-slate-400 !font-black !text-[10px] !uppercase !tracking-widest !border-b dark:!border-slate-800;
}
:deep(.ant-table-row) {
    @apply hover:!bg-slate-50/50 dark:hover:!bg-white/5;
}
:deep(.ant-table-cell) {
    @apply dark:!text-slate-300 dark:!border-slate-800 !py-4;
}

:deep(.ant-modal-content) {
    @apply !rounded-[3rem] !p-8 dark:!bg-antdark;
}
:deep(.ant-modal-header) {
    @apply !p-0 !mb-4 dark:!bg-antdark dark:!border-slate-800;
}
:deep(.ant-modal-title) {
    @apply !text-xl !font-black dark:!text-white;
}

:deep(.ant-form-item-label label) {
    @apply !text-[10px] !font-black !text-slate-400 !uppercase !tracking-widest;
}
</style>






