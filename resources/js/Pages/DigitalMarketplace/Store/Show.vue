<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import { 
    Button, 
    Typography, 
    Card, 
    Tag, 
    Divider,
    Avatar,
    Row,
    Col,
    Empty,
    Breadcrumb
} from 'ant-design-vue';
import { 
    ShopOutlined, 
    SafetyCertificateOutlined,
    GlobalOutlined,
    PlayCircleOutlined,
    PictureOutlined,
    DollarCircleOutlined,
    ClockCircleOutlined,
    UserOutlined,
    ArrowLeftOutlined,
    EditOutlined,
    DeleteOutlined,
    SafetyCertificateFilled,
    CustomerServiceOutlined
} from '@ant-design/icons-vue';
import { ref, computed } from 'vue';

const { Title, Text, Paragraph } = Typography;

const props = defineProps({
    store: Object,
    storeCategories: Array
});

const activeCategory = ref('all');

const filteredProducts = computed(() => {
    if (activeCategory.value === 'all') return props.store.products;
    return props.store.products.filter(p => p.category === activeCategory.value);
});

const formatPrice = (price) => {
    return parseFloat(price).toFixed(2);
};
</script>

<template>
    <AuthenticatedLayout :header-title="store.name">
        <PageHeader :title="store.name" @back="$inertia.visit(route('digital-marketplace.index'))">
            <template #subTitle>{{ store.products?.length || 0 }} Products published by this seller</template>
            <template #extra>
                <div class="d-flex gap-2">
                    <Button ghost type="primary" class="rounded-pill px-4 h-auto py-2 fw-bold">
                        Follow Store
                    </Button>
                    <Button type="primary" class="rounded-pill px-4 h-auto py-2 fw-bold shadow-lg" :style="{ backgroundColor: store.brand_color, borderColor: store.brand_color }">
                        Contact Seller
                    </Button>
                </div>
            </template>
        </PageHeader>

        <div class="store-public-wrapper">
            <!-- Banner Section -->
            <div class="store-banner-header shadow-sm" :style="{ backgroundColor: store.brand_color || '#4f46e5' }">
                <img v-if="store.banner_url" :src="store.banner_url" class="banner-image" />
                <div class="banner-gradient"></div>
            </div>

            <!-- Profile Info Section -->
            <div class="container position-relative">
                <div class="store-profile-overlay px-4">
                    <div class="row align-items-end g-4">
                        <div class="col-auto">
                            <div class="profile-logo-container shadow-xl">
                                <img :src="store.logo_url || '/placeholder-store.png'" class="profile-logo" />
                                <div v-if="store.is_official" class="official-verify-badge">
                                    <SafetyCertificateOutlined />
                                </div>
                            </div>
                        </div>
                        <div class="col pb-3">
                            <Title :level="1" class="text-white m-0 fw-bold">{{ store.name }}</Title>
                            <div class="d-flex align-items-center gap-3 mt-2">
                                <Tag :color="store.brand_color" class="rounded-pill px-3 border-0">Official Store</Tag>
                                <Text class="text-white op-7"><ShopOutlined /> {{ store.products?.length || 0 }} Products Published</Text>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="container py-5 mt-5">
                <div class="row g-5">
                    <!-- Left Sidebar: About -->
                    <div class="col-12 col-lg-4">
                        <Card class="border-0 shadow-sm rounded-4 sticky-top" style="top: 2rem;">
                            <Title :level="4" class="fw-bold mb-4">About the Seller</Title>
                            <Paragraph class="text-muted line-height-relaxed">
                                {{ store.description || 'No description provided by the seller.' }}
                            </Paragraph>
                            
                            <Divider class="my-4" />
                            
                            <div class="seller-meta-list d-grid gap-3">
                                <div class="meta-item d-flex align-items-center gap-3">
                                    <div class="meta-icon" :style="{ color: store.brand_color }"><ClockCircleOutlined /></div>
                                    <div>
                                        <Text strong class="d-block">Joined Marketplace</Text>
                                        <Text type="secondary" class="small">{{ new Date(store.created_at).toLocaleDateString() }}</Text>
                                    </div>
                                </div>
                                <div class="meta-item d-flex align-items-center gap-3">
                                    <div class="meta-icon" :style="{ color: store.brand_color }"><UserOutlined /></div>
                                    <div>
                                        <Text strong class="d-block">Seller Name</Text>
                                        <Text type="secondary" class="small">{{ store.user.name }}</Text>
                                    </div>
                                </div>
                            </div>
                        </Card>
                    </div>

                    <!-- Right Main: Products -->
                    <div class="col-12 col-lg-8">
                        <!-- Category Filter Bar -->
                        <div class="store-category-bar mb-5 d-flex gap-2 overflow-auto no-scrollbar pb-2">
                            <Button 
                                :type="activeCategory === 'all' ? 'primary' : 'default'" 
                                class="rounded-pill px-4 h-auto py-2 fw-bold"
                                :style="activeCategory === 'all' ? { backgroundColor: store.brand_color, borderColor: store.brand_color } : {}"
                                @click="activeCategory = 'all'"
                            >
                                All Items
                            </Button>
                            <Button 
                                v-for="cat in storeCategories" 
                                :key="cat"
                                :type="activeCategory === cat ? 'primary' : 'default'"
                                class="rounded-pill px-4 h-auto py-2 fw-bold"
                                :style="activeCategory === cat ? { backgroundColor: store.brand_color, borderColor: store.brand_color } : {}"
                                @click="activeCategory = cat"
                            >
                                {{ cat }}
                            </Button>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <Title :level="3" class="m-0 fw-bold">{{ activeCategory === 'all' ? 'All Products' : activeCategory }}</Title>
                            <div class="text-muted small">{{ filteredProducts.length }} results</div>
                        </div>

                        <Row v-if="filteredProducts.length > 0" :gutter="[24, 24]">
                            <Col v-for="product in filteredProducts" :key="product.id" :xs="24" :sm="12">
                                <!-- Specialized Card Designs -->
                                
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

                                <!-- Standard Card for others -->
                                <Link v-else :href="route('digital-marketplace.show', product)">
                                    <Card hoverable class="product-card border-0 shadow-sm overflow-hidden rounded-4 h-100">
                                        <template #cover>
                                            <div class="product-thumb-wrapper">
                                                <img :alt="product.title" :src="product.thumbnail || '/placeholder-thumb.png'" class="product-thumb" />
                                                <div class="type-badge">{{ product.type }}</div>
                                            </div>
                                        </template>
                                        <div class="p-1">
                                            <Title :level="5" class="mb-1 text-truncate">{{ product.title }}</Title>
                                            <div class="d-flex justify-content-between align-items-center mt-3">
                                                <div class="price-box">
                                                    <Text v-if="product.is_free" strong type="success" class="fs-5">FREE</Text>
                                                    <Text v-else strong class="fs-5 text-primary">${{ formatPrice(product.price) }}</Text>
                                                </div>
                                                <Button type="text" shape="circle" icon="EyeOutlined" />
                                            </div>
                                        </div>
                                    </Card>
                                </Link>
                            </Col>
                        </Row>

                        <div v-else class="text-center py-5">
                            <Empty description="No products found in this category." />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.store-banner-header {
    height: 350px;
    position: relative;
    overflow: hidden;
    background-color: #4f46e5;
}

