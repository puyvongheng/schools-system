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

<template>
    <AuthenticatedLayout :header-title="t('rooms')">
        <Head :title="t('rooms')" />

        <a-page-header
            :title="t('rooms')"
            :sub-title="t('manage_rooms')"
            class="responsive-header"
            style="padding: 0 0 24px 0;"
        >
            <template #extra>
                <a-space wrap>
                    <a-button type="primary" @click="openModal">
                        <template #icon><PlusCircleOutlined /></template>
                        {{ t('add_room') }}
                    </a-button>
                </a-space>
            </template>
        </a-page-header>

        <!-- Table -->
        <a-table 
            :dataSource="rooms.data" 
            :columns="columns" 
            rowKey="id" 
            :pagination="false" 
            @change="handleTableChange"
        >
            <!-- Custom Filter Dropdown -->
            <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                <div style="padding: 8px">
                    <a-input
                        ref="searchInput"
                        :placeholder="`Search ${column.dataIndex}`"
                        :value="selectedKeys[0]"
                        style="width: 188px; margin-bottom: 8px; display: block"
                        @change="e => setSelectedKeys(e.target.value ? [e.target.value] : [])"
                        @pressEnter="handleSearch(selectedKeys, confirm, column.dataIndex)"
                    />
                    <a-button
                        type="primary"
                        size="small"
                        style="width: 90px; margin-right: 8px"
                        @click="handleSearch(selectedKeys, confirm, column.dataIndex)"
                    >
                        <template #icon><SearchOutlined /></template>
                        Search
                    </a-button>
                    <a-button size="small" style="width: 90px" @click="handleReset(clearFilters, confirm)">
                        Reset
                    </a-button>
                </div>
            </template>

            <!-- Custom Filter Icon -->
            <template #customFilterIcon="{ filtered }">
                <search-outlined :style="{ color: filtered ? '#108ee9' : undefined }" />
            </template>

            <!-- Body Cell -->
            <template #bodyCell="{ text, record, column, index }">
                <template v-if="column.key === 'index'">
                    {{ index + 1 }}
                </template>

                <template v-if="column.key === 'name'">
                    <span v-if="filters.search">
                        <template
                            v-for="(fragment, i) in text.toString().split(new RegExp(`(?<=${filters.search})|(?=${filters.search})`, 'i'))"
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
                    </span>
                    <template v-else>{{ text }}</template>
                </template>

                <template v-if="column.key === 'actions'">
                    <a-space>
                        <a-button type="link" @click="editRoom(record)">
                            <template #icon><EditOutlined /></template>
                            {{ t('edit') }}
                        </a-button>
                        <a-button type="link" danger @click="destroy(record.id)">
                            <template #icon><DeleteOutlined /></template>
                            {{ t('delete') }}
                        </a-button>
                    </a-space>
                </template>
            </template>
        </a-table>

        <!-- Pagination -->
        <div style="margin-top: 16px; display: flex; justify-content: flex-end;">
            <a-pagination
                v-model:current="rooms.current_page"
                :total="rooms.total"
                :pageSize="rooms.per_page"
                @change="handlePaginationChange"
                show-less-items
            />
        </div>

        <!-- Add/Edit Modal -->
        <a-modal 
            :title="form.id ? t('edit_room') : t('add_room')" 
            :visible="isModalVisible" 
            @ok="submitForm"
            @cancel="closeModal" 
            :confirmLoading="loading" 
            :okText="t('save')"
        >
            <a-form layout="vertical">
                <a-form-item 
                    :label="t('room_name')" 
                    required 
                    :validate-status="errors.name ? 'error' : ''"
                    :help="errors.name"
                >
                    <a-input v-model:value="form.name" :placeholder="t('ph_room_name')" />
                </a-form-item>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { reactive, ref, computed } from 'vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { Head, router } from '@inertiajs/vue3'
import { message, Modal } from 'ant-design-vue'
import { useI18n } from 'vue-i18n'
import {
    PlusCircleOutlined,
    EditOutlined,
    DeleteOutlined,
    SearchOutlined,
} from '@ant-design/icons-vue'

const props = defineProps({
    rooms: Object,
    filters: Object,
})

const { t } = useI18n()
const searchInput = ref(null)

const columns = computed(() => [
    {
        title: '#',
        key: 'index',
        width: 70,
    },
    {
        title: t('name'),
        dataIndex: 'name',
        key: 'name',
        sorter: true,
        sortOrder: props.filters?.sort_field === 'name' ? props.filters.sort_order : null,
        customFilterDropdown: true,
    },
    {
        title: t('actions'),
        key: 'actions',
        width: 200,
    },
])

const isModalVisible = ref(false)
const loading = ref(false)
const errors = reactive({})

const form = reactive({
    id: null,
    name: '',
})

const openModal = () => {
    resetForm()
    isModalVisible.value = true
}

const editRoom = (record) => {
    form.id = record.id
    form.name = record.name
    isModalVisible.value = true
}

const closeModal = () => {
    isModalVisible.value = false
    resetForm()
}

const resetForm = () => {
    form.id = null
    form.name = ''
    Object.keys(errors).forEach(k => (errors[k] = ''))
}

const handleSearch = (selectedKeys, confirm, dataIndex) => {
    confirm();
    router.get(
        route('rooms.index'),
        {
            ...props.filters,
            search: selectedKeys[0],
        },
        {
            preserveState: true,
            preserveScroll: true,
        }
    );
};

const handleReset = (clearFilters, confirm) => {
    clearFilters();
    confirm();
    router.get(
        route('rooms.index'),
        {
            ...props.filters,
            search: null,
        },
        {
            preserveState: true,
            preserveScroll: true,
        }
    );
};

const handleTableChange = (pagination, tableFilters, sorter) => {
    router.get(
        route('rooms.index'),
        {
            ...props.filters,
            sort_field: sorter.field,
            sort_order: sorter.order,
        },
        {
            preserveState: true,
            preserveScroll: true,
        }
    );
};

const handlePaginationChange = (page) => {
    router.get(
        route('rooms.index'),
        {
            ...props.filters,
            page: page,
        },
        {
            preserveState: true,
            preserveScroll: true,
        }
    );
};

const submitForm = () => {
    loading.value = true
    const payload = {
        name: form.name,
    }

    if (form.id) {
        router.put(route('rooms.update', form.id), payload, {
            onSuccess: () => {
                message.success(t('msg_room_updated'))
                closeModal()
            },
            onError: (err) => Object.assign(errors, err),
            onFinish: () => (loading.value = false)
        })
    } else {
        router.post(route('rooms.store'), payload, {
            onSuccess: () => {
                message.success(t('msg_room_added'))
                closeModal()
            },
            onError: (err) => Object.assign(errors, err),
            onFinish: () => (loading.value = false)
        })
    }
}

const destroy = (id) => {
    Modal.confirm({
        title: t('delete_room_confirm'),
        onOk() {
            router.delete(route('rooms.destroy', id), {
                onSuccess: () => {
                    message.success(t('msg_room_deleted'))
                }
            })
        }
    })
}
</script>
