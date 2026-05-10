<template>
    <AuthenticatedLayout :header-title="t('cafe.revenue_today')">
        <PageHeader :title="t('cafe.revenue_today')">
            <template #subTitle>{{ t('cafe.view_history') }}</template>
        </PageHeader>

        <div class="p-4 p-md-5 min-vh-100 bg-body text-body">
            <div class="container-fluid max-w-7xl">

            <a-card class="border-0 shadow-sm rounded-4 overflow-hidden bg-body-tertiary">
                <a-table :data-source="payments.data" row-key="id" :pagination="{ total: payments.total, pageSize: payments.per_page, current: payments.current_page, onChange: changePage }" size="middle">
                    <a-table-column title="#" data-index="id" :width="70">
                        <template #default="{ text }"><span class="small opacity-50">{{ text }}</span></template>
                    </a-table-column>
                    <a-table-column :title="t('cafe.order_no')">
                        <template #default="{ record }">
                            <Link :href="route('cafes-pos.orders.show', record.order_id)" class="text-primary fw-black">
                                #{{ record.order_id }}
                            </Link>
                        </template>
                    </a-table-column>
                    <a-table-column :title="t('cafe.table_location')">
                        <template #default="{ record }">
                            <span v-if="record.order?.table" class="small fw-bold">{{ record.order.table.table_number }}</span>
                            <span v-else class="small opacity-50 text-uppercase">{{ t('cafe.' + (record.order?.order_type || 'take_away')) }}</span>
                        </template>
                    </a-table-column>
                    <a-table-column title="Payment Method" data-index="method">
                        <template #default="{ text }">
                            <a-tag :color="methodColor(text)" class="rounded-pill border-0 px-3 py-1 fw-black text-uppercase" style="font-size:10px">
                                {{ text }}
                            </a-tag>
                        </template>
                    </a-table-column>
                    <a-table-column title="Amount" data-index="amount">
                        <template #default="{ text }"><span class="fw-black text-success fs-5">${{ text }}</span></template>
                    </a-table-column>
                    <a-table-column title="Processed At" data-index="paid_at">
                        <template #default="{ text }">{{ fmtDate(text) }}</template>
                    </a-table-column>
                </a-table>
            </a-card>
        </div>
    </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { router, Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import dayjs from 'dayjs';

const { t } = useI18n();
defineProps(['payments']);

const fmtDate    = (d) => d ? dayjs(d).format('DD MMM YYYY HH:mm') : '—';
const methodColor = (m) => ({ cash:'green', aba:'blue', wing:'cyan', card:'purple' }[m] ?? 'default');
const changePage  = (page) => router.get(route('cafes-pos.payments.index'), { page }, { preserveState: true });
</script>

<style scoped>
.fw-black { font-weight: 900; }
.letter-tight { letter-spacing: -2px; }
:deep(.ant-table) { background: transparent !important; }
</style>






