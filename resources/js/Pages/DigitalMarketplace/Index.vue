<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { 
    message, 
    Button, 
    Input, 
    Typography, 
    Card, 
    Tag, 
    Row, 
    Col, 
    Empty, 
    Badge,
    Tooltip,
    Divider,
    Breadcrumb
} from 'ant-design-vue';
import { 
    SearchOutlined, 
    PlusOutlined, 
    EditOutlined, 
    DeleteOutlined, 
    EyeOutlined,
    ShoppingCartOutlined,
    AppstoreOutlined,
    PictureOutlined,
    VideoCameraOutlined,
    PlaySquareOutlined,
    CustomerServiceOutlined,
    FileProtectOutlined,
    HistoryOutlined,
    CheckCircleOutlined,
    ArrowLeftOutlined,
    KeyOutlined,
    FacebookOutlined,
    YoutubeOutlined,
    InstagramOutlined,
    CloudOutlined,
    PlayCircleOutlined,
    GlobalOutlined,
    CompassOutlined,
    GiftOutlined,
    StarOutlined,
    CodeOutlined,
    AudioOutlined,
    FileTextOutlined,
    ClockCircleOutlined,
    ThunderboltOutlined,
    TeamOutlined,
    UserOutlined,
    WindowsOutlined,
    AppleOutlined,
    AndroidOutlined,
    FileWordOutlined,
    SafetyOutlined,
    LineChartOutlined,
    ReadOutlined,
    BookOutlined,
    MobileOutlined,
    ShopOutlined,
    CloudDownloadOutlined,
    SafetyCertificateFilled
} from '@ant-design/icons-vue';
import { onMounted } from 'vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';

const { Title, Paragraph, Text } = Typography;

const props = defineProps({
    products: Array,
    dbCategories: Array
});

const activeCategory = ref('all');
const activeSubCategory = ref('all');
const activeChildCategory = ref('all');
const activePrice = ref('all'); // all, free, paid
const searchQuery = ref('');

onMounted(() => {
    const params = new URLSearchParams(window.location.search);
    const type = params.get('type');
    const sub = params.get('sub');
    const child = params.get('child');
    const price = params.get('price');
    
    if (type) activeCategory.value = type;
    if (sub) activeSubCategory.value = sub;
    if (child) activeChildCategory.value = child;
    if (price) activePrice.value = price;
});

const setCategory = (id) => {
    activeCategory.value = id;
    activeSubCategory.value = 'all';
    activeChildCategory.value = 'all';
    const url = new URL(window.location.href);
    url.searchParams.delete('sub');
    url.searchParams.delete('child');
    
    if (id === 'all') {
        url.searchParams.delete('type');
    } else {
        url.searchParams.set('type', id);
    }
    window.history.replaceState({}, '', url);
};

const setSubCategory = (sub) => {
    activeSubCategory.value = sub;
    activeChildCategory.value = 'all';
    const url = new URL(window.location.href);
    url.searchParams.delete('child');
    if (sub === 'all') {
        url.searchParams.delete('sub');
    } else {
        url.searchParams.set('sub', sub);
    }
    window.history.replaceState({}, '', url);
};

const setChildCategory = (child) => {
    activeChildCategory.value = child;
    const url = new URL(window.location.href);
    if (child === 'all') {
        url.searchParams.delete('child');
    } else {
        url.searchParams.set('child', child);
    }
    window.history.replaceState({}, '', url);
};

const setPriceFilter = (price) => {
    activePrice.value = price;
    const url = new URL(window.location.href);
    if (price === 'all') {
        url.searchParams.delete('price');
    } else {
        url.searchParams.set('price', price);
    }
    window.history.replaceState({}, '', url);
};

const categories = [
    { id: 'all', name: 'All', icon: AppstoreOutlined },
    { id: 'image', name: 'Images', icon: PictureOutlined },
    { id: 'video', name: 'Videos', icon: VideoCameraOutlined },
    { id: 'series', name: 'Courses', icon: PlaySquareOutlined },
    { id: 'audio', name: 'Audio', icon: CustomerServiceOutlined },
    { id: 'file', name: 'Files', icon: FileProtectOutlined },
    { id: 'account_pro', name: 'Accounts', icon: KeyOutlined },
];

