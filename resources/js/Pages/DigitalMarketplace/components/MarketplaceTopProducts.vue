<script setup>
import { Typography, Tag, Space, Avatar } from 'ant-design-vue';
const { Title, Text } = Typography;

const props = defineProps({
    products: { type: Array, required: true }
})
</script>

<template>
    <div class="products-list">
        <div v-for="(item, index) in products" :key="item.product_id" class="product-item d-flex align-items-center py-4">
            <div class="rank-badge me-4">{{ index + 1 }}</div>
            <Avatar :src="item.product?.thumbnail" shape="square" :size="64" class="rounded-3 shadow-sm me-4" />
            
            <div class="product-info flex-grow-1">
                <Title :level="5" class="m-0 fw-bold">{{ item.product?.title }}</Title>
                <Tag class="mt-2 rounded-pill uppercase border-0 bg-light" style="font-size: 10px;">{{ item.product?.type }}</Tag>
            </div>

            <div class="sales-stats d-flex gap-5 text-end">
                <div class="stat-mini">
                    <Text type="secondary" class="uppercase small fw-bold d-block">Sales</Text>
                    <Text strong class="fs-5">{{ item.total_sales }}</Text>
                </div>
                <div class="stat-mini">
                    <Text type="secondary" class="uppercase small fw-bold d-block">Revenue</Text>
                    <Text strong class="fs-5 text-success">${{ item.revenue }}</Text>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.products-list {
    background: transparent;
}
.product-item {
    border-bottom: 1px solid var(--ant-color-border-secondary);
}
.product-item:last-child { border-bottom: none; }

.rank-badge {
    font-size: 1.5rem;
    font-weight: 900;
    color: var(--ant-color-text-quaternary);
    width: 40px;
    text-align: center;
}

.uppercase { text-transform: uppercase; }

.product-item :deep(.ant-typography) {
    margin-bottom: 0;
}
</style>






