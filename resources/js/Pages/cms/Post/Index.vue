<template>
  <AuthenticatedLayout :title="t('cms_posts')">

    <!-- HEADER -->
    <a-page-header
      class="responsive-header"
      :title="t('cms_posts')"
      :sub-title="t('manage_news_articles')"
      style="padding: 0 0 24px 0;"
    >
      <template #extra>
        <a-space wrap>
          <a-button type="primary" @click="goToCreate">
            <template #icon><PlusOutlined /></template>
            {{ t('new_post') }}
          </a-button>
        </a-space>
      </template>
    </a-page-header>

    <!-- TABLE -->
    <a-table
      :columns="columns"
      :data-source="items.data"
      :pagination="paginationConfig"
      :loading="loading"
      bordered
      size="small"
      :row-selection="rowSelection"
      :scroll="{ x: 'max-content' }"
      @change="handleTableChange"
    >
      <!-- Highlight active-filter column title in blue -->
      <template #headerCell="{ column }">
        <span v-if="column.key === 'title' && filters.search" style="color: #1890ff">
          {{ column.title }}
        </span>
        <span v-else-if="column.key === 'status' && filters.status" style="color: #1890ff">
          {{ column.title }}
        </span>
      </template>

      <!-- ── Custom Search Dropdown (Title) ── -->
      <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
        <div style="padding: 8px">
          <a-input
            ref="searchInput"
            :placeholder="`Search ${column.title}`"
            :value="selectedKeys[0]"
            style="width: 200px; margin-bottom: 8px; display: block"
            @change="e => setSelectedKeys(e.target.value ? [e.target.value] : [])"
            @pressEnter="handleSearchCustom(selectedKeys, confirm)"
          />
          <a-button
            type="primary"
            size="small"
            style="width: 90px; margin-right: 8px"
            @click="handleSearchCustom(selectedKeys, confirm)"
          >
            <template #icon><SearchOutlined /></template>
            {{ t('search') }}
          </a-button>
          <a-button size="small" style="width: 90px" @click="handleReset(clearFilters, confirm)">
            {{ t('reset') }}
          </a-button>
        </div>
      </template>

      <!-- ── Custom Filter Icon ── -->
      <template #customFilterIcon="{ filtered, column }">
        <search-outlined
          v-if="column.key === 'title'"
          :style="{ color: filtered ? '#108ee9' : undefined }"
        />
        <filter-outlined
          v-else-if="column.key === 'status'"
          :style="{ color: filtered ? '#108ee9' : undefined }"
        />
      </template>

      <!-- ── Body Cells ── -->
      <template #bodyCell="{ column, record }">

        <!-- Title with search highlight -->
        <template v-if="column.key === 'title'">
          <a-typography-text strong>
            <template v-if="filters.search">
              <template
                v-for="(fragment, i) in record.title
                  .toString()
                  .split(new RegExp(`(?<=${filters.search})|(?=${filters.search})`, 'i'))"
                :key="i"
              >
                <mark
                  v-if="fragment.toLowerCase() === filters.search.toLowerCase()"
                  style="background-color: #ffc069; padding: 0"
                >{{ fragment }}</mark>
                <template v-else>{{ fragment }}</template>
              </template>
            </template>
            <template v-else>{{ record.title }}</template>
          </a-typography-text>
          <br />
          <a-typography-text type="secondary" style="font-size: 12px">{{ record.slug }}</a-typography-text>
        </template>

        <!-- Status badge -->
        <template v-if="column.key === 'status'">
          <a-tag :color="record.status === 'published' ? 'green' : 'orange'">
            {{ t(record.status) }}
          </a-tag>
        </template>

        <!-- Featured -->
        <template v-if="column.key === 'is_featured'">
          <a-tag v-if="record.is_featured" color="blue">{{ t('featured') }}</a-tag>
          <span v-else>-</span>
        </template>

        <!-- Categories -->
        <template v-if="column.key === 'categories'">
          <a-space wrap>
            <a-tag v-for="cat in record.categories" :key="cat.id" color="purple">{{ cat.name }}</a-tag>
          </a-space>
        </template>

        <!-- Tags -->
        <template v-if="column.key === 'tags'">
          <a-space wrap>
            <a-tag v-for="tag in record.tags" :key="tag.id" color="cyan">{{ tag.name }}</a-tag>
          </a-space>
        </template>

        <!-- Date -->
        <template v-if="column.key === 'created_at'">
          {{ record.created_at ? dayjs(record.created_at).format('DD/MM/YYYY') : '-' }}
        </template>

        <!-- Actions -->
        <template v-if="column.key === 'actions'">
          <a-row justify="center">
            <!-- Mobile: dropdown -->
            <a-col :xs="24" :md="0">
              <a-dropdown :trigger="['click']">
                <a-button type="text">
                  <template #icon><MoreOutlined /></template>
                </a-button>
                <template #overlay>
                  <a-menu>
                    <a-menu-item key="edit" @click="editPost(record.id)">
                      <div style="display: flex; align-items: center; gap: 8px;">
                        <BtnEdit size="small" /> {{ t('edit_post') }}
                      </div>
                    </a-menu-item>
                    <a-menu-divider />
                    <a-menu-item key="delete" danger>
                      <a-popconfirm
                        :title="t('msg_delete_post_confirm')"
                        @confirm="deletePost(record.id)"
                        :ok-text="t('yes')"
                        :cancel-text="t('no')"
                      >
                        <div style="display: flex; align-items: center; gap: 8px;">
                          <BtnDelete size="small" /> {{ t('delete_post') }}
                        </div>
                      </a-popconfirm>
                    </a-menu-item>
                  </a-menu>
                </template>
              </a-dropdown>
            </a-col>

            <!-- Desktop: inline buttons -->
            <a-col :xs="0" :md="24">
              <a-space>
                <BtnEdit @click="editPost(record.id)" />
                <a-popconfirm
                  :title="t('msg_delete_post_confirm')"
                  @confirm="deletePost(record.id)"
                  :ok-text="t('yes')"
                  :cancel-text="t('no')"
                >
                  <BtnDelete />
                </a-popconfirm>
              </a-space>
            </a-col>
          </a-row>
        </template>

      </template>
    </a-table>

  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';
