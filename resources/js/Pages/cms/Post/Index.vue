<template>
  <AuthenticatedLayout>
    <a-card :bordered="false" class="main-card">
      <template #title>
        <PageHeader :title="t('cms_posts')" :sub-title="t('manage_news_articles')" />
      </template>
      <template #extra>
        <a-button v-if="hasPermission('cms.posts.create')" type="primary" shape="round" @click="goToCreate">
          <template #icon><PlusOutlined /></template>
          {{ t('create_new') }}
        </a-button>
      </template>

      <a-table
        :columns="columns"
        :data-source="items.data"
        :pagination="paginationConfig"
        :loading="loading"
        :scroll="{ x: 'max-content' }"
        @change="handleTableChange"
      >
        <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
          <a-card size="small" class="search-card">
            <a-space direction="vertical" style="width: 100%">
              <a-input
                :placeholder="t('search')"
                :value="selectedKeys[0]"
                @change="e => setSelectedKeys(e.target.value ? [e.target.value] : [])"
                @pressEnter="handleSearchCustom(selectedKeys, confirm)"
              />
              <a-space>
                <a-button type="primary" size="small" @click="handleSearchCustom(selectedKeys, confirm)">
                  <template #icon><SearchOutlined /></template>
                  {{ t('search') }}
                </a-button>
                <a-button size="small" @click="handleReset(clearFilters, confirm)">
                  {{ t('reset') }}
                </a-button>
              </a-space>
            </a-space>
          </a-card>
        </template>

        <template #customFilterIcon="{ filtered }">
          <SearchOutlined :style="{ color: filtered ? token.colorPrimary : undefined }" />
        </template>

        <template #bodyCell="{ column, record }">
          <template v-if="column.key === 'featured_image'">
            <a-image
              v-if="record.featured_image"
              :width="60"
              :src="'/storage/' + record.featured_image"
              :style="{ borderRadius: token.borderRadiusSM + 'px', objectFit: 'cover', height: '40px' }"
            />
            <a-typography-text v-else type="secondary">-</a-typography-text>
          </template>

          <template v-if="column.key === 'title'">
            <a-typography-text strong>
              <template v-if="filters.search">
                <template v-for="(f, i) in record.title.toString().split(new RegExp(`(?<=${filters.search})|(?=${filters.search})`, 'i'))" :key="i">
                  <mark v-if="f.toLowerCase() === filters.search.toLowerCase()">{{ f }}</mark>
                  <template v-else>{{ f }}</template>
                </template>
              </template>
              <template v-else>{{ record.title }}</template>
            </a-typography-text>
            <br />
            <a-typography-text type="secondary" size="small">{{ record.slug }}</a-typography-text>
          </template>

          <template v-if="column.key === 'status'">
            <a-tag :color="record.status === 'published' ? 'success' : 'orange'">
              {{ t(record.status).toUpperCase() }}
            </a-tag>
          </template>

          <template v-if="column.key === 'is_featured'">
            <a-tag v-if="record.is_featured" color="gold">
              <template #icon><StarFilled /></template>
              {{ t('featured') }}
            </a-tag>
            <span v-else>-</span>
          </template>

          <template v-if="column.key === 'type'">
            <a-tag v-if="record.category" color="cyan">{{ record.category.name }}</a-tag>
            <span v-else>-</span>
          </template>

          <template v-if="column.key === 'categories'">
            <a-space wrap>
              <a-tag v-for="cat in record.categories" :key="cat.id" color="blue">{{ cat.name }}</a-tag>
            </a-space>
          </template>

          <template v-if="column.key === 'tags'">
            <a-space wrap>
              <a-tag v-for="tag in record.tags" :key="tag.id">#{{ tag.name }}</a-tag>
            </a-space>
          </template>

          <template v-if="column.key === 'created_at'">
            {{ dayjs(record.created_at).format('DD/MM/YYYY') }}
          </template>

          <template v-if="column.key === 'actions'">
            <a-space>
              <a-button v-if="hasPermission('cms.posts.edit')" type="text" shape="circle" @click="editPost(record.id)">
                <template #icon><EditOutlined /></template>
              </a-button>
              <a-popconfirm v-if="hasPermission('cms.posts.delete')" :title="t('msg_delete_post_confirm')" @confirm="deletePost(record.id)">
                <a-button type="text" shape="circle" danger>
                  <template #icon><DeleteOutlined /></template>
                </a-button>
              </a-popconfirm>
            </a-space>
          </template>
        </template>
      </a-table>
    </a-card>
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
import { PlusOutlined, SearchOutlined, EditOutlined, DeleteOutlined, StarFilled } from '@ant-design/icons-vue';
import { usePermission } from '@/Pages/Permissions/usePermission';

