<template>
  <AuthenticatedLayout title="CMS - Categories">
    <div style="padding: 24px; max-width: 1000px; margin: 0 auto;">
      
      <a-page-header title="Categories" sub-title="Manage content categories">
        <template #extra>
          <a-button type="primary" @click="showModal()">New Category</a-button>
        </template>
      </a-page-header>

      <a-card :bordered="false">
        <a-table :columns="columns" :data-source="items" :pagination="false">
          <template #bodyCell="{ column, record }">
            <template v-if="column.key === 'actions'">
              <a-space>
                <a-button type="link" @click="showModal(record)">Edit</a-button>
                <a-popconfirm title="Delete this category?" @confirm="deleteItem(record.id)">
                  <a-button type="link" danger>Delete</a-button>
                </a-popconfirm>
              </a-space>
            </template>
          </template>
        </a-table>
      </a-card>

      <a-modal 
        v-model:open="modal.visible" 
        :title="modal.isEdit ? 'Edit Category' : 'Create Category'" 
        @ok="handleOk"
        :confirm-loading="form.processing"
      >
        <a-form layout="vertical">
          <a-form-item label="Name" required>
            <a-input v-model:value="form.name" />
          </a-form-item>
          <a-form-item label="Description">
            <a-textarea v-model:value="form.description" />
          </a-form-item>
        </a-form>
      </a-modal>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { reactive } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';
import axios from 'axios';

const props = defineProps({
  items: Array
});

const columns = [
  { title: 'Name', dataIndex: 'name', key: 'name' },
  { title: 'Slug', dataIndex: 'slug', key: 'slug' },
  { title: 'Description', dataIndex: 'description', key: 'description' },
  { title: 'Actions', key: 'actions', align: 'right' },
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
