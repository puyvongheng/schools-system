<script setup>
import { ref, computed, reactive } from 'vue';
import { useI18n } from 'vue-i18n';
import { useForm, router, usePage } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import BtnActivity from '@/Pages/components/buttons/BtnActivity.vue';
import ActivityTimeline from '@/Pages/components/ActivityTimeline.vue';
import PdfExporter from '@/Pages/components/PdfExporter.vue';
import {
    PlusCircleOutlined,
    EditOutlined,
    DeleteOutlined,
    SearchOutlined,
    TableOutlined,
    AppstoreOutlined,
    ClockCircleOutlined,
} from '@ant-design/icons-vue';

const props = defineProps({
    studyShifts: Object,
    filters: Object,
    activities: { type: Array, default: () => [] },
});

const { t } = useI18n();

// Modals state
const isCreateModal = ref(false);
const isEditModal = ref(false);
const activityDrawer = ref(false);
const viewType = ref(localStorage.getItem('study_shift_view_type') || 'table');

const setViewType = (type) => {
    viewType.value = type;
    localStorage.setItem('study_shift_view_type', type);
};

const state = reactive({
    filters: {
        search: props.filters.search || '',
        sort_field: props.filters.sort_field || 'id',
        sort_order: props.filters.sort_order || 'descend',
    }
});

const exportPdfUrl = computed(() => {
    const params = new URLSearchParams();
    if (props.filters?.search) params.append('search', props.filters.search);
    if (props.filters?.sort_field) params.append('sort_field', props.filters.sort_field);
    if (props.filters?.sort_order) params.append('sort_order', props.filters.sort_order);
    return `/educational/study-shifts-export-pdf?${params.toString()}`;
});

const form = useForm({
    id: null,
    name: '',
});

const handleFilterSearch = (confirm) => {
    confirm();
    router.get(route('study-shifts.index'), {
        search: state.filters.search,
        per_page: props.studyShifts.per_page,
    }, {
        preserveState: true,
        replace: true,
    });
};

const resetAllFilters = () => {
    state.filters.search = '';
    router.get(route('study-shifts.index'), {}, {
        preserveState: true,
        replace: true,
    });
};

const handleTableChange = (pagination, tableFilters, sorter) => {
    router.get(route('study-shifts.index'), {
        search: state.filters.search,
        page: pagination.current,
        per_page: pagination.pageSize,
        sort_field: sorter.field,
        sort_order: sorter.order,
    }, {
        preserveState: true,
        replace: true,
    });
};

const columns = computed(() => [
    { title: t('id'), dataIndex: 'id', key: 'id', width: 80, sorter: true },
    { title: t('name'), dataIndex: 'name', key: 'name', sorter: true, customFilterDropdown: true },
    { title: t('actions'), key: 'actions', align: 'center', width: 120 }
]);

const openCreate = () => {
    form.reset();
    isCreateModal.value = true;
};

const openEdit = (record) => {
    form.reset();
    form.id = record.id;
    form.name = record.name;
    
    isEditModal.value = true;
};

const submitCreate = () => {
    form.post(route('study-shifts.store'), {
        onSuccess: () => {
            message.success(t('msg_shift_created'));
            isCreateModal.value = false;
        },
        onError: () => {
            message.error(t('msg_shift_create_failed'));
        }
    });
};

const submitUpdate = () => {
    form.put(route('study-shifts.update', form.id), {
        onSuccess: () => {
            message.success(t('msg_shift_updated'));
            isEditModal.value = false;
        },
        onError: () => {
            message.error(t('msg_shift_update_failed'));
        }
    });
};

const deleteShift = (id) => {
    router.delete(route('study-shifts.destroy', id), {
        onSuccess: () => message.success(t('msg_shift_deleted')),
        onError: () => message.error(t('msg_shift_delete_failed'))
    });
};

</script>


