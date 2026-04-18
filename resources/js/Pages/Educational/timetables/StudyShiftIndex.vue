<script setup>
import { ref, computed, reactive } from 'vue';
import { useI18n } from 'vue-i18n';
import { useForm, router, usePage } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import {
    HistoryOutlined,
    PlusCircleOutlined,
    EditOutlined,
    DeleteOutlined,
    SwapOutlined,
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

// ── Activity Log helpers ───────────────────────────────────
const timelineColor = (event) => {
    const map = { created: 'green', updated: 'blue', deleted: 'red' }
    return map[event] ?? 'gray'
}

const eventIcon = (event) => {
    const map = {
        created: PlusCircleOutlined,
        updated: EditOutlined,
        deleted: DeleteOutlined,
    }
    return map[event] ?? SwapOutlined
}

const eventTagClass = (event) => {
    const map = {
        created: 'activity-tag-created',
        updated: 'activity-tag-updated',
        deleted: 'activity-tag-deleted',
    }
    return map[event] ?? 'activity-tag-default'
}
</script>

<style scoped>
.activity-tag-created  { background: #f6ffed; color: #52c41a; border-color: #b7eb8f; }
.activity-tag-updated  { background: #e6f4ff; color: #1677ff; border-color: #91caff; }
.activity-tag-deleted  { background: #fff2f0; color: #ff4d4f; border-color: #ffccc7; }
.activity-tag-default  { background: #f5f5f5; color: #595959; border-color: #d9d9d9; }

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
    <AuthenticatedLayout :header-title="t('study_shifts')">
        <a-page-header
            :title="t('study_shifts')"
            class="responsive-header"
            style="padding: 0 0 16px 0"
        >
            <template #extra>
                <a-space wrap>
                    <BtnCreate @click="openCreate" />
                    
                    <a-tooltip :title="t('activity_log')">
                        <a-button type="default" @click="activityDrawer = true">
                            <template #icon><HistoryOutlined /></template>
                            {{ t('activity') }}
                        </a-button>
                    </a-tooltip>
                </a-space>
            </template>
        </a-page-header>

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
            <a-empty v-if="!activities || activities.length === 0" :description="t('no_activity')" />

            <a-timeline v-else>
                <a-timeline-item
                    v-for="act in activities"
                    :key="act.id"
                    :color="timelineColor(act.event)"
                >
                    <template #dot>
                        <component :is="eventIcon(act.event)" style="font-size: 14px;" />
                    </template>

                    <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                        <div>
                            <a-tag :class="eventTagClass(act.event)" style="border-radius:4px; margin-bottom:4px; text-transform:capitalize;">
                                {{ act.event || 'action' }}
                            </a-tag>
                            <p style="margin:0; font-size:13px;">{{ act.description }}</p>
                            <p style="margin:2px 0 0; font-size:11px; color:#8c8c8c;">
                                {{ t('by') }} <strong>{{ act.causer_name }}</strong>
                            </p>

                            <!-- Changed properties -->
                            <div v-if="act.properties?.attributes || act.properties?.old" style="margin-top:6px;">
                                <a-descriptions size="small" bordered :column="1" style="font-size:11px;">
                                    <a-descriptions-item
                                        v-for="(val, key) in act.properties?.attributes"
                                        :key="key"
                                        :label="key"
                                    >
                                        <span style="color:#ff4d4f; text-decoration:line-through; margin-right:4px;">
                                            {{ act.properties?.old?.[key] ?? '—' }}
                                        </span>
                                        <span style="color:#52c41a;">{{ val }}</span>
                                    </a-descriptions-item>
                                </a-descriptions>
                            </div>
                        </div>
                        <span style="font-size:11px; color:#8c8c8c; white-space:nowrap; margin-left:8px;">{{ act.created_at }}</span>
                    </div>
                </a-timeline-item>
            </a-timeline>
        </a-drawer>
    </AuthenticatedLayout>
</template>
