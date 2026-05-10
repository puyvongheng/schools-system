<script setup>
import { 
    UserOutlined
} from '@ant-design/icons-vue'
import dayjs from 'dayjs'

const props = defineProps({
    activities: { type: Array, required: true }
})

const formatDate = (date) => dayjs(date).format('DD MMM, HH:mm')
</script>

<template>
    <a-list item-layout="horizontal" :data-source="activities">
        <template #renderItem="{ item }">
            <a-list-item class="px-0">
                <a-list-item-meta>
                    <template #title>
                        <span class="fw-bold text-body">{{ item.guest.full_name }}</span> 
                        <span class="ms-2 py-1 px-2 bg-body-secondary rounded small text-secondary">Room {{ item.room.room_number }}</span>
                    </template>
                    <template #description>
                        <div class="d-flex gap-3 small text-secondary">
                            <span>Check-in: {{ formatDate(item.check_in) }}</span>
                            <a-tag v-if="item.status === 'active'" color="blue" class="rounded-pill px-2">ACTIVE</a-tag>
                        </div>
                    </template>
                    <template #avatar>
                        <a-avatar style="background-color: var(--bs-primary)">
                            <template #icon><user-outlined /></template>
                        </a-avatar>
                    </template>
                </a-list-item-meta>
            </a-list-item>
        </template>
    </a-list>
</template>

<style scoped>
:deep(.ant-list-item-meta-title) {
    margin-bottom: 4px;
}
</style>






