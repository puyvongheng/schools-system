<template>
    <AuthenticatedLayout header-title="My Orders">
        <PageHeader title="📜 My Purchases & Orders" @back="$inertia.visit(route('digital-marketplace.index'))">
            <template #subTitle>Track your digital assets and transaction history.</template>
        </PageHeader>

        <div class="p-4 p-md-5">
            <a-card class="shadow-sm border-0 rounded-4 overflow-hidden">
                <a-table 
                    :data-source="orders" 
                    row-key="id" 
                    :pagination="{ pageSize: 10 }"
                    size="middle"
                    class="premium-table"
                >
                    <a-table-column title="Order ID" key="id">
                        <template #default="{ record }">
                            <a-typography-text strong>#{{ record.id }}</a-typography-text>
                        </template>
                    </a-table-column>
                    
                    <a-table-column title="Product" key="product">
                        <template #default="{ record }">
                            <a-space direction="vertical" size="small">
                                <div v-for="item in record.items" :key="item.id" class="d-flex align-items-center gap-3">
                                    <a-avatar :src="item.product?.thumbnail" shape="square" :size="48" class="rounded-3 shadow-sm" />
                                    <a-typography-text strong>{{ item.product?.title }}</a-typography-text>
                                </div>
                            </a-space>
                        </template>
                    </a-table-column>

                    <a-table-column title="Price" key="price">
                        <template #default="{ record }">
                            <a-typography-text strong class="text-primary h5 m-0">${{ record.total_price }}</a-typography-text>
                        </template>
                    </a-table-column>

                    <a-table-column title="Status" key="status">
                        <template #default="{ record }">
                            <a-tag :color="statusColor(record.status)" class="border-0 rounded-pill px-3 fw-bold uppercase" style="font-size: 10px;">
                                {{ record.status }}
                            </a-tag>
                        </template>
                    </a-table-column>

                    <a-table-column title="Date" key="date">
                        <template #default="{ record }">
                            <a-typography-text type="secondary">{{ fmtDate(record.created_at) }}</a-typography-text>
                        </template>
                    </a-table-column>

                    <a-table-column title="Action" key="action" align="right">
                        <template #default="{ record }">
                            <Link v-if="record.items.length" :href="route('digital-marketplace.show', record.items[0]?.product_id)">
                                <a-button type="primary" shape="round" ghost class="fw-bold">
                                    View Content
                                </a-button>
                            </Link>
                        </template>
                    </a-table-column>
                </a-table>

                <template v-if="orders.length === 0">
                    <div class="py-5 text-center">
                        <a-empty description="No orders found" />
                        <Link :href="route('digital-marketplace.index')">
                            <a-button type="primary" size="large" class="rounded-pill mt-4">Browse Marketplace</a-button>
                        </Link>
                    </div>
                </template>
            </a-card>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import dayjs from 'dayjs';

const props = defineProps({
    orders: Array
});

const fmtDate = (d) => dayjs(d).format('DD MMM YYYY');
const statusColor = (s) => {
    const colors = { paid: 'success', pending: 'warning', cancelled: 'error' };
    return colors[s] || 'default';
};
</script>

<style scoped>
.premium-table :deep(.ant-table-thead > tr > th) {
    background-color: var(--ant-color-bg-layout);
    font-weight: 800;
    text-transform: uppercase;
    font-size: 11px;
    letter-spacing: 1px;
}
</style>






