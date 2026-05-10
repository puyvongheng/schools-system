<template>
    <AuthenticatedLayout header-title="Consultation">
        <PageHeader title="📝 Consultation" @back="router.get(route('clinic.appointments.index'))">
            <template #subTitle>
                <a-tag :color="statusColor(appointment.status)">{{ appointment.status.toUpperCase() }}</a-tag>
            </template>
        </PageHeader>

        <div class="p-4 p-md-5">
            <a-row :gutter="[24, 24]" class="max-w-7xl mx-auto">
                <!-- Left: appointment info -->
                <a-col :xs="24" :lg="8">
                    <a-space direction="vertical" class="w-100" size="large">
                        <a-card class="border-0 shadow-sm rounded-4 overflow-hidden">
                            <template #title>
                                <a-typography-text strong class="uppercase small" style="letter-spacing: 1px;">📅 Appointment Info</a-typography-text>
                            </template>
                            <a-descriptions :column="1" size="middle" class="premium-descriptions">
                                <a-descriptions-item label="Patient">
                                    <a-typography-text strong>{{ appointment.patient?.full_name }}</a-typography-text>
                                </a-descriptions-item>
                                <a-descriptions-item label="Doctor">
                                    <a-typography-text>Dr. {{ appointment.doctor?.user?.name }}</a-typography-text>
                                </a-descriptions-item>
                                <a-descriptions-item label="Specialization">
                                    <a-tag color="blue" class="border-0 rounded-pill px-3">{{ appointment.doctor?.specialization ?? 'General' }}</a-tag>
                                </a-descriptions-item>
                                <a-descriptions-item label="Date">
                                    <a-typography-text type="secondary">{{ fmtDate(appointment.appointment_date) }}</a-typography-text>
                                </a-descriptions-item>
                            </a-descriptions>
                        </a-card>

                        <!-- Billing Panel -->
                        <a-card class="border-0 shadow-sm rounded-4 overflow-hidden">
                            <template #title>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <a-typography-text strong class="uppercase small" style="letter-spacing: 1px;">💳 Billing</a-typography-text>
                                    <a-tag v-if="appointment.consultation?.billing?.status === 'paid'" color="success" class="border-0 rounded-pill px-3 fw-bold">PAID</a-tag>
                                    <a-tag v-else-if="appointment.consultation?.billing" color="warning" class="border-0 rounded-pill px-3 fw-bold">UNPAID</a-tag>
                                </div>
                            </template>
                            <div v-if="appointment.consultation?.billing?.status === 'paid'">
                                <a-descriptions :column="1" size="middle">
                                    <a-descriptions-item label="Consult Fee">${{ appointment.consultation.billing.consultation_fee }}</a-descriptions-item>
                                    <a-descriptions-item label="Medicine Fee">${{ appointment.consultation.billing.medicine_fee }}</a-descriptions-item>
                                    <a-descriptions-item label="Total">
                                        <a-typography-text strong class="text-primary h5 m-0">${{ appointment.consultation.billing.total }}</a-typography-text>
                                    </a-descriptions-item>
                                    <a-descriptions-item label="Method">
                                        <a-tag class="border-0 rounded-pill px-3 uppercase" style="font-size: 10px;">{{ appointment.consultation.billing.payment_method }}</a-tag>
                                    </a-descriptions-item>
                                </a-descriptions>
                            </div>
                            <a-form v-else layout="vertical" class="pt-2">
                                <a-form-item label="Consultation Fee ($)">
                                    <a-input-number v-model:value="billForm.consultation_fee" :min="0" :precision="2" style="width:100%" size="large" class="rounded-3" />
                                </a-form-item>
                                <a-form-item label="Medicine Fee ($)">
                                    <a-input-number v-model:value="billForm.medicine_fee" :min="0" :precision="2" style="width:100%" size="large" class="rounded-3" />
                                </a-form-item>
                                <a-form-item label="Payment Method">
                                    <a-select v-model:value="billForm.payment_method" allow-clear style="width:100%" placeholder="Leave blank = unpaid" size="large" class="rounded-3">
                                        <a-select-option value="cash">Cash</a-select-option>
                                        <a-select-option value="aba">ABA</a-select-option>
                                        <a-select-option value="wing">Wing</a-select-option>
                                        <a-select-option value="card">Card</a-select-option>
                                    </a-select>
                                </a-form-item>
                                <a-button type="primary" block :loading="savingBill" @click="saveBill" :disabled="!appointment.consultation" class="rounded-pill" style="height: 44px; font-weight: 900;">
                                    SAVE BILLING
                                </a-button>
                            </a-form>
                        </a-card>
                    </a-space>
                </a-col>

                <!-- Right: consultation form + prescriptions -->
                <a-col :xs="24" :lg="16">
                    <a-space direction="vertical" class="w-100" size="large">
                        <a-card class="border-0 shadow-sm rounded-4 overflow-hidden">
                            <template #title>
                                <a-typography-text strong class="uppercase small" style="letter-spacing: 1px;">📝 Consultation Notes</a-typography-text>
                            </template>
                            <a-form layout="vertical">
                                <a-form-item label="Symptoms">
                                    <a-textarea v-model:value="consultForm.symptoms" :rows="3" size="large" class="rounded-3" placeholder="Describe patient symptoms..." />
                                </a-form-item>
                                <a-row :gutter="16">
                                    <a-col :span="12">
                                        <a-form-item label="Diagnosis">
                                            <a-textarea v-model:value="consultForm.diagnosis" :rows="3" size="large" class="rounded-3" placeholder="Clinical diagnosis..." />
                                        </a-form-item>
                                    </a-col>
                                    <a-col :span="12">
                                        <a-form-item label="Additional Notes">
                                            <a-textarea v-model:value="consultForm.notes" :rows="3" size="large" class="rounded-3" placeholder="Other observations..." />
                                        </a-form-item>
                                    </a-col>
                                </a-row>
                                <div class="text-end pt-2">
                                    <a-button type="primary" :loading="savingConsult" @click="saveConsult" class="rounded-pill px-5" style="height: 44px; font-weight: 900;">
                                        SAVE CONSULTATION
                                    </a-button>
                                </div>
                            </a-form>
                        </a-card>

                        <!-- Prescriptions -->
                        <a-card class="border-0 shadow-sm rounded-4 overflow-hidden">
                            <template #title>
                                <a-typography-text strong class="uppercase small" style="letter-spacing: 1px;">💊 Prescriptions</a-typography-text>
                            </template>
                            <a-list size="small" :data-source="appointment.consultation?.prescriptions ?? []" item-layout="horizontal">
                                <template #renderItem="{ item }">
                                    <a-list-item>
                                        <a-list-item-meta>
                                            <template #title>
                                                <a-typography-text strong>{{ item.medicine_name }}</a-typography-text>
                                            </template>
                                            <template #description>
                                                <a-space>
                                                    <a-tag class="m-0 border-0 rounded-pill px-2" style="font-size: 10px;">{{ item.dosage ?? 'No dosage' }}</a-tag>
                                                    <a-tag class="m-0 border-0 rounded-pill px-2" style="font-size: 10px;">{{ item.duration ?? 'No duration' }}</a-tag>
                                                </a-space>
                                            </template>
                                        </a-list-item-meta>
                                        <a-popconfirm title="Remove this prescription?" @confirm="delPrescription(item.id)">
                                            <a-button size="small" type="text" danger><delete-outlined /></a-button>
                                        </a-popconfirm>
                                    </a-list-item>
                                </template>
                            </a-list>

                            <a-divider style="margin: 24px 0 16px;" />
                            
                            <a-typography-text strong class="uppercase small d-block mb-3" style="font-size: 11px; opacity: 0.5;">Add New Prescription</a-typography-text>
                            <a-space wrap align="start" size="middle" class="w-100">
                                <a-input v-model:value="rxForm.medicine_name" placeholder="Medicine name" style="width: 200px" size="large" class="rounded-3" />
                                <a-input v-model:value="rxForm.dosage" placeholder="Dosage (e.g. 1x2)" style="width: 140px" size="large" class="rounded-3" />
                                <a-input v-model:value="rxForm.duration" placeholder="Duration" style="width: 140px" size="large" class="rounded-3" />
                                <a-button type="dashed" :loading="addingRx" @click="addPrescription" :disabled="!appointment.consultation" size="large" class="rounded-3 px-4">
                                    <plus-outlined /> Add
                                </a-button>
                            </a-space>
                        </a-card>
                    </a-space>
                </a-col>
            </a-row>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import { ArrowLeftOutlined, PlusOutlined, DeleteOutlined } from '@ant-design/icons-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import dayjs from 'dayjs';

