<script setup>
import { Link } from '@inertiajs/vue3'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const props = defineProps({
    orders: { type: Array, required: true }
})

const statusColor = (s) => ({ pending:'orange', preparing:'blue', served:'cyan', paid:'green', cancelled:'red' }[s] ?? 'default')
const typeColor   = (type) => ({ dine_in:'purple', take_away:'geekblue', delivery:'volcano', online:'magenta' }[type] ?? 'default')
</script>

<template>
    <a-table
        :data-source="orders"
        :pagination="false"
        size="middle"
        row-key="id"
    >
        <a-table-column :title="t('cafe.order_no')" data-index="id" :width="100">
            <template #default="{ text }"><span class="fw-black text-primary">#{{ text }}</span></template>
        </a-table-column>
        <a-table-column :title="t('cafe.table_location')">
            <template #default="{ record }">
                <span class="small fw-bold opacity-75">{{ record.table?.table_number ?? 'Non-Table' }}</span>
            </template>
        </a-table-column>
        <a-table-column :title="t('cafe.order_type')" data-index="order_type">
            <template #default="{ text }">
                <a-tag :color="typeColor(text)" class="rounded-pill border-0 px-2 fw-bold text-uppercase" style="font-size:10px">
                    {{ t('cafe.' + text) }}
                </a-tag>
            </template>
        </a-table-column>
        <a-table-column title="Total" data-index="total">
            <template #default="{ text }"><span class="fw-black text-success">${{ text }}</span></template>
        </a-table-column>
        <a-table-column :title="t('cafe.status')" data-index="status">
            <template #default="{ text }">
                <a-tag :color="statusColor(text)" class="rounded-pill border-0 px-2 fw-bold text-uppercase" style="font-size:10px">
                    {{ text }}
                </a-tag>
            </template>
        </a-table-column>
    </a-table>
</template>

<style scoped>
.fw-black { font-weight: 900; }
</style>






