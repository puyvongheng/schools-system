<template>
  <CollaborationOverlay page-key="evaluation-criteria-index" />
    <PageHeader title="គ្រប់គ្រងលក្ខខណ្ឌវាយតម្លៃ (Evaluation Criteria)">
      <template #extra>
        <!-- Export Dropdown -->
        <a-dropdown>
          <template #overlay>
            <a-menu @click="handleExport">
              <a-menu-item key="xlsx"><FileExcelOutlined /> Excel (.xlsx)</a-menu-item>
              <a-menu-item key="csv"><FileTextOutlined /> CSV (.csv)</a-menu-item>
            </a-menu>
          </template>
          <Btn :icon-name="DownloadOutlined">
            ទាញយក (Export) <DownOutlined />
          </Btn>
        </a-dropdown>

        <Btn @click="exportPdf" :icon-name="FilePdfOutlined">
          PDF
        </Btn>

        <!-- Import -->
        <a-upload
          name="file"
          :show-upload-list="false"
          :before-upload="beforeImport"
          accept=".xlsx,.csv,.xls"
        >
          <Btn :icon-name="UploadOutlined">
            បញ្ចូល (Import)
          </Btn>
        </a-upload>

        <BtnCreate @click="openCreateModal" text="បន្ថែមថ្មី" />
      </template>
    </PageHeader>

      <a-table :columns="columns" :data-source="criteria" row-key="id">
        <template #bodyCell="{ column, record }">
          <template v-if="column.key === 'is_active'">
            <a-switch 
              :checked="record.is_active === 1" 
              @change="checked => toggleStatus(record, checked)"
              size="small"
              checked-children="បើក" 
              un-checked-children="បិទ" 
            />
          </template>
          <template v-if="column.key === 'action'">
            <a-space>
              <BtnEdit @click="openEditModal(record)" tooltip="កែប្រែ" />
              <BtnDelete @delete="deleteCriteria(record.id)" />
            </a-space>
          </template>
        </template>
      </a-table>

    <!-- Form Modal -->
    <a-modal
      v-model:visible="modalVisible"
      :title="editId ? 'កែប្រែលក្ខខណ្ឌ' : 'បន្ថែមលក្ខខណ្ឌថ្មី'"
      @ok="submitForm"
      :confirm-loading="form.processing"
    >
      <a-form layout="vertical">
        <a-form-item label="លេខកូដ (Code)" required :validate-status="form.errors.code ? 'error' : ''" :help="form.errors.code">
          <a-input v-model:value="form.code" placeholder="ឧទាហរណ៍: 2.1" />
        </a-form-item>
        <a-form-item label="សំណួរ (Question)" required :validate-status="form.errors.question ? 'error' : ''" :help="form.errors.question">
          <a-textarea v-model:value="form.question" placeholder="បញ្ចូលសំណួរវាយតម្លៃ..." :rows="4" />
        </a-form-item>
        <a-form-item label="ស្ថានភាព (Status)">
          <a-switch v-model:checked="form.is_active" />
        </a-form-item>
      </a-form>
    </a-modal>
</template>

<script setup>
import { ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import {
  EditOutlined,
  DownloadOutlined,
  FileExcelOutlined,
  FileTextOutlined,
  FilePdfOutlined,
  UploadOutlined,
  DownOutlined
} from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import Btn from '@/Pages/components/buttons/Btn.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue';

const props = defineProps({
  criteria: Array
});

const columns = [
  { title: 'លេខកូដ', dataIndex: 'code', key: 'code', width: '100px' },
  { title: 'សំណួរ', dataIndex: 'question', key: 'question' },
  { title: 'ស្ថានភាព', key: 'is_active', width: '120px' },
  { title: 'សកម្មភាព', key: 'action', width: '150px' },
];

const modalVisible = ref(false);
const editId = ref(null);

const form = useForm({
  code: '',
  question: '',
  is_active: true
});

const handleExport = ({ key }) => {
  window.open(route('evaluation.criteria.export', { format: key }), '_blank');
};

const exportPdf = () => {
  window.open(route('evaluation.criteria.export.pdf'), '_blank');
};

const beforeImport = (file) => {
  const formData = new FormData();
  formData.append('file', file);
  
  router.post(route('evaluation.criteria.import'), formData, {
    onSuccess: () => {
        message.success('បានបញ្ចូលទិន្នន័យដោយជោគជ័យ');
    },
    onError: (errors) => {
        message.error(errors.file || 'ការបញ្ចូលទិន្នន័យបានបរាជ័យ');
    }
  });
  return false;
};

const openCreateModal = () => {
  editId.value = null;
  form.reset();
  modalVisible.value = true;
};

const openEditModal = (record) => {
  editId.value = record.id;
  form.code = record.code;
  form.question = record.question;
  form.is_active = !!record.is_active;
  modalVisible.value = true;
};

const submitForm = () => {
  if (editId.value) {
    form.put(route('evaluation.criteria.update', editId.value), {
      onSuccess: () => {
        modalVisible.value = false;
        message.success('បានកែប្រែដោយជោគជ័យ');
      }
    });
  } else {
    form.post(route('evaluation.criteria.store'), {
      onSuccess: () => {
        modalVisible.value = false;
        message.success('បានបន្ថែមដោយជោគជ័យ');
        form.reset();
      }
    });
  }
};

const toggleStatus = (record, checked) => {
  router.put(route('evaluation.criteria.update', record.id), {
    ...record,
    is_active: checked ? 1 : 0
  }, {
    preserveScroll: true,
    onSuccess: () => message.success('បានប្តូរស្ថានភាពជោគជ័យ'),
  });
};

const deleteCriteria = (id) => {
  form.delete(route('evaluation.criteria.destroy', id), {
    onSuccess: () => {
      message.success('បានលុបដោយជោគជ័យ');
    }
  });
};
</script>






