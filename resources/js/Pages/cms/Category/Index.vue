<template>
  <AuthenticatedLayout title="CMS - Categories">
      
      <PageHeader title="Categories" sub-title="Manage content categories">
        <template #extra>
          <BtnCreate @click="showModal()" />
        </template>
      </PageHeader>

        <a-table :columns="columns" :data-source="items" :pagination="false">
          <template #bodyCell="{ column, record }">
            <template v-if="column.key === 'actions'">
              <a-space>
                <BtnEdit   @click="showModal(record)"/>
                <a-popconfirm title="Delete this category?" @confirm="deleteItem(record.id)">
                  <BtnDelete/>
                </a-popconfirm>
              </a-space>
            </template>
          </template>
        </a-table>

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
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import { reactive } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';
import axios from 'axios';

    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
    import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';

    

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
