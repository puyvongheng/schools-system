<template>
  <AuthenticatedLayout title="LMS - Library Management">
      <a-page-header
        title="Book Management"
        sub-title="Browse and manage library collection"
  >
        <template #extra>
          <a-space>
             <a-button type="primary" @click="router.get(route('lms.books.create'))">
                <template #icon><PlusOutlined /></template>
                Add New Book
             </a-button>
          </a-space>
        </template>
      </a-page-header>

      <a-card :bordered="false" style="border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
        <!-- Filters -->
        <a-flex gap="16" style="margin-bottom: 24px">
           <a-input v-model:value="filters.search" placeholder="Search by title, author, or ISBN..." style="width: 300px" allow-clear @change="handleSearch" />
           <a-select v-model:value="filters.category_id" style="width: 200px" placeholder="Filter by Category" allow-clear @change="handleSearch">
              <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</a-select-option>
           </a-select>
        </a-flex>

        <!-- Table -->
        <a-table 
          :columns="columns" 
          :data-source="books.data" 
          :pagination="false"
          :loading="loading"
        >
          <template #bodyCell="{ column, record }">
            <template v-if="column.key === 'cover'">
               <a-image :width="60" :src="record.cover_image ? '/storage/' + record.cover_image : 'https://via.placeholder.com/60x80?text=Book'" style="border-radius: 4px" />
            </template>

            <template v-if="column.key === 'category'">
               <a-tag color="blue">{{ record.category?.name }}</a-tag>
            </template>

            <template v-if="column.key === 'status'">
               <a-space direction="vertical" size="small">
                  <a-typography-text type="secondary" style="font-size: 12px">
                    Total Copies: {{ record.copies?.length || 0 }}
                  </a-typography-text>
                  <a-tag :color="getAvailableCount(record) > 0 ? 'success' : 'error'">
                    Available: {{ getAvailableCount(record) }}
                  </a-tag>
               </a-space>
            </template>

            <template v-if="column.key === 'actions'">
               <a-space>
                <BtnEdit @click="router.get(route('lms.books.edit', record.id))"/>
                  <a-popconfirm title="Delete this book?" @confirm="handleDelete(record.id)">
                     <BtnDelete/>
                  </a-popconfirm>
               </a-space>
            </template>
          </template>
        </a-table>

        <a-flex justify="flex-end" style="margin-top: 24px">
           <a-pagination 
            v-model:current="books.current_page" 
            :total="books.total" 
            :page-size="books.per_page"
            @change="handlePageChange"
          />
        </a-flex>
      </a-card>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { PlusOutlined } from '@ant-design/icons-vue';
import { router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import { message } from 'ant-design-vue';
import axios from 'axios';
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
    import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';

const props = defineProps({
  books: Object,
  categories: Array,
  filters: Object
});

const loading = ref(false);
const filters = reactive({
  search: props.filters.search || '',
  category_id: props.filters.category_id || undefined
});

const columns = [
  { title: 'Cover', key: 'cover', width: '80px' },
  { title: 'Book Info', key: 'info', customRender: ({record}) => record.title + ' (' + (record.author || 'Unknown') + ')' },
  { title: 'ISBN', dataIndex: 'isbn' },
  { title: 'Category', key: 'category' },
  { title: 'Status', key: 'status' },
  { title: 'Actions', key: 'actions', align: 'right' },
];

const getAvailableCount = (book) => {
  return book.copies?.filter(c => c.status === 'available').length || 0;
};

const handleSearch = () => {
  router.get(route('lms.books.index'), filters, {
    preserveState: true,
    preserveScroll: true,
    onSuccess: () => loading.value = false
  });
};

const handlePageChange = (page) => {
  router.get(route('lms.books.index'), { ...filters, page }, {
    preserveState: true,
    preserveScroll: true
  });
};

const handleDelete = (id) => {
  axios.delete(route('lms.books.destroy', id)).then(() => {
    message.success('Book deleted');
    router.reload();
  });
};
</script>