const { useToken } = theme;
const { token } = useToken();
const { hasPermission } = usePermission();
const { t } = useI18n();

const props = defineProps({ items: Object, filters: Object });
const loading = ref(false);

const columns = computed(() => [
  { title: t('featured_image'), key: 'featured_image', width: 80, align: 'center' },
  { title: t('title'), key: 'title', width: '35%', customFilterDropdown: true, filteredValue: props.filters.search ? [props.filters.search] : null },
  { title: t('status'), key: 'status', align: 'center', filters: [{ text: t('draft'), value: 'draft' }, { text: t('published'), value: 'published' }], filteredValue: props.filters.status ? [props.filters.status] : null, filterMultiple: false },
  { title: t('featured'), key: 'is_featured', align: 'center' },
  { title: t('info_type'), key: 'type', align: 'center' },
  { title: t('categories'), key: 'categories' },
  { title: t('tags'), key: 'tags' },
  { title: t('author'), dataIndex: ['user', 'name'], key: 'author' },
  { title: t('date'), key: 'created_at', width: 110, sorter: true },
  ...(hasPermission(['cms.posts.edit', 'cms.posts.delete']) ? [{ title: t('actions'), key: 'actions', align: 'center', fixed: 'right', width: 100 }] : []),
]);

const paginationConfig = computed(() => ({
  total: props.items.total,
  current: props.items.current_page,
  pageSize: props.items.per_page,
  showSizeChanger: false,
  showTotal: (total) => `Total ${total}`,
}));

const handleSearchCustom = (selectedKeys, confirm) => {
  confirm();
  router.get(route('cms.posts.index'), { search: selectedKeys[0], status: props.filters.status }, { 
    preserveState: true, replace: true, onStart: () => loading.value = true, onFinish: () => loading.value = false 
  });
};

const handleReset = (clearFilters, confirm) => {
  clearFilters(); confirm();
  router.get(route('cms.posts.index'), { search: null, status: props.filters.status }, { 
    preserveState: true, replace: true, onStart: () => loading.value = true, onFinish: () => loading.value = false 
  });
};

const handleTableChange = (pagination, tableFilters, sorter) => {
  router.get(route('cms.posts.index'), {
    page: pagination.current,
    search: props.filters.search,
    status: tableFilters.status?.[0] ?? null,
    sort_field: sorter.field ?? null,
    sort_order: sorter.order === 'ascend' ? 'asc' : (sorter.order === 'descend' ? 'desc' : null),
  }, { preserveState: true, preserveScroll: true, onStart: () => loading.value = true, onFinish: () => loading.value = false });
};

const goToCreate = () => router.get(route('cms.posts.create'));
const editPost = (id) => router.get(route('cms.posts.edit', id));
const deletePost = async (id) => {
  try {
    const res = await axios.delete(`/api/cms/posts/${id}`);
    if (res.data.success) { message.success(t('msg_post_deleted')); router.reload({ preserveScroll: true }); }
  } catch { message.error(t('msg_failed_delete_post')); }
};
</script>

<style scoped>
.main-card {
  margin: 24px;
  background: transparent;
}
.search-card {
  width: 250px;
  box-shadow: v-bind('token.boxShadowSecondary');
}
:deep(.ant-card-head) {
  padding: 0;
  border-bottom: none;
}
</style>