const currentSubCategories = computed(() => {
    return props.dbCategories.filter(cat => cat.parent_type === activeCategory.value);
});

const currentChildCategories = computed(() => {
    const parent = props.dbCategories.find(cat => cat.name === activeSubCategory.value && cat.parent_type === activeCategory.value);
    return parent?.children || [];
});

const filteredProducts = computed(() => {
    let filtered = props.products.filter(p => p.slug);
    
    if (activeCategory.value !== 'all') {
        filtered = filtered.filter(p => p.type === activeCategory.value);
    }

    if (activeSubCategory.value !== 'all') {
        // Find if the product belongs to this sub-category OR its children
        filtered = filtered.filter(p => p.category === activeSubCategory.value || 
            (currentChildCategories.value.some(child => child.name === p.category))
        );
    }

    if (activeChildCategory.value !== 'all') {
        filtered = filtered.filter(p => p.category === activeChildCategory.value);
    }

    if (activePrice.value !== 'all') {
        const isFree = activePrice.value === 'free';
        filtered = filtered.filter(p => {
            const val = Number(p.is_free);
            return isFree ? (val === 1) : (val === 0);
        });
    }
    
    if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase();
        filtered = filtered.filter(p => 
            p.title.toLowerCase().includes(query) || 
            (p.user?.name && p.user.name.toLowerCase().includes(query))
        );
    }
    
    return filtered;
});

const deleteProduct = (id) => {
    router.delete(route('digital-marketplace.destroy', id), {
        onBefore: () => confirm('Are you sure you want to delete this product?'),
        onSuccess: () => message.success('Product removed successfully')
    });
};

const getCategoryIcon = (type) => {
    const cat = categories.find(c => c.id === type);
    return cat ? cat.icon : AppstoreOutlined;
};

const getProBrandColor = (category) => {
    const colors = {
        'Netflix': '#E50914',
        'Canva': '#00C4CC',
        'ChatGPT': '#10a37f',
        'YouTube': '#FF0000',
        'Disney+': '#006E99',
        'Spotify': '#1DB954',
        'Microsoft': '#00A4EF',
        'Adobe': '#FF0000',
        'CapCut': '#000000',
        'Grammarly': '#15C39A'
    };
    return colors[category] || '#4f46e5';
};
</script>

