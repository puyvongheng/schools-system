<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'



    import TrackingMapshop from './Partials/TrackingMapshop.vue'; // <--- Import here



</script>

<template>

    <AuthenticatedLayout>



        <TrackingMapshop />


 
    </AuthenticatedLayout>
</template>

<style>
    /* Global fix for FontAwesome if not already included in layout */
    @import url('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');
</style>
