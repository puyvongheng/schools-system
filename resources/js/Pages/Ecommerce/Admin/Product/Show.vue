<template>
    <AuthenticatedLayout>
        <a-page-header title="Product Detail" @back="router.visit('/admin/products')" />

        <a-card>
            <a-row :gutter="16">
                <a-col :span="8">
                    <a-image :src="imageSrc(product.image)" width="100%" style="border-radius: 8px" />
                </a-col>

                <a-col :span="16">
                    <h2>{{ product.name }}</h2>
                    <p><strong>Price:</strong> ${{ product.price }}</p>
                    <p>{{ product.description }}</p>
                </a-col>
            </a-row>
        </a-card>
    </AuthenticatedLayout>
</template>

<script setup>
    import { router } from '@inertiajs/vue3'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    const props = defineProps({
        product: Object,
    })

    const imageSrc = (img) => {
        if (!img) return null
        if (img.startsWith('http')) return img
        return `/storage/${img}`
    }
</script>
