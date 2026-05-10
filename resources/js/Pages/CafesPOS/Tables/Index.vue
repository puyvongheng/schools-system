<template>
    <AuthenticatedLayout :header-title="t('cafe.tables')">
        <PageHeader :title="t('cafe.tables')">
            <template #subTitle>{{ t('cafe.floor_plan') }}</template>
            <template #extra>
                <BtnCreate size="large" @click="openCreate">
                    {{ t('cafe.add_table') }}
                </BtnCreate>
            </template>
        </PageHeader>

            <div class="container-fluid max-w-7xl">

            <div class="row g-4">
                <div v-for="table in tables" :key="table.id" class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <a-card hoverable class="table-card border-0 shadow-sm rounded-4 bg-body-tertiary overflow-hidden position-relative">
                        <div class="p-4">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="rounded-circle d-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary" style="width:50px;height:50px;">
                                    <table-outlined style="font-size: 24px" />
                                </div>
                                <a-tag :color="statusColor(table.status)" class="border-0 px-3 py-1 rounded-pill fw-black text-uppercase" style="font-size:10px">
                                    {{ t('cafe.' + table.status) }}
                                </a-tag>
                            </div>
                            
                            <h4 class="fw-black mb-1">{{ table.table_number }}</h4>
                            <div class="small opacity-50 fw-bold text-uppercase tracking-wider mb-3">
                                {{ table.capacity }} {{ t('cafe.occupied') }} • {{ table.location || t('cafe.available') }}
                            </div>

                             <div class="d-flex gap-2 border-top pt-3 mt-3">
                                <BtnEdit block @click="editTable(table)">{{ t('cafe.edit_table') }}</BtnEdit>
                                <a-popconfirm :title="t('cafe.delete') + '?'" ok-type="danger" @confirm="deleteTable(table.id)">
                                    <BtnDelete />
                                </a-popconfirm>
                            </div>
                        </div>
                    </a-card>
                </div>
                <div v-if="!tables.length" class="col-12"><a-empty /></div>
            </div>

        <!-- Add / Edit Modal -->
        <a-modal v-model:open="showModal" :title="form.id ? t('cafe.edit_table') : t('cafe.add_table')" @ok="submit" :confirm-loading="processing" centered width="500px">
            <template #footer>
                <a-button @click="showModal = false">{{ t('cafe.cancel') }}</a-button>
                <a-button type="primary" class="rounded-pill px-4 shadow-primary border-0" :loading="processing" @click="submit">
                    {{ t('cafe.save') }}
                </a-button>
            </template>
            <a-form layout="vertical" class="mt-3">
                <a-form-item :label="t('cafe.table_number')" required>
                    <a-input v-model:value="form.table_number" :placeholder="t('cafe.table_number')" size="large" />
                </a-form-item>
                <div class="row">
                    <div class="col-6">
                        <a-form-item :label="t('cafe.capacity')" required>
                            <a-input-number v-model:value="form.capacity" :min="1" class="w-100" size="large" />
                        </a-form-item>
                    </div>
                    <div class="col-6">
                        <a-form-item :label="t('cafe.status')">
                            <a-select v-model:value="form.status" size="large">
                                <a-select-option value="available">{{ t('cafe.available') }}</a-select-option>
                                <a-select-option value="occupied">{{ t('cafe.occupied') }}</a-select-option>
                                <a-select-option value="cleaning">{{ t('cafe.cleaning') }}</a-select-option>
                                <a-select-option value="maintenance">{{ t('cafe.maintenance') }}</a-select-option>
                            </a-select>
                        </a-form-item>
                    </div>
                </div>
                <a-form-item :label="t('cafe.location')">
                    <a-input v-model:value="form.location" placeholder="e.g. Terrace, Window Side" size="large" />
                </a-form-item>
            </a-form>
        </a-modal>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { PlusOutlined, DeleteOutlined, TableOutlined, ReloadOutlined } from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';

const { t } = useI18n();
const props = defineProps(['tables']);

const showModal  = ref(false);
const processing = ref(false);
const form = reactive({
    id: null,
    table_number: '',
    capacity: 2,
    status: 'available',
    location: ''
});

const statusColor = (s) => ({ available:'green', occupied:'red', cleaning:'orange', maintenance:'blue' }[s] ?? 'default');

const openCreate = () => {
    Object.assign(form, { id: null, table_number: '', capacity: 2, status: 'available', location: '' });
    showModal.value = true;
};

const editTable = (row) => {
    Object.assign(form, { id: row.id, table_number: row.table_number, capacity: row.capacity, status: row.status, location: row.location });
    showModal.value = true;
};

const submit = () => {
    processing.value = true;
    const url = form.id ? route('cafes-pos.tables.update', form.id) : route('cafes-pos.tables.store');
    router.post(url, { ...form, _method: form.id ? 'put' : 'post' }, {
        onSuccess: () => {
            message.success(t('cafe.success'));
            showModal.value = false;
        },
        onFinish: () => processing.value = false
    });
};

const deleteTable = (id) => router.delete(route('cafes-pos.tables.destroy', id), {
    onSuccess: () => message.success(t('cafe.success'))
});
</script>

<style scoped>
.fw-black { font-weight: 900; }
.letter-tight { letter-spacing: -2px; }
.shadow-primary { box-shadow: 0 8px 24px -8px rgba(var(--bs-primary-rgb), 0.5) !important; }

.table-card { transition: all 0.3s ease; }
.table-card:hover { transform: translateY(-10px); }
</style>