<template>
    <AuthenticatedLayout>
        <PageHeader title="🛍️ Digital Marketplace">
            <template #subTitle>Premium Digital Content & Assets</template>
            <template #extra>
                <div class="d-flex align-items-center gap-2">
                    <Tooltip title="My Store Management">
                        <Button 
                            class="rounded-pill border-primary text-primary px-4 d-flex align-items-center gap-2"
                            @click="$inertia.visit(route('digital-marketplace.store.mine'))"
                        >
                            <ShopOutlined /> My Store
                        </Button>
                    </Tooltip>
                    <Link :href="route('digital-marketplace.create')">
                        <BtnCreate size="large">Create Product</BtnCreate>
                    </Link>
                </div>
            </template>
        </PageHeader>

        <div class="marketplace-wrapper">
            <!-- Hero Header -->
            <div class="hero-header">
                <div class="container h-100">
                    <div class="row h-100 align-items-center">
                        <div class="col-lg-7 text-white py-5">
                            <Badge status="processing" text="Premium Digital Content" class="mb-3 premium-badge" />
                            <Title :level="1" class="hero-title text-white">Unlock Your Digital Potential</Title>
                            <Paragraph class="hero-subtitle text-white-50">
                                Discover thousands of high-quality digital assets, series, and resources created by experts around the globe.
                            </Paragraph>
                            
                            <div class="hero-search-box mt-4">
                                <Input 
                                    v-model:value="searchQuery"
                                    placeholder="Search for courses, images, videos..."
                                    size="large"
                                    class="modern-search-input"
                                >
                                    <template #prefix>
                                        <SearchOutlined class="text-muted" />
                                    </template>
                                    <template #suffix>
                                        <Button type="primary" class="rounded-3 shadow-sm px-4">Search</Button>
                                    </template>
                                </Input>
                            </div>

                            <div class="hero-stats mt-5 d-flex gap-4">
                                <div class="stat-item">
                                    <Title :level="4" class="m-0 text-white">5k+</Title>
                                    <Text class="text-white-50 small">Premium Products</Text>
                                </div>
                                <Divider type="vertical" class="bg-white-50 h-auto" />
                                <div class="stat-item">
                                    <Title :level="4" class="m-0 text-white">12k+</Title>
                                    <Text class="text-white-50 small">Happy Creators</Text>
                                </div>
                                <Divider type="vertical" class="bg-white-50 h-auto" />
                                <div class="stat-item">
                                    <Title :level="4" class="m-0 text-white">50k+</Title>
                                    <Text class="text-white-50 small">Monthly Sales</Text>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-5 d-none d-lg-flex justify-content-center">
                            <div class="hero-visual-card">
                                <div class="floating-icon icon-1"><VideoCameraOutlined /></div>
                                <div class="floating-icon icon-2"><PlaySquareOutlined /></div>
                                <div class="floating-icon icon-3"><ShoppingCartOutlined /></div>
                                <div class="hero-card-inner shadow-2xl">
                                    <img src="https://img.freepik.com/free-vector/gradient-liquid-abstract-background_23-2148883544.jpg" alt="hero" class="hero-img">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Navigation & Actions -->
            <div class="sticky-top category-nav-bar shadow-sm">
                <div class="container">
                    <div class="d-flex flex-wrap justify-content-between align-items-center py-3 gap-3">
                        <div class="category-tabs d-flex gap-2">
                            <Button 
                                v-for="cat in categories" 
                                :key="cat.id"
                                :type="activeCategory === cat.id ? 'primary' : 'text'"
                                :class="['category-pill', { active: activeCategory === cat.id }]"
                                @click="setCategory(cat.id)"
                            >
                                <template #icon><component :is="cat.icon" /></template>
                                {{ cat.name }}
                            </Button>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <Text strong class="small text-muted me-2">PRICE:</Text>
                            <Button.Group>
                                <Button :type="activePrice === 'all' ? 'primary' : 'default'" @click="setPriceFilter('all')">All</Button>
                                <Button :type="activePrice === 'free' ? 'primary' : 'default'" @click="setPriceFilter('free')">Free</Button>
                                <Button :type="activePrice === 'paid' ? 'primary' : 'default'" @click="setPriceFilter('paid')">Paid</Button>
                            </Button.Group>
                        </div>
                        
                        <div class="action-buttons d-flex gap-2">
                            <Tooltip title="View My Purchases">
                                <Link :href="route('digital-marketplace.my-orders')">
                                    <Button shape="circle" size="large"><HistoryOutlined /></Button>
                                </Link>
                            </Tooltip>
                            <Tooltip title="My Subscriptions">
                                <Link :href="route('digital-marketplace.my-subscriptions')">
                                    <Button shape="circle" size="large"><CheckCircleOutlined /></Button>
                                </Link>
                            </Tooltip>
                        </div>
                    </div>

                    <!-- Sub-Category Menu -->
                    <div v-if="currentSubCategories.length > 0" class="sub-category-bar pb-3 animate__animated animate__fadeInDown">
                        <Divider class="mt-0 mb-3" />
                        <div class="d-flex align-items-center gap-3 overflow-auto no-scrollbar">
                            <Text strong class="small text-uppercase text-muted text-nowrap">Refine:</Text>
                            <div class="d-flex gap-2">
                                <Button 
                                    size="small"
                                    :type="activeSubCategory === 'all' ? 'primary' : 'dashed'"
                                    class="rounded-pill"
                                    @click="setSubCategory('all')"
                                >
                                    All {{ activeCategory }}
                                </Button>
                                <Button 
                                    v-for="sub in currentSubCategories" 
                                    :key="sub.id"
                                    size="small"
                                    :type="activeSubCategory === sub.name ? 'primary' : 'text'"
                                    class="rounded-pill border-0 px-3 d-flex align-items-center gap-1"
                                    :class="{ 'sub-pill-active': activeSubCategory === sub.name, 'bg-light': activeSubCategory !== sub.name }"
                                    :style="activeSubCategory === sub.name ? { backgroundColor: sub.color, borderColor: sub.color } : { color: sub.color }"
                                    @click="setSubCategory(sub.name)"
                                >
                                    <img v-if="sub.logo_url" :src="sub.logo_url" width="16" height="16" class="rounded-circle" />
                                    <component v-else-if="sub.icon" :is="sub.icon" class="small" />
                                    {{ sub.name }}
                                </Button>
                            </div>
                        </div>
                    </div>

                    <!-- Child Category Menu (3rd Level) -->
                    <div v-if="currentChildCategories.length > 0" class="child-category-bar pb-3 animate__animated animate__fadeInUp">
                        <div class="d-flex align-items-center gap-3 overflow-auto no-scrollbar ps-4 border-start border-3 border-primary">
                            <Text strong class="small text-uppercase text-muted text-nowrap">Topics:</Text>
                            <div class="d-flex gap-2">
                                <Button 
                                    size="small"
                                    :type="activeChildCategory === 'all' ? 'primary' : 'dashed'"
                                    class="rounded-pill"
                                    @click="setChildCategory('all')"
                                >
                                    All {{ activeSubCategory }}
                                </Button>
                                <Button 
                                    v-for="child in currentChildCategories" 
                                    :key="child.id"
                                    size="small"
                                    :type="activeChildCategory === child.name ? 'primary' : 'text'"
                                    class="rounded-pill border-0 px-3 d-flex align-items-center gap-1"
                                    :class="{ 'sub-pill-active': activeChildCategory === child.name, 'bg-light': activeChildCategory !== child.name }"
                                    :style="activeChildCategory === child.name ? { backgroundColor: child.color, borderColor: child.color } : { color: child.color }"
                                    @click="setChildCategory(child.name)"
                                >
                                    <img v-if="child.logo_url" :src="child.logo_url" width="14" height="14" class="rounded-circle" />
                                    <component v-else-if="child.icon" :is="child.icon" class="small" />
                                    {{ child.name }}
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="container py-5">
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="d-flex align-items-center gap-2">
                            <Title :level="3" class="m-0 fw-bold">Trending Content</Title>
                            <Tag color="purple" class="rounded-pill">{{ filteredProducts.length }} results</Tag>
                        </div>
                    </div>
                </div>

                <div class="row g-4" v-if="filteredProducts.length > 0">
                    <div class="col-12 col-md-6 col-lg-4 col-xl-3" v-for="product in filteredProducts" :key="product.id">
                        <!-- Movie Card Style -->
                        <div v-if="product.type === 'video' && product.category === 'Movie'" class="movie-poster-card animate__animated animate__fadeIn">
                            <Link :href="route('digital-marketplace.show', product)">
                                <div class="poster-wrapper">
                                    <img :src="product.thumbnail || '/placeholder-thumb.png'" :alt="product.title" class="poster-img">
                                    <div class="poster-overlay">
                                        <div class="play-btn">
                                            <PlayCircleOutlined />
                                        </div>
                                        <div class="poster-details">
                                            <Title :level="5" class="text-white m-0 text-truncate">{{ product.title }}</Title>
                                            <Text class="text-white-50 small">{{ product.child_category || 'Movie' }}</Text>
                                        </div>
                                    </div>
                                    <div class="poster-badges">
                                        <Tag v-if="product.is_free" color="success" class="rounded-pill border-0 m-0 fw-bold">FREE</Tag>
                                        <Tag v-else color="blue" class="rounded-pill border-0 m-0 fw-bold">${{ product.price }}</Tag>
                                    </div>
                                </div>
                            </Link>
                            <div v-if="$page.props.auth.user.id === product.user_id || $page.props.auth.user.roles?.includes('Admin')" class="poster-admin-actions">
                                <Link :href="route('digital-marketplace.edit', product)">
                                    <Button size="small" shape="circle" class="glass-btn"><EditOutlined /></Button>
                                </Link>
                                <Button size="small" danger shape="circle" class="glass-btn" @click="deleteProduct(product)"><DeleteOutlined /></Button>
                            </div>
                        </div>

                        <!-- Image Card Style -->
                        <div v-else-if="product.type === 'image'" class="image-premium-card animate__animated animate__fadeIn">
                            <Link :href="route('digital-marketplace.show', product)">
                                <div class="image-wrapper">
                                    <img :src="product.thumbnail || '/placeholder-thumb.png'" :alt="product.title">
                                    <div class="image-info-overlay">
                                        <div class="d-flex justify-content-between align-items-end w-full">
                                            <div class="flex-grow-1 overflow-hidden">
                                                <div class="res-badge">4K ULTRA HD</div>
                                                <Title :level="5" class="text-white m-0 text-truncate">{{ product.title }}</Title>
                                            </div>
                                            <div class="image-price-badge">
                                                <Tag v-if="product.is_free" color="success" class="rounded-pill border-0 m-0 fw-bold">FREE</Tag>
                                                <Tag v-else color="blue" class="rounded-pill border-0 m-0 fw-bold">${{ product.price }}</Tag>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </Link>
                        </div>

                        <!-- Audio/Music Card Style -->
                        <div v-else-if="product.type === 'audio'" class="audio-modern-card animate__animated animate__fadeIn">
                            <Link :href="route('digital-marketplace.show', product)">
                                <div class="audio-art-wrapper">
                                    <img :src="product.thumbnail || '/music-placeholder.png'" class="audio-art">
                                    <div class="audio-play-trigger">
                                        <CustomerServiceOutlined />
                                    </div>
                                    <div class="waveform-deco">
                                        <span></span><span></span><span></span><span></span>
                                    </div>
                                </div>
                                <div class="audio-meta p-3">
                                    <Text strong class="d-block text-truncate m-0">{{ product.title }}</Text>
                                    <Text type="secondary" class="small">Studio Quality • MP3/WAV</Text>
                                    <div class="mt-2 d-flex justify-content-between align-items-center">
                                        <Text strong class="text-primary">${{ product.price }}</Text>
                                        <Tag color="blue" class="border-0 rounded-pill m-0">Audio</Tag>
                                    </div>
                                </div>
                            </Link>
                        </div>

                        <!-- PRO Account Card Style -->
                        <div v-else-if="product.type === 'account_pro'" class="account-pro-card animate__animated animate__fadeIn"  :style="{ background: `linear-gradient(135deg, ${getProBrandColor(product.category)} 0%, #000000 100%)` }">
                            <div class="pro-gradient-bg"></div>
                            <Link :href="route('digital-marketplace.show', product)">
                                <div class="pro-card-content p-4">
                                    <div class="d-flex justify-content-between align-items-start mb-4">
                                        <div class="pro-icon-box" :style="{ backgroundColor: getProBrandColor(product.category) }">
                                            <img :src="product.thumbnail || '/pro-icon.png'" class="pro-thumb">
                                        </div>
                                        <Tag color="gold" class="pro-badge m-0">PREMIUM</Tag>
                                    </div>
                                    <Title :level="4" class="pro-title text-white mb-2">{{ product.title }}</Title>
                                    <div class="pro-features mb-4">
                                        <div class="feature-row text-white-50 small mb-1">
                                            <SafetyCertificateFilled class="me-2 text-warning" /> High-Speed Access
                                        </div>
                                        <div class="feature-row text-white-50 small">
                                            <SafetyCertificateFilled class="me-2 text-warning" /> {{ product.child_category || 'Full Support' }}
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-auto">
                                        <div class="pro-price">
                                            <span class="curr text-white">$</span>
                                            <span class="val text-white">{{ product.price }}</span>
                                        </div>
                                        <Button ghost type="primary" class="rounded-pill border-white-50 text-white">Get Pro</Button>
                                    </div>
                                </div>
                            </Link>
                        </div>

                        <!-- Standard Product Card -->
                        <Card v-else class="modern-product-card border-0 shadow-sm overflow-hidden" hoverable>
                            <template #cover>
                                <div class="product-image-wrapper">
                                    <img :src="product.thumbnail || '/placeholder-thumb.png'" :alt="product.title" class="product-image">
                                    <div class="type-badge d-flex flex-column gap-1 align-items-end">
                                        <Tag class="glass-tag">{{ product.type }}</Tag>
                                        <Tag v-if="product.category" color="blue" class="category-tag">{{ product.category }}</Tag>
                                    </div>
                                    <div class="card-overlay">
                                        <div class="overlay-actions d-flex gap-2">
                                            <Link :href="route('digital-marketplace.show', product)">
                                                <Button type="primary" shape="circle" size="large"><EyeOutlined /></Button>
                                            </Link>
                                            <div v-if="$page.props.auth.user.id === product.user_id || $page.props.auth.user.roles?.includes('Admin')" class="d-flex gap-2">
                                                <Link :href="route('digital-marketplace.edit', product)">
                                                    <Button shape="circle" size="large" class="bg-white"><EditOutlined /></Button>
                                                </Link>
                                                <Button danger shape="circle" size="large" class="bg-white" @click="deleteProduct(product)"><DeleteOutlined /></Button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                            
                            <Card.Meta>
                                <template #title>
                                    <Title :level="5" class="product-title-text mb-1">{{ product.title }}</Title>
                                </template>
                                <template #description>
                                    <div class="d-flex align-items-center gap-2">
                                        <Text type="secondary" class="small">by {{ product.user?.name || 'Creator' }}</Text>
                                    </div>
                                </template>
                            </Card.Meta>

                            <div class="card-footer-content mt-4 d-flex justify-content-between align-items-center">
                                <div class="price-box">
                                    <Text class="price-label">Price</Text>
                                    <div class="price-val">
                                        <Text v-if="!product.is_free" class="curr">$</Text>
                                        <Text strong class="val">{{ product.is_free ? 'FREE' : product.price }}</Text>
                                    </div>
                                </div>
                                <Link :href="route('digital-marketplace.show', product)">
                                    <Button type="text" class="buy-now-link p-0">
                                        View Details <ArrowLeftOutlined style="transform: rotate(180deg)" />
                                    </Button>
                                </Link>
                            </div>
                        </Card>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="py-5 text-center">
                    <Empty 
                        image="https://gw.alipayobjects.com/zos/antfincdn/ZHrcdLPrvN/empty.svg"
                        :image-style="{ height: '200px' }"
                    >
                        <template #description>
                            <span class="text-muted fs-5">No products found in this category</span>
                        </template>
                        <Button type="primary" size="large" class="rounded-pill" @click="setCategory('all'); searchQuery = ''">
                            Clear Filters
                        </Button>
                    </Empty>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.marketplace-wrapper {
    background-color: var(--ant-color-bg-layout);
    min-height: 100vh;
}

