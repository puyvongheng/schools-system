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

                    <!-- 🛠️ Shop Actions Toolbar -->
                    <a-row :gutter="[12, 12]">
                        <!-- Shop Banner -->
                        <a-col :xs="12" :sm="8" :md="6">
                            <a-tooltip title="View Shop Banner">
                                <a-button size="large" block @click="viewBanner" class="action-btn-icon">
                                    <template #icon><PictureOutlined /></template>
                                    Banner
                                </a-button>
                            </a-tooltip>
                        </a-col>

                        <!-- Digital Menu -->
                        <a-col :xs="12" :sm="8" :md="6">
                            <a-tooltip title="Digital Menu View">
                                <a-button size="large" block @click="viewDigitalMenu" class="action-btn-icon">
                                    <template #icon><AppstoreOutlined /></template>
                                    Menu
                                </a-button>
                            </a-tooltip>
                        </a-col>

                        <!-- POS Link -->
                        <a-col :xs="12" :sm="8" :md="6">
                            <a-tooltip title="Go to POS System">
                                <a-button size="large" block @click="goToPOS" class="action-btn-icon">
                                    <template #icon><ShoppingOutlined /></template>
                                    POS
                                </a-button>
                            </a-tooltip>
                        </a-col>

                        <!-- QR Code -->
                        <a-col :xs="12" :sm="8" :md="6">
                            <a-tooltip title="Generate Shop QR Code">
                                <a-button size="large" block @click="showQRCode" class="action-btn-icon">
                                    <template #icon><QrcodeOutlined /></template>
                                    QR Code
                                </a-button>
                            </a-tooltip>
                        </a-col>

                        <!-- Share -->
                        <a-col :xs="12" :sm="8" :md="6">
                            <a-tooltip title="Share Shop Link">
                                <a-button size="large" block @click="shareShop" class="action-btn-icon">
                                    <template #icon><ShareAltOutlined /></template>
                                    Share
                                </a-button>
                            </a-tooltip>
                        </a-col>

                        <!-- Settings -->
                        <a-col :xs="12" :sm="8" :md="6">
                            <a-tooltip title="Shop Settings">
                                <a-button size="large" block @click="showEditModal1 = true" class="action-btn-icon">
                                    <template #icon><SettingOutlined /></template>
                                    Settings
                                </a-button>
                            </a-tooltip>
                        </a-col>
                    </a-row>

                    <a-divider style="margin: 20px 0;" />

                    <!-- 🆕 Product Management Actions -->
                    <a-row :gutter="[12, 12]" align="middle">
                        <!-- Create Button -->
                        <a-col :xs="24" :sm="12">
                            <a-button type="primary" size="large" block @click="showCreateModal = true"
                                class="create-btn">
                                <template #icon>
                                    <PlusOutlined />
                                </template>
                                Create Product
                            </a-button>
                        </a-col>

                        <!-- Bulk Actions Dropdown -->
                        <a-col :xs="24" :sm="12">
                            <a-dropdown>
                                <template #overlay>
                                    <a-menu>
                                        <a-menu-item key="1" @click="copyAllProducts">
                                            <CopyOutlined /> Copy All Products
                                        </a-menu-item>
                                        <a-menu-item key="2" @click="exportProducts">
                                            <ExportOutlined /> Export to CSV
                                        </a-menu-item>
                                        <a-menu-item key="3" @click="importProducts">
                                            <ImportOutlined /> Import Products
                                        </a-menu-item>
                                        <a-menu-divider />
                                        <a-menu-item key="4" @click="bulkDelete" danger>
                                            <DeleteOutlined /> Bulk Delete
                                        </a-menu-item>
                                    </a-menu>
                                </template>
                                <a-button size="large" block class="action-btn">
                                    <MoreOutlined /> More Actions
                                </a-button>
                            </a-dropdown>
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
    import CreateProductForm from '@/Pages/Ecommerce/Admin/CreateForm.vue'
    import EditShopForm from '@/Pages/Ecommerce/Shops/EditShopModal.vue'

    // Icons
    import {
        CrownFilled,
        EditOutlined,
        PlusOutlined,
        PictureOutlined,
        AppstoreOutlined,
        ShoppingOutlined,
        QrcodeOutlined,
        ShareAltOutlined,
        SettingOutlined,
        MoreOutlined,
        CopyOutlined,
        ExportOutlined,
        ImportOutlined,
        DeleteOutlined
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
            
            if (res.data.success) {
                products.value = res.data.products || []
                shop.value = res.data.shop || {}
                
                if (products.value.length === 0) {
                    message.info('No products found. Create your first product!')
                }
            } else {
                // Handle unsuccessful response
                message.error(res.data.message || 'Failed to load data.')
                products.value = []
                shop.value = {}
            }
        } catch (err) {
            console.error('Error loading products:', err)
            
            if (err.response) {
                // Server responded with error
                if (err.response.status === 401) {
                    message.error('Please login to view your products')
                    window.location.href = '/login'
                } else if (err.response.status === 404) {
                    message.error('No active shop found. Please create a shop first.')
                } else {
                    message.error(err.response.data?.message || 'Failed to load products')
                }
            } else if (err.request) {
                // Request made but no response
                message.error('Network error. Please check your connection.')
            } else {
                // Something else happened
                message.error('An unexpected error occurred')
            }
            
            products.value = []
            shop.value = {}
        } finally {
            loading.value = false
        }
    }

    onMounted(fetchProducts)

    const viewProduct = (id) => (window.location.href = `/products_page/${id}`)

    // Shop Action Functions
    const viewBanner = () => {
        if (shop.value?.id) {
            window.open(`/shops/${shop.value.id}`, '_blank')
        } else {
            message.warning('Please set up your shop first')
        }
    }

    const viewDigitalMenu = () => {
        if (shop.value?.id) {
            window.open(`/menu/${shop.value.id}`, '_blank')
        } else {
            message.warning('Please set up your shop first')
        }
    }

    const goToPOS = () => {
        window.location.href = '/admin/pos'
    }

    const showQRCode = () => {
        if (shop.value?.id) {
            const shopUrl = `${window.location.origin}/shops/${shop.value.id}`
            // Copy to clipboard
            navigator.clipboard.writeText(shopUrl)
            message.success(`Shop link copied! URL: ${shopUrl}`)
            // You can show a modal with QR code here
        } else {
            message.warning('Please set up your shop first')
        }
    }

    const shareShop = async () => {
        if (shop.value?.id) {
            const shopUrl = `${window.location.origin}/shops/${shop.value.id}`
            const shareData = {
                title: shop.value.name || 'My Shop',
                text: 'Check out my shop!',
                url: shopUrl
            }
            
            if (navigator.share) {
                try {
                    await navigator.share(shareData)
                    message.success('Shared successfully!')
                } catch (err) {
                    console.log('Share cancelled')
                }
            } else {
                // Fallback: copy to clipboard
                navigator.clipboard.writeText(shopUrl)
                message.success('Shop link copied to clipboard!')
            }
        } else {
            message.warning('Please set up your shop first')
        }
    }

    // Product Bulk Actions
    const copyAllProducts = () => {
        if (products.value.length === 0) {
            message.warning('No products to copy')
            return
        }
        
        const productsText = products.value.map(p => 
            `${p.name} - $${p.price} - ${p.category_name || 'No category'}`
        ).join('\n')
        
        navigator.clipboard.writeText(productsText)
        message.success(`${products.value.length} products copied to clipboard!`)
    }

    const exportProducts = () => {
        if (products.value.length === 0) {
            message.warning('No products to export')
            return
        }
        
        // Create CSV content
        const headers = ['ID', 'Name', 'Price', 'Category', 'Stock', 'Status', 'Created']
        const csvContent = [
            headers.join(','),
            ...products.value.map(p => [
                p.id,
                `"${p.name}"`,
                p.price,
                `"${p.category_name || ''}"`,
                p.stock || 0,
                p.status || 'active',
                p.created_at
            ].join(','))
        ].join('\n')
        
        // Create download link
        const blob = new Blob([csvContent], { type: 'text/csv' })
        const url = window.URL.createObjectURL(blob)
        const a = document.createElement('a')
        a.href = url
        a.download = `products_${new Date().toISOString().split('T')[0]}.csv`
        a.click()
        window.URL.revokeObjectURL(url)
        
        message.success('Products exported successfully!')
    }

    const importProducts = () => {
        message.info('Import feature coming soon!')
        // Will implement file upload logic
    }

    const bulkDelete = () => {
        message.warning('Bulk delete feature coming soon!')
        // Will implement selection and delete logic
    }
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

    .action-btn-icon {
        height: 44px;
        border-radius: 10px;
        font-weight: 500;
        transition: all 0.3s ease;
        border: 1px solid #d9d9d9;
    }

    .action-btn-icon:hover {
        border-color: #1890ff;
        color: #1890ff;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(24, 144, 255, 0.15);
    }

    .action-btn-icon:active {
        transform: translateY(0);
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
