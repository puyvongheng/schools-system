<template>
      
    <Layout>

        <ShopHeader
        :categories="categories"
        :active-id="rootCategoryId"
        @tab-change="handleTabChange"
    />
          

   
        <div class="shop-page-wrapper" >
            <!-- Background Orbs -->
     
                <Banner v-if="!breadcrumbs.length"/>


            <div class="main-container py-4">
                <!-- Breadcrumbs -->
                <div class="breadcrumb-bar px-4 mb-4" v-if="breadcrumbs.length">
                    <a-breadcrumb separator=">">
                        <a-breadcrumb-item @click="router.visit(route('shop.index'))" class="cursor-pointer hover-link">
                            <home-outlined /> {{ t('home') }}
                        </a-breadcrumb-item>
                        <a-breadcrumb-item 
                            v-for="(crumb, index) in breadcrumbs" 
                            :key="crumb.id"
                            @click="index < breadcrumbs.length - 1 ? router.visit(route('shop.index', { category_slug: crumb.slug })) : null"
                            :class="index < breadcrumbs.length - 1 ? 'cursor-pointer hover-link' : ''"
                            :style="{ color: index === breadcrumbs.length - 1 ? token.colorText : token.colorTextSecondary }"
                        >
                            {{ crumb.name }}
                        </a-breadcrumb-item>
                    </a-breadcrumb>
                </div>

                <!-- Sub-Category Grid -->
                <div v-if="activeCategory?.children?.length" class="sub-category-grid px-4 mb-8" data-aos="fade-up">
                    <div class="grid-header mb-4">
                        <h2 class="fw-bold m-0" :style="{ color: token.colorTextHeading }">{{ t('browse_category', { category: activeCategory.name }) }}</h2>
                        <p class="text-secondary" style="font-size: 13px;">{{ t('find_exactly_what_you_need') }}</p>
                    </div>
                    <a-row :gutter="[16, 16]">
                        <a-col
                            v-for="sub in activeCategory.children"
                            :key="sub.id"
                            :xs="8" :sm="6" :md="4" :lg="3"
                        >
                            <a-card
                                :bordered="false"
                                class="category-premium-card"
                                hoverable
                                @click="handleSubClick(sub)"
                            >
                                <div class="icon-box glass-effect shadow-sm" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.4)' : 'rgba(255, 255, 255, 0.8)' }">
                                    <img v-if="sub.icon" :src="'/storage/' + sub.icon" class="cat-icon" />
                                    <div v-else class="cat-placeholder" :style="{ color: token.colorPrimary }">
                                        {{ sub.name.charAt(0) }}
                                    </div>
                                </div>
                                <div class="cat-label mt-2">
                                    <a-typography-text strong ellipsis :style="{ color: token.colorText, fontSize: '13px' }">
                                        {{ sub.name }}
                                    </a-typography-text>
                                </div>
                            </a-card>
                        </a-col>
                    </a-row>
                </div>

                <!-- Feature Blocks -->
                <div class="px-4 mb-8" data-aos="fade-up">
                    <a-row :gutter="[16, 16]">
                        <a-col :xs="12" :md="6" v-for="promo in promos" :key="promo.title">
                            <a-card size="small" :bordered="false" class="glass-card promo-box cursor-pointer" :style="{ background: isDarkMode ? promo.darkBg : promo.lightBg }" @click="navigateToPromo(promo)">
                                <a-flex align="center" gap="small">
                                    <div class="promo-icon-round" :style="{ background: promo.color }">
                                        <component :is="promo.icon" />
                                    </div>
                                    <div class="promo-info">
                                        <div class="promo-title fw-bold" :style="{ color: token.colorTextHeading, fontSize: '13px' }">{{ promo.title }}</div>
                                        <div class="promo-desc" style="font-size: 11px;" :style="{ color: token.colorTextSecondary }">{{ promo.desc }}</div>
                                    </div>
                                </a-flex>
                            </a-card>
                        </a-col>
                    </a-row>
                </div>

                <!-- Product Types Grid (POD, Digital, etc.) -->
                <div v-if="productTypes?.length" class="px-4 mb-8" data-aos="fade-up">
                    <div class="section-title-row mb-4">
                        <h2 class="fw-bold m-0" :style="{ color: token.colorTextHeading }">{{ t('specialized_collections') }}</h2>
                        <p class="text-secondary mb-0" style="font-size: 13px;">{{ t('explore_unique_products') }}</p>
                    </div>
                    <a-row :gutter="[16, 16]">
                        <a-col v-for="type in productTypes" :key="type.key" :xs="12" :sm="8" :md="4">
                            <a-card
                                :bordered="false"
                                class="type-card glass-effect text-center"
                                hoverable
                                @click="router.visit(type.path)"
                            >
                                <div class="type-image-wrapper mb-3">
                                    <img :src="type.image" :alt="type.name" class="category-main-img" />
                                    <div class="overlay-gradient"></div>
                                </div>
                                <div class="type-info">
                                    <div class="type-name fw-bold" :style="{ color: token.colorTextHeading, fontSize: '13px' }">{{ type.name }}</div>
                                    <div class="type-desc opacity-70" style="font-size: 10px; line-height: 1.2;">{{ type.description }}</div>
                                </div>
                            </a-card>
                        </a-col>
                    </a-row>
                </div>

                <!-- Top Shops Section -->
                <div class="px-4 mb-8" data-aos="fade-up">
                    <div class="section-title-row mb-4 d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="fw-bold m-0" :style="{ color: token.colorTextHeading }">
                                {{ t('top_shops') }} <span class="fw-normal opacity-50" style="font-size: 14px;">{{ t('near_you') }}</span>
                            </h2>
                            <p class="small text-secondary mb-0">{{ t('discover_trusted_sellers') }}</p>
                        </div>
                        <a-button type="link" class="p-0" @click="$inertia.visit('/shops')">{{ t('view_all') }}</a-button>
                    </div>
                    
                    <div class="shops-scroll-container">
                        <a-row :gutter="[16, 16]" class="flex-nowrap">
                            <a-col :xs="20" :sm="12" :md="8" :lg="6" v-for="shop in shopsData" :key="shop.id" class="flex-shrink-0">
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
                                                    <div class="stat-label" :style="{ color: token.colorTextSecondary }">{{ t('products') }}</div>
                                                </div>
                                                <div class="stat-divider" :style="{ background: token.colorBorder }"></div>
                                                <div class="stat-item">
                                                    <div class="stat-value" :style="{ color: token.colorPrimary }">{{ formatFollowers(shop.followers) }}</div>
                                                    <div class="stat-label" :style="{ color: token.colorTextSecondary }">{{ t('followers') }}</div>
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
                                        <ShopOutlined /> {{ t('visit_shop') }}
                                    </a-button>
                                </a-card>
                            </a-col>
                        </a-row>
                    </div>
                </div>

                <!-- Product Display -->
                <div class="product-section px-4 pb-12">
                    <div class="section-title-row mb-4 d-flex justify-content-between align-items-center">
                        <h2 class="fw-bold m-0" :style="{ color: token.colorTextHeading }">
                            {{ t('recommended') }} <span class="fw-normal opacity-50" style="font-size: 14px;">{{ t('products') }}</span>
                        </h2>
                        <a-button type="link" class="p-0">{{ t('view_all') }}</a-button>
                    </div>
                    
                    <ProductGrid :products="products" />

                    <!-- Loading State -->
                    <div v-if="loading" class="text-center py-12">
                        <a-spin size="large">
                            <template #indicator><LoadingOutlined style="font-size: 32px" spin /></template>
                        </a-spin>
                        <div class="mt-3 text-secondary">{{ t('discovering_best_products') }}</div>
                    </div>

                    <!-- Infinite Scroll Trigger -->
                    <div ref="loadMoreTrigger" class="scroll-trigger" v-show="hasMore && !loading"></div>

                    <!-- End of List -->
                    <a-divider v-if="!hasMore && products.length > 0">
                        <span class="text-secondary italic" style="font-size: 12px;">{{ t('reached_end') }}</span>
                    </a-divider>

                    <!-- Error State -->
                    <div v-if="error" class="error-container py-12 text-center">
                        <a-result status="warning" :title="t('connection_problem')" :sub-title="t('couldnt_load_products')">
                            <template #extra>
                                <a-button type="primary" shape="round" @click="fetchProductsCorrected">{{ t('try_again') }}</a-button>
                            </template>
                        </a-result>
                    </div>

                    <!-- Empty State -->
                    <a-empty v-if="!loading && products.length === 0 && !error" :description="t('no_products_match')" class="mt-12" />
                </div>
            </div>
        </div>
    </Layout>
