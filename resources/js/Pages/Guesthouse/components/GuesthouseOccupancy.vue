<script setup>
const props = defineProps({
    stats: { type: Object, required: true }
})

const getStrokeColor = {
    '0%': '#108ee9',
    '100%': '#87d068',
};
</script>

<template>
    <div class="text-center">
        <a-progress 
            type="dashboard" 
            :percent="Math.round((stats.active_checkins / stats.total_rooms) * 100)" 
            :stroke-color="getStrokeColor" 
        />
        <div class="mt-4 row g-3">
            <div class="col-6">
                <div class="p-3 rounded-3 shadow-none border" style="background: rgba(var(--bs-danger-rgb), 0.05);">
                    <div class="h5 fw-black text-danger mb-0">{{ stats.active_checkins }}</div>
                    <div class="small text-danger fw-bold text-uppercase" style="font-size: 8px;">Occupied</div>
                </div>
            </div>
            <div class="col-6">
                <div class="p-3 rounded-3 shadow-none border" style="background: rgba(var(--bs-warning-rgb), 0.05);">
                    <div class="h5 fw-black text-warning mb-0">{{ stats.cleaning_rooms }}</div>
                    <div class="small text-warning fw-bold text-uppercase" style="font-size: 8px;">Cleaning</div>
                </div>
            </div>
        </div>
    </div>
</template>






