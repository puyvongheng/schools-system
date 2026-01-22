<template>
    <AuthenticatedLayout>

        <!-- Header -->
        <a-page-header title="Products" class="mb-4" />

        <!-- Actions -->
        <a-card class="mb-4">
            <a-space wrap>
                <BtnCreate @click="showCreateModal = true" />

                <a-input-search v-model:value="search" placeholder="Search product name..." allow-clear
                    style="width: 260px" @search="doSearch" />
            </a-space>
        </a-card>

        <!-- Table -->
        <a-card>
            <a-table :columns="columns" :data-source="products" row-key="id" bordered>
                <template #bodyCell="{ column, record }">

                    <!-- IMAGE -->
                    <template v-if="column.key === 'image'">
                        <a-image :src="imageSrc(record.image)" width="56" height="56"
                            style="object-fit: cover; border-radius: 8px" />
                    </template>

                    <!-- PRICE -->
                    <template v-if="column.key === 'price'">
                        ${{ record.price }}
                    </template>

                    <!-- ACTIONS -->
                    <template v-if="column.key === 'actions'">
                        <a-space>
                            <BtnEdit @click="openDetail(record.id)" />

                            <a-popconfirm title="Delete this product?" ok-text="Yes" cancel-text="No"
                                @confirm="deleteProduct(record.id)">
                                <BtnDelete />
                            </a-popconfirm>
                        </a-space>
                    </template>

                </template>
            </a-table>
        </a-card>

        <!-- CREATE DRAWER -->
        <a-drawer v-model:open="showCreateModal" title="Create Product" width="90%" :footer="null">
            <CreateProductForm @created="refreshProducts" @close="showCreateModal = false" />
        </a-drawer>

    </AuthenticatedLayout>
</template>

<script setup>
    import { ref } from 'vue'
    import { router } from '@inertiajs/vue3'
    import { message } from 'ant-design-vue'

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import CreateProductForm from '@/Pages/Ecommerce/Product/CreateForm.vue'

    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue'
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'

    /* ================= PROPS ================= */
    const props = defineProps({
        products: {
            type: Array,
            default: () => []
        },
        filters: {
            type: Object,
            default: () => ({})
        }
    })

    /* ================= STATE ================= */
    const showCreateModal = ref(false)
    const search = ref(props.filters.search || '')

    /* ================= TABLE ================= */
    const columns = [
        { title: 'ID', dataIndex: 'id', key: 'id', width: 60 },
        { title: 'Image', key: 'image', width: 80 },
        { title: 'Name', dataIndex: 'name', key: 'name' },
        { title: 'Category', dataIndex: 'category_name', key: 'category_name' },
        { title: 'Price', key: 'price', width: 100 },
        { title: 'Actions', key: 'actions', width: 140 }
    ]

    /* ================= ACTIONS ================= */
    const doSearch = () => {
        router.get(
            '/myproductss',
            { search: search.value },
            {
                preserveState: true,
                replace: true
            }
        )
    }

    const refreshProducts = () => {
        showCreateModal.value = false
        router.reload({ only: ['products'] })
    }

    const openDetail = (id) => {
        router.visit(`/myproduct/${id}`)
    }

    const deleteProduct = (id) => {
        router.delete(`/api/products/${id}`, {
            onSuccess: () => {
                message.success('Product deleted')
                router.reload({ only: ['products'] })
            },
            onError: () => {
                message.error('Delete failed')
            }
        })
    }

    /* ================= IMAGE ================= */
    const imageSrc = (img) => {
        if (!img) return null
        if (img.startsWith('http')) return img
        if (img.startsWith('/storage')) return img
        return `/storage/${img}`
    }
</script>
