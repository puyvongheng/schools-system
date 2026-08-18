<template>
    <CollaborationOverlay page-key="evaluation-criteria-index" />
    <PageHeader :title="t('menu.criteria_management')">
      <template #extra>
           <BtnCreate   v-if="hasPermission('evaluations.evaluationcriteria.create')"  @click="openCreateModal"/>
          <BtnCreate :text="t('manage_templates')" v-if="hasPermission('evaluations.evaluationcriteria.edit')" @click="openCategoryModal()"/>
          <BtnCreate :text="t('manage_groups')" v-if="hasPermission('evaluations.evaluationcriteria.edit')" @click="openGroupModal()"/>

          <A_log :activities="activities" />

      </template>
    </PageHeader>

    <!-- FILTER BAR -->
    <a-form layout="vertical" >
      <a-row :gutter="16" align="bottom">
        <a-col :xs="24" :sm="12" :md="8">
          <a-form-item :label="t('filter_by_template')" class="!mb-0">
            <a-select 
              v-model:value="filterData.category_id" 
              :placeholder="t('all_templates_placeholder')" 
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


         <a-button v-if="filterData.category_id" @click="openCategoryModal(currentCategory)">
                 <template #icon><EditOutlined /></template> {{ t('edit_template') }}
          </a-button>

      </a-row>
    </a-form>

    <br/>

      <a-table 
        :columns="columns" 
        :data-source="filteredCriteria" 
        row-key="id"
        :pagination="paginationConfig"
        @change="handleTableChange"
      >
        <template #bodyCell="{ column, record }">
      

          <template v-if="column.key === 'action'">
            <a-space>
           
              <BtnEdit v-if="hasPermission('evaluations.evaluationcriteria.edit')"  @click="openEditModal(record)"/>
                <template #icon><EditOutlined /></template>
              <a-popconfirm
                v-if="hasPermission('evaluations.evaluationcriteria.delete')"
                :title="t('delete_confirm_title')"
                :ok-text="t('delete')"
                :cancel-text="t('cancel')"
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
      :title="editId ? t('edit_criteria') : t('add_new_criteria')"
      @ok="submitForm"
      :confirm-loading="form.processing"
    >
      <a-form layout="vertical">
        <a-form-item :label="t('template_label')" required :validate-status="form.errors.category_id ? 'error' : ''" :help="form.errors.category_id">
          <a-select v-model:value="form.category_id" :placeholder="t('select_template_placeholder')">
            <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">
              {{ cat.name }}
            </a-select-option>
          </a-select>
        </a-form-item>

        <a-form-item :label="t('group')" :validate-status="form.errors.criteria_group_id ? 'error' : ''" :help="form.errors.criteria_group_id">
          <a-select v-model:value="form.criteria_group_id" :placeholder="t('ph_select_group')" allow-clear>
            <a-select-option v-for="grp in groups" :key="grp.id" :value="grp.id">
              {{ grp.name }}
            </a-select-option>
          </a-select>
        </a-form-item>
        
        <a-row :gutter="16">
          <a-col :span="18">
            <a-form-item :label="t('code_label')" required :validate-status="form.errors.code ? 'error' : ''" :help="form.errors.code">
              <a-input v-model:value="form.code" :placeholder="t('example_code_placeholder')" />
            </a-form-item>
          </a-col>
          <a-col :span="6">
            <a-form-item :label="t('sort_order')" :validate-status="form.errors.sort_order ? 'error' : ''" :help="form.errors.sort_order">
              <a-input-number v-model:value="form.sort_order" :min="0" style="width: 100%" />
            </a-form-item>
          </a-col>
        </a-row>

        <a-form-item :label="t('question_label')" required :validate-status="form.errors.question ? 'error' : ''" :help="form.errors.question">
          <a-textarea v-model:value="form.question" :placeholder="t('enter_question_placeholder')" :rows="4" />
        </a-form-item>
   
      </a-form>
    </a-modal>

    <!-- Category Modal -->
    <a-modal
      v-model:visible="categoryModalVisible"
      :title="categoryForm.id ? t('edit_template') : t('add_new_template')"
      @ok="submitCategoryForm"
      :confirm-loading="categoryForm.processing"
    >
      <template #footer>
        <div class="flex justify-between items-center w-full">
           <div>
              <a-popconfirm
                 v-if="categoryForm.id"
                 :title="t('delete_confirm_title')"
                 :ok-text="t('delete')"
                 :cancel-text="t('cancel')"
                 @confirm="deleteCategory(categoryForm.id)"
              >
                 <a-button type="primary" danger>{{ t('delete_template') }}</a-button>
              </a-popconfirm>
           </div>
           <a-space>
              <a-button @click="categoryModalVisible = false">{{ t('cancel') }}</a-button>
              <a-button type="primary" @click="submitCategoryForm" :loading="categoryForm.processing">{{ t('save') }}</a-button>
           </a-space>
        </div>
      </template>
      <a-form layout="vertical">
        <a-form-item :label="t('template_name_label')" required :validate-status="categoryForm.errors.name ? 'error' : ''" :help="categoryForm.errors.name">
          <a-input v-model:value="categoryForm.name" :placeholder="t('example_template_name_placeholder')" />
        </a-form-item>

      </a-form>
    </a-modal>

 

    <!-- Group Modal -->
    <a-modal
      v-model:visible="groupModalVisible"
      :title="groupForm.id ? t('edit_group') : t('add_new_group')"
      @ok="submitGroupForm"
      :confirm-loading="groupForm.processing"
    >
      <template #footer>
        <div class="flex justify-between items-center w-full">
           <div>
              <a-popconfirm
                 v-if="groupForm.id"
                 :title="t('delete_confirm_title')"
                 :ok-text="t('delete')"
                 :cancel-text="t('cancel')"
                 @confirm="deleteGroup(groupForm.id)"
              >
                 <a-button type="primary" danger>{{ t('delete_group') }}</a-button>
              </a-popconfirm>
           </div>
           <a-space>
              <a-button @click="groupModalVisible = false">{{ t('cancel') }}</a-button>
              <a-button type="primary" @click="submitGroupForm" :loading="groupForm.processing">{{ t('save') }}</a-button>
           </a-space>
        </div>
      </template>
      <a-form layout="vertical">
        <a-form-item :label="t('group_name')" required :validate-status="groupForm.errors.name ? 'error' : ''" :help="groupForm.errors.name">
          <a-input v-model:value="groupForm.name" :placeholder="t('example_group_name_placeholder')" />
        </a-form-item>
        
        <div class="mt-4" v-if="!groupForm.id">
          <p class="font-bold mb-2">{{ t('existing_groups') }}៖</p>
          <a-list size="small" :data-source="groups" bordered>
             <template #renderItem="{ item }">
                <a-list-item class="flex justify-between">
                   <span>{{ item.name }}</span>
                   <a-button type="link" size="small" @click="openGroupModal(item)"><EditOutlined /></a-button>
                </a-list-item>
             </template>
          </a-list>
        </div>
      </a-form>
    </a-modal>



  <!-- DEDICATED PRINT LAYOUT (only shows when printing) -->
  <PrintReportLayout
    :title="t('evaluation_criteria_print_title')"
    :sub-title="selectedCategoryName ? `${t('template_label')}៖ ${selectedCategoryName}` : t('all_templates')"
    :faculty-name="''"
  >
    <div class="print-section mb-12">
      <table class="print-table w-full">
        <thead>
          <tr>
            <th style="width: 60px;">{{ t('no_abbr') }}</th>
            <th style="width: 100px;">{{ t('code_label') }}</th>
            <th style="width: 200px;">{{ t('template_label') }}</th>
            <th>{{ t('question_label') }}</th>
            <th style="width: 80px;">{{ t('sort_order') }}</th>
            <th style="width: 80px;">{{ t('status') }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(item, index) in filteredCriteria" :key="item.id">
            <td class="text-center">{{ index + 1 }}</td>
            <td class="text-center font-bold">{{ item.code }}</td>
            <td class="font-bold">{{ item.category?.name || '-' }}<br/><span class="text-xs font-normal text-gray-500">{{ item.group?.name || '' }}</span></td>
            <td style="text-align: left; font-size: 11px;">{{ item.question }}</td>
            <td class="text-center">{{ item.sort_order }}</td>
            <td class="text-center">
              <span :class="['print-badge', item.is_active === 1 ? 'gold-badge' : 'red-badge']">
                {{ item.is_active === 1 ? t('status_on') : t('status_off') }}
              </span>
            </td>
          </tr>
          <tr v-if="filteredCriteria.length === 0">
            <td colspan="6" class="text-center py-4 text-slate-400">{{ t('no_data') }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </PrintReportLayout>
</template>

<script setup>
import { ref, reactive, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { useForm, router, Deferred } from '@inertiajs/vue3';
import {
  EditOutlined,

} from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import CollaborationOverlay from '@/Pages/components/real_time/CollaborationOverlay.vue';
import PdfExporter from '@/Pages/components/PdfExporter.vue';
import { usePermission } from '@/Pages/Permissions/usePermission';
import PrintReportLayout from '../Reports/components/PrintReportLayout.vue';
import A_log from '@/Pages/components/drawerActivity_log.vue'

const { t } = useI18n();
const { hasPermission } = usePermission();

const props = defineProps({
  criteria: Object,
  categories: Array,
  groups: Array,
  filters: Object,
  activities: { type: Array, default: () => [] }
});

const columns = computed(() => [
    { title: t('sort_order'), dataIndex: 'sort_order', key: 'sort_order' },
  { title: t('code_label'), dataIndex: 'code', key: 'code' },
  // { title: t('id'), dataIndex: 'id', key: 'id' },
  { title: t('template_label'), dataIndex: ['category', 'name'], key: 'category' },
  { title: t('group'), dataIndex: ['group', 'name'], key: 'group' },
  { title: t('question_label'), dataIndex: 'question', key: 'question' },
  { title: t('actions'), key: 'action',        align: 'center'
 },
]);

const modalVisible = ref(false);
const editId = ref(null);

const filterData = reactive({
  category_id: props.filters.category_id ? parseInt(props.filters.category_id) : null,
  is_active: props.filters.is_active !== undefined ? (props.filters.is_active === '1' || props.filters.is_active === 1 ? 1 : 0) : null,
});

const filteredCriteria = computed(() => props.criteria?.data || []);

const paginationConfig = computed(() => ({
  total:           props.criteria?.total || 0,
  current:         props.criteria?.current_page || 1,
  pageSize:        props.criteria?.per_page || 10,
  showSizeChanger: true,
  pageSizeOptions: ['10', '20', '50', '100'],
  showTotal: (total, range) => `${range[0]}-${range[1]} / ${total}`,
}));

const handleTableChange = (pagination) => {
  router.get(route('evaluation.criteria.index'), {
    ...filterData,
    page: pagination.current,
    per_page: pagination.pageSize,
  }, {
    preserveState: true,
    preserveScroll: true,
    replace: true
  });
};

const handleFilter = () => {
  router.get(route('evaluation.criteria.index'), {
    ...filterData,
    page: 1,
    per_page: props.criteria?.per_page || 10,
  }, {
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
  criteria_group_id: null,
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

const groupModalVisible = ref(false);
const groupForm = useForm({
  id: null,
  name: '',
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
    },
    onError: (errors) => {
        message.error(errors.file || t('import_failed'));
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
  form.criteria_group_id = record.criteria_group_id;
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
      }
    });
  } else {
    form.post(route('evaluation.criteria.store'), {
      onSuccess: () => {
        modalVisible.value = false;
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
      }
    });
  } else {
    categoryForm.post(route('evaluation.categories.store'), {
      onSuccess: () => {
        categoryModalVisible.value = false;
        categoryForm.reset();
      }
    });
  }
};

const deleteCategory = (id) => {
  categoryForm.delete(route('evaluation.categories.destroy', id), {
    onSuccess: () => {
      categoryModalVisible.value = false;
      filterData.category_id = null;
    },
    onError: (errors) => {
    }
  });
};

const openGroupModal = (grp = null) => {
  if (grp) {
    groupForm.id = grp.id;
    groupForm.name = grp.name;
  } else {
    groupForm.reset();
    groupForm.id = null;
  }
  groupModalVisible.value = true;
};

const submitGroupForm = () => {
  if (groupForm.id) {
    groupForm.put(route('evaluation.groups.update', groupForm.id), {
      onSuccess: () => {
        groupModalVisible.value = false;
      }
    });
  } else {
    groupForm.post(route('evaluation.groups.store'), {
      onSuccess: () => {
        groupForm.reset();
        message.success(t('group_created_successfully'));
      }
    });
  }
};

const deleteGroup = (id) => {
  groupForm.delete(route('evaluation.groups.destroy', id), {
    onSuccess: () => {
      groupModalVisible.value = false;
    },
    onError: (errors) => {
        message.error(errors.error || t('cannot_delete_group'));
    }
  });
};

const toggleStatus = (record, checked) => {
  router.put(route('evaluation.criteria.update', record.id), {
    ...record,
    is_active: checked ? 1 : 0
  }, {
    preserveScroll: true,
    onSuccess: () => message.success(t('status_change_success')),
  });
};

const deleteCriteria = (id) => {
  form.delete(route('evaluation.criteria.destroy', id), {
    onSuccess: () => {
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