/* Hero Header */
.hero-header {
    background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
    min-height: 500px;
    position: relative;
    overflow: hidden;
}

.hero-header::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 50%;
    height: 100%;
    background: radial-gradient(circle at 70% 30%, rgba(79, 70, 229, 0.15) 0%, transparent 70%);
}

.hero-title {
    font-size: 4rem;
    font-weight: 900;
    line-height: 1.1;
    letter-spacing: -2px;
}

.hero-subtitle {
    font-size: 1.25rem;
    max-width: 550px;
}

.modern-search-input {
    border: none !important;
    padding: 0.75rem !important;
    border-radius: 1.25rem !important;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2) !important;
}

.premium-badge :deep(.ant-badge-status-text) {
    color: #818cf8 !important;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    font-size: 0.75rem;
}

/* Hero Visuals */
.hero-visual-card {
    position: relative;
    width: 380px;
    height: 480px;
}

.hero-card-inner {
    width: 100%;
    height: 100%;
    border-radius: 2.5rem;
    overflow: hidden;
    transform: rotate(3deg);
    transition: transform 0.5s ease;
}

.hero-card-inner:hover {
    transform: rotate(0deg) scale(1.02);
}

.hero-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.floating-icon {
    position: absolute;
    width: 60px;
    height: 60px;
    background: white;
    border-radius: 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: #4f46e5;
    box-shadow: 0 20px 40px rgba(0,0,0,0.2);
    z-index: 5;
    animation: floating 3s infinite ease-in-out;
}

