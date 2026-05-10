<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import ProductForm from './Partials/ProductForm.vue';
import { Typography, Breadcrumb, Badge } from 'ant-design-vue';

const { Title, Paragraph } = Typography;

defineProps({
    dbCategories: Array
});
</script>

<template>
    <Head title="Create Digital Product" />

    <AuthenticatedLayout header-title="Create Product">
        <PageHeader title="🚀 Publish Your Creation" @back="$inertia.visit(route('digital-marketplace.index'))">
            <template #subTitle>Set up your digital asset and start reaching buyers today.</template>
        </PageHeader>

        <div class="create-page-wrapper">
            <div class="container py-4">

                <ProductForm :is-edit="false" :db-categories="dbCategories" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.create-page-wrapper {
    background-color: #f8fafc;
    min-height: 100vh;
}
.fw-black { font-weight: 900; }
</style>