import dayjs from 'dayjs';
import axios from 'axios';
import {
  PlusOutlined,
  SearchOutlined,
  FilterOutlined,
  MoreOutlined,
} from '@ant-design/icons-vue';

import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import BtnEdit   from '@/Pages/components/buttons/BtnEdit.vue';

const { t } = useI18n();

const props = defineProps({
  items:   Object,
  filters: Object,
});

const loading     = ref(false);
const searchInput = ref(null);

// ── Columns ────────────────────────────────────────────────────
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
  {
    title: t('actions'),
    key: 'actions',
    align: 'center',
    fixed: 'right',
    width: 100,
  },
]);

// ── Pagination ─────────────────────────────────────────────────
const paginationConfig = computed(() => ({
  total:           props.items.total,
  current:         props.items.current_page,
  pageSize:        props.items.per_page,
  showSizeChanger: false,
  showTotal:       (total) => `Total ${total} posts`,
}));

// ── Row selection (kept for bulk actions) ──────────────────────
const rowSelection = {
  onChange: (selectedRowKeys) => {
    // extend bulk-action logic here if needed
    console.log('Selected:', selectedRowKeys);
  },
};

// ── Custom title search dropdown ───────────────────────────────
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

// ── Table change (built-in status filter + pagination + sorter) ─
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

// ── Navigation ────────────────────────────────────────────────
const goToCreate = () => router.get(route('cms.posts.create'));
const editPost   = (id) => router.get(route('cms.posts.edit', id));

// ── Delete ────────────────────────────────────────────────────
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
@media (max-width: 576px) {
  .responsive-header :deep(.ant-page-header-heading) {
    flex-direction: column;
    align-items: flex-start;
  }
  .responsive-header :deep(.ant-page-header-heading-extra) {
    margin-top: 16px;
    width: 100%;
  }
  .responsive-header :deep(.ant-page-header-heading-extra .ant-space) {
    width: 100%;
  }
}
</style>
