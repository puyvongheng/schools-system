<template>
  <AuthenticatedLayout title="LMS - Categories">
      <a-page-header
        title="Book Categories"
        sub-title="Manage library book categories"
      >
        <template #extra>
          <a-button type="primary" @click="showModal()">
            <template #icon><PlusOutlined /></template>
            Add Category
          </a-button>
        </template>
      </a-page-header>

      <a-card :bordered="false" style="border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
        <a-table :columns="columns" :data-source="categories" row-key="id">
          <template #bodyCell="{ column, record }">
            <template v-if="column.key === 'actions'">
              <a-space>

                <BtnEdit  @click="showModal(record)"/> 
                <a-popconfirm title="Are you sure?" @confirm="deleteCategory(record.id)">
                  <BtnDelete/>
                </a-popconfirm>
              </a-space>
            </template>
          </template>
        </a-table>
      </a-card>

      <!-- Modal for Create/Edit -->
      <a-modal
        v-model:visible="isModalVisible"
        :title="form.id ? 'Edit Category' : 'Add Category'"
        @ok="handleOk"
        :confirm-loading="form.processing"
      >
        <a-form layout="vertical">
          <a-form-item label="Category Name" required>
            <a-input v-model:value="form.name" placeholder="Enter category name" />
          </a-form-item>
          <a-form-item label="Description">
            <a-textarea v-model:value="form.description" placeholder="Enter category description" :rows="4" />
          </a-form-item>
        </a-form>
      </a-modal>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { PlusOutlined } from '@ant-design/icons-vue';
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
    import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';


const props = defineProps({
  categories: Array
});

const isModalVisible = ref(false);

const columns = [
  { title: 'Name', dataIndex: 'name', key: 'name' },
  { title: 'Description', dataIndex: 'description', key: 'description' },
  { title: 'Actions', key: 'actions', align: 'right' }
];

const form = useForm({
  id: null,
  name: '',
  description: ''
});

const showModal = (record = null) => {
  if (record) {
    form.id = record.id;
    form.name = record.name;
    form.description = record.description;
  } else {
    form.reset();
    form.id = null;
  }
  isModalVisible.value = true;
};

const handleOk = () => {
  if (form.id) {
    form.put(route('lms.categories.update', form.id), {
      onSuccess: () => {
        isModalVisible.value = false;
        message.success('Category updated successfully');
      }
    });
  } else {
    form.post(route('lms.categories.store'), {
      onSuccess: () => {
        isModalVisible.value = false;
        message.success('Category created successfully');
      }
    });
  }
};

const deleteCategory = (id) => {
  form.delete(route('lms.categories.destroy', id), {
    onSuccess: () => message.success('Category deleted successfully')
  });
};
</script>