.icon-1 { top: 10%; left: -15%; animation-delay: 0s; }
.icon-2 { bottom: 20%; right: -15%; animation-delay: 1s; }
.icon-3 { top: 40%; right: -20%; animation-delay: 2s; }

@keyframes floating {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-15px); }
}

/* Category Nav */
.category-nav-bar {
    background: var(--ant-color-bg-container);
    backdrop-filter: blur(10px);
    z-index: 100;
    border-bottom: 1px solid var(--ant-color-border-secondary);
}

.category-pill {
    border-radius: 100px !important;
    padding: 0 1.5rem !important;
    font-weight: 600 !important;
    height: 40px !important;
}

.category-pill.active {
    box-shadow: 0 4px 12px rgba(79, 70, 229, 0.2) !important;
}

/* Product Card */
.modern-product-card {
    border-radius: 1.5rem !important;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
}

.modern-product-card:hover {
    transform: translateY(-8px);
}

.product-image-wrapper {
    height: 200px;
    position: relative;
    overflow: hidden;
}

.product-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.modern-product-card:hover .product-image {
    transform: scale(1.1);
}

.type-badge {
    position: absolute;
    top: 1rem;
    right: 1rem;
    z-index: 2;
}

.glass-tag {
    background: var(--ant-color-bg-container) !important;
    backdrop-filter: blur(4px) !important;
    border: none !important;
    border-radius: 100px !important;
    color: var(--ant-color-text) !important;
    font-weight: 700 !important;
    text-transform: uppercase;
    font-size: 10px !important;
    padding: 2px 10px !important;
}