</template>

<script setup>
    import { ref, onMounted, onBeforeUnmount, nextTick, watch, computed } from 'vue'
    import { router, Link } from '@inertiajs/vue3'
    import axios from 'axios'
    import { 
        LineChartOutlined, ThunderboltOutlined,
        FireOutlined, RocketOutlined, LoadingOutlined,
        ShopOutlined, CheckCircleFilled
    } from '@ant-design/icons-vue'
    import { theme } from 'ant-design-vue'
    import { useI18n } from 'vue-i18n'
    import Layout from '@/Pages/Ecommerce/layout/Index.vue'
    import Banner from '@/Pages/Ecommerce/Public/Banner.vue'


    import ShopHeader from '@/Pages/Ecommerce/layout/ShopHeader.vue'
    import ProductGrid from '@/Pages/Ecommerce/Product/components/ProductGrid.vue'
    import { isDarkMode } from '@/theme/store/theme'
    import AOS from 'aos'
    import 'aos/dist/aos.css'

    const { useToken } = theme;
    const { token } = useToken();
    const { t } = useI18n();

    const props = defineProps({
        initialCategories: Array,
        initialActiveCategory: Object,
        breadcrumbs: Array,
        topShops: Array,
        productTypes: Array
    });

    // 🌟 States
    const products = ref([]);
    const categories = ref(props.initialCategories || []);
    const activeCategory = ref(props.initialActiveCategory || null);
    const breadcrumbs = ref(props.breadcrumbs || []);
    
    const page = ref(1);
    const loading = ref(false);
    const hasMore = ref(true);
    const error = ref(false);
    const searchInput = ref('');

    const loadMoreTrigger = ref(null);
    let observer = null;

    const filters = ref({
        category_id: activeCategory.value?.id || null,
        search: "",
    });

    const promos = [
        { title: t('best_sellers'), desc: t('top_of_week'), icon: FireOutlined, color: '#ff4d4f', lightBg: '#FFF1F1', darkBg: 'rgba(255, 77, 79, 0.1)', filter: 'bestseller' },
        { title: t('trending'), desc: t('popular_choice'), icon: LineChartOutlined, color: '#faad14', lightBg: '#FFFBE6', darkBg: 'rgba(250, 173, 20, 0.1)', filter: 'trending' },
        { title: t('new_arrival'), desc: t('fresh_collection'), icon: RocketOutlined, color: '#52c41a', lightBg: '#F6FFED', darkBg: 'rgba(82, 196, 26, 0.1)', filter: 'new' },
        { title: t('flash_pick'), desc: t('limited_time'), icon: ThunderboltOutlined, color: '#1890ff', lightBg: '#E6F7FF', darkBg: 'rgba(24, 144, 255, 0.1)', filter: 'flash' }
    ];

    // Use shops from props (fetched from database)
    const shopsData = ref(props.topShops || []);

    const rootCategoryId = computed(() => {
        if (breadcrumbs.value.length > 0) return breadcrumbs.value[0].id;
        return activeCategory.value?.id || null;
    });

    const handleTabChange = (cat) => {
        if (cat?.slug) router.visit(route('shop.index', { category_slug: cat.slug }))
        else {
            // cat could also be just an id (legacy call)
            const found = categories.value.find(c => c.id === cat)
            if (found) router.visit(route('shop.index', { category_slug: found.slug }))
        }
    }

    const handleSubClick = (sub) => {
        router.visit(route('shop.index', { category_slug: sub.slug }));
    };

    const fetchProductsCorrected = async () => {
        if (loading.value || !hasMore.value) return;
        loading.value = true;
        error.value = false;
        try {
            const { data } = await axios.get('/products', {
                params: { 
                    page: page.value, 
                    category_id: filters.value.category_id,
                    search: filters.value.search 
                }
            });
            const newItems = data.data || [];
            if (newItems.length > 0) {
                products.value.push(...newItems);
                page.value++;
                hasMore.value = !!data.next_page_url;
            } else {
                hasMore.value = false;
            }
        } catch (err) {
            error.value = true;
        } finally {
            loading.value = false;
        }
    };

    const setupObserver = () => {
        if (observer) observer.disconnect();
        observer = new IntersectionObserver((entries) => {
            if (entries[0].isIntersecting && hasMore.value && !loading.value && !error.value) {
                fetchProductsCorrected();
            }
        }, { rootMargin: '600px', threshold: 0.01 });
        if (loadMoreTrigger.value) observer.observe(loadMoreTrigger.value);
    };

    const reload = () => {
        page.value = 1;
        products.value = [];
        hasMore.value = true;
        error.value = false;
        fetchProductsCorrected();
    };

    onMounted(() => {
        AOS.init({ duration: 800, once: true });
        fetchProductsCorrected().then(() => {
            nextTick(() => setupObserver());
        });
    });

    onBeforeUnmount(() => {
        if (observer) observer.disconnect();
    });

    watch(() => props.initialActiveCategory, (newVal) => {
        activeCategory.value = newVal;
        filters.value.category_id = newVal?.id || null;
        breadcrumbs.value = props.breadcrumbs || [];
        reload();
    });

    watch(() => filters.value.search, (val) => {
        if (!val) reload();
    });

    // Navigate to filtered products
    const navigateToPromo = (promo) => {
        const routes = {
            'bestseller': '/best-sellers',
            'trending': '/trending',
            'new': '/new-arrivals',
            'flash': '/flash-picks'
        };
        router.visit(routes[promo.filter]);
    };

    // Navigate to search page
    const handleSearchClick = () => {
        router.visit('/search');
    };

    // Format followers count
    const formatFollowers = (count) => {
        if (count >= 1000000) return (count / 1000000).toFixed(1) + 'M';
        if (count >= 1000) return (count / 1000).toFixed(1) + 'K';
        return count;
    };

    // Visit shop
    const visitShop = (shop) => {
        router.visit(`/shops/${shop.id}`);
    };
