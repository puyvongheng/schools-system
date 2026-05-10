<script setup>
const props = defineProps({
    sales: { type: Array, required: true }
})
</script>

<template>
    <a-table :data-source="sales" row-key="id" :pagination="false" size="small">
        <a-table-column title="Customer">
            <template #default="{ record }">
                {{ record.patient?.full_name || 'Walk-in' }}
            </template>
        </a-table-column>
        <a-table-column title="Total">
            <template #default="{ record }">
                <span class="fw-bold text-primary">${{ record.total }}</span>
            </template>
        </a-table-column>
        <a-table-column title="">
            <template #default="{ record }">
                <a-tag :color="record.payment_method === 'cash' ? 'green' : 'blue'" class="text-uppercase" style="font-size:9px">
                    {{ record.payment_method }}
                </a-tag>
            </template>
        </a-table-column>
    </a-table>
</template>






