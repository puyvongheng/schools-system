<template>
    <AuthenticatedLayout header-title="Appointments">
        <PageHeader title="📅 Appointments">
            <template #extra>
                <BtnCreate @click="showCreate = true">Book Appointment</BtnCreate>
            </template>
        </PageHeader>

   
        <a-card class="border-0 shadow-sm rounded-4 overflow-hidden">
            <a-table :data-source="appointments.data" row-key="id"
                :pagination="{ total: appointments.total, pageSize: appointments.per_page, current: appointments.current_page, onChange: changePage }"
                class="premium-table" size="middle">
                <a-table-column title="Patient" key="patient">
                    <template #default="{ record }">
                        <a-typography-text strong>{{ record.patient?.full_name }}</a-typography-text>
                    </template>
                </a-table-column>
                <a-table-column title="Doctor" key="doctor">
                    <template #default="{ record }">
                        <a-typography-text>Dr. {{ record.doctor?.user?.name }}</a-typography-text>
                    </template>
                </a-table-column>
                <a-table-column title="Date/Time" key="date">
                    <template #default="{ record }">
                        <a-typography-text type="secondary">{{ fmtDate(record.appointment_date) }}</a-typography-text>
                    </template>
                </a-table-column>
                <a-table-column title="Status" data-index="status" key="status">
                    <template #default="{ text }">
                        <a-tag :color="statusColor(text)" class="border-0 rounded-pill px-3 fw-bold">{{ text.toUpperCase() }}</a-tag>
                    </template>
                </a-table-column>
                <a-table-column title="Actions" :width="220" align="right" key="actions">
                    <template #default="{ record }">
                        <a-space>
                            <Link :href="route('clinic.consultations.show', record.id)">
                                <a-button size="small" type="primary" ghost class="rounded-pill">Consult</a-button>
                            </Link>
                            <a-select size="small" :value="record.status" style="width:110px" @change="(v) => updateStatus(record.id, v)" class="rounded-pill">
                                <a-select-option value="pending">Pending</a-select-option>
                                <a-select-option value="completed">Completed</a-select-option>
                                <a-select-option value="cancelled">Cancelled</a-select-option>
                            </a-select>
                            <a-popconfirm title="Delete this appointment?" ok-type="danger" @confirm="del(record.id)">
                                <BtnDelete size="small" />
                            </a-popconfirm>
                        </a-space>
                    </template>
                </a-table-column>
            </a-table>
        </a-card>

        <!-- Book Appointment Modal -->
        <a-modal v-model:open="showCreate" title="Book Appointment" @ok="submit" :confirm-loading="processing" centered class="premium-modal">
            <template #footer>
                <a-space>
                    <a-button @click="showCreate = false" class="rounded-pill">Cancel</a-button>
                    <a-button type="primary" class="rounded-pill px-4" :loading="processing" @click="submit">Book Now</a-button>
                </a-space>
            </template>
            <a-form layout="vertical" class="pt-2">
                <a-form-item label="Patient" required>
                    <a-select v-model:value="form.patient_id" show-search optionFilterProp="label" style="width:100%"
                        placeholder="Select patient" size="large" class="rounded-3"
                        :options="patients.map(p => ({ value: p.id, label: p.full_name }))"/>
                </a-form-item>
                <a-form-item label="Doctor" required>
                    <a-select v-model:value="form.doctor_id" style="width:100%" placeholder="Select doctor" size="large" class="rounded-3">
                        <a-select-option v-for="d in doctors" :key="d.id" :value="d.id">Dr. {{ d.user?.name }} — {{ d.specialization }}</a-select-option>
                    </a-select>
                </a-form-item>
                <a-form-item label="Date & Time" required>
                    <a-input type="datetime-local" v-model:value="form.appointment_date" size="large" class="rounded-3" />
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
import { ref, reactive } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import { PlusOutlined, DeleteOutlined } from '@ant-design/icons-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import dayjs from 'dayjs';

const props = defineProps(['appointments', 'doctors', 'patients']);

const showCreate = ref(false);
const processing = ref(false);
const form = reactive({ patient_id: null, doctor_id: null, appointment_date: '' });

const submit = () => {
    processing.value = true;
    router.post(route('clinic.appointments.store'), form, {
        onFinish: () => { processing.value = false; showCreate.value = false; }
    });
};

const updateStatus = (id, status) => router.post(route('clinic.appointments.status', id), { status });
const del          = (id) => router.delete(route('clinic.appointments.destroy', id));
const changePage   = (page) => router.get(route('clinic.appointments.index'), { page }, { preserveState: true });
const fmtDate      = (d) => dayjs(d).format('DD MMM YYYY HH:mm');
const statusColor  = (s) => ({ pending: 'orange', completed: 'green', cancelled: 'red' }[s] ?? 'default');
</script>