.banner-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.banner-gradient {
    position: absolute;
    inset: 0;
    background: linear-gradient(to bottom, rgba(0,0,0,0.1) 0%, rgba(0,0,0,0.7) 100%);
}

.store-profile-overlay {
    margin-top: -120px;
    position: relative;
    z-index: 10;
}

.profile-logo-container {
    width: 180px;
    height: 180px;
    border-radius: 2rem;
    padding: 8px;
    background: white;
    position: relative;
}

.profile-logo {
    width: 100%;
    height: 100%;
    border-radius: 1.5rem;
    object-fit: cover;
}

.official-verify-badge {
    position: absolute;
    bottom: -10px;
    right: -10px;
    width: 45px;
    height: 45px;
    background: #4f46e5;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    border: 5px solid white;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}

.product-thumb-wrapper {
    height: 180px;
    position: relative;
    overflow: hidden;
}

.product-thumb {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.product-card:hover .product-thumb {
    transform: scale(1.1);
}

.type-badge {
    position: absolute;
    top: 1rem;
    right: 1rem;
    background: rgba(0,0,0,0.6);
    color: white;
    padding: 4px 12px;
    border-radius: 6px;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    backdrop-filter: blur(4px);
}

.meta-icon {
    width: 40px;
    height: 40px;
    background: #f8fafc;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
}

/* Reusable Specialized Card Styles */
.movie-poster-card { position: relative; border-radius: 1.25rem; overflow: hidden; background: #000; }
.poster-wrapper { aspect-ratio: 2 / 3; position: relative; }
.poster-img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; }
.movie-poster-card:hover .poster-img { transform: scale(1.1); filter: brightness(0.6); }
.poster-overlay { position: absolute; inset: 0; display: flex; flex-direction: column; justify-content: center; align-items: center; opacity: 0; transition: 0.3s; background: linear-gradient(to top, rgba(0,0,0,0.9) 0%, transparent 60%); }
.movie-poster-card:hover .poster-overlay { opacity: 1; }
.play-btn { font-size: 3rem; color: white; }
.poster-details { position: absolute; bottom: 0; left: 0; right: 0; padding: 1.5rem; text-align: left; }
.poster-badges { position: absolute; top: 1rem; left: 1rem; z-index: 2; }

.image-premium-card { border-radius: 1.25rem; overflow: hidden; aspect-ratio: 16 / 10; position: relative; }
.image-wrapper { height: 100%; position: relative; }
.image-wrapper img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; }
.image-premium-card:hover img { transform: scale(1.1); }
.image-info-overlay { position: absolute; inset: 0; background: linear-gradient(to top, rgba(0,0,0,0.8) 0%, transparent 50%); display: flex; flex-direction: column; justify-content: flex-end; padding: 1.25rem; opacity: 0; transition: 0.3s; }
.image-premium-card:hover .image-info-overlay { opacity: 1; }
.res-badge { background: rgba(255,255,255,0.2); backdrop-filter: blur(4px); color: white; padding: 2px 8px; border-radius: 4px; font-size: 9px; font-weight: 800; margin-bottom: 0.5rem; width: fit-content; }

.audio-modern-card { background: white; border-radius: 1.25rem; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
.audio-art-wrapper { aspect-ratio: 1 / 1; position: relative; }
.audio-art { width: 100%; height: 100%; object-fit: cover; }
.audio-play-trigger { position: absolute; inset: 0; background: rgba(79, 70, 229, 0.4); display: flex; align-items: center; justify-content: center; font-size: 2.5rem; color: white; opacity: 0; transition: 0.3s; }
.audio-modern-card:hover .audio-play-trigger { opacity: 1; }
.waveform-deco { position: absolute; bottom: 1rem; left: 1rem; right: 1rem; height: 15px; display: flex; align-items: flex-end; gap: 2px; }
.waveform-deco span { flex: 1; background: white; opacity: 0.6; border-radius: 10px; height: 50%; }

.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

.op-7 { opacity: 0.7; }
.line-height-relaxed { line-height: 1.7; }
</style>






