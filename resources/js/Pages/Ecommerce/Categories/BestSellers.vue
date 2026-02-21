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
                                <div class="header-icon" :style="{ background: '#ff4d4f', color: 'white' }">
                                    <FireOutlined style="font-size: 20px;" />
                                </div>
                                <div>
                                    <h1 class="mb-0 fw-bold" :style="{ fontSize: '18px', color: token.colorTextHeading }">Best Sellers</h1>
                                    <p class="mb-0 small text-secondary">Top products of the week</p>
                                </div>
                            </a-flex>
                        </a-col>
                        <a-col :span="2" class="text-end">
                            <a-button type="text" shape="circle" @click="showFilters = !showFilters">
                                <template #icon><FilterOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                            </a-button>
                        </a-col>
                    </a-row>

                    <!-- Search Bar -->
                    <div class="mt-3">
                        <a-input-search
                            v-model:value="filters.search"
                            placeholder="Search best sellers..."
                            class="premium-search"
                            @search="reload"
                            :bordered="false"
                        >
                            <template #prefix>
                                <SearchOutlined :style="{ color: token.colorTextDescription }" />
                            </template>
                        </a-input-search>
                    </div>

                    <!-- Filter Panel -->
                    <a-collapse v-model:activeKey="activeFilterKey" v-if="showFilters" :bordered="false" class="mt-3 filter-panel">
                        <a-collapse-panel key="1" header="Filters & Sort">
                            <a-row :gutter="[16, 16]">
                                <!-- Sort By -->
                                <a-col :span="24">
                                    <div class="filter-label mb-2" :style="{ color: token.colorText }">Sort By</div>
                                    <a-select v-model:value="filters.sort" style="width: 100%" @change="reload">
                                        <a-select-option value="bestseller">Most Popular</a-select-option>
                                        <a-select-option value="price_asc">Price: Low to High</a-select-option>
                                        <a-select-option value="price_desc">Price: High to Low</a-select-option>
                                        <a-select-option value="rating">Highest Rated</a-select-option>
                                        <a-select-option value="newest">Newest First</a-select-option>
                                    </a-select>
                                </a-col>

                                <!-- Price Range -->
                                <a-col :span="24">
                                    <div class="filter-label mb-2" :style="{ color: token.colorText }">Price Range</div>
                                    <a-slider v-model:value="filters.priceRange" range :min="0" :max="1000" @change="reload" />
                                    <a-flex justify="space-between" class="mt-2">
                                        <span class="small" :style="{ color: token.colorTextSecondary }">${{ filters.priceRange[0] }}</span>
                                        <span class="small" :style="{ color: token.colorTextSecondary }">${{ filters.priceRange[1] }}</span>
                                    </a-flex>
                                </a-col>

                                <!-- Rating Filter -->
                                <a-col :span="24">
                                    <div class="filter-label mb-2" :style="{ color: token.colorText }">Minimum Rating</div>
                                    <a-rate v-model:value="filters.minRating" @change="reload" />
                                </a-col>

                                <!-- Clear Filters -->
                                <a-col :span="24">
                                    <a-button block @click="clearFilters">Clear All Filters</a-button>
                                </a-col>
                            </a-row>
                        </a-collapse-panel>
                    </a-collapse>
                </div>
            </header>

            <!-- Content -->
            <div class="main-container py-4 px-4">
                <!-- Results Count -->
                <div class="mb-3 d-flex justify-content-between align-items-center">
                    <span class="small" :style="{ color: token.colorTextSecondary }">{{ products.length }} products found</span>
                </div>

                <ProductGrid :products="products" />
                
                <div v-if="loading" class="text-center py-8">
                    <a-spin size="large" />
                </div>

                <a-empty v-if="!loading && products.length === 0" description="No best sellers yet" class="mt-8" />
            </div>
        </div>
    </Layout>
</template>

<script setup>
    import { ref, onMounted, watch } from 'vue'
    import { theme } from 'ant-design-vue'
    import { LeftOutlined, FireOutlined, FilterOutlined, SearchOutlined } from '@ant-design/icons-vue'
    import Layout from '@/Pages/Ecommerce/layout/Index.vue'
    import ProductGrid from '@/Pages/Ecommerce/Product/components/ProductGrid.vue'
    import { isDarkMode } from '@/theme/store/theme'
    import axios from 'axios'

    const { useToken } = theme
    const { token } = useToken()

    const products = ref([])
    const loading = ref(true)
    const showFilters = ref(false)
    const activeFilterKey = ref(['1'])

    const filters = ref({
        search: '',
        sort: 'bestseller',
        priceRange: [0, 1000],
        minRating: 0
    })

    const reload = async () => {
        loading.value = true
        try {
            const params = {
                sort: filters.value.sort,
                search: filters.value.search,
                price_min: filters.value.priceRange[0],
                price_max: filters.value.priceRange[1],
                min_rating: filters.value.minRating,
                limit: 50
            }
            const { data } = await axios.get('/products', { params })
            products.value = data.data || []
        } catch (error) {
            console.error('Failed to load bestsellers:', error)
        } finally {
            loading.value = false
        }
    }

    const clearFilters = () => {
        filters.value = {
            search: '',
            sort: 'bestseller',
            priceRange: [0, 1000],
            minRating: 0
        }
        reload()
    }

    watch(() => filters.value.search, () => {
        if (filters.value.search.length === 0 || filters.value.search.length >= 3) {
            reload()
        }
    })

    onMounted(() => {
        reload()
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
    .orb-1 { width: 500px; height: 500px; background: #ff4d4f; top: -100px; right: -100px; }
    .orb-2 { width: 600px; height: 600px; background: #FF3E3E; bottom: -150px; left: -150px; }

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

    .premium-search {
        background: v-bind('token.colorFillQuaternary') !important;
        border-radius: 20px !important;
        padding: 4px 12px;
    }

    .filter-panel {
        background: v-bind('isDarkMode ? "rgba(30, 41, 59, 0.5)" : "rgba(255, 255, 255, 0.6)"');
        border-radius: 12px;
    }

    .filter-panel :deep(.ant-collapse-header) {
        font-weight: 600;
    }

    .filter-label {
        font-weight: 600;
        font-size: 13px;
    }
</style>
