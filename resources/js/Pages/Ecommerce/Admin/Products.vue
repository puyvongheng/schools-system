<template>
    <AuthenticatedLayout>

        <!-- Header -->
        <a-page-header :title="t('products')" class="mb-4" />

        <!-- Actions -->
        <a-card class="mb-4">
            <a-space wrap>
                <BtnCreate @click="showCreateModal = true" />

                <a-input-search v-model:value="search" :placeholder="t('search_product')" allow-clear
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

                            <a-popconfirm :title="t('msg_confirm_delete_product')" :ok-text="t('yes')" :cancel-text="t('no')"
                                @confirm="deleteProduct(record.id)">
                                <BtnDelete />
                            </a-popconfirm>
                        </a-space>
                    </template>

                </template>
            </a-table>
        </a-card>

        <!-- CREATE DRAWER -->
        <a-drawer v-model:open="showCreateModal" :title="t('create_product')" width="90%" :footer="null">
            <CreateProductForm @created="refreshProducts" @close="showCreateModal = false" />
        </a-drawer>

    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, computed } from 'vue'
    import { router } from '@inertiajs/vue3'
    import { message } from 'ant-design-vue'
    import { useI18n } from 'vue-i18n'
import CreateProductForm from './CreateForm.vue';
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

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

    const { t } = useI18n()

    /* ================= STATE ================= */
    const showCreateModal = ref(false)
    const search = ref(props.filters.search || '')

    /* ================= TABLE ================= */
    const columns = computed(() => [
        { title: t('id'), dataIndex: 'id', key: 'id', width: 60 },
        { title: t('image_label'), key: 'image', width: 80 },
        { title: t('name'), dataIndex: 'name', key: 'name' },
        { title: t('category'), dataIndex: 'category_name', key: 'category_name' },
        { title: t('price'), key: 'price', width: 100 },
        { title: t('actions'), key: 'actions', width: 140 }
    ])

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
                message.success(t('msg_product_deleted'))
                router.reload({ only: ['products'] })
            },
            onError: () => {
                message.error(t('msg_delete_failed'))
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