.card-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0, 0, 0, 0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s;
}

.modern-product-card:hover .card-overlay {
    opacity: 1;
}

.product-title-text {
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* Card Footer */
.price-label {
    font-size: 0.75rem;
    color: var(--ant-color-text-secondary);
    text-transform: uppercase;
    font-weight: 700;
    display: block;
}

.price-val {
    display: flex;
    align-items: flex-start;
    line-height: 1;
}

.curr { font-size: 1rem; font-weight: 800; color: var(--ant-color-text); margin-right: 2px; }
.val { font-size: 1.75rem; font-weight: 900; color: var(--ant-color-text); }

.buy-now-link {
    font-weight: 700 !important;
    color: #4f46e5 !important;
}

.buy-now-link:hover {
    color: #3730a3 !important;
}

.no-scrollbar::-webkit-scrollbar {
    display: none;
}
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}

.sub-pill-active {
    box-shadow: 0 4px 10px rgba(79, 70, 229, 0.15) !important;
}

.sub-category-bar {
    animation-duration: 0.4s;
}

/* Movie Poster Card Style */
.movie-poster-card {
    position: relative;
    border-radius: 1.25rem;
    overflow: hidden;
    cursor: pointer;
    background: #000;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.movie-poster-card:hover {
    transform: scale(1.05);
    box-shadow: 0 20px 40px rgba(0,0,0,0.4);
    z-index: 10;
}

