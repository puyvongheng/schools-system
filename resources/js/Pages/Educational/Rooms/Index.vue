

<template>
    <AuthenticatedLayout>

        <Programs/>

        <PageHeader 
            :title="t('rooms')" 
            :subTitle="trashedFilter ? t('trash') : t('manage_rooms')"
        >
            <template #extra>
                <a-space>
                    <a-popconfirm
                        v-if="selectedRowKeys.length > 0 && hasPermission('academic.rooms.delete')"
                        :title="t('delete_multiple_confirm')"
                        @confirm="deleteMultiple"
                    >
                        <a-button type="primary" danger>
                            <template #icon><DeleteOutlined /></template>
                            {{ t('delete_selected') }} ({{ selectedRowKeys.length }})
                        </a-button>
                    </a-popconfirm>

                    <BtnCreate @click="openModal" v-if="hasPermission('academic.rooms.create')" />
                    
                    <a-button @click="isDisplayModal = true">
                        <template #icon><ControlOutlined /></template>
                    </a-button>

                    <BtnActivity v-if="hasPermission('academic.activitylogs.view')" @click="activityVisible = true" />
                </a-space>
            </template>
        </PageHeader>

        <!-- Views -->
        <div v-if="viewType === 'table'">
            <a-table 
                :dataSource="rooms.data" 
                :columns="columns" 
                rowKey="id" 
                :pagination="false" 
                :row-selection="rowSelection"
                @change="handleTableChange"
            >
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

                <template #customFilterIcon="{ filtered }">
                    <search-outlined :style="{ color: filtered ? '#108ee9' : undefined }" />
                </template>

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

                    <template v-if="column.key === 'expiry'">
                        <a-tag color="orange">
                            {{ 30 - dayjs().diff(dayjs(record.deleted_at), 'day') }} {{ t('days_left') }}
                        </a-tag>
                    </template>

                    <template v-if="column.key === 'actions'">
                        <a-space v-if="hasPermission(['academic.rooms.edit', 'academic.rooms.delete'])">
                            <template v-if="record.deleted_at">
                                <a-tooltip :title="t('restore')" v-if="hasPermission('academic.rooms.delete')">
                                    <a-button type="primary" size="small" @click="restore(record.id)" :loading="restoreLoadingId === record.id">
                                        <template #icon><UndoOutlined /></template>
                                    </a-button>
                                </a-tooltip>
                                <a-popconfirm
                                    v-if="hasPermission('academic.rooms.delete')"
                                    :title="t('delete_permanent_msg')"
                                    @confirm="destroy(record.id)"
                                >
                                    <BtnDelete />
                                </a-popconfirm>
                            </template>
                            <template v-else>
                                <BtnEdit  @click="editRoom(record)" v-if="hasPermission('academic.rooms.edit')" />
                                <BtnDelete @click="destroy(record.id)" v-if="hasPermission('academic.rooms.delete')" />
                            </template>
                        </a-space>
                    </template>
                </template>
            </a-table>
        </div>

        <div v-else class="room-cards">
            <a-list
                :grid="{ gutter: 16, xs: 1, sm: 2, md: 3, lg: 4, xl: 4, xxl: 6 }"
                :data-source="rooms.data"
            >
                <template #renderItem="{ item }">
                    <a-list-item>
                        <a-card hoverable class="room-card">
                            <template #actions>
                                <a-button type="text" @click="editRoom(item)" v-if="hasPermission('academic.rooms.edit')">
                                    <template #icon><EditOutlined /></template>
                                </a-button>
                                <a-button type="text" danger @click="destroy(item.id)" v-if="hasPermission('academic.rooms.delete')">
                                    <template #icon><DeleteOutlined /></template>
                                </a-button>
                            </template>
                            <a-card-meta>
                                <template #title>
                                    <div class="flex items-center justify-between">
                                        <span class="text-lg font-bold">{{ item.name }}</span>
                                        <a-tag color="cyan">ID: {{ item.id }}</a-tag>
                                    </div>
                                </template>
                                <template #description>
                                    <div class="flex items-center gap-2 mt-2">
                                        <ExperimentOutlined class="text-blue-500" />
                                        <span>{{ t('classroom_ready') }}</span>
                                    </div>
                                </template>
                            </a-card-meta>
                        </a-card>
                    </a-list-item>
                </template>
            </a-list>
        </div>

        <!-- Pagination -->
        <div style="margin-top: 16px; display: flex; justify-content: flex-end; align-items: center; gap: 12px;">
            <div class="flex items-center gap-2">
                <span class="text-secondary small">{{ t('show') }}:</span>
                <a-select 
                    v-model:value="perPage" 
                    size="small" 
                    style="width: 70px"
                    @change="handlePerPageChange"
                >
                    <a-select-option :value="10">10</a-select-option>
                    <a-select-option :value="20">20</a-select-option>
                    <a-select-option :value="30">30</a-select-option>
                    <a-select-option :value="40">40</a-select-option>
                </a-select>
            </div>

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

        <!-- ── MODAL: Display Settings ── -->
        <a-modal
            :title="t('settings')"
            v-model:open="isDisplayModal"
            :footer="null"
        >
            <a-space direction="vertical" :size="16" style="width: 100%">
                <PdfExporter :pdfUrl="exportPdfUrl">
                    <template #button-label><span>{{ $t('pdf') }}</span></template>
                </PdfExporter>

                <a-switch
                    v-model:checked="trashedFilter"
                    :checked-children="t('trash')"
                    :un-checked-children="t('no_trash')"
                    @change="handleTrashToggle"
                />

                      <a-button-group style="margin-right: 8px">
                    <a-button :type="viewType === 'table' ? 'primary' : 'default'" @click="setViewType('table')">
                        <template #icon><TableOutlined /></template>
                    </a-button>
                    <a-button :type="viewType === 'card' ? 'primary' : 'default'" @click="setViewType('card')">
                        <template #icon><AppstoreOutlined /></template>
                    </a-button>
                </a-button-group>
            </a-space>
        </a-modal>

        <!-- Activity Log Drawer -->
        <a-drawer
            v-model:open="activityVisible"
            :title="t('activity_log')"
            placement="right"
            :width="750"
        >
            <ActivityTimeline :activities="activities" />
        </a-drawer>
    </AuthenticatedLayout>
