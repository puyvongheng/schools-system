<template>
    <Layout>
        <div class="shop-page-wrapper" :style="{ background: token.colorBgLayout }">
            <!-- Background Orbs -->
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>

            <!-- Header Section -->
            <header class="shop-header sticky-top shadow-sm" :style="{ background: isDarkMode ? 'rgba(15, 23, 42, 0.8)' : 'rgba(255, 255, 255, 0.9)', backdropFilter: 'blur(20px)', borderBottom: `1px solid ${token.colorBorderSecondary}` }">
                <div class="header-content px-3 py-3">
                    <a-row align="middle" :gutter="[16, 12]">
                        <a-col :xs="4" :sm="2" class="text-center">
                            <Link href="/profile">
                                <a-avatar :style="{ background: 'linear-gradient(135deg, #FF3E3E 0%, #B70000 100%)' }" size="large" class="shadow-sm cursor-pointer hover-scale">
                                    K
                                </a-avatar>
                            </Link>
                        </a-col>
                        
                        <a-col :xs="14" :sm="18">
                            <a-input-search 
                                v-model:value="searchInput" 
                                placeholder="Search premium products..." 
                                class="premium-search" 
                                @search="handleSearchClick"
                                @click="handleSearchClick"
                                :bordered="false"
                                readonly
                            >
                                <template #prefix>
                                    <SearchOutlined :style="{ color: token.colorTextDescription }" />
                                </template>
                            </a-input-search>
                        </a-col>

                        <a-col :xs="6" :sm="4" class="text-end d-flex align-items-center justify-content-end gap-3">
                            <Theme />
                            
                            <!-- Wishlist Icon -->
                            <a-badge :count="0" size="small">
                                <Link href="/favorites"> <!-- Assuming a favorites page route or similar -->
                                    <a-button type="text" shape="circle" size="large" :style="{ color: token.colorText }">
                                        <template #icon><HeartOutlined style="font-size: 20px;" /></template>
                                    </a-button>
                                </Link>
                            </a-badge>

                            <!-- Cart Icon -->
                            <a-badge :count="5" size="small">
                                <Link href="/myCart">
                                    <a-button type="text" shape="circle" size="large" :style="{ color: token.colorText }">
                                        <template #icon><ShoppingCartOutlined style="font-size: 20px;" /></template>
                                    </a-button>
                                </Link>
                            </a-badge>
                        </a-col>
                    </a-row>

                    <!-- Horizontal Category Navigation -->
                    <div class="category-navigation mt-3" :style="{ borderTop: `1px solid ${token.colorBorderSecondary}` }">
                        <div class="scrollable-tabs px-2">
                            <div 
                                v-for="cat in categories" 
                                :key="cat.id"
                                class="tab-item"
                                :class="{ active: rootCategoryId === cat.id }"
                                @click="handleTabChange(cat.id)"
                            >
                                <span class="tab-text" :style="{ color: rootCategoryId === cat.id ? token.colorPrimary : token.colorTextSecondary }">
                                    {{ cat.name }}
                                </span>
                                <div v-if="rootCategoryId === cat.id" class="active-indicator" :style="{ background: token.colorPrimary }"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <div class="main-container py-4">
                <!-- Breadcrumbs -->
                <div class="breadcrumb-bar px-4 mb-4" v-if="breadcrumbs.length">
                    <a-breadcrumb separator=">">
                        <a-breadcrumb-item @click="router.visit(route('shop.index'))" class="cursor-pointer hover-link">
                            <home-outlined /> Home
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
                        <h2 class="fw-bold m-0" :style="{ color: token.colorTextHeading }">Browse {{ activeCategory.name }}</h2>
                        <p class="text-secondary" style="font-size: 13px;">Find exactly what you're looking for</p>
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

                <!-- Top Shops Section -->
                <div class="px-4 mb-8" data-aos="fade-up">
                    <div class="section-title-row mb-4 d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="fw-bold m-0" :style="{ color: token.colorTextHeading }">
                                Top Shops <span class="fw-normal opacity-50" style="font-size: 14px;">Near You</span>
                            </h2>
                            <p class="small text-secondary mb-0">Discover trusted sellers with great products</p>
                        </div>
                        <a-button type="link" class="p-0" @click="$inertia.visit('/shops')">View All</a-button>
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
                    </div>
                </div>

                <!-- Product Display -->
                <div class="product-section px-4 pb-12">
                    <div class="section-title-row mb-4 d-flex justify-content-between align-items-center">
                        <h2 class="fw-bold m-0" :style="{ color: token.colorTextHeading }">
                            Recommended <span class="fw-normal opacity-50" style="font-size: 14px;">Products</span>
                        </h2>
                        <a-button type="link" class="p-0">View All</a-button>
                    </div>
                    
                    <ProductGrid :products="products" />

                    <!-- Loading State -->
                    <div v-if="loading" class="text-center py-12">
                        <a-spin size="large">
                            <template #indicator><LoadingOutlined style="font-size: 32px" spin /></template>
                        </a-spin>
                        <div class="mt-3 text-secondary">Discovering best products...</div>
                    </div>

                    <!-- Infinite Scroll Trigger -->
                    <div ref="loadMoreTrigger" class="scroll-trigger" v-show="hasMore && !loading"></div>

                    <!-- End of List -->
                    <a-divider v-if="!hasMore && products.length > 0">
                        <span class="text-secondary italic" style="font-size: 12px;">You've reached the end</span>
                    </a-divider>

                    <!-- Error State -->
                    <div v-if="error" class="error-container py-12 text-center">
                        <a-result status="warning" title="Connection Problem" sub-title="We couldn't load the products.">
                            <template #extra>
                                <a-button type="primary" shape="round" @click="fetchProductsCorrected">Try Again</a-button>
                            </template>
                        </a-result>
                    </div>

                    <!-- Empty State -->
                    <a-empty v-if="!loading && products.length === 0 && !error" description="No products match your criteria" class="mt-12" />
                </div>
            </div>
        </div>
    </Layout>
