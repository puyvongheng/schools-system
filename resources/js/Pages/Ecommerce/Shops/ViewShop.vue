<template>
    <Head>
        <title>{{ shop?.name || 'Shop' }} | KoyKoy Shop</title>
        <meta name="description" :content="shop?.description || `Buy products from ${shop?.name || 'our shop'}`" />
    </Head>

    <AuthenticatedLayout :showBottomNav="true">
        <div class="shop-page-wrapper" >
            <!-- Background Orbs -->
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>

            <div class="page-container">
                <!-- 🏪 Shop Header Section -->
                <!-- 🏪 Shop Header Section -->
                <div class="shop-header-card glass-card mb-4" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.7)' : 'rgba(255, 255, 255, 0.7)', borderColor: token.colorBorderSecondary }">
                    <!-- Banner Image -->
                    <div class="shop-banner-container position-relative">
                        <img 
                            :src="shop?.banner ? `/storage/${shop.banner}` : 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?q=80&w=1200'" 
                            class="w-100 object-fit-cover banner-img" 
                            style="height: 220px;"
                        />
                        <div class="banner-overlay"></div>
                        
                        <!-- Back Button overlay -->
                        <div class="position-absolute top-0 start-0 p-3">
                            <a-button type="text" shape="circle" class="glass-btn" @click="$inertia.visit('/product')">
                                <template #icon><LeftOutlined :style="{ fontSize: '20px', color: '#fff' }" /></template>
                            </a-button>
                        </div>
                    </div>

                    <!-- Profile Info Overlap -->
                    <div class="shop-profile-info px-4 pb-4">
                        <div class="profile-main-row" style="margin-top: -50px; position: relative; z-index: 10;">
                            <a-row :gutter="[24, 16]" align="bottom">
                                <a-col :xs="24" :sm="6" :md="5" :lg="4">
                                    <div class="shop-logo-container glass-logo shadow-lg mx-auto mx-sm-0" :style="{ borderColor: token.colorBgContainer }">
                                        <img 
                                            :src="shop?.logo ? `/storage/${shop.logo}` : '/images/default-shop.png'" 
                                            class="w-100 h-100 object-fit-cover"
                                        />
                                    </div>
                                </a-col>
                                
                                 <a-col :xs="24" :sm="18" :md="14" :lg="15">
                                    <div class="shop-name-section text-center text-sm-start pb-2">
                                        <h1 class="shop-title mb-0" :style="{ color: isDarkMode ? '#fff' : token.colorTextHeading }">
                                            {{ shop?.name || 'Loading...' }}
                                            <a-tag v-if="!shop?.user_id" color="blue" class="ms-2 px-3 rounded-pill fw-bold" style="font-size: 11px; vertical-align: middle;">OFFICE</a-tag>
                                            <SafetyCertificateFilled v-if="shop?.is_verified" class="text-primary fs-5" />
                                        </h1>
                                        <div class="text-secondary small mt-1 d-flex justify-content-center justify-content-sm-start align-items-center gap-3" :style="{ color: token.colorTextDescription }">
                                            <span><StarFilled :style="{ color: '#faad14' }" /> 4.9 (1.2k)</span>
                                            <span><b :style="{ color: token.colorText }">{{ localFollowerCount }}</b> Followers</span>
                                        </div>
                                    </div>
                                </a-col>

                                <a-col :xs="24" :md="5" :lg="5" class="text-center text-md-end pb-2">
                                     <a-button 
                                        :type="localIsFollowed ? 'default' : 'primary'" 
                                        :danger="!localIsFollowed"
                                        shape="round" 
                                        size="large" 
                                        class="fw-bold px-5 premium-follow-btn w-100 w-md-auto"
                                        :loading="followLoading"
                                        @click="handleToggleFollow"
                                     >
                                        {{ localIsFollowed ? 'Following' : 'Follow' }}
                                     </a-button>
                                </a-col>
                            </a-row>
                        </div>

                        <div class="mt-4 shop-description text-center text-sm-start" :style="{ color: token.colorTextSecondary }">
                            {{ shop?.description || 'Welcome to our official store! We provide the best quality products and premium shopping experience.' }}
                        </div>
                    </div>
                </div>

                <!-- Sticky Tabs Sub-Header -->
                <div class="shop-tabs-nav mb-4 sticky-tabs" :style="{ borderColor: token.colorBorderSecondary, background: isDarkMode ? 'rgba(30, 41, 59, 0.95)' : 'rgba(255, 255, 255, 0.95)', borderBottom: `1px solid ${token.colorBorderSecondary}` }">
                    <a-tabs v-model:activeKey="activeTab" class="premium-shop-tabs" centered :tabBarStyle="{ marginBottom: 0 }">
                        <a-tab-pane key="products" tab="Store" />
                        <a-tab-pane key="latest" tab="Latest" />
                        <a-tab-pane key="reviews" tab="Reviews" />
                        <a-tab-pane key="about" tab="Profile" />
                    </a-tabs>
                </div>

                <!-- 🛒 Content Body -->
                <div class="shop-content-body py-2">
                    <div v-if="activeTab === 'products'" class="products-tab" data-aos="fade-up">
                        <div class="filter-row px-2 mb-4">
                            <a-flex gap="small" wrap="wrap">
                                <a-button shape="round" :type="activeFilter === 'all' ? 'primary' : 'default'" @click="activeFilter = 'all'" :danger="activeFilter === 'all'">All Products</a-button>
                                <a-button shape="round" :type="activeFilter === 'top' ? 'primary' : 'default'" @click="activeFilter = 'top'" :danger="activeFilter === 'top'">Top Sales</a-button>
                                <a-button shape="round" :type="activeFilter === 'promo' ? 'primary' : 'default'" @click="activeFilter = 'promo'" :danger="activeFilter === 'promo'">Promotions</a-button>
                            </a-flex>
                        </div>
                        
                        <ProductGrid :products="products" />
                    </div>

                    <div v-else-if="activeTab === 'reviews'" class="reviews-tab p-5 glass-card text-center" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.5)' : 'rgba(255, 255, 255, 0.5)', borderColor: token.colorBorderSecondary }">
                        <a-empty description="No reviews yet" />
                    </div>

                    <div v-else-if="activeTab === 'about'" class="about-tab p-4 glass-card" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.5)' : 'rgba(255, 255, 255, 0.5)', borderColor: token.colorBorderSecondary }">
                        <h3 class="fw-bold mb-4" :style="{ color: token.colorTextHeading }">About {{ shop?.name }}</h3>
                        <p class="lh-lg" :style="{ color: token.colorTextSecondary }">{{ shop?.description || "No additional information provided." }}</p>
                        <a-divider :style="{ borderColor: token.colorBorderSecondary }" />
                        <div class="shop-meta d-flex flex-column gap-4">
                            <div class="d-flex align-items-center gap-3">
                                <div class="meta-icon" :style="{ background: token.colorFillSecondary, color: token.colorPrimary }"><EnvironmentOutlined /></div>
                                <span :style="{ color: token.colorText }">{{ shop?.address || "Phnom Penh, Cambodia" }}</span>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <div class="meta-icon" :style="{ background: token.colorFillSecondary, color: token.colorPrimary }"><ClockCircleOutlined /></div>
                                <span :style="{ color: token.colorText }">Joined {{ formatDate(shop?.created_at) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, onMounted } from "vue"
    import { theme, message } from "ant-design-vue"
    import { useI18n } from 'vue-i18n'
    import axios from 'axios'
    import AuthenticatedLayout from '@/Pages/Ecommerce/layout/Index.vue'
    import ProductGrid from "@/Pages/Ecommerce/Product/components/ProductGrid.vue"
    import { Head } from '@inertiajs/vue3'
    import { 
        StarFilled, SafetyCertificateFilled, LeftOutlined, 
        EnvironmentOutlined, ClockCircleOutlined, InfoCircleOutlined
    } from '@ant-design/icons-vue'
    import { isDarkMode } from '@/theme/store/theme'
    import AOS from 'aos'
    import 'aos/dist/aos.css'

    const props = defineProps({
        shop: Object,
        products: Array,
        is_followed: Boolean,
    })

    const shop = ref(props.shop || {})
    const products = ref(props.products || [])
    const activeTab = ref("products")
    const activeFilter = ref("all")
    const localIsFollowed = ref(props.is_followed)
    const localFollowerCount = ref(props.shop?.followers_count || 0)
    const followLoading = ref(false)

    const { useToken } = theme
    const { token } = useToken()
    const { t } = useI18n()

    const formatDate = (date) => {
        if (!date) return "N/A";
        return new Date(date).toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
    };

    const handleToggleFollow = async () => {
        followLoading.value = true;
        try {
            const res = await axios.post(`/shops/${shop.value.id}/follow`);
            localIsFollowed.value = res.data.is_followed;
            localFollowerCount.value = res.data.follower_count;
            if (localIsFollowed.value) {
                message.success('You are now following ' + shop.value.name);
            } else {
                message.info('Unfollowed ' + shop.value.name);
            }
        } catch (err) {
            if (err.response?.status === 401) {
                message.warning('Please log in to follow shops.');
            } else {
                message.error('Operation failed.');
            }
        } finally {
            followLoading.value = false;
        }
    };

    onMounted(() => {
        AOS.init({ duration: 800, once: true });
    });
</script>

<style scoped>
    .shop-page-wrapper {
        min-height: 100vh;
        position: relative;
        padding-bottom: 40px;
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

    .page-container {
        max-width: 850px;
        margin: 0 auto;
        position: relative;
        z-index: 1;
    }

    .glass-card {
        backdrop-filter: blur(20px);
        border: 1px solid;
        border-radius: 30px;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    }

    .banner-img {
        transition: transform 0.8s ease;
    }

    .shop-banner-container:hover .banner-img {
        transform: scale(1.05);
    }

    .banner-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(to bottom, rgba(0,0,0,0.1) 0%, rgba(0,0,0,0.4) 100%);
    }

    .glass-btn {
        background: rgba(255, 255, 255, 0.2) !important;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .shop-logo-container {
        width: 100px;
        height: 100px;
        border-radius: 28px;
        border: 6px solid;
        flex-shrink: 0;
        overflow: hidden;
        background: white;
    }

    .glass-logo {
        box-shadow: 0 12px 24px rgba(0,0,0,0.15);
    }

    .shop-title {
        font-size: 28px;
        font-weight: 800;
        letter-spacing: -0.5px;
    }

    .shop-description {
        font-size: 14px;
        line-height: 1.6;
    }

    .premium-follow-btn {
        height: 50px;
        font-size: 16px;
        letter-spacing: 0.5px;
        box-shadow: 0 8px 16px rgba(255, 77, 79, 0.2);
    }

    .premium-shop-tabs :deep(.ant-tabs-tab) {
        padding: 16px 0;
        font-weight: 700;
        font-size: 15px;
        transition: all 0.3s;
    }

    .meta-icon {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
    }

    .sticky-tabs {
        position: sticky;
        top: 60px; /* Adjust based on main header height */
        z-index: 100;
        backdrop-filter: blur(20px);
        border-bottom-left-radius: 30px;
        border-bottom-right-radius: 30px;
    }

    @media (max-width: 768px) {
        .page-container {
            max-width: 100%;
            padding: 0 10px;
        }
        .shop-title {
            font-size: 22px;
        }
        .shop-logo-container {
            width: 80px;
            height: 80px;
        }
    }
</style>