const props = defineProps(['appointment']);

const c = props.appointment.consultation;

const consultForm = reactive({ symptoms: c?.symptoms ?? '', diagnosis: c?.diagnosis ?? '', notes: c?.notes ?? '' });
const billForm    = reactive({ consultation_fee: c?.billing?.consultation_fee ?? 0, medicine_fee: c?.billing?.medicine_fee ?? 0, payment_method: null });
const rxForm      = reactive({ medicine_name: '', dosage: '', duration: '' });

const savingConsult = ref(false);
const savingBill    = ref(false);
const addingRx      = ref(false);

const saveConsult = () => {
    savingConsult.value = true;
    router.post(route('clinic.consultations.store', props.appointment.id), consultForm, { onFinish: () => savingConsult.value = false });
};

const saveBill = () => {
    savingBill.value = true;
    router.post(route('clinic.billing.store', props.appointment.consultation.id), billForm, { onFinish: () => savingBill.value = false });
};

const addPrescription = () => {
    if (!rxForm.medicine_name.trim()) return;
    addingRx.value = true;
    router.post(route('clinic.prescriptions.store', props.appointment.consultation.id), { ...rxForm }, {
        onFinish: () => { addingRx.value = false; Object.assign(rxForm, { medicine_name: '', dosage: '', duration: '' }); }
    });
};

const delPrescription = (id) => router.delete(route('clinic.prescriptions.destroy', id));

const fmtDate    = (d) => dayjs(d).format('DD MMM YYYY HH:mm');
const statusColor = (s) => ({ pending: 'orange', completed: 'green', cancelled: 'red' }[s] ?? 'default');
</script>






