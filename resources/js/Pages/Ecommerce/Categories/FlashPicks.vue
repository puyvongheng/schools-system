<template>
    <Layout>
        <div class="category-page-wrapper" :style="{ background: token.colorBgLayout }">
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>

            <!-- Header -->
            <header class="category-header sticky-top shadow-sm" :style="{ background: isDarkMode ? 'rgba(15, 23, 42, 0.8)' : 'rgba(255, 255, 255, 0.9)', backdropFilter: 'blur(20px)', borderBottom: `1px solid ${token.colorBorderSecondary}` }">
                <div class="header-content px-3 py-3">
                    <a-row align="middle" :gutter="16">
                        <a-col :span="2">
                            <a-button type="text" shape="circle" @click="$inertia.visit('/product')">
                                <template #icon><LeftOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                            </a-button>
                        </a-col>
                        <a-col :span="20">
                            <a-flex align="center" gap="small">
                                <div class="header-icon" :style="{ background: '#1890ff', color: 'white' }">
                                    <ThunderboltOutlined style="font-size: 20px;" />
                                </div>
                                <div>
                                    <h1 class="mb-0 fw-bold" :style="{ fontSize: '18px', color: token.colorTextHeading }">Flash Picks</h1>
                                    <p class="mb-0 small text-secondary">Limited time deals</p>
                                </div>
                            </a-flex>
                        </a-col>
                    </a-row>
                </div>
            </header>

            <div class="main-container py-4 px-4">
                <ProductGrid :products="products" />
                
                <div v-if="loading" class="text-center py-8">
                    <a-spin size="large" />
                </div>

                <a-empty v-if="!loading && products.length === 0" description="No flash deals available" class="mt-8" />
            </div>
        </div>
    </Layout>
</template>

<script setup>
    import { ref, onMounted } from 'vue'
    import { theme } from 'ant-design-vue'
    import { LeftOutlined, ThunderboltOutlined } from '@ant-design/icons-vue'
    import Layout from '@/Pages/Ecommerce/layout/Index.vue'
    import ProductGrid from '@/Pages/Ecommerce/Product/components/ProductGrid.vue'
    import { isDarkMode } from '@/theme/store/theme'
    import axios from 'axios'

    const { useToken } = theme
    const { token } = useToken()

    const products = ref([])
    const loading = ref(true)

    onMounted(async () => {
        try {
            const { data } = await axios.get('/products', { params: { sort: 'flash', limit: 50 } })
            products.value = data.data || []
        } catch (error) {
            console.error('Failed to load flash picks:', error)
        } finally {
            loading.value = false
        }
    })
</script>

<style scoped>
    .category-page-wrapper {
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
    .orb-1 { width: 500px; height: 500px; background: #1890ff; top: -100px; right: -100px; }
    .orb-2 { width: 600px; height: 600px; background: #40a9ff; bottom: -150px; left: -150px; }

    .category-header {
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

    .main-container {
        max-width: 1200px;
        margin: 0 auto;
        position: relative;
        z-index: 1;
    }
</style>
