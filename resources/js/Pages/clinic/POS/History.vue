<template>
    <AuthenticatedLayout header-title="POS History">
        <PageHeader title="📜 POS History">
            <template #subTitle>Track all medicine sales and transactions</template>
            <template #extra>
                <Link :href="route('clinic.pos.index')">
                    <a-button type="primary" size="large" class="rounded-pill px-4 shadow-sm border-0">
                        <plus-outlined /> New Sale
                    </a-button>
                </Link>
            </template>
        </PageHeader>

        <a-card class="shadow-sm border-0 rounded-4 overflow-hidden">
            <a-table :data-source="history.data" row-key="id" :pagination="false" size="middle" class="premium-table">
                <a-table-column title="Date/Time" key="date">
                    <template #default="{ record }">
                        <a-typography-text type="secondary">{{ fmtDate(record.created_at) }}</a-typography-text>
                    </template>
                </a-table-column>
                <a-table-column title="Customer" key="customer">
                    <template #default="{ record }">
                        <a-typography-text strong v-if="record.patient">{{ record.patient.full_name }}</a-typography-text>
                        <a-tag v-else class="border-0 rounded-pill px-3">Walk-in Customer</a-tag>
                    </template>
                </a-table-column>
                <a-table-column title="Items" key="items">
                    <template #default="{ record }">
                        <div v-for="item in record.items" :key="item.id" class="small text-truncate" style="max-width: 250px">
                            <a-typography-text type="secondary" class="me-1">•</a-typography-text>
                            <a-typography-text>{{ item.inventory?.medicine_name }}</a-typography-text>
                            <a-typography-text strong class="ms-1">(x{{ item.qty }})</a-typography-text>
                        </div>
                    </template>
                </a-table-column>
                <a-table-column title="Total" key="total">
                    <template #default="{ record }">
                        <a-typography-text strong class="text-primary h5 m-0">${{ record.total }}</a-typography-text>
                    </template>
                </a-table-column>
                <a-table-column title="Payment" key="payment">
                    <template #default="{ record }">
                        <a-tag :color="record.payment_method === 'cash' ? 'success' : 'processing'" class="border-0 rounded-pill px-3 fw-bold uppercase" style="font-size: 10px">
                            {{ record.payment_method }}
                        </a-tag>
                    </template>
                </a-table-column>
                <a-table-column title="Action" align="right" key="action">
                    <template #default="{ record }">
                        <a-button size="small" type="link" @click="viewDetail(record)" class="fw-bold">View Receipt</a-button>
                    </template>
                </a-table-column>
            </a-table>

            <div class="p-4 d-flex justify-content-end border-top" v-if="history.total > history.per_page">
                <a-pagination
                    v-model:current="currentPage"
                    :total="history.total"
                    :pageSize="history.per_page"
                    @change="handlePageChange"
                    show-less-items />
            </div>
        </a-card>

        <!-- Receipt Modal -->
        <a-modal v-model:open="showReceipt" title="Transaction Receipt" :footer="null" width="420px" centered class="premium-modal receipt-modal">
            <div v-if="selected" class="receipt-content p-2">
                <div class="text-center mb-4">
                    <a-typography-title :level="4" class="m-0 fw-black uppercase">Clinic POS Receipt</a-typography-title>
                    <a-typography-text type="secondary" class="small">{{ fmtDate(selected.created_at) }}</a-typography-text>
                </div>
                
                <div class="border-top border-bottom py-3 mb-4" style="border-style: dashed !important; border-color: var(--ant-color-border-secondary) !important;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                        <a-typography-text type="secondary" class="small">Transaction ID:</a-typography-text>
                        <a-typography-text strong class="small">#{{ selected.id }}</a-typography-text>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                        <a-typography-text type="secondary" class="small">Customer:</a-typography-text>
                        <a-typography-text strong class="small">{{ selected.patient?.full_name || 'Walk-in' }}</a-typography-text>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <a-typography-text type="secondary" class="small">Payment Method:</a-typography-text>
                        <a-tag class="border-0 rounded-pill px-2 uppercase" style="font-size: 9px;">{{ selected.payment_method }}</a-tag>
                    </div>
                </div>

                <div class="mb-4">
                    <div v-for="item in selected.items" :key="item.id" style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                        <div>
                            <a-typography-text strong class="d-block" style="font-size: 13px;">{{ item.inventory?.medicine_name }}</a-typography-text>
                            <a-typography-text type="secondary" style="font-size: 11px;">{{ item.qty }} x ${{ item.price }}</a-typography-text>
                        </div>
                        <a-typography-text strong>${{ item.subtotal }}</a-typography-text>
                    </div>
                </div>

                <div class="border-top pt-3" style="border-style: dashed !important; border-color: var(--ant-color-border-secondary) !important;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <a-typography-title :level="5" class="m-0 fw-black">TOTAL AMOUNT</a-typography-title>
                        <a-typography-title :level="4" class="m-0 fw-black text-primary">${{ selected.total }}</a-typography-title>
                    </div>
                </div>

                <div class="mt-5 pt-3 text-center border-top" style="border-style: dotted !important; border-color: var(--ant-color-border-secondary) !important;">
                    <a-typography-text type="secondary" class="small italic">Thank you for choosing our clinic services!</a-typography-text>
                </div>
            </div>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { PlusOutlined } from '@ant-design/icons-vue';
import dayjs from 'dayjs';
import { useI18n } from 'vue-i18n';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';

const props = defineProps(['history']);
const { t } = useI18n();

const currentPage = ref(props.history.current_page);
const showReceipt = ref(false);
const selected   = ref(null);

const fmtDate = (d) => dayjs(d).format('DD MMM YYYY, HH:mm');

const handlePageChange = (p) => {
    router.get(route('clinic.pos.history'), { page: p }, { preserveState: true });
};

const viewDetail = (record) => {
    selected.value = record;
    showReceipt.value = true;
};
</script>

<style scoped>
.fw-black { font-weight: 900; }
.uppercase { text-transform: uppercase; }
.italic { font-style: italic; }

:deep(.premium-modal .ant-modal-content) { border-radius: 24px; padding: 8px; }
:deep(.premium-modal .ant-modal-header) { padding: 24px 24px 0; border-bottom: none; }
:deep(.premium-modal .ant-modal-title) { font-weight: 900; font-size: 20px; text-transform: uppercase; }

.receipt-content {
    font-family: 'Inter', sans-serif;
}
</style>






