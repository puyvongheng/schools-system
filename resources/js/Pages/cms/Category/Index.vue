<template>
  <AuthenticatedLayout title="CMS - Categories">
      <div class="font-['Kantumruy_Pro'] space-y-8">
          <PageHeader title="Categories" sub-title="Manage content categories">
            <template #extra>
              <Btn v-if="hasPermission('cms.categories.create')" @click="showModal()" 
                shape="round"
                gradient="primary"
                :iconName="PlusOutlined"
                :text="t('create_new') || 'Create New'"
                class="!px-6 !py-2.5 !rounded-xl"
              />
            </template>
          </PageHeader>

          <div class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl border dark:border-slate-800 overflow-hidden">
            <a-table :columns="columns" :data-source="items" :pagination="false" class="premium-table">
              <template #bodyCell="{ column, record }">
                <template v-if="column.key === 'name'">
                  <span class="font-black text-slate-900 dark:text-white">{{ record.name }}</span>
                </template>
                <template v-if="column.key === 'slug'">
                  <code class="px-2 py-1 rounded-md bg-slate-100 dark:bg-white/5 text-slate-500 text-[11px] font-mono">{{ record.slug }}</code>
                </template>
                <template v-if="column.key === 'description'">
                  <span class="text-xs text-slate-500 dark:text-slate-400 line-clamp-1">{{ record.description || '—' }}</span>
                </template>
                <template v-if="column.key === 'actions'">
                  <div class="flex justify-end gap-2">
                    <Btn v-if="hasPermission('cms.categories.edit')" @click="showModal(record)" 
                      shape="round"
                      :iconName="EditOutlined"
                      class="!p-2 !h-auto !rounded-xl bg-blue-500/10 !text-blue-500 hover:!bg-blue-500 hover:!text-white"
                    />
                    <a-popconfirm v-if="hasPermission('cms.categories.delete')" title="Delete this category?" @confirm="deleteItem(record.id)" placement="topRight">
                      <Btn 
                        shape="round"
                        :iconName="DeleteOutlined"
                        class="!p-2 !h-auto !rounded-xl bg-red-500/10 !text-red-500 hover:!bg-red-500 hover:!text-white"
                      />
                    </a-popconfirm>
                  </div>
                </template>
              </template>
            </a-table>
          </div>
      </div>

      <a-modal 
        v-model:open="modal.visible" 
        :title="modal.isEdit ? 'Edit Category' : 'Create Category'" 
        @ok="handleOk"
        :confirm-loading="form.processing"
        centered
        class="rounded-3xl"
      >
        <div class="py-4 space-y-6">
            <a-form layout="vertical">
              <a-form-item label="Name" required class="mb-4">
                <a-input v-model:value="form.name" class="!rounded-xl" size="large" placeholder="Enter category name" />
              </a-form-item>
              <a-form-item label="Description" class="mb-0">
                <a-textarea v-model:value="form.description" class="!rounded-2xl" :rows="4" placeholder="Enter optional description" />
              </a-form-item>
            </a-form>
        </div>
      </a-modal>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import { reactive } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import { message, theme } from 'ant-design-vue';
import axios from 'axios';
import { PlusOutlined, EditOutlined, DeleteOutlined } from '@ant-design/icons-vue';
import Btn from '@/Pages/components/buttons/Btn.vue';
import { useI18n } from 'vue-i18n';
import { usePermission } from '@/Pages/Permissions/usePermission';

const { hasPermission } = usePermission();

const { useToken } = theme;
const { token } = useToken();
const { t } = useI18n();

const props = defineProps({
  items: Array
});

const columns = [
  { title: 'Name', key: 'name', width: '30%' },
  { title: 'Slug', key: 'slug', width: '25%' },
  { title: 'Description', key: 'description' },
  ...(hasPermission(['cms.categories.edit', 'cms.categories.delete']) ? [{
    title: 'Actions', key: 'actions', align: 'right', width: 120
  }] : []),
];

const modal = reactive({
  visible: false,
  isEdit: false,
  id: null
});

const form = useForm({
  name: '',
  description: ''
});

const showModal = (record = null) => {
  if (record) {
    modal.isEdit = true;
    modal.id = record.id;
    form.name = record.name;
    form.description = record.description;
  } else {
    modal.isEdit = false;
    modal.id = null;
    form.reset();
  }
  modal.visible = true;
};

const handleOk = () => {
  if (modal.isEdit) {
    form.put(route('cms.categories.update', modal.id), {
      onSuccess: () => {
        modal.visible = false;
        message.success('Category updated');
      }
    });
  } else {
    form.post(route('cms.categories.store'), {
      onSuccess: () => {
        modal.visible = false;
        message.success('Category created');
      }
    });
  }
};

const deleteItem = async (id) => {
  try {
    const res = await axios.delete(`/api/cms/categories/${id}`);
    if (res.data.success) {
      message.success('Category deleted');
      router.reload();
    }
  } catch (err) {
    message.error('Failed to delete');
  }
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
    @apply !rounded-[2.5rem] !overflow-hidden dark:!bg-antdark;
}
:deep(.ant-modal-header) {
    @apply dark:!bg-antdark dark:!border-slate-800;
}
:deep(.ant-modal-title) {
    @apply !font-black dark:!text-white;
}
:deep(.ant-modal-footer) {
    @apply dark:!border-slate-800;
}
</style>