<template>
    <AuthenticatedLayout :header-title="t('study_shifts')">
        <PageHeader
            :title="t('study_shifts')"
        >
            <template #extra>
                    <a-button-group style="margin-right: 8px">
                        <a-button :type="viewType === 'table' ? 'primary' : 'default'" @click="setViewType('table')">
                            <template #icon><TableOutlined /></template>
                        </a-button>
                        <a-button :type="viewType === 'card' ? 'primary' : 'default'" @click="setViewType('card')">
                            <template #icon><AppstoreOutlined /></template>
                        </a-button>
                    </a-button-group>
                    <!-- <PdfExporter :pdfUrl="exportPdfUrl">
                        <template #button-label><span>{{ $t('pdf') }}</span></template>
                    </PdfExporter> -->

                    <BtnCreate @click="openCreate" />
                    
                    <BtnActivity @click="activityDrawer = true" />
            </template>
        </PageHeader>

        <div v-if="viewType === 'table'" >
          <a-table 
            :dataSource="studyShifts.data" 
            :columns="columns" 
            rowKey="id" 
            bordered
            :pagination="{
                current: studyShifts.current_page,
                total: studyShifts.total,
                pageSize: studyShifts.per_page,
                showSizeChanger: true,
                showTotal: (total) => `Total ${total} records`
            }"
            @change="handleTableChange"
            :scroll="{ x: 'max-content' }"
          >
                <template #customFilterDropdown="{ setSelectedKeys, selectedKeys, confirm, clearFilters, column }">
                    <div style="padding: 8px">
                        <a-input
                            :placeholder="`Search ${column.title}`"
                            v-model:value="state.filters.search"
                            style="width: 188px; margin-bottom: 8px; display: block"
                            @pressEnter="handleFilterSearch(confirm)"
                        />
                        <a-space>
                            <a-button
                                type="primary"
                                size="small"
                                style="width: 90px"
                                @click="handleFilterSearch(confirm)"
                            >
                                <template #icon><SearchOutlined /></template>
                                Search
                            </a-button>
                            <a-button size="small" style="width: 90px" @click="resetAllFilters">
                                Reset
                            </a-button>
                        </a-space>
                    </div>
                </template>

                <template #customFilterIcon="{ filtered }">
                    <search-outlined :style="{ color: filtered ? '#108ee9' : undefined }" />
                </template>

                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'actions'">
                        <a-space>
                            <BtnEdit @click="openEdit(record)" />
                            <a-popconfirm :title="t('delete_shift_msg')" @confirm="deleteShift(record.id)">
                                <BtnDelete />
                            </a-popconfirm>
                        </a-space>
                    </template>
                </template>
            </a-table>
        </div>

        <div v-else class="study-shift-cards">
            <a-list
                :grid="{ gutter: 16, xs: 1, sm: 2, md: 3, lg: 4, xl: 4, xxl: 6 }"
                :data-source="studyShifts.data"
                :pagination="{
                    current: studyShifts.current_page,
                    total: studyShifts.total,
                    pageSize: studyShifts.per_page,
                    onChange: (page, pageSize) => handleTableChange({current: page, pageSize}, {}, {})
                }"
            >
                <template #renderItem="{ item }">
                    <a-list-item>
                        <a-card hoverable class="shift-card">
                            <template #actions>
                                <a-button type="text" @click="openEdit(item)">
                                    <template #icon><EditOutlined /></template>
                                </a-button>
                                <a-popconfirm :title="t('delete_shift_msg')" @confirm="deleteShift(item.id)">
                                    <a-button type="text" danger>
                                        <template #icon><DeleteOutlined /></template>
                                    </a-button>
                                </a-popconfirm>
                            </template>
                            <a-card-meta>
                                <template #title>
                                    <div class="flex items-center justify-between">
                                        <span class="text-lg font-bold">{{ item.name }}</span>
                                        <a-tag color="blue">ID: {{ item.id }}</a-tag>
                                    </div>
                                </template>
                                <template #description>
                                    <div class="flex items-center gap-2 mt-2">
                                        <ClockCircleOutlined class="text-blue-500" />
                                        <span>{{ t('study_shift_schedule') }}</span>
                                    </div>
                                </template>
                            </a-card-meta>
                        </a-card>
                    </a-list-item>
                </template>
            </a-list>
        </div>


        <!-- CREATE MODAL -->
        <a-modal v-model:open="isCreateModal" :title="t('create_study_shift')" @ok="submitCreate" :ok-text="t('create')" @cancel="isCreateModal = false">
            <a-form layout="vertical">
                <a-form-item :label="t('shift_name')" :help="form.errors.name" :validate-status="form.errors.name ? 'error' : ''">
                    <a-input v-model:value="form.name" :placeholder="t('ph_shift')" />
                </a-form-item>
            </a-form>
        </a-modal>

        <!-- EDIT MODAL -->
        <a-modal v-model:open="isEditModal" :title="t('edit_study_shift')" @ok="submitUpdate" :ok-text="t('update')" @cancel="isEditModal = false">
            <a-form layout="vertical">
                <a-form-item :label="t('shift_name')" :help="form.errors.name" :validate-status="form.errors.name ? 'error' : ''">
                    <a-input v-model:value="form.name" />
                </a-form-item>
            </a-form>
        </a-modal>

        <!-- ACTIVITY LOG DRAWER -->
        <a-drawer
            :title="t('activity_log')"
            placement="right"
            width="min(100vw, 600px)"
            v-model:open="activityDrawer"
        >
            <ActivityTimeline :activities="activities" :empty-text="t('no_activity')" />
        </a-drawer>
    </AuthenticatedLayout>
</template>






