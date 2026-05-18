<template>
  <div class="no-print">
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
          <a-button class="!rounded-2xl">
            <template #icon><DownloadOutlined /></template>
            ទាញយក (Export) <DownOutlined />
          </a-button>
        </a-dropdown>

        <a-button class="!rounded-2xl" @click="exportPdf">
          <template #icon><FilePdfOutlined /></template>
          PDF
        </a-button>

        <a-button class="!rounded-2xl" @click="handlePrint">
          <template #icon><PrinterOutlined /></template>
          បោះពុម្ព (Print)
        </a-button>

        <!-- Import -->
        <a-upload
          name="file"
          :show-upload-list="false"
          :before-upload="beforeImport"
          accept=".xlsx,.csv,.xls"
        >
          <a-button class="!rounded-2xl">
            <template #icon><UploadOutlined /></template>
            បញ្ចូល (Import)
          </a-button>
        </a-upload>

        <a-button v-if="hasPermission('evaluations.evaluationcriteria.create')" type="primary" class="!rounded-2xl shadow-md" @click="openCreateModal">
          <template #icon><PlusOutlined /></template>
          បន្ថែមលក្ខខណ្ឌ
        </a-button>
        <a-button v-if="hasPermission('evaluations.evaluationcriteria.edit')" class="!rounded-2xl" @click="openCategoryModal()">
          <template #icon><SettingOutlined /></template>
          គ្រប់គ្រងពុម្ពគំរូ
        </a-button>
        <BtnActivity @click="activityDrawer = true" v-if="hasPermission('view_activitylog')" />
      </template>
    </PageHeader>

    <!-- FILTER BAR -->
    <a-form layout="vertical" class="!mb-0">
      <a-row :gutter="16" align="bottom">
        <a-col :xs="24" :sm="12" :md="8">
          <a-form-item label="ចម្រាញ់តាមពុម្ពគំរូ (Filter by Template)" class="!mb-0">
            <a-select 
              v-model:value="filterData.category_id" 
              placeholder="គ្រប់ពុម្ពគំរូទាំងអស់" 
              allow-clear
              style="width: 100%"
              @change="handleFilter"
            >
              <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">
                {{ cat.name }}
              </a-select-option>
            </a-select>
          </a-form-item>
        </a-col>
        <a-col :xs="24" :sm="12" :md="6">
          <a-form-item label="ស្ថានភាព (Status)" class="!mb-0">
            <a-select 
              v-model:value="filterData.is_active" 
              placeholder="ទាំងអស់" 
              allow-clear
              style="width: 100%"
              @change="handleFilter"
            >
              <a-select-option :value="1">សកម្ម (Active)</a-select-option>
              <a-select-option :value="0">មិនសកម្ម (Inactive)</a-select-option>
            </a-select>
          </a-form-item>
        </a-col>
        <a-col>
          <a-form-item class="!mb-0">
            <a-space>
               <a-button @click="resetFilters">
                 <template #icon><ReloadOutlined /></template>
                 លុបការចម្រាញ់
               </a-button>
               <a-button v-if="filterData.category_id" class="!rounded-2xl shadow-sm" @click="openCategoryModal(currentCategory)">
                 <template #icon><EditOutlined /></template> កែប្រែពុម្ពគំរូ
               </a-button>
            </a-space>
          </a-form-item>
        </a-col>
      </a-row>
    </a-form>

      <a-table :columns="columns" :data-source="filteredCriteria" row-key="id">
        <template #bodyCell="{ column, record }">
          <template v-if="column.key === 'is_active'">
            <a-switch 
              :disabled="!hasPermission('evaluations.evaluationcriteria.edit')"
              :checked="record.is_active === 1" 
              @change="checked => toggleStatus(record, checked)"
              size="small"
              checked-children="បើក" 
              un-checked-children="បិទ" 
            />
          </template>
          <template v-if="column.key === 'action'">
            <a-space>
           
              <BtnEdit v-if="hasPermission('evaluations.evaluationcriteria.edit')"  @click="openEditModal(record)"/>
                <template #icon><EditOutlined /></template>
              <a-popconfirm
                v-if="hasPermission('evaluations.evaluationcriteria.delete')"
                title="តើអ្នកប្រាកដជាចង់លុបមែនទេ?"
                ok-text="លុប"
                cancel-text="បោះបង់"
                @confirm="deleteCriteria(record.id)"
              >
              <BtnDelete />
            
              </a-popconfirm>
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
        <a-form-item label="ពុម្ពគំរូ (Template)" required :validate-status="form.errors.category_id ? 'error' : ''" :help="form.errors.category_id">
          <a-select v-model:value="form.category_id" placeholder="ជ្រើសរើសពុម្ពគំរូ (Template)">
            <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">
              {{ cat.name }}
            </a-select-option>
          </a-select>
        </a-form-item>
        
        <a-row :gutter="16">
          <a-col :span="18">
            <a-form-item label="លេខកូដ (Code)" required :validate-status="form.errors.code ? 'error' : ''" :help="form.errors.code">
              <a-input v-model:value="form.code" placeholder="ឧទាហរណ៍: 2.1" />
            </a-form-item>
          </a-col>
          <a-col :span="6">
            <a-form-item label="លំដាប់ (Sort)" :validate-status="form.errors.sort_order ? 'error' : ''" :help="form.errors.sort_order">
              <a-input-number v-model:value="form.sort_order" :min="0" style="width: 100%" />
            </a-form-item>
          </a-col>
        </a-row>

        <a-form-item label="សំណួរ (Question)" required :validate-status="form.errors.question ? 'error' : ''" :help="form.errors.question">
          <a-textarea v-model:value="form.question" placeholder="បញ្ចូលសំណួរវាយតម្លៃ..." :rows="4" />
        </a-form-item>
        <a-form-item label="ស្ថានភាព (Status)">
          <a-switch v-model:checked="form.is_active" />
        </a-form-item>
      </a-form>
    </a-modal>

    <!-- Category Modal -->
    <a-modal
      v-model:visible="categoryModalVisible"
      :title="categoryForm.id ? 'កែប្រែពុម្ពគំរូ' : 'បន្ថែមពុម្ពគំរូថ្មី'"
      @ok="submitCategoryForm"
      :confirm-loading="categoryForm.processing"
    >
      <template #footer>
        <div class="flex justify-between items-center w-full">
           <div>
              <a-popconfirm
                 v-if="categoryForm.id"
                 title="តើអ្នកប្រាកដជាចង់លុបពុម្ពគំរូនេះមែនទេ?"
                 ok-text="លុប"
                 cancel-text="បោះបង់"
                 @confirm="deleteCategory(categoryForm.id)"
              >
                 <a-button type="primary" danger>លុបពុម្ពគំរូ</a-button>
              </a-popconfirm>
           </div>
           <a-space>
              <a-button @click="categoryModalVisible = false">បោះបង់</a-button>
              <a-button type="primary" @click="submitCategoryForm" :loading="categoryForm.processing">រក្សាទុក</a-button>
           </a-space>
        </div>
      </template>
      <a-form layout="vertical">
        <a-form-item label="ឈ្មោះពុម្ពគំរូ (Template Name)" required :validate-status="categoryForm.errors.name ? 'error' : ''" :help="categoryForm.errors.name">
          <a-input v-model:value="categoryForm.name" placeholder="ឧទាហរណ៍: ការបង្រៀនទូទៅ" />
        </a-form-item>
        <a-form-item label="ការពិពណ៌នា (Description)">
          <a-textarea v-model:value="categoryForm.description" placeholder="បញ្ជាក់បន្ថែម..." :rows="3" />
        </a-form-item>
        <a-form-item label="ស្ថានភាព (Status)">
          <a-switch v-model:checked="categoryForm.is_active" />
        </a-form-item>
      </a-form>
    </a-modal>

    <!-- ACTIVITY LOG DRAWER -->
    <a-drawer
      title="ប្រវត្តិកិច្ចការងារ (Activity Log)"
      placement="right"
      width="min(100vw, 600px)"
      v-model:open="activityDrawer"
    >
      <ActivityTimeline :activities="activities" empty-text="មិនទាន់មានប្រវត្តិការងារនៅឡើយទេ" />
    </a-drawer>
  </div>

  <!-- DEDICATED PRINT LAYOUT (only shows when printing) -->
  <PrintReportLayout
    title="បញ្ជីលក្ខខណ្ឌវាយតម្លៃលទ្ធផលការសិក្សា (Evaluation Criteria List)"
    :sub-title="selectedCategoryName ? `ពុម្ពគំរូ៖ ${selectedCategoryName}` : 'គ្រប់ពុម្ពគំរូទាំងអស់'"
    :faculty-name="''"
  >
    <div class="print-section mb-12">
      <table class="print-table w-full">
        <thead>
          <tr>
            <th style="width: 60px;">ល.រ</th>
            <th style="width: 100px;">លេខកូដ</th>
            <th style="width: 200px;">ពុម្ពគំរូ (Template)</th>
            <th>សំណួរវាយតម្លៃ (Question)</th>
            <th style="width: 80px;">លំដាប់</th>
            <th style="width: 80px;">ស្ថានភាព</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(item, index) in filteredCriteria" :key="item.id">
            <td class="text-center">{{ index + 1 }}</td>
            <td class="text-center font-bold">{{ item.code }}</td>
            <td class="font-bold">{{ item.category?.name || '-' }}</td>
            <td style="text-align: left; font-size: 11px;">{{ item.question }}</td>
            <td class="text-center">{{ item.sort_order }}</td>
            <td class="text-center">
              <span :class="['print-badge', item.is_active === 1 ? 'gold-badge' : 'red-badge']">
                {{ item.is_active === 1 ? 'បើក' : 'បិទ' }}
              </span>
            </td>
          </tr>
          <tr v-if="filteredCriteria.length === 0">
            <td colspan="6" class="text-center py-4 text-slate-400">គ្មានទិន្នន័យ</td>
          </tr>
        </tbody>
      </table>
    </div>
  </PrintReportLayout>
