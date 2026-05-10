<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import ProductForm from './Partials/ProductForm.vue';
import { Typography, Breadcrumb, Badge } from 'ant-design-vue';

const { Title, Paragraph } = Typography;

const props = defineProps({
    product: Object,
    dbCategories: Array
});
</script>

<template>
    <Head title="Edit Digital Product" />

    <AuthenticatedLayout header-title="Edit Product">
        <PageHeader :title="'✏️ Edit: ' + product.title" @back="$inertia.visit(route('digital-marketplace.show', product.id))">
            <template #subTitle>Update your files, pricing, and product metadata.</template>
        </PageHeader>

        <div class="edit-page-wrapper">
            <div class="container py-4">

                <ProductForm :product="product" :is-edit="true" :db-categories="dbCategories" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.edit-page-wrapper {
    background-color: #f8fafc;
    min-height: 100vh;
}
.fw-black { font-weight: 900; }
</style>






