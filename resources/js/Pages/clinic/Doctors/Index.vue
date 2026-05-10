<template>
    <AuthenticatedLayout header-title="Doctors">
        <PageHeader title="👨‍⚕️ Doctors">
            <template #extra>
                <BtnCreate @click="openCreate">Add Doctor</BtnCreate>
            </template>
        </PageHeader>

 
        <a-card class="border-0 shadow-sm rounded-4 overflow-hidden">
            <a-table :data-source="doctors" row-key="id" :pagination="{ pageSize: 15 }" class="premium-table" size="middle">
                <a-table-column title="Doctor" key="doctor">
                    <template #default="{ record }">
                        <a-space align="center">
                            <a-avatar class="bg-primary shadow-sm">{{ record.user?.name?.charAt(0) }}</a-avatar>
                            <div>
                                <a-typography-text strong class="d-block">{{ record.user?.name }}</a-typography-text>
                                <a-typography-text type="secondary" class="small">{{ record.user?.email }}</a-typography-text>
                            </div>
                        </a-space>
                    </template>
                </a-table-column>
                <a-table-column title="Specialization" data-index="specialization" key="special">
                    <template #default="{ text }">
                        <a-tag color="blue" class="border-0 rounded-pill px-3 fw-bold">{{ text ?? 'General' }}</a-tag>
                    </template>
                </a-table-column>
                <a-table-column title="Experience" data-index="experience_years" key="exp">
                    <template #default="{ text }">
                        <a-typography-text strong>{{ text }} yr(s)</a-typography-text>
                    </template>
                </a-table-column>
                <a-table-column title="Actions" :width="120" align="right" key="actions">
                    <template #default="{ record }">
                        <a-space>
                            <BtnEdit size="small" @click="edit(record)" />
                            <a-popconfirm title="Remove this doctor?" ok-type="danger" @confirm="del(record.id)">
                                <BtnDelete size="small" />
                            </a-popconfirm>
                        </a-space>
                    </template>
                </a-table-column>
            </a-table>
        </a-card>

        <a-modal v-model:open="showModal" :title="form.id ? 'Edit Doctor' : 'Add Doctor'" width="500px" centered class="premium-modal">
            <template #footer>
                <a-space>
                    <a-button @click="showModal = false" class="rounded-pill">Cancel</a-button>
                    <a-button type="primary" class="rounded-pill px-4" :loading="processing" @click="submit">
                        {{ form.id ? 'Update Info' : 'Add Doctor' }}
                    </a-button>
                </a-space>
            </template>
            <a-form layout="vertical" class="pt-2">
                <a-form-item label="User Account" required>
                    <a-select v-model:value="form.user_id" show-search optionFilterProp="label" style="width:100%" :options="userOptions" size="large" class="rounded-3" placeholder="Select user" />
                </a-form-item>
                <a-form-item label="Specialization">
                    <a-input v-model:value="form.specialization" placeholder="e.g. Cardiology" size="large" class="rounded-3" />
                </a-form-item>
                <a-form-item label="Experience (years)" class="mb-0">
                    <a-input-number v-model:value="form.experience_years" :min="0" style="width:100%" size="large" class="rounded-3" />
                </a-form-item>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<style scoped>
:deep(.premium-modal .ant-modal-content) { border-radius: 24px; padding: 8px; }
:deep(.premium-modal .ant-modal-header) { padding: 24px 24px 0; border-bottom: none; }
:deep(.premium-modal .ant-modal-title) { font-weight: 900; font-size: 20px; text-transform: uppercase; }
:deep(.premium-modal .ant-modal-footer) { padding: 12px 24px 24px; border-top: none; }
</style>

<script setup>
import { ref, reactive, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { PlusOutlined, EditOutlined, DeleteOutlined } from '@ant-design/icons-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';

const props = defineProps(['doctors', 'users']);

const showModal  = ref(false);
const processing = ref(false);
const form = reactive({ id: null, user_id: null, specialization: '', experience_years: 0 });

const userOptions = computed(() => props.users.map(u => ({ value: u.id, label: `${u.name} (${u.email})` })));

const resetForm  = () => Object.assign(form, { id: null, user_id: null, specialization: '', experience_years: 0 });
const openCreate = () => { resetForm(); showModal.value = true; };
const edit = (d) => { Object.assign(form, { id: d.id, user_id: d.user_id, specialization: d.specialization ?? '', experience_years: d.experience_years }); showModal.value = true; };

const submit = () => {
    processing.value = true;
    const url    = form.id ? route('clinic.doctors.update', form.id) : route('clinic.doctors.store');
    const method = form.id ? 'put' : 'post';
    router[method](url, form, { onFinish: () => { processing.value = false; showModal.value = false; resetForm(); } });
};

const del = (id) => router.delete(route('clinic.doctors.destroy', id));
</script>






