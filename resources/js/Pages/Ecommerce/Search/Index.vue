<template>
    <Layout>
        <div class="search-page-wrapper" :style="{ background: token.colorBgLayout }">
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>

            <!-- Header -->
            <header class="search-header sticky-top shadow-sm" :style="{ background: isDarkMode ? 'rgba(15, 23, 42, 0.8)' : 'rgba(255, 255, 255, 0.9)', backdropFilter: 'blur(20px)', borderBottom: `1px solid ${token.colorBorderSecondary}` }">
                <div class="header-content px-3 py-3">
                    <a-row align="middle" :gutter="16">
                        <a-col :span="2">
                            <a-button type="text" shape="circle" @click="$inertia.visit('/product')">
                                <template #icon><LeftOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                            </a-button>
                        </a-col>
                        <a-col :span="20">
                            <a-input-search
                                v-model:value="searchQuery"
                                :placeholder="t('search_products')"
                                class="premium-search"
                                size="large"
                                @search="handleSearch"
                                autofocus
                            >
                                <template #prefix>
                                    <SearchOutlined :style="{ color: token.colorTextDescription }" />
                                </template>
                            </a-input-search>
                        </a-col>
                        <a-col :span="2" class="text-end">
                            <a-button type="text" shape="circle" @click="showFilters = !showFilters">
                                <template #icon><FilterOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                            </a-button>
                        </a-col>
                    </a-row>

                    <!-- Filter Panel -->
                    <a-collapse v-model:activeKey="activeFilterKey" v-if="showFilters" :bordered="false" class="mt-3 filter-panel">
                        <a-collapse-panel key="1" :header="t('filters_sort')">
                            <a-row :gutter="[16, 16]">
                                <!-- Sort By -->
                                <a-col :span="24">
                                    <div class="filter-label mb-2" :style="{ color: token.colorText }">{{ t('sort_by') }}</div>
                                    <a-select v-model:value="filters.sort" style="width: 100%" @change="handleSearch">
                                        <a-select-option value="relevance">{{ t('relevance') }}</a-select-option>
                                        <a-select-option value="bestseller">{{ t('bestseller') }}</a-select-option>
                                        <a-select-option value="price_asc">{{ t('price_asc') }}</a-select-option>
                                        <a-select-option value="price_desc">{{ t('price_desc') }}</a-select-option>
                                        <a-select-option value="rating">{{ t('highest_rated') }}</a-select-option>
                                        <a-select-option value="newest">{{ t('newest_first') }}</a-select-option>
                                    </a-select>
                                </a-col>

                                <!-- Price Range -->
                                <a-col :span="24">
                                    <div class="filter-label mb-2" :style="{ color: token.colorText }">{{ t('price_range_label') }}</div>
                                    <a-slider v-model:value="filters.priceRange" range :min="0" :max="1000" @change="handleSearch" />
                                    <a-flex justify="space-between" class="mt-2">
                                        <span class="small" :style="{ color: token.colorTextSecondary }">${{ filters.priceRange[0] }}</span>
                                        <span class="small" :style="{ color: token.colorTextSecondary }">${{ filters.priceRange[1] }}</span>
                                    </a-flex>
                                </a-col>

                                <!-- Rating Filter -->
                                <a-col :span="24">
                                    <div class="filter-label mb-2" :style="{ color: token.colorText }">{{ t('min_rating_label') }}</div>
                                    <a-rate v-model:value="filters.minRating" @change="handleSearch" />
                                </a-col>

                                <!-- Category Filter -->
                                <a-col :span="24">
                                    <div class="filter-label mb-2" :style="{ color: token.colorText }">{{ t('category_label') }}</div>
                                    <a-select v-model:value="filters.category" style="width: 100%" @change="handleSearch" allow-clear :placeholder="t('all_categories_label')">
                                        <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</a-select-option>
                                    </a-select>
                                </a-col>

                                <!-- Clear Filters -->
                                <a-col :span="24">
                                    <a-button block @click="clearFilters">{{ t('clear_all_filters') }}</a-button>
                                </a-col>
                            </a-row>
                        </a-collapse-panel>
                    </a-collapse>
                </div>
            </header>

            <!-- Content -->
            <div class="main-container py-4 px-4">
                <!-- Search Info -->
                <div class="mb-4" v-if="searchQuery">
                    <h2 class="mb-2" :style="{ color: token.colorTextHeading, fontSize: '20px' }">
                        {{ t('search_results_for', { query: searchQuery }) }}
                    </h2>
                    <p class="text-secondary mb-0">{{ t('products_found_count', { n: products.length }) }}</p>
                </div>

                <!-- Recent Searches -->
                <div v-if="!searchQuery && recentSearches.length > 0" class="mb-4">
                    <h3 class="fw-bold mb-3" :style="{ color: token.colorTextHeading, fontSize: '16px' }">{{ t('recent_searches_label') }}</h3>
                    <a-flex gap="small" wrap>
                        <a-tag v-for="(term, index) in recentSearches" :key="index" @click="searchQuery = term; handleSearch()" class="cursor-pointer" color="blue">
                            {{ term }}
                        </a-tag>
                    </a-flex>
                </div>

                <!-- Popular Searches -->
                <div v-if="!searchQuery" class="mb-4">
                    <h3 class="fw-bold mb-3" :style="{ color: token.colorTextHeading, fontSize: '16px' }">{{ t('popular_searches_label') }}</h3>
                    <a-flex gap="small" wrap>
                        <a-tag v-for="term in popularSearches" :key="term" @click="searchQuery = term; handleSearch()" class="cursor-pointer">
                            {{ term }}
                        </a-tag>
                    </a-flex>
                </div>

                <!-- Products Grid -->
                <ProductGrid :products="products" v-if="searchQuery" />
                
                <div v-if="loading" class="text-center py-12">
                    <a-spin size="large" />
                    <div class="mt-3" :style="{ color: token.colorTextSecondary }">{{ t('searching_msg') }}</div>
                </div>

                <a-empty v-if="!loading && products.length === 0 && searchQuery" :description="t('no_products_found')">
                    <template #extra>
                        <a-button type="primary" @click="clearFilters">{{ t('clear_search_label') }}</a-button>
                    </template>
                </a-empty>
            </div>
        </div>
    </Layout>
