<template>
  <AuthenticatedLayout title="LMS - Locations">
      <a-page-header
        title="Library Locations"
        sub-title="Manage library storage locations (Rooms, Shelves, Floors)"
      >
        <template #extra>
          <a-button type="primary" @click="showModal()">
            <template #icon><PlusOutlined /></template>
            Add Location
          </a-button>
        </template>
      </a-page-header>

      <a-card :bordered="false" style="border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
        <a-table :columns="columns" :data-source="locations" row-key="id">
          <template #bodyCell="{ column, record }">
            <template v-if="column.key === 'actions'">
              <a-space>
                <BtnEdit  @click="showModal(record)"/>
                <a-popconfirm title="Are you sure?" @confirm="deleteLocation(record.id)">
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
        :title="form.id ? 'Edit Location' : 'Add Location'"
        @ok="handleOk"
        :confirm-loading="form.processing"
      >
        <a-form layout="vertical">
          <a-form-item label="Room">
            <a-input v-model:value="form.room" placeholder="Enter room name/number" />
          </a-form-item>
          <a-form-item label="Shelf">
            <a-input v-model:value="form.shelf" placeholder="Enter shelf ID/location" />
          </a-form-item>
          <a-form-item label="Floor">
            <a-input v-model:value="form.floor" placeholder="Enter floor number" />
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
  locations: Array
});

const isModalVisible = ref(false);

const columns = [
  { title: 'Room', dataIndex: 'room', key: 'room' },
  { title: 'Shelf', dataIndex: 'shelf', key: 'shelf' },
  { title: 'Floor', dataIndex: 'floor', key: 'floor' },
  { title: 'Actions', key: 'actions', align: 'right' }
];

const form = useForm({
  id: null,
  room: '',
  shelf: '',
  floor: ''
});

const showModal = (record = null) => {
  if (record) {
    form.id = record.id;
    form.room = record.room;
    form.shelf = record.shelf;
    form.floor = record.floor;
  } else {
    form.reset();
    form.id = null;
  }
  isModalVisible.value = true;
};

const handleOk = () => {
  if (form.id) {
    form.put(route('lms.locations.update', form.id), {
      onSuccess: () => {
        isModalVisible.value = false;
        message.success('Location updated successfully');
      }
    });
  } else {
    form.post(route('lms.locations.store'), {
      onSuccess: () => {
        isModalVisible.value = false;
        message.success('Location created successfully');
      }
    });
  }
};

const deleteLocation = (id) => {
  form.delete(route('lms.locations.destroy', id), {
    onSuccess: () => message.success('Location deleted successfully')
  });
};
</script>
