<template>
    <Layout>
        <div class="shops-page-wrapper" :style="{ background: token.colorBgLayout }">
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>

            <!-- Header -->
            <header class="shops-header sticky-top shadow-sm" :style="{ background: isDarkMode ? 'rgba(15, 23, 42, 0.8)' : 'rgba(255, 255, 255, 0.9)', backdropFilter: 'blur(20px)', borderBottom: `1px solid ${token.colorBorderSecondary}` }">
                <div class="header-content px-3 py-3">
                    <a-row align="middle" :gutter="16">
                        <a-col :span="2">
                            <a-button type="text" shape="circle" @click="$inertia.visit('/product')">
                                <template #icon><LeftOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                            </a-button>
                        </a-col>
                        <a-col :span="20">
                            <a-flex align="center" gap="small">
                                <div class="header-icon" :style="{ background: 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)', color: 'white' }">
                                    <ShopOutlined style="font-size: 20px;" />
                                </div>
                                <div>
                                    <h1 class="mb-0 fw-bold" :style="{ fontSize: '18px', color: token.colorTextHeading }">All Shops</h1>
                                    <p class="mb-0 small text-secondary">{{ shops.length }} trusted sellers</p>
                                </div>
                            </a-flex>
                        </a-col>
                    </a-row>

                    <!-- Search Bar -->
                    <div class="mt-3">
                        <a-input-search
                            v-model:value="searchQuery"
                            placeholder="Search shops..."
                            class="premium-search"
                            @search="handleSearch"
                        >
                            <template #prefix>
                                <SearchOutlined :style="{ color: token.colorTextDescription }" />
                            </template>
                        </a-input-search>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <div class="main-container py-4 px-4">
                <a-row :gutter="[16, 16]">
                    <a-col :xs="24" :sm="12" :md="8" :lg="6" v-for="shop in filteredShops" :key="shop.id">
                        <a-card 
                            :bordered="false" 
                            hoverable 
                            class="shop-card glass-effect" 
                            :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.6)' : 'rgba(255, 255, 255, 0.9)', height: '100%' }"
                            @click="visitShop(shop)"
                        >
                            <!-- Shop Header -->
                            <div class="text-center mb-3">
                                <a-avatar 
                                    :size="64" 
                                    :src="shop.logo" 
                                    :style="{ border: '3px solid ' + shop.color }"
                                    class="shop-avatar"
                                >
                                    <template #icon><ShopOutlined /></template>
                                </a-avatar>
                                <div class="verified-badge" v-if="shop.verified" :style="{ background: shop.color }">
                                    <CheckCircleFilled style="font-size: 12px; color: white;" />
                                </div>
                            </div>

                            <!-- Shop Info -->
                            <div class="text-center">
                                <h4 class="fw-bold mb-1" :style="{ color: token.colorTextHeading, fontSize: '14px' }">
                                    {{ shop.name }}
                                </h4>
                                <a-rate :value="shop.rating" disabled style="font-size: 12px;" class="mb-2" />
                                <div class="shop-stats">
                                    <a-flex justify="space-between" gap="small">
                                        <div class="stat-item">
                                            <div class="stat-value" :style="{ color: token.colorPrimary }">{{ shop.products }}</div>
                                            <div class="stat-label" :style="{ color: token.colorTextSecondary }">Products</div>
                                        </div>
                                        <div class="stat-divider" :style="{ background: token.colorBorder }"></div>
                                        <div class="stat-item">
                                            <div class="stat-value" :style="{ color: token.colorPrimary }">{{ formatFollowers(shop.followers) }}</div>
                                            <div class="stat-label" :style="{ color: token.colorTextSecondary }">Followers</div>
                                        </div>
                                    </a-flex>
                                </div>
                            </div>

                            <!-- Action Button -->
                            <a-button 
                                block 
                                size="small" 
                                class="mt-3 visit-btn"
                                :style="{ borderColor: shop.color, color: shop.color }"
                            >
                                <ShopOutlined /> Visit Shop
                            </a-button>
                        </a-card>
                    </a-col>
                </a-row>

                <div v-if="loading" class="text-center py-12">
                    <a-spin size="large" />
                </div>

                <a-empty v-if="!loading && filteredShops.length === 0" description="No shops found" class="mt-8" />
            </div>
        </div>
    </Layout>
</template>

<script setup>
    import { ref, computed } from 'vue'
    import { router } from '@inertiajs/vue3'
    import { theme } from 'ant-design-vue'
    import { LeftOutlined, SearchOutlined, ShopOutlined, CheckCircleFilled } from '@ant-design/icons-vue'
    import Layout from '@/Pages/Ecommerce/layout/Index.vue'
    import { isDarkMode } from '@/theme/store/theme'

    const { useToken } = theme
    const { token } = useToken()

    const props = defineProps({
        shops: Array
    })

    const loading = ref(false)
    const searchQuery = ref('')

    const filteredShops = computed(() => {
        if (!searchQuery.value) return props.shops
        return props.shops.filter(shop => 
            shop.name.toLowerCase().includes(searchQuery.value.toLowerCase())
        )
    })

    const formatFollowers = (count) => {
        if (count >= 1000000) return (count / 1000000).toFixed(1) + 'M'
        if (count >= 1000) return (count / 1000).toFixed(1) + 'K'
        return count
    }

    const visitShop = (shop) => {
        router.visit(`/shops/${shop.slug}`)
    }

    const handleSearch = () => {
        // Search is handled by computed property
    }
</script>

<style scoped>
    .shops-page-wrapper {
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

    .shops-header {
        position: sticky;
        top: 0;
        z-index: 1000;
    }

    .header-icon {
        width: 45px;
        height: 45px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .premium-search {
        background: v-bind('token.colorFillQuaternary') !important;
        border-radius: 20px !important;
        padding: 4px 12px;
    }

    .main-container {
        max-width: 1200px;
        margin: 0 auto;
        position: relative;
        z-index: 1;
    }

    .shop-card {
        transition: all 0.3s ease;
        position: relative;
        cursor: pointer;
    }

    .shop-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
    }

    .shop-avatar {
        transition: transform 0.3s ease;
    }

    .shop-card:hover .shop-avatar {
        transform: scale(1.1);
    }

    .verified-badge {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%) translateY(20px) translateX(20px);
        width: 20px;
        height: 20px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    }

    .shop-stats {
        background: v-bind('isDarkMode ? "rgba(255, 255, 255, 0.05)" : "rgba(0, 0, 0, 0.02)"');
        border-radius: 8px;
        padding: 8px 12px;
        margin-top: 8px;
    }

    .stat-item {
        flex: 1;
        text-align: center;
    }

    .stat-value {
        font-size: 16px;
        font-weight: 700;
        line-height: 1.2;
    }

    .stat-label {
        font-size: 11px;
        margin-top: 2px;
    }

    .stat-divider {
        width: 1px;
        height: 30px;
        align-self: center;
    }

    .visit-btn {
        font-weight: 600;
        transition: all 0.3s;
    }

    .visit-btn:hover {
        transform: scale(1.05);
    }
</style>