</template>

<script setup>
    import { ref, onMounted } from 'vue'
    import { useI18n } from 'vue-i18n'
    import { router } from '@inertiajs/vue3'
    import { theme } from 'ant-design-vue'
    import { LeftOutlined, SearchOutlined, FilterOutlined } from '@ant-design/icons-vue'
    import Layout from '@/Pages/Ecommerce/layout/Index.vue'
    import ProductGrid from '@/Pages/Ecommerce/Product/components/ProductGrid.vue'
    import { isDarkMode } from '@/theme/store/theme'
    import axios from 'axios'

    const { t } = useI18n()

    const { useToken } = theme
    const { token } = useToken()

    const props = defineProps({
        query: String,
        categories: Array
    })

    const products = ref([])
    const loading = ref(false)
    const showFilters = ref(false)
    const activeFilterKey = ref(['1'])
    const searchQuery = ref(props.query || '')
    const recentSearches = ref([])
    const popularSearches = ['iPhone', 'Laptop', 'Headphones', 'Camera', 'Watch', 'Shoes', 'Backpack']

    const filters = ref({
        sort: 'relevance',
        priceRange: [0, 1000],
        minRating: 0,
        category: null
    })

    const handleSearch = async () => {
        if (!searchQuery.value || searchQuery.value.length < 2) return
        
        // Save to recent searches
        if (searchQuery.value && !recentSearches.value.includes(searchQuery.value)) {
            recentSearches.value.unshift(searchQuery.value)
            if (recentSearches.value.length > 5) recentSearches.value.pop()
            localStorage.setItem('recentSearches', JSON.stringify(recentSearches.value))
        }

        loading.value = true
        try {
            const params = {
                search: searchQuery.value,
                sort: filters.value.sort,
                price_min: filters.value.priceRange[0],
                price_max: filters.value.priceRange[1],
                min_rating: filters.value.minRating,
                category_id: filters.value.category,
                limit: 50
            }
            const { data } = await axios.get('/products', { params })
            products.value = data.data || []
        } catch (error) {
            console.error('Search failed:', error)
        } finally {
            loading.value = false
        }
    }

    const clearFilters = () => {
        searchQuery.value = ''
        filters.value = {
            sort: 'relevance',
            priceRange: [0, 1000],
            minRating: 0,
            category: null
        }
        products.value = []
    }

    onMounted(() => {
        // Load recent searches from localStorage
        const saved = localStorage.getItem('recentSearches')
        if (saved) recentSearches.value = JSON.parse(saved)
        
        // If there's a query, search immediately
        if (searchQuery.value) handleSearch()
    })
</script>

<style scoped>
    .search-page-wrapper {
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

    .search-header {
        position: sticky;
        top: 0;
        z-index: 1000;
    }

    .premium-search {
        background: v-bind('token.colorFillQuaternary') !important;
        border-radius: 20px !important;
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

    .main-container {
        max-width: 1200px;
        margin: 0 auto;
        position: relative;
        z-index: 1;
    }

    .cursor-pointer {
        cursor: pointer;
    }
</style>
