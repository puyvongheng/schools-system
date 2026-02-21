<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    import { ref } from 'vue';
    import TrackingMap from './Partials/TrackingMap.vue';
    import DeliveryPanel from './Partials/DeliveryPanel.vue';

    // State shared between Map and Panel
    const eta = ref(0);
    const status = ref('cooking'); // Initial status

    // Handlers from Map Component
    const handleStatusUpdate = (newStatus) => {
        status.value = newStatus;
    };

    const handleTimeUpdate = (mins) => {
        eta.value = mins;
    };

    import TrackingMapshop from './Partials/TrackingMapshop.vue'; // <--- Import here


 
</script>

<template>

<AuthenticatedLayout>

        <!-- 1. The Map -->


    
    <!-- We don't use the standard Layout container because we want full screen map -->
    <div class="relative w-full h-screen overflow-hidden bg-gray-100">

        <!-- Back Button Overlay -->
        <a href="/admin/dashboard"
            class="absolute top-5 left-5 z-50 bg-white w-10 h-10 rounded-full flex items-center justify-center shadow-lg cursor-pointer text-gray-700 hover:text-orange-500">
            <i class="fas fa-arrow-left"></i>
        </a>

        <!-- 1. Map Layer -->
        <TrackingMap @status-update="handleStatusUpdate" @time-update="handleTimeUpdate" />

        <!-- 2. UI Panel Laye
         r -->
        <DeliveryPanel :eta="eta" :status="status" />

    </div>
    </AuthenticatedLayout>
</template>

<style>
    /* Global fix for FontAwesome if not already included in layout */
    @import url('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');
</style>
