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
import {
    PlusCircleOutlined,
    EditOutlined,
    DeleteOutlined,
    SearchOutlined,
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

const state = reactive({
    filters: {
        search: props.filters.search || '',
        sort_field: props.filters.sort_field || 'id',
        sort_order: props.filters.sort_order || 'descend',
    }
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

<style scoped>


</style>

<template>
    <AuthenticatedLayout :header-title="t('study_shifts')">
        <PageHeader
            :title="t('study_shifts')"
        >
            <template #extra>
                    <BtnCreate @click="openCreate" />
                    
                    <BtnActivity @click="activityDrawer = true" />
            </template>
        </PageHeader>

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