</template>

<script setup>
    import Programs from '@/Pages/Educational/components/programs.vue'
import PdfExporter from '@/Pages/components/PdfExporter.vue'

import { reactive, ref, computed } from 'vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import PageHeader from '@/Pages/components/PageHeader.vue'
import { Head, router } from '@inertiajs/vue3'
import { message, Modal } from 'ant-design-vue'
import { useI18n } from 'vue-i18n'
import {
    SearchOutlined,
    TableOutlined,
    AppstoreOutlined,
    ExperimentOutlined,
    ControlOutlined,
    UndoOutlined,
} from '@ant-design/icons-vue'
import { usePermission } from '@/Pages/Permissions/usePermission';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue';
import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue';

const { hasPermission } = usePermission();

const props = defineProps({
    rooms: Object,
    filters: Object,
    activities: { type: Array, default: () => [] }
})

const { t } = useI18n()
const searchInput = ref(null)
const activityVisible = ref(false)

const viewType = ref(localStorage.getItem('room_view_type') || 'table');
const setViewType = (type) => {
    viewType.value = type;
    localStorage.setItem('room_view_type', type);
};

const perPage = ref(props.filters?.per_page ? parseInt(props.filters.per_page) : 10);

const exportPdfUrl = computed(() => {
    const params = new URLSearchParams();
    if (props.filters?.search) params.append('search', props.filters.search);
    if (props.filters?.sort_field) params.append('sort_field', props.filters.sort_field);
    if (props.filters?.sort_order) params.append('sort_order', props.filters.sort_order);
    return `/rooms-export-pdf?${params.toString()}`;
});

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
    ...(trashedFilter.value ? [{
        title: t('expires_in'),
        key: 'expiry',
    }] : []),
    ...(hasPermission(['academic.rooms.edit', 'academic.rooms.delete']) ? [{
        title: t('actions'),
        key: 'actions',
        width: 200,
    }] : []),
])

const isModalVisible = ref(false)
const isDisplayModal  = ref(false)
const loading = ref(false)
const restoreLoadingId = ref(null)
const trashedFilter   = ref(props.filters?.trashed === 'true')
const errors = reactive({})

// ---------------- Multi-Selection Logic ----------------
const selectedRowKeys = ref([])
const rowSelection = computed(() => ({
    selectedRowKeys: selectedRowKeys.value,
    onChange: (keys) => {
        selectedRowKeys.value = keys
    },
}))

const deleteMultiple = () => {
    router.post(route('rooms.batch-destroy'), {
        ids: selectedRowKeys.value
    }, {
        onSuccess: () => {
            message.success(t('msg_multi_deleted'))
            selectedRowKeys.value = []
        },
        onError: () => message.error(t('msg_op_failed'))
    })
}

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
            per_page: perPage.value
        },
        {
            preserveState: true,
            preserveScroll: true,
        }
    );
};

const handlePerPageChange = (val) => {
    router.get(
        route('rooms.index'),
        {
            ...props.filters,
            page: 1,
            per_page: val
        },
        {
            preserveState: true,
            preserveScroll: true,
        }
    );
};

const handleTrashToggle = (checked) => {
    router.get(route('rooms.index'), {
        ...props.filters,
        trashed: checked
    }, {
        preserveState: true,
        preserveScroll: true
    })
}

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

const restore = (id) => {
    restoreLoadingId.value = id
    router.post(route('rooms.restore', id), {}, {
        onSuccess: () => message.success(t('msg_restore_success')),
        onError:   () => message.error(t('msg_restore_failed')),
        onFinish:  () => restoreLoadingId.value = null
    })
}

import dayjs from 'dayjs'
</script>






