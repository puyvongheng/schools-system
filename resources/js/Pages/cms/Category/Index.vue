<template>
  <AuthenticatedLayout >
          <PageHeader title="Categories">
            <template #extra>
              <BtnCreate v-if="hasPermission('cms.posts.create')" @click="showModal()" 
              
                :iconName="PlusOutlined"
                :text="t('create_new') || 'Create New'"
              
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
             
                <template v-if="column.key === 'actions'">
                  <div class="flex justify-end gap-2">
                    <BtnEdit v-if="hasPermission('cms.posts.edit')" @click="showModal(record)" 
                      shape="round"
                      :iconName="EditOutlined"
                    />
                    <a-popconfirm v-if="hasPermission('cms.posts.delete')" title="Delete this category?" @confirm="deleteItem(record.id)" placement="topRight">
                      <BtnDelete
                      />
                    </a-popconfirm>
                  </div>
                </template>
              </template>
            </a-table>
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
  ...(hasPermission(['cms.posts.edit', 'cms.posts.delete']) ? [{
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
});

const showModal = (record = null) => {
  if (record) {
    modal.isEdit = true;
    modal.id = record.id;
    form.name = record.name;
  } else {
    modal.isEdit = false;
    modal.id = null;
    form.reset();
  }
  modal.visible = true;
};

const handleOk = () => {
  if (modal.isEdit) {
    form.put(route('cms.posts.update', modal.id), {
      onSuccess: () => {
        modal.visible = false;
        message.success('Category updated');
      }
    });
  } else {
    form.post(route('cms.posts.store'), {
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







