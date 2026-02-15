<template>

    <AuthenticatedLayout>

        <CreateProductForm/>

    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import CreateProductForm from '@/Pages/Ecommerce/Admin/CreateForm.vue' // 👈 extracted form component
</script>

