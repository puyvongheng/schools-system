<template>
    <AuthenticatedLayout>
        <div class="page-container">

            <!-- 🌟 Header Section -->
            <a-card :bordered="false" class="header-card">
                <div class="header-content">
                    <!-- Top Row: Title & Upgrade Button -->
                    <a-row :gutter="[16, 16]" align="middle">

                        <!-- Left: Title & Shop Name -->
                        <a-col :xs="24" :md="16" class="mobile-center">
                            <a-space direction="vertical" :size="4">
                                <a-typography-title :level="3" class="shop-title">
                                    <span role="img" aria-label="shop">🛍️</span>
                                    {{ shop?.name || 'My Shop' }}
                                </a-typography-title>
                                <a-typography-text type="secondary" class="shop-subtitle">
                                    Manage inventory & settings.
                                </a-typography-text>
                            </a-space>
                        </a-col>

                        <!-- Right: Actions (Stacks on mobile) -->
                        <a-col :xs="24" :md="8" class="mobile-center">
                            <a-button type="primary" shape="round" size="large" href="/upgrade-plan" class="premium-btn"
                                block>
                                <template #icon>
                                    <CrownFilled />
                                </template>
                                Upgrade Plan
                            </a-button>
                        </a-col>
                    </a-row>

                    <a-divider style="margin: 20px 0;" />

                    <!-- 🛠️ Secondary Actions Toolbar -->
                    <a-row :gutter="[12, 12]" align="middle">
                        <!-- Edit Button -->
                        <a-col :xs="24" :sm="12">
                            <a-button size="large" block @click="showEditModal1 = true" class="action-btn">
                                <template #icon>
                                    <EditOutlined />
                                </template>
                                Edit Shop
                            </a-button>
                        </a-col>

                        <!-- Create Button -->
                        <a-col :xs="24" :sm="12" style="text-align: right;">
                            <a-button type="primary" size="large" block @click="showCreateModal = true"
                                class="create-btn">
                                <template #icon>
                                    <PlusOutlined />
                                </template>
                                Create Product
                            </a-button>
                        </a-col>
                    </a-row>
                </div>
            </a-card>

            <!-- 🏪 Shop Info Component -->
            <div class="section-spacer">
                <ShopInfoCard :shop="shop" />
            </div>

            <!-- 🛒 Products Grid -->
            <div class="products-section">
                <!-- Loading State -->
                <div v-if="loading" class="loading-container">
                    <a-spin size="large" tip="Loading..." />
                </div>

                <div v-else>
                    <!-- Section Header -->
                    <div class="section-header">
                        <a-typography-title :level="4" style="margin: 0;">
                            Products
                            <a-tag color="blue" style="margin-left: 8px; border-radius: 12px;">
                                {{ products.length }}
                            </a-tag>
                        </a-typography-title>
                    </div>

                    <!-- Grid -->
                    <div v-if="products.length > 0">
                        <!-- xs=24 (1 item) or xs=12 (2 items side-by-side on mobile) -->
                        <a-row :gutter="[16, 16]">
                            <a-col v-for="product in products" :key="product.id" :xs="12" :sm="12" :md="8" :lg="6"
                                :xl="4">
                                <ProductCard :product="product" @view="viewProduct" />
                            </a-col>
                        </a-row>
                    </div>

                    <!-- 🚫 Empty State -->
                    <a-card v-else :bordered="false" class="empty-state-card">
                        <a-empty image="https://gw.alipayobjects.com/zos/antfincdn/ZHrcdLPrvN/empty.svg"
                            :image-style="{ height: '100px' }">
                            <template #description>
                                <a-typography-text type="secondary">
                                    No products found.
                                </a-typography-text>
                            </template>
                            <a-button type="primary" size="large" @click="showCreateModal = true">
                                Create Product
                            </a-button>
                        </a-empty>
                    </a-card>
                </div>
            </div>

            <!-- ---------------- MODALS ---------------- -->

            <!-- ✏️ Edit Shop Modal -->
            <a-drawer v-model:open="showEditModal1" title="Edit Shop Details" :width="drawerWidth" placement="right"
                okText="Save" cancelText="Cancel" :confirm-loading="loading" @ok="editShopFormRef?.updateShop()">
                <EditShopForm ref="editShopFormRef" :shop="shop" :showFooter="true" @updated="handleUpdated" />
            </a-drawer>

            <!-- 🆕 Create Product Modal -->
            <a-drawer v-model:open="showCreateModal" title="Add New Product" :width="productDrawerWidth" :footer="null"
                placement="right" destroyOnClose>
                <CreateProductForm @created="handleProductCreated" @close="showCreateModal = false" />
            </a-drawer>

        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, onMounted, computed } from 'vue'
    import axios from 'axios'
    import { message, Grid } from 'ant-design-vue' // Import Grid for responsiveness
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    // Components
    import ProductCard from '@/Pages/Ecommerce/Product/components/ProductCard.vue'
    import ShopInfoCard from '@/Pages/Ecommerce/Product/components/ShopInfoCard.vue'
    import CreateProductForm from '@/Pages/Ecommerce/Product/CreateForm.vue'
    import EditShopForm from '@/Pages/Ecommerce/Shops/EditShopModal.vue'

    // Icons
    import {
        CrownFilled,
        EditOutlined,
        PlusOutlined
    } from '@ant-design/icons-vue'

    const { useBreakpoint } = Grid
    const screens = useBreakpoint()

    // --- Responsive Drawer Width Logic ---
    // If mobile (xs), use 100% width. If desktop, use fixed pixels.
    const drawerWidth = computed(() => screens.value.xs ? '100%' : '500px')
    const productDrawerWidth = computed(() => screens.value.xs ? '100%' : '800px')

    // State
    const products = ref([])
    const shop = ref({})
    const loading = ref(false)
    const showCreateModal = ref(false)
    const showEditModal1 = ref(false)
    const editShopFormRef = ref(null)

    // Handlers
    const handleUpdated = () => {
        fetchProducts()
        showEditModal1.value = false
        message.success('Shop updated')
    }

    const handleProductCreated = () => {
        fetchProducts()
        showCreateModal.value = false
        message.success('Product created')
    }

    // Load Data
    const fetchProducts = async () => {
        loading.value = true
        try {
            const res = await axios.get('/my-products')
            products.value = res.data.products || []
            shop.value = res.data.shop || {}
        } catch (err) {
            console.error(err)
            message.error('Failed to load data.')
        } finally {
            loading.value = false
        }
    }

    onMounted(fetchProducts)

    const viewProduct = (id) => (window.location.href = `/products_page/${id}`)