</template>

<script setup>
    import { ref, onMounted, onBeforeUnmount, nextTick, watch, computed } from 'vue'
    import { router, Link } from '@inertiajs/vue3'
    import Theme from '@/Layouts/Theme.vue'
    import axios from 'axios'
    import { 
        SearchOutlined, ShoppingCartOutlined, HomeOutlined,
        LineChartOutlined, ThunderboltOutlined, EyeOutlined,
        FireOutlined, RocketOutlined, LoadingOutlined, HeartOutlined,
        ShopOutlined, CheckCircleFilled
    } from '@ant-design/icons-vue'
    import { Empty, theme } from 'ant-design-vue'
    import Layout from '@/Pages/Ecommerce/layout/Index.vue'
    import ProductGrid from '@/Pages/Ecommerce/Product/components/ProductGrid.vue'
    import { isDarkMode } from '@/theme/store/theme'
    import AOS from 'aos'
    import 'aos/dist/aos.css'

    const { useToken } = theme;
    const { token } = useToken();

    const props = defineProps({
        initialCategories: Array,
        initialActiveCategory: Object,
        breadcrumbs: Array,
        topShops: Array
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
        { title: 'Best Sellers', desc: 'Top of the week', icon: FireOutlined, color: '#ff4d4f', lightBg: '#FFF1F1', darkBg: 'rgba(255, 77, 79, 0.1)', filter: 'bestseller' },
        { title: 'Trending', desc: 'Popular choice', icon: LineChartOutlined, color: '#faad14', lightBg: '#FFFBE6', darkBg: 'rgba(250, 173, 20, 0.1)', filter: 'trending' },
        { title: 'New Arrival', desc: 'Fresh collection', icon: RocketOutlined, color: '#52c41a', lightBg: '#F6FFED', darkBg: 'rgba(82, 196, 26, 0.1)', filter: 'new' },
        { title: 'Flash Pick', desc: 'Limited time', icon: ThunderboltOutlined, color: '#1890ff', lightBg: '#E6F7FF', darkBg: 'rgba(24, 144, 255, 0.1)', filter: 'flash' }
    ];

    // Use shops from props (fetched from database)
    const shopsData = ref(props.topShops || []);

    const rootCategoryId = computed(() => {
        if (breadcrumbs.value.length > 0) return breadcrumbs.value[0].id;
        return activeCategory.value?.id || null;
    });

    const handleTabChange = (targetId) => {
        const cat = categories.value.find(c => c.id === targetId);
        if (cat) router.visit(route('shop.index', { category_slug: cat.slug }));
    };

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
    .orb-1 { width: 500px; height: 500px; background: v-bind('token.colorPrimary'); top: -100px; right: -100px; }
    .orb-2 { width: 600px; height: 600px; background: #FF3E3E; bottom: -150px; left: -150px; }

    .shop-header {
        position: sticky;
        top: 0;
        z-index: 1000;
        width: 100%;
    }

    .premium-search {
        background: v-bind('token.colorFillQuaternary') !important;
        border-radius: 20px !important;
        padding: 4px 12px;
        width: 100%;
    }

    .scrollable-tabs {
        display: flex;
        overflow-x: auto;
        gap: 25px;
        scrollbar-width: none;
        padding: 5px 0;
    }
    .scrollable-tabs::-webkit-scrollbar { display: none; }

    .tab-item {
        position: relative;
        cursor: pointer;
        white-space: nowrap;
        padding-bottom: 8px;
    }
    .tab-text {
        font-size: 14px;
        font-weight: 500;
        transition: color 0.3s;
    }
    .tab-item.active .tab-text { font-weight: 700; }
    .active-indicator {
        position: absolute;
        bottom: 0;
        left: 0;
        width: 100%;
        height: 3px;
        border-radius: 4px;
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

    .shops-scroll-container::-webkit-scrollbar {
        height: 6px;
    }

    .shops-scroll-container::-webkit-scrollbar-thumb {
        background: v-bind('token.colorPrimary');
        border-radius: 3px;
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

    @media (max-width: 768px) {
        .main-container { padding: 0 5px; }
        .icon-box { border-radius: 18px; }
        
        .shops-scroll-container {
            margin: 0 -12px;
            padding: 0 12px;
        }
    }
</style>