.poster-wrapper {
    aspect-ratio: 2 / 3;
    position: relative;
    overflow: hidden;
}

.poster-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.6s ease;
}

.movie-poster-card:hover .poster-img {
    transform: scale(1.1);
    filter: brightness(0.6);
}

.poster-overlay {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    opacity: 0;
    transition: all 0.3s ease;
    background: linear-gradient(to top, rgba(0,0,0,0.9) 0%, transparent 60%);
}

.movie-poster-card:hover .poster-overlay {
    opacity: 1;
}

.play-btn {
    font-size: 3.5rem;
    color: white;
    transition: transform 0.3s;
}

.play-btn:hover {
    transform: scale(1.2);
}

.poster-details {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 1.5rem;
    text-align: left;
    transform: translateY(20px);
    transition: transform 0.3s;
    z-index: 5;
}

.poster-details h5, 
.poster-details .ant-typography { 
    color: white !important; 
    margin: 0;
}

.movie-poster-card:hover .poster-details {
    transform: translateY(0);
}

.poster-badges {
    position: absolute;
    top: 1rem;
    left: 1rem;
    z-index: 2;
}

.poster-admin-actions {
    position: absolute;
    top: 1rem;
    right: 1rem;
    display: flex;
    gap: 0.5rem;
    z-index: 3;
    opacity: 0;
    transition: 0.3s;
}

