<template>
    <Layout>
        <div class="shop-detail-wrapper" :style="{ background: token.colorBgLayout }">
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>

            <!-- Header -->
            <header class="shop-header sticky-top shadow-sm" :style="{ background: isDarkMode ? 'rgba(15, 23, 42, 0.8)' : 'rgba(255, 255, 255, 0.9)', backdropFilter: 'blur(20px)', borderBottom: `1px solid ${token.colorBorderSecondary}` }">
                <div class="header-content px-3 py-3">
                    <a-row align="middle" :gutter="16">
                        <a-col :span="2">
                            <a-button type="text" shape="circle" @click="$inertia.visit('/shops')">
                                <template #icon><LeftOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                            </a-button>
                        </a-col>
                        <a-col :span="20">
                            <h1 class="mb-0 fw-bold" :style="{ fontSize: '16px', color: token.colorTextHeading }">{{ shop.name }}</h1>
                        </a-col>
                        <a-col :span="2" class="text-end">
                            <a-button type="text" shape="circle">
                                <template #icon><HeartOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                            </a-button>
                        </a-col>
                    </a-row>
                </div>
            </header>

            <!-- Shop Banner & Info -->
            <div class="shop-banner-section" :style="{ background: 'linear-gradient(135deg, ' + (shop.color || '#667eea') + ' 0%, ' + adjustColor(shop.color || '#667eea', -20) + ' 100%)' }">
                <div class="banner-content text-center py-5">
                    <a-avatar 
                        :size="100" 
                        :src="shop.logo" 
                        class="shop-logo shadow-lg"
                        :style="{ border: '4px solid white' }"
                    >
                        <template #icon><ShopOutlined style="font-size: 48px;" /></template>
                    </a-avatar>
                    <div class="verified-badge-large" v-if="shop.verified">
                        <CheckCircleFilled style="font-size: 20px; color: white;" />
                    </div>
                    <h2 class="text-white fw-bold mt-3 mb-2">{{ shop.name }}</h2>
                    <p class="text-white-50 mb-3">{{ shop.description || 'Quality products, trusted by thousands' }}</p>
                    
                    <!-- Stats -->
                    <a-row :gutter="16" class="mt-4">
                        <a-col :span="8">
                            <div class="stat-box">
                                <div class="stat-value-large text-white">{{ shop.products }}</div>
                                <div class="stat-label-large text-white-50">Products</div>
                            </div>
                        </a-col>
                        <a-col :span="8">
                            <div class="stat-box">
                                <div class="stat-value-large text-white">{{ formatFollowers(shop.followers) }}</div>
                                <div class="stat-label-large text-white-50">Followers</div>
                            </div>
                        </a-col>
                        <a-col :span="8">
                            <div class="stat-box">
                                <div class="stat-value-large text-white">
                                    <a-rate :value="shop.rating" disabled style="font-size: 14px; color: #faad14;" />
                                </div>
                                <div class="stat-label-large text-white-50">{{ shop.rating }}</div>
                            </div>
                        </a-col>
                    </a-row>

                    <!-- Action Buttons -->
                    <a-flex gap="small" justify="center" class="mt-4">
                        <a-button size="large" type="primary" class="follow-btn">
                            <PlusOutlined /> Follow Shop
                        </a-button>
                        <a-button size="large" class="chat-btn">
                            <MessageOutlined /> Chat
                        </a-button>
                    </a-flex>
                </div>
            </div>

            <!-- Products Section -->
            <div class="main-container py-4 px-4">
                <div class="section-header mb-3">
                    <h3 class="fw-bold" :style="{ color: token.colorTextHeading }">Shop Products</h3>
                    <p class="text-secondary">{{ products.length }} products available</p>
                </div>

                <ProductGrid :products="products" />

                <div v-if="loading" class="text-center py-12">
                    <a-spin size="large" />
                </div>

                <a-empty v-if="!loading && products.length === 0" description="This shop has no products yet" class="mt-8" />
            </div>
        </div>
    </Layout>
</template>

<script setup>
    import { ref, onMounted } from 'vue'
    import { theme } from 'ant-design-vue'
    import { LeftOutlined, ShopOutlined, CheckCircleFilled, HeartOutlined, PlusOutlined, MessageOutlined } from '@ant-design/icons-vue'
    import Layout from '@/Pages/Ecommerce/layout/Index.vue'
    import ProductGrid from '@/Pages/Ecommerce/Product/components/ProductGrid.vue'
    import { isDarkMode } from '@/theme/store/theme'
    import axios from 'axios'

    const { useToken } = theme
    const { token } = useToken()

    const props = defineProps({
        shop: Object
    })

    const products = ref([])
    const loading = ref(true)

    const formatFollowers = (count) => {
        if (count >= 1000000) return (count / 1000000).toFixed(1) + 'M'
        if (count >= 1000) return (count / 1000).toFixed(1) + 'K'
        return count
    }

    const adjustColor = (color, amount) => {
        // Simple color adjustment for gradient
        return color
    }

    onMounted(async () => {
        try {
            const { data } = await axios.get(`/api/shops/${props.shop.id}/products`)
            products.value = data.data || []
        } catch (error) {
            console.error('Failed to load shop products:', error)
        } finally {
            loading.value = false
        }
    })
</script>

<style scoped>
    .shop-detail-wrapper {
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
    .orb-1 { width: 500px; height: 500px; background: v-bind('token.colorPrimary'); top: -100px; right: -100px; }
    .orb-2 { width: 600px; height: 600px; background: #FF3E3E; bottom: -150px; left: -150px; }

    .shop-header {
        position: sticky;
        top: 0;
        z-index: 1000;
    }

    .shop-banner-section {
        position: relative;
        z-index: 1;
    }

    .shop-logo {
        position: relative;
    }

    .verified-badge-large {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%) translateY(35px) translateX(35px);
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #52c41a;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    }

    .stat-box {
        padding: 8px;
    }

    .stat-value-large {
        font-size: 24px;
        font-weight: 700;
        line-height: 1.2;
    }

    .stat-label-large {
        font-size: 12px;
        margin-top: 4px;
    }

    .follow-btn {
        min-width: 140px;
    }

    .chat-btn {
        min-width: 100px;
    }

    .main-container {
        max-width: 1200px;
        margin: 0 auto;
        position: relative;
        z-index: 1;
    }
</style>
