<template>

    <AuthenticatedLayout>

        <CreateProductForm/>

    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import CreateProductForm from '@/Pages/Ecommerce/Product/CreateForm.vue' // 👈 extracted form component
</script>

