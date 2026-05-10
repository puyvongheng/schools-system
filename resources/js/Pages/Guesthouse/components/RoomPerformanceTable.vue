<script setup>
const props = defineProps({
    data: { type: Array, required: true }
})

const roomColumns = [
    { title: 'Room #', dataIndex: 'room_number', key: 'room_number' },
    { title: 'Type', key: 'type' },
    { title: 'Total Bookings', dataIndex: 'bookings_count', key: 'bookings_count' },
    { title: 'Total Earnings', key: 'earnings' },
    { title: 'Popularity', key: 'popularity' },
];

const calculatePopularity = (count) => {
    const maxCount = Math.max(...props.data.map(r => r.bookings_count), 1);
    return Math.round((count / maxCount) * 100);
};

const getTypeColor = (type) => {
    const colors = { standard: 'blue', deluxe: 'purple', vip: 'orange' };
    return colors[type] || 'default';
};
</script>

<template>
    <a-table :dataSource="data" :columns="roomColumns" rowKey="room_number" :pagination="false" size="middle">
        <template #bodyCell="{ column, record }">
            <template v-if="column.key === 'room_number'">
                <span class="fw-bold text-body">Room {{ record.room_number }}</span>
            </template>
            <template v-else-if="column.key === 'type'">
                <a-tag :color="getTypeColor(record.type)" class="rounded-pill px-3 m-0">{{ record.type.toUpperCase() }}</a-tag>
            </template>
            <template v-else-if="column.key === 'earnings'">
                <span class="fw-bold text-success">${{ record.total_revenue }}</span>
            </template>
            <template v-else-if="column.key === 'popularity'">
                <div class="d-flex align-items-center gap-2">
                    <a-progress :percent="calculatePopularity(record.bookings_count)" size="small" :show-info="false" strokeColor="#6366f1" />
                    <span class="small text-secondary fw-bold" style="min-width: 30px">{{ calculatePopularity(record.bookings_count) }}%</span>
                </div>
            </template>
        </template>
    </a-table>
</template>

<style scoped>
:deep(.ant-table) { background: transparent !important; }
:deep(.ant-table-thead > tr > th) { background: transparent !important; border-bottom: 2px solid rgba(0,0,0,0.05) !important; }
</style>