</script>

<style scoped>
    .shop-page-wrapper {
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
 
    .shop-header {
        position: sticky;
        top: 0;
        z-index: 1000;
        width: 100%;
    }

    .main-container {
        max-width: 1200px;
        margin: 0 auto;
        position: relative;
        z-index: 1;
    }

    .glass-effect {
        backdrop-filter: blur(10px);
    }

    .category-premium-card {
        background: transparent !important;
        text-align: center;
    }
    .icon-box {
        width: 100%;
        aspect-ratio: 1/1;
        border-radius: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        margin: 0 auto;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    .cat-icon { width: 70%; height: 70%; object-fit: contain; }
    .cat-placeholder { font-size: 24px; font-weight: 800; }

    .category-premium-card:hover .icon-box {
        transform: translateY(-8px);
        box-shadow: 0 15px 30px rgba(0,0,0,0.1);
    }

    .promo-box {
        border-radius: 16px !important;
        transition: transform 0.3s;
        height: 100%;
    }
    .promo-box:hover { transform: translateY(-3px); }
    .promo-icon-round {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 18px;
        flex-shrink: 0;
    }

    .scroll-trigger { height: 40px; width: 100%; }

    .cursor-pointer {
        cursor: pointer;
    }

    /* Top Shops Styles */
    .shops-scroll-container {
        overflow-x: auto;
        scrollbar-width: thin;
        padding-bottom: 10px;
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

    .type-card {
        border-radius: 20px !important;
        transition: all 0.3s ease;
        padding: 12px 6px;
        height: 100%;
    }

    .type-card:hover {
        transform: translateY(-5px);
        background: rgba(255, 255, 255, 0.1) !important;
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }

    .type-image-wrapper {
        width: 100%;
        height: 120px;
        position: relative;
        border-radius: 16px;
        overflow: hidden;
        background: #f1f5f9;
        transition: transform 0.3s ease;
    }

    .category-main-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }

    .type-card:hover .category-main-img {
        transform: scale(1.1);
    }

    .overlay-gradient {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 50%;
        background: linear-gradient(to top, rgba(0,0,0,0.1), transparent);
        z-index: 1;
    }

    .type-card:hover .type-icon-wrapper {
        transform: scale(1.1) rotate(5deg);
    }

    .type-desc {
        overflow: hidden;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        line-clamp: 2;
        -webkit-box-orient: vertical;
    }
</style>
