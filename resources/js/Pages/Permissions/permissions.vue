<template>
    <AuthenticatedLayout :header-title="'Permissions'">

        <a-card :bordered="false" class="mb-4">
            <div class="d-flex justify-content-between align-items-center gap-3">

                <a-input-search v-model:value="search" placeholder="Search permissions..." allow-clear
                    @search="handleSearch" style="width: 300px" />

                <a-form layout="inline" @submit.prevent="submitCreate" class="d-flex gap-2">
                    <a-input v-model:value="createForm.name" placeholder="e.g. edit_posts" style="width: 250px" />
                    <a-button type="primary" html-type="submit" :loading="createForm.processing">
                        <PlusOutlined /> Add
                    </a-button>
                </a-form>
            </div>
            <small class="text-danger ms-2" v-if="createForm.errors.name">{{ createForm.errors.name }}</small>
        </a-card>

        <a-card :bordered="false" :body-style="{ padding: '0' }">
            <a-table :dataSource="permissions.data" :pagination="paginationConfig" @change="handleTableChange"
                rowKey="id" size="middle">

                <a-table-column title="#" dataIndex="id" width="80" />

                <a-table-column title="Permission Name" dataIndex="name">
                    <template #default="{ text }">
                        <a-typography-text copyable>{{ text }}</a-typography-text>
                    </template>
                </a-table-column>

                <a-table-column title="Created At" dataIndex="created_at">
                    <template #default="{ text }">
                        {{ dayjs(text).format('DD-MMM-YYYY') }}
                    </template>
                </a-table-column>

                <a-table-column title="Actions" key="action" align="right">
                    <template #default="{ record }">
                        <a-space>
                            <BtnEdit @click="openEditModal(record)" />
                            <a-popconfirm title="Delete this permission?" @confirm="deletePermission(record.id)">
                                <BtnDelete />
                            </a-popconfirm>
                        </a-space>
                    </template>
                </a-table-column>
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
    import { PlusOutlined } from '@ant-design/icons-vue';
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
    const search = ref(props.filters.search || '');
    const editModalVisible = ref(false);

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
    const handleSearch = () => {
        router.get(route('permissions.index'), { search: search.value }, { preserveState: true, replace: true });
    };
    watch(search, debounce((val) => {
        router.get(route('permissions.index'), { search: val }, { preserveState: true, replace: true });
    }, 500));

    const handleTableChange = (pagination) => {
        router.get(route('permissions.index'), { page: pagination.current, search: search.value }, { preserveState: true });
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