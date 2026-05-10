<template>
  <AuthenticatedLayout :title="t('cms_posts')">
    <div class="font-['Kantumruy_Pro'] space-y-8">
      <PageHeader :title="t('cms_posts')" :sub-title="t('manage_news_articles')">
        <template #extra>
          <Btn v-if="hasPermission('create_cms')" 
            @click="goToCreate"
            shape="round"
            gradient="primary"
            :iconName="PlusOutlined"
            :text="t('create_new') || 'Create New'"
            class="!px-6 !py-2.5 !rounded-xl"
          />
        </template>
      </PageHeader>

      <div class="bg-white dark:bg-antdark rounded-[2rem] shadow-xl border dark:border-slate-800 overflow-hidden">
        <a-table
          :columns="columns"
          :data-source="items.data"
          :pagination="paginationConfig"
          :loading="loading"
          size="middle"
          :row-selection="rowSelection"
          :scroll="{ x: 'max-content' }"
          @change="handleTableChange"
          class="premium-table"
        >
          <!-- ── Header Cell ── -->
          <template #headerCell="{ column }">
            <span v-if="column.key === 'title' && filters.search" class="text-primary" :style="{ color: token.colorPrimary }">
              {{ column.title }}
            </span>
            <span v-else-if="column.key === 'status' && filters.status" class="text-primary" :style="{ color: token.colorPrimary }">
              {{ column.title }}
            </span>
          </template>

          <!-- ── Custom Search Dropdown ── -->
          <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
            <div class="p-4 bg-white dark:bg-antdark rounded-2xl shadow-2xl border dark:border-slate-800 space-y-3">
              <a-input
                ref="searchInput"
                :placeholder="`Search ${column.title}`"
                :value="selectedKeys[0]"
                class="!rounded-xl"
                @change="e => setSelectedKeys(e.target.value ? [e.target.value] : [])"
                @pressEnter="handleSearchCustom(selectedKeys, confirm)"
              />
              <div class="flex gap-2">
                <Btn @click="handleSearchCustom(selectedKeys, confirm)"
                  size="small"
                  shape="round"
                  gradient="primary"
                  :iconName="SearchOutlined"
                  :text="t('search')"
                  class="flex-1 !rounded-lg"
                />
                <Btn @click="handleReset(clearFilters, confirm)"
                  size="small"
                  shape="round"
                  :text="t('reset')"
                  class="flex-1 !rounded-lg bg-slate-100 dark:bg-white/5 !text-slate-600 dark:!text-slate-400"
                />
              </div>
            </div>
          </template>

          <!-- ── Custom Filter Icon ── -->
          <template #customFilterIcon="{ filtered, column }">
            <search-outlined v-if="column.key === 'title'" :class="filtered ? 'text-primary' : 'text-slate-400'" />
            <filter-outlined v-else-if="column.key === 'status'" :class="filtered ? 'text-primary' : 'text-slate-400'" />
          </template>

          <!-- ── Body Cells ── -->
          <template #bodyCell="{ column, record }">
            <!-- Title -->
            <template v-if="column.key === 'title'">
              <div class="space-y-1">
                <div class="text-sm font-black text-slate-900 dark:text-white">
                  <template v-if="filters.search">
                    <template v-for="(fragment, i) in record.title.toString().split(new RegExp(`(?<=${filters.search})|(?=${filters.search})`, 'i'))" :key="i">
                      <mark v-if="fragment.toLowerCase() === filters.search.toLowerCase()" class="bg-amber-200 dark:bg-amber-500/30 dark:text-amber-200 px-0.5 rounded-sm">{{ fragment }}</mark>
                      <template v-else>{{ fragment }}</template>
                    </template>
                  </template>
                  <template v-else>{{ record.title }}</template>
                </div>
                <div class="text-[10px] font-mono text-slate-400 uppercase tracking-wider">{{ record.slug }}</div>
              </div>
            </template>

            <!-- Status -->
            <template v-if="column.key === 'status'">
              <div class="inline-flex items-center px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest"
                :class="record.status === 'published' ? 'bg-emerald-500/10 text-emerald-500' : 'bg-amber-500/10 text-amber-500'">
                {{ t(record.status) }}
              </div>
            </template>

            <!-- Featured -->
            <template v-if="column.key === 'is_featured'">
              <div v-if="record.is_featured" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-500/10 text-blue-500 text-[10px] font-black uppercase tracking-widest">
                <StarFilled class="text-[10px]" /> {{ t('featured') }}
              </div>
              <span v-else class="text-slate-300 dark:text-slate-700">—</span>
            </template>

            <!-- Categories -->
            <template v-if="column.key === 'categories'">
              <div class="flex flex-wrap gap-1.5">
                <span v-for="cat in record.categories" :key="cat.id" 
                  class="px-2.5 py-0.5 rounded-lg bg-purple-500/10 text-purple-500 text-[10px] font-bold">
                  {{ cat.name }}
                </span>
              </div>
            </template>

            <!-- Tags -->
            <template v-if="column.key === 'tags'">
              <div class="flex flex-wrap gap-1.5">
                <span v-for="tag in record.tags" :key="tag.id" 
                  class="px-2.5 py-0.5 rounded-lg bg-cyan-500/10 text-cyan-500 text-[10px] font-bold">
                  #{{ tag.name }}
                </span>
              </div>
            </template>

            <!-- Date -->
            <template v-if="column.key === 'created_at'">
              <span class="text-xs font-bold text-slate-500 dark:text-slate-400">
                {{ record.created_at ? dayjs(record.created_at).format('DD/MM/YYYY') : '-' }}
              </span>
            </template>

            <!-- Actions -->
            <template v-if="column.key === 'actions'">
              <div class="flex justify-center gap-2">
                <Btn v-if="hasPermission('edit_cms')" @click="editPost(record.id)"
                  shape="round"
                  :iconName="EditOutlined"
                  class="!p-2 !h-auto !rounded-xl bg-blue-500/10 !text-blue-500 hover:!bg-blue-500 hover:!text-white"
                />
                <a-popconfirm v-if="hasPermission('delete_cms')"
                  :title="t('msg_delete_post_confirm')"
                  @confirm="deletePost(record.id)"
                  placement="topRight"
                >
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
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { message, theme } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';
import dayjs from 'dayjs';
import axios from 'axios';
import {
  PlusOutlined,
  SearchOutlined,
  FilterOutlined,
  EditOutlined,
  DeleteOutlined,
  StarFilled
} from '@ant-design/icons-vue';
import Btn from '@/Pages/components/buttons/Btn.vue';
import { usePermission } from '@/Pages/Permissions/usePermission';

