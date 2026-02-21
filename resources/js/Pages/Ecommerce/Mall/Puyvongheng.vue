<template>
    <Layout>
        <div class="mall-page-wrapper" :style="{ background: token.colorBgLayout }">
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>

            <!-- Header -->
            <header class="mall-header sticky-top shadow-sm" :style="{ background: isDarkMode ? 'rgba(15, 23, 42, 0.8)' : 'rgba(255, 255, 255, 0.9)', backdropFilter: 'blur(20px)', borderBottom: `1px solid ${token.colorBorderSecondary}` }">
                <div class="header-content px-3 py-3">
                    <a-row align="middle" :gutter="16">
                        <a-col :span="2">
                            <a-button type="text" shape="circle" @click="$inertia.visit('/product')">
                                <template #icon><LeftOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                            </a-button>
                        </a-col>
                        <a-col :span="20">
                            <a-flex align="center" gap="small">
                                <div class="mall-logo" :style="{ background: 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)', color: 'white' }">
                                    <ShopOutlined style="font-size: 24px;" />
                                </div>
                                <div>
                                    <h1 class="mb-0 fw-bold" :style="{ fontSize: '18px', color: token.colorTextHeading }">Puyvongheng Mall</h1>
                                    <p class="mb-0 small text-secondary">Premium shopping destination</p>
                                </div>
                            </a-flex>
                        </a-col>
                    </a-row>
                </div>
            </header>

            <!-- Banner Section -->
            <div class="mall-banner" :style="{ background: 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)' }">
                <div class="banner-content text-white text-center py-8">
                    <h2 class="fw-bold mb-2">Welcome to Puyvongheng Mall</h2>
                    <p class="mb-0">Your one-stop premium shopping experience</p>
                </div>
            </div>

            <!-- Content -->
            <div class="main-container py-4 px-4">
                <!-- Shop Categories -->
                <div class="mb-5">
                    <h3 class="fw-bold mb-3" :style="{ color: token.colorTextHeading }">Shop by Category</h3>
                    <a-row :gutter="[16, 16]">
                        <a-col :xs="12" :sm="8" :md="6" v-for="category in categories" :key="category.name">
                            <a-card :bordered="false" hoverable class="category-card text-center" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.4)' : 'rgba(255, 255, 255, 0.8)' }">
                                <div class="category-icon mb-2" :style="{ background: category.color }">
                                    <component :is="category.icon" style="font-size: 24px; color: white;" />
                                </div>
                                <div class="fw-semibold" :style="{ fontSize: '13px', color: token.colorText }">{{ category.name }}</div>
                            </a-card>
                        </a-col>
                    </a-row>
                </div>

                <!-- Products -->
                <div>
                    <h3 class="fw-bold mb-3" :style="{ color: token.colorTextHeading }">Featured Products</h3>
                    <ProductGrid :products="products" />
                    
                    <div v-if="loading" class="text-center py-8">
                        <a-spin size="large" />
                    </div>

                    <a-empty v-if="!loading && products.length === 0" description="No products available" class="mt-8" />
                </div>
            </div>
        </div>
    </Layout>
</template>

<script setup>
    import { ref, onMounted } from 'vue'
    import { theme } from 'ant-design-vue'
    import { 
        LeftOutlined, ShopOutlined, MobileOutlined, 
        LaptopOutlined, HomeOutlined, SkinOutlined,
        GiftOutlined, BookOutlined 
    } from '@ant-design/icons-vue'
    import Layout from '@/Pages/Ecommerce/layout/Index.vue'
    import ProductGrid from '@/Pages/Ecommerce/Product/components/ProductGrid.vue'
    import { isDarkMode } from '@/theme/store/theme'
    import axios from 'axios'

    const { useToken } = theme
    const { token } = useToken()

    const products = ref([])
    const loading = ref(true)

    const categories = [
        { name: 'Electronics', icon: MobileOutlined, color: '#1890ff' },
        { name: 'Computers', icon: LaptopOutlined, color: '#52c41a' },
        { name: 'Home & Living', icon: HomeOutlined, color: '#faad14' },
        { name: 'Fashion', icon: SkinOutlined, color: '#eb2f96' },
        { name: 'Gifts', icon: GiftOutlined, color: '#722ed1' },
        { name: 'Books', icon: BookOutlined, color: '#13c2c2' },
    ]

    onMounted(async () => {
        try {
            const { data } = await axios.get('/products', { params: { mall: 'puyvongheng', limit: 50 } })
            products.value = data.data || []
        } catch (error) {
            console.error('Failed to load mall products:', error)
        } finally {
            loading.value = false
        }
    })
</script>

<style scoped>
    .mall-page-wrapper {
        min-height: 100vh;
        position: relative;
    }

    .glow-orb {
        position: absolute;
        border-radius: 50%;
        filter: blur(120px);
        z-index: 0;
        opacity: 0.15;
        pointer-events: none;
    }
    .orb-1 { width: 500px; height: 500px; background: #667eea; top: -100px; right: -100px; }
    .orb-2 { width: 600px; height: 600px; background: #764ba2; bottom: -150px; left: -150px; }

    .mall-header {
        position: sticky;
        top: 0;
        z-index: 1000;
    }

    .mall-logo {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .mall-banner {
        position: relative;
        z-index: 1;
    }

    .category-card {
        cursor: pointer;
        transition: transform 0.3s;
    }

    .category-card:hover {
        transform: translateY(-5px);
    }

    .category-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto;
    }

    .main-container {
        max-width: 1200px;
        margin: 0 auto;
        position: relative;
        z-index: 1;
    }
</style>