</script>

<style scoped>

    /* 
       Global Layout Container 
       Adjusted padding for mobile comfort
    */
    .page-container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 24px;
        min-height: 100vh;
    }

    /* Header Card */
    .header-card {
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
        margin-bottom: 24px;
    }

    .shop-title {
        margin: 0;
        font-weight: 700;
        line-height: 1.2;
    }

    /* Buttons */
    .premium-btn {
        background: linear-gradient(135deg, #fbbf24 0%, #d97706 100%);
        border: none;
        box-shadow: 0 4px 14px rgba(217, 119, 6, 0.3);
        font-weight: 600;
        height: 44px;
        transition: all 0.3s ease;
    }

    .premium-btn:hover {
        background: linear-gradient(135deg, #fcd34d 0%, #b45309 100%);
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(217, 119, 6, 0.4);
    }

    .create-btn {
        height: 44px;
        border-radius: 10px;
        font-weight: 600;
        box-shadow: 0 4px 10px rgba(24, 144, 255, 0.2);
    }

    .action-btn {
        height: 44px;
        border-radius: 10px;
        color: #595959;
        font-weight: 500;
    }

    /* Sections */
    .section-spacer {
        margin-bottom: 24px;
    }

    .products-section {
        margin-top: 16px;
    }

    .section-header {
        margin-bottom: 16px;
        display: flex;
        align-items: center;
    }

    /* Loading & Empty */
    .loading-container {
        text-align: center;
        padding: 60px 0;
    }

    .empty-state-card {
        border-radius: 16px;
        border: 1px dashed #d9d9d9;
        background: #fafafa;
        text-align: center;
        padding: 40px 16px;
    }

    /* =========================================
       MOBILE RESPONSIVE TWEAKS 
       (Max-width: 576px matches Ant Design 'xs')
       ========================================= */
    @media (max-width: 576px) {
        .page-container {
            padding: 12px;
            /* Less padding on mobile edges */
        }

        .header-card {
            margin-bottom: 16px;
        }

        /* Center alignment for header text on mobile */
        .mobile-center {
            text-align: center;
        }

        .shop-title {
            font-size: 20px !important;
        }

        /* Make secondary buttons stack vertically with spacing */
        .action-btn,
        .create-btn {
            width: 100%;
        }

        /* Adjust product grid gap visually if needed */
        .products-section {
            margin-top: 12px;
        }
    }
</style>