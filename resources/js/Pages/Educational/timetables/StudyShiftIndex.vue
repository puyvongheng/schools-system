<script setup>
import { ref, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { useForm, router, usePage } from '@inertiajs/vue3';
import { message } from 'ant-design-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import dayjs from 'dayjs';

const props = defineProps({
    studyShifts: Array
});

const { t } = useI18n();

// Modals state
const isCreateModal = ref(false);
const isEditModal = ref(false);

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
    { title: t('actions'), key: 'actions', width: 150, align: 'center' }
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
</script>

<template>
    <AuthenticatedLayout :header-title="t('study_shifts')">
                         <BtnCreate @click="openCreate" />

            <br>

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
    </AuthenticatedLayout>
</template>
