<template>
  <AuthenticatedLayout title="CMS - Tags">
      
      <PageHeader title="Tags" sub-title="Manage content tags">
        <template #extra>
          <BtnCreate  @click="showModal()"/>
        </template>
      </PageHeader>

        <a-table :columns="columns" :data-source="items" :pagination="{ pageSize: 20 }">
          <template #bodyCell="{ column, record }">
            <template v-if="column.key === 'actions'">
              <a-space>
                <BtnEdit   @click="showModal(record)"/>
                <a-popconfirm title="Delete this tag?" @confirm="deleteItem(record.id)">
                  <BtnDelete/>
                </a-popconfirm>
              </a-space>
            </template>
          </template>
        </a-table>

      <a-modal 
        v-model:open="modal.visible" 
        :title="modal.isEdit ? 'Edit Tag' : 'Create Tag'" 
        @ok="handleOk"
        :confirm-loading="form.processing"
      >
        <a-form layout="vertical">
          <a-form-item label="Name" required>
            <a-input v-model:value="form.name" />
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
  { title: 'Actions', key: 'actions', align: 'right' },
];

const modal = reactive({
  visible: false,
  isEdit: false,
  id: null
});

const form = useForm({
  name: ''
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
    form.put(route('cms.tags.update', modal.id), {
      onSuccess: () => {
        modal.visible = false;
        message.success('Tag updated');
      }
    });
  } else {
    form.post(route('cms.tags.store'), {
      onSuccess: () => {
        modal.visible = false;
        message.success('Tag created');
      }
    });
  }
};

const deleteItem = async (id) => {
  try {
    const res = await axios.delete(`/api/cms/tags/${id}`);
    if (res.data.success) {
      message.success('Tag deleted');
      router.reload();
    }
  } catch (err) {
    message.error('Failed to delete');
  }
};
</script>
