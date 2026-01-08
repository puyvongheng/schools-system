<template>
    <AuthenticatedLayout>

        <!-- ===================== BREADCRUMB ====================== -->
        <a-page-header :breadcrumb="{
            routes: breadcrumb,
            itemRender: breadcrumbRender
        }" class="mb-4" />



        <div class="p-6">
            <!-- Header -->

          
            <BtnCreate @click="showCreateModal = true" />
            <!-- 🧾 Create Product Modal -->
            <a-drawer v-model:open="showCreateModal" title="🆕 Create Product" width="90%" :footer="null">
                <CreateProductForm @created="fetchProducts" @close="showCreateModal = false" />
            </a-drawer>
            

            <!-- Search -->
            <div class="mb-4">
                <a-input-search v-model:value="search" placeholder="Search product name..." enter-button
                    @search="doSearch" />
            </div>

            <!-- Product Table -->
            <a-table :columns="columns" :data-source="products" row-key="id" bordered>
                <template #bodyCell="{ column, record }">

                    <!-- IMAGE -->
                    <template v-if="column.key === 'image'">
                        <a-image :src="imageSrc(record.image)" width="60" height="60"
                            style="object-fit: cover; border-radius: 8px" />
                    </template>

                    <!-- PRICE -->
                    <template v-if="column.key === 'price'">
                        ${{ record.price }}
                    </template>

                    <!-- ACTIONS -->
                    <template v-if="column.key === 'actions'">
                        <a-row :gutter="[8, 8]" class="action-grid">
                            <a-col :xs="24" :sm="24" :md="12">
                                <BtnEdit @click="openDetail(record.id)" block />
                            </a-col>

                            <a-col :xs="24" :sm="24" :md="12">
                                <a-popconfirm title="Delete this product?" ok-text="Yes" cancel-text="No"
                                    @confirm="deleteProduct(record.id)">
                                    <BtnDelete block />
                                </a-popconfirm>
                            </a-col>
                        </a-row>
                    </template>

                </template>
            </a-table>

        </div>

    </AuthenticatedLayout>
</template>

<script setup>




    import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
    import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
    import BtnView from '@/Pages/components/buttons/BtnView.vue';
    import BtnSave from '@/Pages/components/buttons/BtnSave.vue';
    import BtnCancel from '@/Pages/components/buttons/BtnCancel.vue';
    import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';

    import CreateProductForm from '@/Pages/Ecommerce/Product/CreateForm.vue'

    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
    import { h, ref } from 'vue'
    import { router } from '@inertiajs/vue3'
    import axios from 'axios'
    import { message } from 'ant-design-vue'

    const props = defineProps({
        products: Array
    })
    const showCreateModal = ref(false)


    /* =====================================================
       BREADCRUMB
    ===================================================== */
    const breadcrumb = [
      
        {
            breadcrumbName: "ProductsLIst",
            url: "/admin/products"
        }
    ]

    // Custom renderer for breadcrumb navigation
    const breadcrumbRender = ({ route }) => {
        return h(
            "a",
            {
                style: "cursor: pointer;",
                onClick: (e) => {
                    e.preventDefault()
                    router.visit(route.url)
                }
            },
            route.breadcrumbName
        )
    }

    /* =====================================================
       SEARCH
    ===================================================== */
    const search = ref("")

    const doSearch = () => {
        router.visit(`/admin/products?search=${search.value}`)
    }

    /* =====================================================
       TABLE COLUMNS
    ===================================================== */
    const columns = [
        { title: "ID", dataIndex: "id", key: "id", width: 60 },
        { title: "Image", key: "image", width: 80 },
        { title: "Name", dataIndex: "name", key: "name" },
        { title: "Category", dataIndex: "category_name", key: "category_name" },
        { title: "Price", key: "price", width: 100 },
        { title: "Actions", key: "actions", width: 150 }
    ]

    /* =====================================================
       ACTIONS
    ===================================================== */
    const openDetail = (id) => {
        router.visit(`/myproduct/${id}`)
    }

    const addProduct = () => {
        router.visit(`/admin/products/create`)
    }

    const deleteProduct = async (id) => {
        try {
            await axios.delete(`/api/products/${id}`)
            message.success("Product deleted")
            router.reload()
        } catch (err) {
            message.error("Failed to delete product")
        }
    }

    /* =====================================================
       IMAGE HANDLER
    ===================================================== */
    const imageSrc = (img) => {
        if (!img) return null;

        // If full external URL
        if (img.startsWith("http://") || img.startsWith("https://")) {
            return img;
        }

        // If already starts with /storage/
        if (img.startsWith("/storage/")) {
            return img;
        }

        // Normal storage path
        return `/storage/${img}`;
    };



</script>