.movie-poster-card:hover .poster-admin-actions {
    opacity: 1;
}

.glass-btn {
    background: rgba(255,255,255,0.2) !important;
    backdrop-filter: blur(8px) !important;
    border: 1px solid rgba(255,255,255,0.3) !important;
    color: white !important;
}

/* Image Premium Card */
.image-premium-card {
    border-radius: 1.5rem;
    overflow: hidden;
    aspect-ratio: 16 / 10;
    position: relative;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
}

.image-wrapper { height: 100%; width: 100%; position: relative; }
.image-wrapper img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s; }
.image-premium-card:hover img { transform: scale(1.1); }

.image-info-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(to top, rgba(0,0,0,0.8) 0%, transparent 50%);
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding: 1.5rem;
    opacity: 0.8;
    transition: opacity 0.3s;
}

.image-info-overlay h5 { color: white !important; }
.image-premium-card:hover .image-info-overlay { opacity: 1; }

.image-price-badge {
    transform: translateY(10px);
    transition: transform 0.3s;
}

.image-premium-card:hover .image-price-badge {
    transform: translateY(0);
}

.res-badge {
    background: rgba(255,255,255,0.2);
    backdrop-filter: blur(4px);
    color: white;
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 9px;
    font-weight: 800;
    width: fit-content;
    margin-bottom: 0.5rem;
}

/* Audio Modern Card */
.audio-modern-card {
    background: var(--ant-color-bg-container);
    border-radius: 1.5rem;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
}

.audio-art-wrapper {
    aspect-ratio: 1 / 1;
    position: relative;
    background: var(--ant-color-bg-layout);
}

.audio-art { width: 100%; height: 100%; object-fit: cover; }

.audio-play-trigger {
    position: absolute;
    inset: 0;
    background: rgba(79, 70, 229, 0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 3rem;
    color: white;
    opacity: 0;
    transition: 0.3s;
}

.audio-modern-card:hover .audio-play-trigger { opacity: 1; }

.waveform-deco {
    position: absolute;
    bottom: 1rem;
    left: 1rem;
    right: 1rem;
    height: 20px;
    display: flex;
    align-items: flex-end;
    gap: 3px;
}

.waveform-deco span {
    flex: 1;
    background: white;
    opacity: 0.6;
    border-radius: 10px;
}
.waveform-deco span:nth-child(1) { height: 40%; }
.waveform-deco span:nth-child(2) { height: 80%; }
.waveform-deco span:nth-child(3) { height: 60%; }
.waveform-deco span:nth-child(4) { height: 100%; }

/* Account PRO Card */
.account-pro-card {
    border-radius: 1.5rem;
    overflow: hidden;
    background: #0f172a;
    position: relative;
    height: 100%;
    min-height: 260px;
    display: flex;
    flex-direction: column;
}

.pro-gradient-bg {
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(99, 102, 241, 0.15) 0%, transparent 70%);
}

.pro-icon-box {
    width: 50px;
    height: 50px;
    background: rgba(255,255,255,0.1);
    border-radius: 12px;
    padding: 10px;
}

.pro-thumb { width: 100%; height: 100%; object-fit: contain; }
.pro-badge { font-weight: 800; border: none !important; }
.pro-title { display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden; color: white !important; }
.pro-price .val { color: white !important; font-weight: 800; font-size: 1.5rem; }
.pro-price .curr { color: rgba(255,255,255,0.6) !important; font-size: 1rem; }

.account-pro-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.3);
}

@media (max-width: 991px) {
    .hero-title { font-size: 2.5rem; }
    .hero-header { text-align: center; }
    .hero-subtitle { margin: 0 auto; }
    .hero-search-box { max-width: 500px; margin: 2rem auto; }
    .hero-stats { justify-content: center; }
}
</style>






