<script setup>
import { ref, computed } from 'vue';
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
} from '@ant-design/icons-vue';
import dayjs from 'dayjs';

const props = defineProps({
    studyShifts: Array,
    activities: { type: Array, default: () => [] },
});

const { t } = useI18n();

// Modals state
const isCreateModal = ref(false);
const isEditModal = ref(false);
const activityDrawer = ref(false);

const form = useForm({
    id: null,
    name: '',
    start_time: null,
    end_time: null,
    is_weekend: false
});

// Table columns
const columns = computed(() => [
    { title: t('id'), dataIndex: 'id', key: 'id', width: 80 },
    { title: t('name'), dataIndex: 'name', key: 'name' },
    { title: t('start_time'), dataIndex: 'start_time', key: 'start_time' },
    { title: t('end_time'), dataIndex: 'end_time', key: 'end_time' },
    { title: t('weekend'), dataIndex: 'is_weekend', key: 'is_weekend' },
    { title: t('actions'), key: 'actions', align: 'center' }
]);

const openCreate = () => {
    form.reset();
    isCreateModal.value = true;
};

const openEdit = (record) => {
    form.reset();
    form.id = record.id;
    form.name = record.name;
    form.start_time = record.start_time ? dayjs(record.start_time, 'HH:mm') : null;
    form.end_time = record.end_time ? dayjs(record.end_time, 'HH:mm') : null;
    form.is_weekend = !!record.is_weekend;
    
    isEditModal.value = true;
};

const submitCreate = () => {
    form.transform((data) => ({
        ...data,
        start_time: data.start_time ? dayjs(data.start_time).format('HH:mm') : null,
        end_time: data.end_time ? dayjs(data.end_time).format('HH:mm') : null,
    })).post(route('study-shifts.store'), {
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
    form.transform((data) => ({
        ...data,
        start_time: data.start_time ? dayjs(data.start_time).format('HH:mm') : null,
        end_time: data.end_time ? dayjs(data.end_time).format('HH:mm') : null,
    })).put(route('study-shifts.update', form.id), {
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
</style>

<template>
    <AuthenticatedLayout :header-title="t('study_shifts')">
        <a-space class="mb-4">
            <BtnCreate @click="openCreate" />
            
            <a-tooltip :title="t('activity_log')">
                <a-button type="default" @click="activityDrawer = true">
                    <template #icon><HistoryOutlined /></template>
                    {{ t('activity') }}
                </a-button>
            </a-tooltip>
        </a-space>

          <a-table :dataSource="studyShifts" :columns="columns" rowKey="id" :pagination="false" bordered
            :scroll="{ x: 'max-content' }">
                <template #bodyCell="{ column, record }">
                    <template v-if="column.key === 'is_weekend'">
                        <a-tag :color="record.is_weekend ? 'red' : 'green'">
                            {{ record.is_weekend ? t('yes') : t('no') }}
                        </a-tag>
                    </template>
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
                
                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item :label="t('start_time')" :help="form.errors.start_time" :validate-status="form.errors.start_time ? 'error' : ''">
                            <a-time-picker v-model:value="form.start_time" format="HH:mm" class="w-full" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('end_time')" :help="form.errors.end_time" :validate-status="form.errors.end_time ? 'error' : ''">
                            <a-time-picker v-model:value="form.end_time" format="HH:mm" class="w-full" />
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-form-item :label="t('is_weekend')">
                    <a-switch v-model:checked="form.is_weekend" />
                </a-form-item>
            </a-form>
        </a-modal>

        <!-- EDIT MODAL -->
        <a-modal v-model:open="isEditModal" :title="t('edit_study_shift')" @ok="submitUpdate" :ok-text="t('update')" @cancel="isEditModal = false">
            <a-form layout="vertical">
                <a-form-item :label="t('shift_name')" :help="form.errors.name" :validate-status="form.errors.name ? 'error' : ''">
                    <a-input v-model:value="form.name" />
                </a-form-item>
                
                <a-row :gutter="16">
                    <a-col :span="12">
                        <a-form-item :label="t('start_time')" :help="form.errors.start_time" :validate-status="form.errors.start_time ? 'error' : ''">
                            <a-time-picker v-model:value="form.start_time" format="HH:mm" class="w-full" />
                        </a-form-item>
                    </a-col>
                    <a-col :span="12">
                        <a-form-item :label="t('end_time')" :help="form.errors.end_time" :validate-status="form.errors.end_time ? 'error' : ''">
                            <a-time-picker v-model:value="form.end_time" format="HH:mm" class="w-full" />
                        </a-form-item>
                    </a-col>
                </a-row>

                <a-form-item :label="t('is_weekend')">
                    <a-switch v-model:checked="form.is_weekend" />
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
