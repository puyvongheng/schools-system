<template>
    <AuthenticatedLayout header-title="Billing">
        <PageHeader title="💳 Billing" />

        <a-card class="border-0 shadow-sm rounded-4 overflow-hidden">
            <a-table :data-source="bills.data" row-key="id"
                :pagination="{ total: bills.total, pageSize: bills.per_page, current: bills.current_page, onChange: changePage }"
                class="premium-table" size="middle">
                <a-table-column title="Patient" key="patient">
                    <template #default="{ record }">
                        <a-typography-text strong>{{ record.patient?.full_name }}</a-typography-text>
                    </template>
                </a-table-column>
                <a-table-column title="Clinic" key="clinic">
                    <template #default="{ record }">
                        <a-typography-text type="secondary">{{ record.consultation?.appointment?.clinic?.name ?? '—' }}</a-typography-text>
                    </template>
                </a-table-column>
                <a-table-column title="Consult Fee" data-index="consultation_fee" key="consult_fee">
                    <template #default="{ text }">${{ text }}</template>
                </a-table-column>
                <a-table-column title="Medicine Fee" data-index="medicine_fee" key="med_fee">
                    <template #default="{ text }">${{ text }}</template>
                </a-table-column>
                <a-table-column title="Total" data-index="total" key="total">
                    <template #default="{ text }">
                        <a-typography-text strong class="text-primary" style="font-size: 16px;">${{ text }}</a-typography-text>
                    </template>
                </a-table-column>
                <a-table-column title="Method" data-index="payment_method" key="method">
                    <template #default="{ text }">
                        <a-tag v-if="text" :color="methodColor(text)" class="border-0 rounded-pill px-3 fw-bold">{{ text.toUpperCase() }}</a-tag>
                        <a-typography-text v-else type="secondary">—</a-typography-text>
                    </template>
                </a-table-column>
                <a-table-column title="Status" data-index="status" key="status">
                    <template #default="{ text }">
                        <a-tag :color="text === 'paid' ? 'green' : 'orange'" class="border-0 rounded-pill px-3 fw-bold">{{ text.toUpperCase() }}</a-tag>
                    </template>
                </a-table-column>
                <a-table-column title="Actions" :width="180" align="right" key="actions">
                    <template #default="{ record }">
                        <a-space v-if="record.status === 'unpaid'">
                            <a-select size="small" v-model:value="payMethodMap[record.id]" style="width:110px" placeholder="Method" class="rounded-pill">
                                <a-select-option value="cash">Cash</a-select-option>
                                <a-select-option value="aba">ABA</a-select-option>
                                <a-select-option value="wing">Wing</a-select-option>
                                <a-select-option value="card">Card</a-select-option>
                            </a-select>
                            <a-button size="small" type="primary" @click="pay(record.id)" class="rounded-pill">Pay</a-button>
                        </a-space>
                        <a-typography-text v-else type="success" strong class="small">{{ fmtDate(record.paid_at) }}</a-typography-text>
                    </template>
                </a-table-column>
            </a-table>
        </a-card>
    </AuthenticatedLayout>
</template>

<script setup>
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import dayjs from 'dayjs';

const props = defineProps(['bills']);
const payMethodMap = reactive({});

const pay = (id) => {
    if (!payMethodMap[id]) return;
    router.post(route('clinic.billing.pay', id), { payment_method: payMethodMap[id] });
};

const changePage   = (page) => router.get(route('clinic.billing.index'), { page }, { preserveState: true });
const fmtDate      = (d) => d ? dayjs(d).format('DD MMM YYYY') : '—';
const methodColor  = (m) => ({ cash: 'green', aba: 'blue', wing: 'cyan', card: 'purple' }[m] ?? 'default');
</script>






