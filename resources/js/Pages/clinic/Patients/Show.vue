<template>
    <AuthenticatedLayout :header-title="patient.full_name">
        <PageHeader :title="patient.full_name" @back="router.get(route('clinic.patients.index'))">
            <template #subTitle>
                <a-tag :color="patient.gender === 'male' ? 'blue' : patient.gender === 'female' ? 'pink' : 'default'">{{ patient.gender.toUpperCase() }}</a-tag>
            </template>
        </PageHeader>

        <div class="p-4 p-md-5">
            <a-row :gutter="[24, 24]" class="max-w-7xl mx-auto">
                <!-- Left: Patient Info & Add Record -->
                <a-col :xs="24" :lg="8">
                    <a-space direction="vertical" class="w-100" size="large">
                        <a-card class="border-0 shadow-sm rounded-4 overflow-hidden">
                            <template #title>
                                <a-typography-text strong class="uppercase small" style="letter-spacing: 1px;">🧑 Patient Profile</a-typography-text>
                            </template>
                            <a-descriptions :column="1" size="middle" class="premium-descriptions">
                                <a-descriptions-item label="Phone">
                                    <a-typography-text strong>{{ patient.phone ?? '—' }}</a-typography-text>
                                </a-descriptions-item>
                                <a-descriptions-item label="DOB">
                                    <a-typography-text type="secondary">{{ patient.dob ?? '—' }}</a-typography-text>
                                </a-descriptions-item>
                                <a-descriptions-item label="Address">
                                    <a-typography-text type="secondary">{{ patient.address ?? '—' }}</a-typography-text>
                                </a-descriptions-item>
                            </a-descriptions>
                        </a-card>

                        <a-card class="border-0 shadow-sm rounded-4 overflow-hidden">
                            <template #title>
                                <a-typography-text strong class="uppercase small" style="letter-spacing: 1px;">📋 Quick Record</a-typography-text>
                            </template>
                            <a-form layout="vertical">
                                <a-form-item label="Medical Notes">
                                    <a-textarea v-model:value="recordText" placeholder="Enter clinical observations..." :rows="4" size="large" class="rounded-3" />
                                </a-form-item>
                                <a-button type="primary" block :loading="addingRecord" @click="addRecord" class="rounded-pill" style="height: 44px; font-weight: 900;">
                                    SAVE RECORD
                                </a-button>
                            </a-form>
                        </a-card>
                    </a-space>
                </a-col>

                <!-- Right: Medical Records + Appointments -->
                <a-col :xs="24" :lg="16">
                    <a-space direction="vertical" class="w-100" size="large">
                        <a-card class="border-0 shadow-sm rounded-4 overflow-hidden">
                            <template #title>
                                <a-typography-text strong class="uppercase small" style="letter-spacing: 1px;">📜 Medical History</a-typography-text>
                            </template>
                            <div class="px-3 pt-3">
                                <a-empty v-if="!patient.medical_records?.length" description="No clinical records found for this patient." />
                                <a-timeline v-else>
                                    <a-timeline-item v-for="r in patient.medical_records" :key="r.id" color="blue">
                                        <template #dot><div style="width: 8px; height: 8px; background: var(--ant-color-primary); border-radius: 50%;"></div></template>
                                        <div style="display: flex; flex-direction: column; gap: 4px;">
                                            <a-typography-text type="secondary" style="font-size: 11px;">{{ fmtDate(r.created_at) }}</a-typography-text>
                                            <a-typography-text strong>{{ r.record }}</a-typography-text>
                                        </div>
                                    </a-timeline-item>
                                </a-timeline>
                            </div>
                        </a-card>

                        <a-card class="border-0 shadow-sm rounded-4 overflow-hidden">
                            <template #title>
                                <a-typography-text strong class="uppercase small" style="letter-spacing: 1px;">📅 Appointment Logs</a-typography-text>
                            </template>
                            <a-list :data-source="patient.appointments" item-layout="horizontal" size="middle">
                                <template #renderItem="{ item }">
                                    <a-list-item>
                                        <a-list-item-meta>
                                            <template #title>
                                                <a-space>
                                                    <a-typography-text strong>Dr. {{ item.doctor?.user?.name }}</a-typography-text>
                                                    <a-tag :color="statusColor(item.status)" class="m-0 border-0 rounded-pill px-3 uppercase fw-bold" style="font-size: 9px;">{{ item.status }}</a-tag>
                                                </a-space>
                                            </template>
                                            <template #description>
                                                <a-typography-text type="secondary" class="small">{{ fmtDate(item.appointment_date) }}</a-typography-text>
                                            </template>
                                        </a-list-item-meta>
                                        <template #actions>
                                            <Link :href="route('clinic.consultations.show', item.id)">
                                                <a-button type="link" class="fw-bold">View Consultation →</a-button>
                                            </Link>
                                        </template>
                                    </a-list-item>
                                </template>
                            </a-list>
                        </a-card>
                    </a-space>
                </a-col>
            </a-row>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import { ArrowLeftOutlined } from '@ant-design/icons-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import dayjs from 'dayjs';

const props = defineProps(['patient']);
const recordText   = ref('');
const addingRecord = ref(false);

const addRecord = () => {
    if (!recordText.value.trim()) return;
    addingRecord.value = true;
    router.post(route('clinic.patients.records.store', props.patient.id), { record: recordText.value }, {
        onFinish: () => { addingRecord.value = false; recordText.value = ''; }
    });
};

const fmtDate    = (d) => dayjs(d).format('DD MMM YYYY HH:mm');
const statusColor = (s) => ({ pending: 'orange', completed: 'green', cancelled: 'red' }[s] ?? 'default');
</script>