</template>

<script setup>
import { ref, reactive, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import {
  EditOutlined,
  DownloadOutlined,
  FileExcelOutlined,
  FileTextOutlined,
  FilePdfOutlined,
  UploadOutlined,
  DownOutlined,
  SettingOutlined,
  PlusOutlined,
  ReloadOutlined,
  DeleteOutlined,
  PrinterOutlined
} from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue';
import { usePermission } from '@/Pages/Permissions/usePermission';
import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue';
import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue';
import PrintReportLayout from '../Reports/components/PrintReportLayout.vue';

const { hasPermission } = usePermission();

const props = defineProps({
  criteria: Array,
  categories: Array,
  filters: Object,
  activities: { type: Array, default: () => [] }
});

const columns = [
  { title: 'ID', dataIndex: 'id', key: 'id' },
  { title: 'ពុម្ពគំរូ (Template)', dataIndex: ['category', 'name'], key: 'category' },
  { title: 'លេខកូដ', dataIndex: 'code', key: 'code' },
  { title: 'សំណួរ', dataIndex: 'question', key: 'question' },
  { title: 'លំដាប់', dataIndex: 'sort_order', key: 'sort_order' },
  { title: 'ស្ថានភាព', key: 'is_active' },
  { title: 'សកម្មភាព', key: 'action' },
];

const modalVisible = ref(false);
const editId = ref(null);
const activityDrawer = ref(false);

const filterData = reactive({
  category_id: props.filters.category_id ? parseInt(props.filters.category_id) : null,
  is_active: props.filters.is_active !== undefined ? (props.filters.is_active === '1' || props.filters.is_active === 1 ? 1 : 0) : null,
});

const filteredCriteria = computed(() => props.criteria);

const handleFilter = () => {
  router.get(route('evaluation.criteria.index'), filterData, {
    preserveState: true,
    replace: true
  });
};

const resetFilters = () => {
  filterData.category_id = null;
  filterData.is_active = null;
  handleFilter();
};

const form = useForm({
  category_id: null,
  code: '',
  question: '',
  sort_order: 0,
  is_active: true
});

const categoryModalVisible = ref(false);
const categoryForm = useForm({
  id: null,
  name: '',
  description: '',
  is_active: true
});

const currentCategory = computed(() => props.categories.find(c => c.id === filterData.category_id));

const handleExport = ({ key }) => {
  window.open(route('evaluation.criteria.export', { ...filterData, format: key }), '_blank');
};

const exportPdf = () => {
  window.open(route('evaluation.criteria.export.pdf', filterData), '_blank');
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
  form.category_id = record.category_id;
  form.code = record.code;
  form.question = record.question;
  form.sort_order = record.sort_order;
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

const openCategoryModal = (cat = null) => {
  if (cat) {
    categoryForm.id = cat.id;
    categoryForm.name = cat.name;
    categoryForm.description = cat.description;
    categoryForm.is_active = !!cat.is_active;
  } else {
    categoryForm.reset();
    categoryForm.id = null;
  }
  categoryModalVisible.value = true;
};

const submitCategoryForm = () => {
  if (categoryForm.id) {
    categoryForm.put(route('evaluation.categories.update', categoryForm.id), {
      onSuccess: () => {
        categoryModalVisible.value = false;
        message.success('បានកែប្រែពុម្ពគំរូជោគជ័យ');
      }
    });
  } else {
    categoryForm.post(route('evaluation.categories.store'), {
      onSuccess: () => {
        categoryModalVisible.value = false;
        message.success('បានបន្ថែមពុម្ពគំរូថ្មីជោគជ័យ');
        categoryForm.reset();
      }
    });
  }
};

const deleteCategory = (id) => {
  categoryForm.delete(route('evaluation.categories.destroy', id), {
    onSuccess: () => {
      categoryModalVisible.value = false;
      filterCategoryId.value = null;
      message.success('បានលុបពុម្ពគំរូដោយជោគជ័យ');
    },
    onError: (errors) => {
      message.error(errors.message || 'មិនអាចលុបបានទេ ព្រោះពុម្ពគំរូនេះកំពុងប្រើប្រាស់');
    }
  });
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

const selectedCategoryName = computed(() => {
  const item = props.categories?.find(c => Number(c.id) === Number(filterData.category_id));
  return item ? item.name : '';
});

const handlePrint = () => {
  window.print();
};
</script>






