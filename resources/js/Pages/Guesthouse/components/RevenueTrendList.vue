<script setup>
import { computed } from 'vue'
import dayjs from 'dayjs'

const props = defineProps({
    data: { type: Array, required: true }
})

const maxDailyRevenue = computed(() => {
    return Math.max(...props.data.map(d => d.total), 1);
});

const formatDate = (date) => dayjs(date).format('MMM DD, YYYY');
</script>

<template>
    <div class="d-flex flex-column gap-4 py-2">
        <div v-for="day in data" :key="day.date" class="trend-item">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small text-secondary fw-bold">{{ formatDate(day.date) }}</span>
                <span class="small fw-black text-body">${{ day.total }}</span>
            </div>
            <div class="progress-wrapper position-relative rounded-pill bg-light overflow-hidden" style="height: 8px;">
                <div 
                    class="progress-bar-fill h-100 rounded-pill transition-all" 
                    :style="{ 
                        width: (day.total / maxDailyRevenue * 100) + '%', 
                        background: 'linear-gradient(90deg, #10b981 0%, #34d399 100%)' 
                    }"
                ></div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.fw-black { font-weight: 900; }
.transition-all { transition: all 0.6s cubic-bezier(0.34, 1.56, 0.64, 1); }
.trend-item:hover .progress-bar-fill {
    filter: brightness(1.1);
    transform: scaleY(1.2);
}
</style>






