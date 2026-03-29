<template>
  <AuthenticatedLayout title="CMS - Posts">
      
      <!-- HEADER -->
      <a-page-header
        title="CMS Posts"
        sub-title="Manage your news and articles"
        style="padding: 0 0 24px 0;"
      >
        <template #extra>
          <a-space>
            <a-button type="primary" @click="goToCreate">
              <template #icon><PlusOutlined /></template>
              New Post
            </a-button>
          </a-space>
        </template>
      </a-page-header>

      <!-- FILTERS -->
        <a-flex gap="16" wrap="wrap">
          <a-input v-model:value="filters.search" placeholder="Search title..." style="width: 300px" allow-clear @change="handleFilter">
            <template #prefix><SearchOutlined style="color: rgba(0,0,0,.25)" /></template>
          </a-input>
          
          <a-select v-model:value="filters.status" placeholder="Status" style="width: 150px" allow-clear @change="handleFilter">
            <a-select-option value="draft">Draft</a-select-option>
            <a-select-option value="published">Published</a-select-option>
          </a-select>

          <a-button @click="resetFilters">Reset</a-button>
        </a-flex>

        <br>
      <!-- TABLE -->
        <a-table 
          :columns="columns" 
          :data-source="items.data" 
          :pagination="false"
          :loading="loading"
   
         bordered size="small"
        :row-selection="rowSelection" :scroll="{ x: 'max-content' }">
          <template #bodyCell="{ column, record }">
            <template v-if="column.key === 'title'">
              <a-typography-text strong>{{ record.title }}</a-typography-text>
              <br />
              <a-typography-text type="secondary" style="font-size: 12px">{{ record.slug }}</a-typography-text>
            </template>

            <template v-if="column.key === 'status'">
              <a-tag :color="record.status === 'published' ? 'green' : 'orange'">
                {{ record.status.toUpperCase() }}
              </a-tag>
            </template>

            <template v-if="column.key === 'is_featured'">
              <a-tag v-if="record.is_featured" color="blue">FEATURED</a-tag>
              <span v-else>-</span>
            </template>

            <template v-if="column.key === 'categories'">
              <a-space wrap>
                <a-tag v-for="cat in record.categories" :key="cat.id" color="purple">{{ cat.name }}</a-tag>
              </a-space>
            </template>

            <template v-if="column.key === 'tags'">
              <a-space wrap>
                <a-tag v-for="tag in record.tags" :key="tag.id" color="cyan">{{ tag.name }}</a-tag>
              </a-space>
            </template>


  <template v-if="column.key === 'created_at'">
    {{ record.created_at ? dayjs(record.created_at).format('DD/MM/YYYY') : '-' }}
  </template>



<template v-if="column.key === 'actions'">
  <a-row justify="center">
    <a-col :xs="24" :md="0">
      <a-dropdown :trigger="['click']">
        <a-button type="text">
          <template #icon><MoreOutlined /></template>
        </a-button>
        <template #overlay>
          <a-menu>
            <a-menu-item key="edit" @click="editPost(record.id)">
              <div style="display: flex; align-items: center; gap: 8px;">
                <BtnEdit size="small" /> កែប្រែអត្ថបទ
              </div>
            </a-menu-item>
            <a-menu-divider />
            <a-menu-item key="delete" danger>
              <a-popconfirm 
                title="Are you sure to delete this post?" 
                @confirm="deletePost(record.id)"
                ok-text="Yes"
                cancel-text="No"
              >
                <div style="display: flex; align-items: center; gap: 8px;">
                  <BtnDelete size="small" /> លុបអត្ថបទ
                </div>
              </a-popconfirm>
            </a-menu-item>
          </a-menu>
        </template>
      </a-dropdown>
    </a-col>

    <a-col :xs="0" :md="24">
      <a-space>
        <BtnEdit @click="editPost(record.id)" />
        
        <a-popconfirm 
          title="Are you sure to delete this post?" 
          @confirm="deletePost(record.id)"
          ok-text="Yes"
          cancel-text="No"
        >
          <BtnDelete />
        </a-popconfirm>
      </a-space>
    </a-col>
  </a-row>
</template>






          </template>
        </a-table>

        <a-flex justify="center" style="padding: 24px 0;">
          <a-pagination 
            v-model:current="items.current_page" 
            :total="items.total" 
            :page-size="items.per_page"
            @change="handlePageChange"
          />
        </a-flex>

  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ref, reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';
import dayjs from 'dayjs';



    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
    import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';

    
import axios from 'axios';
import { 
  PlusOutlined, SearchOutlined, EditOutlined, 
  DeleteOutlined ,
  MoreOutlined

} from '@ant-design/icons-vue';

const props = defineProps({
  items: Object,
  filters: Object
});

const loading = ref(false);
const filters = reactive({
  search: props.filters.search || '',
  status: props.filters.status || undefined
});

const columns = [
  { title: 'Title', key: 'title', width: '25%' },
  { title: 'Status', key: 'status', align: 'center' },
  { title: 'Featured', key: 'is_featured', align: 'center' },
  { title: 'Categories', key: 'categories' },
  { title: 'Tags', key: 'tags' },
  { title: 'Author', dataIndex: ['user', 'name'] },
{ title: 'Date', key: 'created_at', width: 100 },
  { title: 'Actions', key: 'actions', align: 'center' ,fixed: 'right' },
];

const handleFilter = () => {
  loading.value = true;
  router.get(route('cms.posts.index'), filters, {
    preserveState: true,
    preserveScroll: true,
    onFinish: () => loading.value = false
  });
};

const resetFilters = () => {
  filters.search = '';
  filters.status = undefined;
  handleFilter();
};

const handlePageChange = (page) => {
  router.get(route('cms.posts.index'), { ...filters, page }, {
    preserveState: true,
    preserveScroll: true
  });
};

const goToCreate = () => {
  router.get(route('cms.posts.create'));
};

const editPost = (id) => {
  router.get(route('cms.posts.edit', id));
};

const deletePost = async (id) => {
  try {
    const res = await axios.delete(`/api/cms/posts/${id}`);
    if (res.data.success) {
      message.success('Post deleted successfully');
      router.reload({ preserveScroll: true });
    }
  } catch (err) {
    message.error('Failed to delete post');
  }
};
</script>
