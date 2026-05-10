<template>
    <div class="p-4 p-md-5 min-vh-100 bg-body text-body">
        <div class="container-fluid max-w-7xl">
            <!-- Header section -->
            <div class="row align-items-center mb-5 mt-3 g-4">
                <div class="col-md-8 d-flex align-items-center">
                    <Link :href="route('cafes-pos.products.index')" class="me-4 text-secondary hover-primary transition-all">
                        <arrow-left-outlined style="font-size: 24px" />
                    </Link>
                    <div>
                        <h1 class="display-6 fw-black mb-1 letter-tight text-uppercase">
                            {{ product.name }}
                        </h1>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb mb-0">
                                <li class="breadcrumb-item"><Link :href="route('cafes-pos.dashboard')">{{ t('cafe.dashboard') }}</Link></li>
                                <li class="breadcrumb-item"><Link :href="route('cafes-pos.products.index')">{{ t('cafe.menu') }}</Link></li>
                                <li class="breadcrumb-item active">{{ product.name }}</li>
                            </ol>
                        </nav>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Left Column: Product Info & Image -->
                <div class="col-12 col-lg-4">
                    <a-card class="border-0 shadow-sm rounded-4 overflow-hidden bg-body-tertiary mb-4">
                        <div class="product-show-image-wrapper bg-light" style="aspect-ratio: 1/1">
                            <img v-if="product.image" :src="product.image.startsWith('/') ? '/storage' + product.image : product.image" class="w-100 h-100 object-fit-cover" />
                            <div v-else class="h-100 d-flex align-items-center justify-content-center opacity-25">
                                <coffee-outlined style="font-size: 100px" />
                            </div>
                        </div>
                        <div class="p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <a-tag :color="product.is_available ? 'green' : 'red'" class="rounded-pill border-0 px-3 py-1 fw-bold">
                                    {{ product.is_available ? t('cafe.active') : t('cafe.disabled') }}
                                </a-tag>
                                <span class="h2 fw-black text-primary mb-0">${{ product.price }}</span>
                            </div>
                            <div class="mb-4">
                                <div class="text-secondary small fw-bold text-uppercase mb-2">{{ t('cafe.category') }}</div>
                                <div class="h5 fw-bold">{{ product.category?.name || 'Uncategorized' }}</div>
                            </div>
                            <div class="mb-4">
                                <div class="text-secondary small fw-bold text-uppercase mb-2">{{ t('cafe.tags') }}</div>
                                <div class="d-flex flex-wrap gap-2">
                                    <a-tag v-for="tag in product.tags" :key="tag.id" class="rounded-pill px-3">{{ tag.name }}</a-tag>
                                </div>
                            </div>
                        </div>
                    </a-card>

                    <a-card :title="t('cafe.recipe')" class="border-0 shadow-sm rounded-4 bg-body-tertiary">
                        <a-empty v-if="!product.ingredients.length" />
                        <div v-else class="list-group list-group-flush bg-transparent">
                            <div v-for="ing in product.ingredients" :key="ing.id" class="list-group-item bg-transparent border-secondary-subtle px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold">{{ ing.ingredient?.name }}</div>
                                    <div class="small text-secondary">{{ ing.unit }}</div>
                                </div>
                                <div class="fw-black text-primary">{{ ing.amount }}</div>
                            </div>
                        </div>
                    </a-card>
                </div>

                <!-- Right Column: Stats, Batches, Orders -->
                <div class="col-12 col-lg-8">
                    <div class="row g-4 mb-4">
                        <div class="col-6 col-md-3">
                            <div class="p-4 rounded-4 bg-primary bg-opacity-10 shadow-sm h-100">
                                <div class="text-secondary small fw-bold text-uppercase mb-1" style="font-size:10px">{{ t('cafe.stock') }}</div>
                                <div class="h3 fw-black text-primary mb-0">{{ product.stock?.qty ?? 0 }}</div>
                                <div class="small opacity-50">{{ product.unit_name || 'Units' }}</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="p-4 rounded-4 bg-success bg-opacity-10 shadow-sm h-100">
                                <div class="text-secondary small fw-bold text-uppercase mb-1" style="font-size:10px">Total Sold</div>
                                <div class="h3 fw-black text-success mb-0">{{ totalSold }}</div>
                                <div class="small opacity-50">All Time</div>
                            </div>
                        </div>
                    </div>

                    <a-tabs default-active-key="inventory" class="premium-tabs">
                        <a-tab-pane key="inventory" :tab="t('cafe.inventory')">
                            <a-card class="border-0 shadow-sm rounded-4 bg-body-tertiary overflow-hidden">
                                <a-table :data-source="product.batches" :pagination="{ pageSize: 5 }" size="middle">
                                    <a-table-column :title="t('cafe.date_received')" data-index="purchase_date" />
                                    <a-table-column :title="t('cafe.supplier')" data-index="supplier_name" />
                                    <a-table-column :title="t('cafe.cost_price')" data-index="cost_price">
                                        <template #default="{ text }">${{ text }}</template>
                                    </a-table-column>
                                    <a-table-column :title="t('cafe.stock')" data-index="qty_units" />
                                    <a-table-column :title="t('cafe.expiry')" data-index="expiry_date">
                                        <template #default="{ text }">
                                            <span :class="isExpired(text) ? 'text-danger fw-bold' : ''">{{ text || '—' }}</span>
                                        </template>
                                    </a-table-column>
                                    <a-table-column title="Status">
                                        <template #default="{ record }">
                                            <a-tag :color="record.qty_units > 0 ? 'green' : 'gray'">{{ record.qty_units > 0 ? 'In Stock' : 'Finished' }}</a-tag>
                                        </template>
                                    </a-table-column>
                                </a-table>
                            </a-card>
                        </a-tab-pane>

                        <a-tab-pane key="orders" :tab="t('cafe.orders')">
                            <a-card class="border-0 shadow-sm rounded-4 bg-body-tertiary overflow-hidden">
                                <a-table :data-source="product.order_items" :pagination="{ pageSize: 10 }" size="middle">
                                    <a-table-column :title="t('cafe.order_no')" data-index="order_id">
                                        <template #default="{ text }"><span class="fw-black text-primary">#{{ text }}</span></template>
                                    </a-table-column>
                                    <a-table-column :title="t('cafe.status')">
                                        <template #default="{ record }">
                                            <a-tag :color="itemStatusColor(record.status)">{{ record.status || 'pending' }}</a-tag>
                                        </template>
                                    </a-table-column>
                                    <a-table-column :title="t('cafe.order_status')">
                                        <template #default="{ record }">
                                            <a-tag :color="statusColor(record.order?.status)">{{ record.order?.status }}</a-tag>
                                        </template>
                                    </a-table-column>
                                    <a-table-column title="Staff" data-index="order.user.name" />
                                    <a-table-column title="Qty" data-index="qty" />
                                    <a-table-column :title="t('cafe.price')">
                                        <template #default="{ record }">${{ record.price }}</template>
                                    </a-table-column>
                                    <a-table-column title="Date">
                                        <template #default="{ record }">{{ fmtDate(record.created_at) }}</template>
                                    </a-table-column>
                                </a-table>
                            </a-card>
                        </a-tab-pane>
                    </a-tabs>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { 
    ArrowLeftOutlined, CoffeeOutlined, 
    StockOutlined, HistoryOutlined 
} from '@ant-design/icons-vue';
import dayjs from 'dayjs';

const { t } = useI18n();
const props = defineProps(['product']);

const totalSold = computed(() => {
    return props.product.order_items?.reduce((acc, item) => acc + item.qty, 0) ?? 0;
});

const isExpired = (date) => date && dayjs(date).isBefore(dayjs());
const fmtDate   = (d) => dayjs(d).format('DD MMM YYYY HH:mm');
const statusColor = (s) => ({ pending:'orange', preparing:'blue', served:'cyan', paid:'green', cancelled:'red' }[s] ?? 'default');
const itemStatusColor = (s) => ({ pending:'default', preparing:'warning', ready:'success', served:'processing' }[s] ?? 'default');
</script>

<style scoped>
.fw-black { font-weight: 900; }
.letter-tight { letter-spacing: -2px; }
.hover-primary:hover { color: var(--bs-primary) !important; }
.transition-all { transition: all 0.3s ease; }

:deep(.premium-tabs .ant-tabs-nav::before) {
    border-bottom: none;
}
:deep(.premium-tabs .ant-tabs-tab) {
    font-weight: 900;
    text-transform: uppercase;
    font-size: 12px;
    letter-spacing: 1px;
}
:deep(.ant-table) { background: transparent !important; }
</style>






