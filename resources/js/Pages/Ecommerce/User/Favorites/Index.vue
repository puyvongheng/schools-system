<template>
    <AuthenticatedLayout :showBottomNav="true">
        <div class="favorites-page-wrapper" >
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>

            <div class="page-container">
                <!-- Header -->
                <div class="header-container sticky-top mb-4" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.7)' : 'rgba(255, 255, 255, 0.7)', backdropFilter: 'blur(20px)', borderBottom: `1px solid ${token.colorBorderSecondary}` }">
                    <a-flex align="center" gap="small" class="px-3 py-3">
                        <a-button type="text" shape="circle" @click="$inertia.visit('/product')">
                            <template #icon><LeftOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                        </a-button>
                        <div class="flex-1 text-center fw-bold" :style="{ fontSize: '18px', color: token.colorTextHeading }">
                            {{ t('wishlist_label') }}
                        </div>
                        <div style="width: 32px;"></div> <!-- Spacer -->
                    </a-flex>
                </div>

                <!-- Content -->
                <div class="favorites-body px-3 pb-8">
                    <div v-if="loading" class="text-center py-10">
                        <a-spin size="large" />
                    </div>

                    <a-empty v-else-if="items.length === 0" :description="t('no_favorites_yet')" class="py-10">
                        <a-button type="primary" shape="round" @click="$inertia.visit('/product')">{{ t('brief_shop') }}</a-button>
                    </a-empty>

                    <a-row v-else :gutter="[12, 12]">
                        <a-col :xs="12" :sm="8" :md="6" v-for="item in items" :key="item.id">
                            <ProductCard 
                                :product="item.product" 
                                layout="grid"
                                @view="() => $inertia.visit(`/product/${item.product.slug}`)"
                            />
                        </a-col>
                    </a-row>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Pages/Ecommerce/layout/Index.vue'
    import ProductCard from '@/Pages/Ecommerce/Product/components/ProductCard.vue'
    import { ref, onMounted } from 'vue'
    import { useI18n } from 'vue-i18n'
    import axios from 'axios'
    import { theme } from 'ant-design-vue'
    import { LeftOutlined } from '@ant-design/icons-vue'
    import { isDarkMode } from '@/theme/store/theme'

    const { useToken } = theme
    const { token } = useToken()
    const { t } = useI18n()

    const items = ref([])
    const loading = ref(true)

    const fetchFavorites = async () => {
        try {
            const { data } = await axios.get('/api/favorites')
            items.value = data
        } catch (e) {
            console.error(e)
        } finally {
            loading.value = false
        }
    }

    onMounted(() => {
        fetchFavorites()
    })
</script>

<style scoped>
    .favorites-page-wrapper {
        min-height: 100vh;
        position: relative;
    }
    .page-container {
        max-width: 1200px;
        margin: 0 auto;
        min-height: 100vh;
        position: relative;
        z-index: 1;
    }
    .glow-orb {
        position: absolute;
        border-radius: 50%;
        filter: blur(120px);
        z-index: 0;
        opacity: 0.15;
        pointer-events: none;
    }
    .orb-1 { width: 400px; height: 400px; background: v-bind('token.colorPrimary'); top: -100px; left: -100px; }
    .orb-2 { width: 500px; height: 500px; background: #FF3E3E; bottom: -100px; right: -100px; }
    .sticky-top {
        position: sticky;
        top: 0;
        z-index: 100;
    }
</style>
