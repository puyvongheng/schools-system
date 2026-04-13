<template>
    <AuthenticatedLayout :header-title="'Permissions'">
<a-card :bordered="false" class="mb-4">
  <a-row :gutter="[16, 16]" align="middle" justify="space-between">
    <a-col :xs="24" :md="10" :lg="8">
      <!-- External search removed as requested -->
    </a-col>

    <a-col :xs="24" :md="14" :lg="12">
      <a-form layout="inline" @submit.prevent="submitCreate" style="justify-content: flex-end">
        <a-row :gutter="8" style="width: 100%" justify="end">
          <a-col flex="auto">
            <a-form-item :help="createForm.errors.name" :validate-status="createForm.errors.name ? 'error' : ''">
              <a-input 
                v-model:value="createForm.name" 
                placeholder="e.g. edit_posts" 
                style="width: 250px" 
              />
            </a-form-item>
          </a-col>
          <a-col flex="none">
            <a-button type="primary" html-type="submit" :loading="createForm.processing">
              <PlusOutlined /> Add
            </a-button>
          </a-col>
        </a-row>
      </a-form>
    </a-col>
  </a-row>
</a-card>

        <a-card :bordered="false" :body-style="{ padding: '0' }">
            <a-table :dataSource="permissions.data" :columns="columns" :pagination="paginationConfig" @change="handleTableChange"
                rowKey="id" size="middle">

                <template #headerCell="{ column }">
                    <span v-if="column.key === 'name' && filters.search" style="color: #1890ff">
                        {{ column.title }}
                    </span>
                </template>

                <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                    <div style="padding: 8px">
                        <a-input
                            ref="searchInput"
                            :placeholder="`Search ${column.title}`"
                            :value="selectedKeys[0]"
                            style="width: 188px; margin-bottom: 8px; display: block"
                            @change="e => setSelectedKeys(e.target.value ? [e.target.value] : [])"
                            @pressEnter="handleSearchCustom(selectedKeys, confirm, column.dataIndex)"
                        />
                        <a-button
                            type="primary"
                            size="small"
                            style="width: 90px; margin-right: 8px"
                            @click="handleSearchCustom(selectedKeys, confirm, column.dataIndex)"
                        >
                            <template #icon><SearchOutlined /></template>
                            Search
                        </a-button>
                        <a-button size="small" style="width: 90px" @click="handleReset(clearFilters, confirm)">
                            Reset
                        </a-button>
                    </div>
                </template>

                <template #customFilterIcon="{ filtered, column }">
                    <search-outlined v-if="column.key === 'name'" :style="{ color: filtered ? '#108ee9' : undefined }" />
                </template>

                <template #bodyCell="{ text, record, column, index }">
                    <template v-if="column.key === 'index'">
                        {{ (permissions.current_page - 1) * permissions.per_page + index + 1 }}
                    </template>

                    <template v-if="column.key === 'name'">
                        <span v-if="filters.search">
                            <template
                                v-for="(fragment, i) in text
                                    .toString()
                                    .split(new RegExp(`(?<=${filters.search})|(?=${filters.search})`, 'i'))"
                            >
                                <mark
                                    v-if="fragment.toLowerCase() === filters.search.toLowerCase()"
                                    :key="i"
                                    style="background-color: #ffc069; padding: 0px"
                                >
                                    {{ fragment }}
                                </mark>
                                <template v-else>{{ fragment }}</template>
                            </template>
                            <a-typography-text copyable :content="text" style="margin-left: 8px" />
                        </span>
                        <template v-else>
                            <a-typography-text copyable>{{ text }}</a-typography-text>
                        </template>
                    </template>

                    <template v-if="column.key === 'created_at'">
                        {{ dayjs(text).format('DD-MMM-YYYY') }}
                    </template>

                    <template v-if="column.key === 'action'">
                        <a-space>
                            <BtnEdit @click="openEditModal(record)" />
                            <a-popconfirm title="Delete this permission?" @confirm="deletePermission(record.id)">
                                <BtnDelete />
                            </a-popconfirm>
                        </a-space>
                    </template>
                </template>
            </a-table>
        </a-card>

        <a-modal v-model:open="editModalVisible" title="Edit Permission" @ok="submitEdit"
            :confirmLoading="editForm.processing">
            <a-form layout="vertical" class="mt-3">
                <a-form-item label="Name" required>
                    <a-input v-model:value="editForm.name" />
                    <small class="text-danger" v-if="editForm.errors.name">{{ editForm.errors.name }}</small>
                </a-form-item>
            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, watch, computed } from 'vue';
    import { useForm, router } from '@inertiajs/vue3';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
    import { message } from 'ant-design-vue';
    import { PlusOutlined, SearchOutlined } from '@ant-design/icons-vue';
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import dayjs from 'dayjs';
    import { debounce } from 'lodash';

    // 1. Props
    const props = defineProps({
        permissions: Object, // Paginated object
        filters: Object
    });

    // 2. State
    const searchInput = ref(null);
    const editModalVisible = ref(false);

    const columns = computed(() => [
        {
            title: '#',
            key: 'index',
            width: '80px',
        },
        {
            title: 'Permission Name',
            dataIndex: 'name',
            key: 'name',
            customFilterDropdown: true,
        },
        {
            title: 'Created At',
            dataIndex: 'created_at',
            key: 'created_at',
        },
        {
            title: 'Actions',
            key: 'action',
            align: 'right',
        },
    ])

    const createForm = useForm({ name: '' });
    const editForm = useForm({ id: null, name: '' });

    // 3. Computed Pagination
    const paginationConfig = computed(() => ({
        total: props.permissions.total,
        current: props.permissions.current_page,
        pageSize: props.permissions.per_page,
        showSizeChanger: false,
        showTotal: (total) => `Total: ${total}`,
    }));

    // 4. Actions

    // Search Logic
    const handleSearchCustom = (selectedKeys, confirm, dataIndex) => {
        confirm();
        router.get(route('permissions.index'), { search: selectedKeys[0] }, { preserveState: true, replace: true });
    };

    const handleReset = (clearFilters, confirm) => {
        clearFilters();
        confirm();
        router.get(route('permissions.index'), { search: null }, { preserveState: true, replace: true });
    };

    const handleTableChange = (pagination) => {
        router.get(route('permissions.index'), { page: pagination.current, search: props.filters.search }, { preserveState: true });
    };

    // Create
    const submitCreate = () => {
        if (!createForm.name) return;
        createForm.post(route('permissions.store'), {
            onSuccess: () => {
                message.success('Permission Added');
                createForm.reset();
            }
        });
    };

    // Edit
    const openEditModal = (record) => {
        editForm.id = record.id;
        editForm.name = record.name;
        editForm.clearErrors();
        editModalVisible.value = true;
    };

    const submitEdit = () => {
        editForm.put(route('permissions.update', editForm.id), {
            onSuccess: () => {
                editModalVisible.value = false;
                message.success('Permission Updated');
            }
        });
    };

    // Delete
    const deletePermission = (id) => {
        router.delete(route('permissions.destroy', id), {
            onSuccess: () => message.success('Permission Deleted')
        });
    };
</script>