const { useToken } = theme;
const { token } = useToken();
const { hasPermission } = usePermission();
const { t } = useI18n();

const props = defineProps({
  items:   Object,
  filters: Object,
});

const loading     = ref(false);
const searchInput = ref(null);

const columns = computed(() => [
  {
    title: t('title'),
    key: 'title',
    width: '30%',
    customFilterDropdown: true,
    filteredValue: props.filters.search ? [props.filters.search] : null,
  },
  {
    title: t('status'),
    key: 'status',
    align: 'center',
    filters: [
      { text: t('draft'),     value: 'draft' },
      { text: t('published'), value: 'published' },
    ],
    filteredValue: props.filters.status ? [props.filters.status] : null,
    filterMultiple: false,
  },
  {
    title: t('featured'),
    key: 'is_featured',
    align: 'center',
  },
  {
    title: t('categories'),
    key: 'categories',
  },
  {
    title: t('tags'),
    key: 'tags',
  },
  {
    title: t('author'),
    dataIndex: ['user', 'name'],
    key: 'author',
  },
  {
    title: t('date'),
    key: 'created_at',
    width: 110,
    sorter: true,
  },
  ...(hasPermission(['edit_cms', 'delete_cms']) ? [{
    title: t('actions'),
    key: 'actions',
    align: 'center',
    fixed: 'right',
    width: 120,
  }] : []),
]);

const paginationConfig = computed(() => ({
  total:           props.items.total,
  current:         props.items.current_page,
  pageSize:        props.items.per_page,
  showSizeChanger: false,
  showTotal:       (total) => `Total ${total} posts`,
}));

const rowSelection = {
  onChange: (selectedRowKeys) => {
    console.log('Selected:', selectedRowKeys);
  },
};

const handleSearchCustom = (selectedKeys, confirm) => {
  confirm();
  router.get(route('cms.posts.index'), { search: selectedKeys[0], status: props.filters.status }, {
    preserveState: true, replace: true,
    onStart:  () => loading.value = true,
    onFinish: () => loading.value = false,
  });
};

const handleReset = (clearFilters, confirm) => {
  clearFilters();
  confirm();
  router.get(route('cms.posts.index'), { search: null, status: props.filters.status }, {
    preserveState: true, replace: true,
    onStart:  () => loading.value = true,
    onFinish: () => loading.value = false,
  });
};

const handleTableChange = (pagination, tableFilters, sorter) => {
  router.get(route('cms.posts.index'), {
    page:       pagination.current,
    search:     props.filters.search,
    status:     tableFilters.status?.[0] ?? null,
    sort_field: sorter.field ?? null,
    sort_order: sorter.order === 'ascend' ? 'asc' : (sorter.order === 'descend' ? 'desc' : null),
  }, {
    preserveState: true,
    preserveScroll: true,
    onStart:  () => loading.value = true,
    onFinish: () => loading.value = false,
  });
};

const goToCreate = () => router.get(route('cms.posts.create'));
const editPost   = (id) => router.get(route('cms.posts.edit', id));

const deletePost = async (id) => {
  try {
    const res = await axios.delete(`/api/cms/posts/${id}`);
    if (res.data.success) {
      message.success(t('msg_post_deleted'));
      router.reload({ preserveScroll: true });
    }
  } catch {
    message.error(t('msg_failed_delete_post'));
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
</style>






