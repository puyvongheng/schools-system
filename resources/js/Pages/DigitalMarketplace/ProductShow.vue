<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import { 
    Button, 
    Typography, 
    Breadcrumb, 
    Tag, 
    Card, 
    Alert, 
    Divider,
    message 
} from 'ant-design-vue';
import { 
    PlayCircleOutlined, 
    LockOutlined, 
    CheckCircleFilled,
    UserOutlined,
    ClockCircleOutlined,
    DollarCircleOutlined,
    ArrowLeftOutlined,
    ForwardOutlined,
    BackwardOutlined,
    ShopOutlined,
    SafetyCertificateOutlined,
    DownloadOutlined,
    CrownOutlined,
    SafetyCertificateFilled,
    CloudDownloadOutlined,
    CustomerServiceOutlined
} from '@ant-design/icons-vue';

import { ref, computed, onMounted, watch } from 'vue';

const { Title, Paragraph, Text } = Typography;

const props = defineProps({
    product: Object,
    hasAccess: Boolean,
    relatedProducts: Array,
    userAsset: Object
});

const form = useForm({});
const currentQuality = ref('HD');
const activeEpisode = ref(null);

const videoRef = ref(null);
const videoDimensions = ref({ width: 16, height: 9 });
const showSeekAura = ref(null);
let auraTimer = null;

const handleMetadata = (e) => {
    videoDimensions.value = {
        width: e.target.videoWidth,
        height: e.target.videoHeight
    };
};

const handleVideoClick = (e) => {
    if (!videoRef.value) return;
    
    // Get the video element's dimensions
    const rect = videoRef.value.getBoundingClientRect();
    const x = e.clientX - rect.left;
    const width = rect.width;

    if (x > width / 2) {
        videoRef.value.currentTime += 10;
        triggerAura('right');
    } else {
        videoRef.value.currentTime -= 10;
        triggerAura('left');
    }
};

const triggerAura = (direction) => {
    showSeekAura.value = direction;
    if (auraTimer) clearTimeout(auraTimer);
    auraTimer = setTimeout(() => {
        showSeekAura.value = null;
    }, 800);
};

const dynamicAspectRatio = computed(() => {
    if ((props.hasAccess || props.product.is_free || activeEpisode.value?.is_free) && currentSource.value) {
        return `${videoDimensions.value.width} / ${videoDimensions.value.height}`;
    }
    return '16 / 9';
});

const videoSources = computed(() => {
    // If we have episodes, use the active episode's video
    if (productHasEpisodes.value) {
        if (activeEpisode.value) {
            return [{
                src: activeEpisode.value.video_url,
                quality: 'HD',
                title: activeEpisode.value.title
            }];
        }
        return [];
    }
    
        return props.product.assets
            .filter(a => a.file_type === 'video' || a.file_type === 'series')
            .map(a => ({
                src: a.file_url,
                quality: 'HD'
            }));
});

const currentSource = computed(() => {
    return videoSources.value.find(s => s.quality === currentQuality.value) || videoSources.value[0];
});

const productHasEpisodes = computed(() => props.product.series?.some(s => s.episodes?.length > 0));

onMounted(() => {
    if (productHasEpisodes.value) {
        const params = new URLSearchParams(window.location.search);
        const epNum = params.get('episode');
        
        if (epNum) {
            const found = props.product.series
                .flatMap(s => s.episodes)
                .find(e => e.episode_number == epNum);
            
            if (found && (props.hasAccess || found.is_free)) {
                activeEpisode.value = found;
                return;
            }
        }

        // Fallback to first episode
        if (props.product.series?.[0]?.episodes?.[0]) {
            activeEpisode.value = props.product.series[0].episodes[0];
        }
    }
});

const playEpisode = (ep) => {
    if (props.hasAccess || ep.is_free) {
        activeEpisode.value = ep;
        
        // Update URL to preserve episode on reload
        const url = new URL(window.location.href);
        url.searchParams.set('episode', ep.episode_number);
        window.history.replaceState({}, '', url);

        videoDimensions.value = { width: 16, height: 9 };
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } else {
        message.warning('Please purchase to unlock this episode.');
    }
};

const handlePurchase = () => {
    form.post(route('digital-marketplace.purchase', props.product), {
        onSuccess: () => {
            message.success('Product added to your library!');
        },
        onError: () => {
            message.error('Something went wrong.');
        }
    });
};

const downloadFile = (url, filename) => {
    if (!url) return;
    const link = document.createElement('a');
    link.href = url;
    link.download = filename || 'download';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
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
    <AuthenticatedLayout :header-title="product.title">
        <PageHeader :title="product.title" @back="$inertia.visit(route('digital-marketplace.index'))">
            <template #subTitle>{{ product.category }} • {{ product.type }}</template>
            <template #extra>
                <div v-if="$page.props.auth.user.id === product.user_id || $page.props.auth.user.roles?.includes('Admin')" class="d-flex gap-2">
                    <Link :href="route('digital-marketplace.edit', product)">
                        <BtnEdit size="large">Edit Product</BtnEdit>
                    </Link>
                </div>
            </template>
        </PageHeader>

        <div class="product-page-wrapper">
            <div class="container py-4 py-lg-5">

                <div class="row g-4 g-lg-5">
                    <!-- Left Column: Media & Details -->
                    <div class="col-12 col-lg-8">
                        <div 
                            class="main-visual-container shadow-2xl"
                            :style="{ 
                                aspectRatio: dynamicAspectRatio, 
                                maxHeight: '80vh',
                                margin: '0 auto' 
                            }"
                        >
                            <!-- Native Video Player -->
                            <div v-if="(hasAccess || product.is_free || activeEpisode?.is_free) && currentSource" class="video-player-box">
                                <video 
                                    ref="videoRef"
                                    :key="currentSource.src" 
                                    controls 
                                    autoplay
                                    class="native-video-element w-full h-full"
                                    @loadedmetadata="handleMetadata"
                                    @click="handleVideoClick"
                                >
                                    <source :src="currentSource.src" type="video/mp4">
                                    Your browser does not support the video tag.
                                </video>
                                
                                <!-- Seek Aura Indicators -->
                                <div class="seek-aura-overlay left" :class="{ 'active': showSeekAura === 'left' }">
                                    <div class="aura-pulse">
                                        <BackwardOutlined />
                                        <span>10s</span>
                                    </div>
                                </div>
                                <div class="seek-aura-overlay right" :class="{ 'active': showSeekAura === 'right' }">
                                    <div class="aura-pulse">
                                        <ForwardOutlined />
                                        <span>10s</span>
                                    </div>
                                </div>
                                
                                <!-- Top Info Overlay -->
                                <div class="video-top-overlay" v-if="activeEpisode">
                                    <div class="d-flex align-items-center gap-2">
                                        <Tag class="ep-tag">Episode {{ activeEpisode.episode_number }}</Tag>
                                        <span class="ep-name">{{ activeEpisode.title }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Image View -->
                            <div v-else-if="(hasAccess || product.is_free) && product.type === 'image'" class="image-viewer-box">
                                <img :src="product.assets?.[0]?.file_url || product.thumbnail" class="main-visual-image" />
                                <div class="image-actions-overlay">
                                    <Button type="primary" size="large" class="rounded-pill px-4" @click="downloadFile(product.assets?.[0]?.file_url, product.title)">
                                        <template #icon><DownloadOutlined /></template>
                                        Download HD Image
                                    </Button>
                                </div>
                            </div>
                            
                            <!-- Audio Player View -->
                            <div v-else-if="(hasAccess || product.is_free) && product.type === 'audio'" class="audio-player-hero">
                                <div class="audio-hero-bg" :style="{ backgroundImage: `url(${product.thumbnail})` }"></div>
                                <div class="audio-hero-content p-5 text-center text-white">
                                    <div class="audio-artwork-lg shadow-2xl mb-4">
                                        <img :src="product.thumbnail" />
                                        <div class="play-pulse">
                                            <CustomerServiceOutlined />
                                        </div>
                                    </div>
                                    <Title :level="2" class="text-white mb-2">{{ product.title }}</Title>
                                    <Paragraph class="text-white-50 mb-5">High Quality Studio Recording • MP3/WAV</Paragraph>
                                    
                                    <div class="audio-controls-box p-4 rounded-pill glass-card-mini mx-auto" style="max-width: 500px;">
                                        <audio controls class="w-full" :src="product.assets?.[0]?.file_url"></audio>
                                    </div>
                                </div>
                            </div>

                            <!-- PRO Account / Subscription View -->
                            <div v-else-if="product.type === 'account_pro'" class="pro-account-hero" :style="{ background: `linear-gradient(135deg, ${getProBrandColor(product.category)} 0%, #000000 100%)` }">
                                <div class="pro-hero-gradient"></div>
                                <div class="pro-hero-content p-5">
                                    <div class="row align-items-center g-5">
                                        <div class="col-12 col-md-4 text-center">
                                            <div class="pro-icon-shield" :style="{ backgroundColor: getProBrandColor(product.category) }">
                                                <img :src="product.thumbnail || '/pro-icon.png'" class="pro-hero-img" />
                                                <div class="pro-crown">
                                                    <CrownOutlined />
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-8">
                                            <div class="d-flex align-items-center gap-2 mb-3">
                                                <Tag color="gold" class="rounded-pill px-3 border-0 fw-bold">PREMIUM PLAN</Tag>
                                                <Text class="text-white-50 small"><SafetyCertificateFilled class="text-warning" /> Verified Account</Text>
                                            </div>
                                            <Title :level="1" class="text-white mb-3 fw-bold">{{ product.title }}</Title>
                                            <div class="pro-feature-grid row g-3 mb-5">
                                                <div class="col-6">
                                                    <div class="pro-feature-item">
                                                        <SafetyCertificateFilled class="text-warning" /> <span class="text-white">High Speed Access</span>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="pro-feature-item">
                                                        <SafetyCertificateFilled class="text-warning" /> <span class="text-white">24/7 Support</span>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="pro-feature-item">
                                                        <SafetyCertificateFilled class="text-warning" /> <span class="text-white">Private Profile</span>
                                                    </div>
                                                </div>
                                                <div class="col-6">
                                                    <div class="pro-feature-item">
                                                        <SafetyCertificateFilled class="text-warning" /> <span class="text-white">Full Lifetime</span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div v-if="hasAccess" class="granted-box p-4 rounded-4 bg-success-subtle border border-success">
                                                <Title :level="5" class="text-success m-0"><CheckCircleFilled /> You have active access to this account.</Title>
                                                <Text type="secondary" class="small d-block mt-1">Check your dashboard for login credentials.</Text>
                                            </div>
                                            <Button v-else type="primary" size="large" class="pro-buy-btn" @click="handlePurchase">
                                                Activate Premium Access
                                            </Button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Locked View -->
                            <div v-else class="locked-view">
                                <img :src="product.thumbnail || '/placeholder-thumb.png'" :alt="product.title" class="thumbnail-bg">
                                <div class="lock-overlay-content">
                                    <div class="glass-card">
                                        <div class="lock-circle">
                                            <LockOutlined class="lock-icon" />
                                        </div>
                                        <Title :level="2" class="text-white mt-4 fw-bold">Unlock Access</Title>
                                        <Paragraph class="text-light-muted mb-4 px-4">
                                            {{ product.is_free ? "This content is free. Add it to your library to start watching." : "Purchase this course to unlock all high-quality lessons and materials." }}
                                        </Paragraph>
                                        <Button 
                                            type="primary" 
                                            size="large" 
                                            class="action-btn-premium"
                                            @click="handlePurchase" 
                                            v-if="!hasAccess"
                                        >
                                            {{ product.is_free ? 'Unlock Now' : 'Buy Now to Watch' }}
                                        </Button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Episodes Section -->
                        <div v-if="productHasEpisodes" class="content-section mt-5">
                            <div class="section-header d-flex justify-content-between align-items-center mb-4">
                                <Title :level="3" class="m-0 fw-bold">{{ product.type === 'series' ? 'Course Content' : 'Episodes / Playlist' }}</Title>
                                <Tag color="blue" class="rounded-pill px-4 py-1 fw-bold border-0">
                                    {{ product.series?.[0]?.episodes?.length || 0 }} {{ product.type === 'series' ? 'Lessons' : 'Parts' }}
                                </Tag>
                            </div>
                            
                            <div class="lesson-grid">
                                <div v-for="series in product.series" :key="series.id">
                                    <div 
                                        v-for="ep in series.episodes" 
                                        :key="ep.id" 
                                        class="lesson-card"
                                        :class="{ 
                                            'is-active': activeEpisode?.id === ep.id,
                                            'is-locked': !hasAccess && !ep.is_free 
                                        }"
                                        @click="playEpisode(ep)"
                                    >
                                        <div class="lesson-thumb">
                                            <div class="thumb-overlay">
                                                <PlayCircleOutlined v-if="hasAccess || ep.is_free" />
                                                <LockOutlined v-else />
                                            </div>
                                            <img :src="product.thumbnail" :alt="ep.title">
                                        </div>
                                        <div class="lesson-meta">
                                            <Text type="secondary" class="lesson-number">Lesson {{ ep.episode_number }}</Text>
                                            <Title :level="5" class="lesson-title m-0">{{ ep.title }}</Title>
                                            <Tag v-if="ep.is_free" color="success" class="free-label mt-1">Free Preview</Tag>
                                        </div>
                                        <div class="lesson-status">
                                            <CheckCircleFilled v-if="activeEpisode?.id === ep.id" class="status-icon active" />
                                            <ClockCircleOutlined v-else class="status-icon" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Description -->
                        <Card class="info-card mt-5">
                            <Title :level="4" class="fw-bold mb-3">About this product</Title>
                            <Paragraph class="info-text">
                                {{ product.description }}
                            </Paragraph>
                        </Card>

                        <!-- Downloadable Assets (for non-series/non-video types) -->
                        <div v-if="(hasAccess || product.is_free) && (product.type === 'file' || product.type === 'image' || product.type === 'audio')" class="mt-5">
                            <Title :level="4" class="fw-bold mb-4">Download Assets</Title>
                            <div class="d-grid gap-3">
                                <Card v-for="asset in product.assets" :key="asset.id" class="asset-download-card border-0 shadow-sm rounded-4">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="asset-icon-box">
                                                <FileTextOutlined v-if="product.type === 'file'" />
                                                <PictureOutlined v-else-if="product.type === 'image'" />
                                                <CustomerServiceOutlined v-else-if="product.type === 'audio'" />
                                            </div>
                                            <div>
                                                <Text strong class="d-block">{{ asset.title || product.title }}</Text>
                                                <Text type="secondary" class="small">{{ asset.file_size_formatted || 'High Quality' }}</Text>
                                            </div>
                                        </div>
                                        <Button type="primary" ghost class="rounded-pill" @click="downloadFile(asset.file_url, asset.title)">
                                            <template #icon><DownloadOutlined /></template>
                                            Download
                                        </Button>
                                    </div>
                                </Card>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Sidebar -->
                    <div class="col-12 col-lg-4">
                        <div class="sticky-sidebar">
                            <!-- Seller Card -->
                            <Card v-if="product.store" class="seller-card shadow-sm border-0 mb-4 overflow-hidden">
                                <div class="seller-banner" :style="{ backgroundColor: product.store.brand_color || '#4f46e5' }"></div>
                                <div class="seller-info-content px-4 pb-4">
                                    <div class="seller-avatar-wrapper">
                                        <img :src="product.store.logo_url || '/placeholder-store.png'" class="seller-logo shadow-sm" />
                                        <div v-if="product.store.is_official" class="official-badge">
                                            <SafetyCertificateOutlined />
                                        </div>
                                    </div>
                                    <div class="text-center mt-3">
                                        <Title :level="4" class="m-0 fw-bold">{{ product.store.name }}</Title>
                                        <Text type="secondary" class="small d-block mb-3">Official Store</Text>
                                        
                                        <Link :href="route('digital-marketplace.store.public', product.store.slug)">
                                            <Button block ghost type="primary" class="rounded-pill">
                                                <template #icon><ShopOutlined /></template>
                                                Visit Store
                                            </Button>
                                        </Link>
                                    </div>
                                </div>
                            </Card>

                            <Card class="purchase-sidebar shadow-2xl border-0 overflow-hidden">
                                <div class="price-section">
                                    <div class="d-flex align-items-baseline">
                                        <span class="price-currency" v-if="!product.is_free">$</span>
                                        <span class="price-amount">{{ product.is_free ? 'FREE' : product.price }}</span>
                                    </div>
                                    <Tag color="volcano" class="product-type-tag">{{ product.type }}</Tag>
                                </div>

                                <Divider class="my-4 op-1" />

                                <div class="action-section d-grid gap-3">
                                    <Button 
                                        v-if="!hasAccess"
                                        type="primary" 
                                        block
                                        size="large"
                                        class="buy-btn"
                                        @click="handlePurchase"
                                        :loading="form.processing"
                                    >
                                        {{ product.is_free ? 'Get it Now' : 'Purchase Access' }}
                                    </Button>
                                    <Alert v-else type="success" show-icon message="Access Granted" description="You have lifetime access to this product." class="granted-alert" />
                                    
                                    <Button v-if="!hasAccess" block size="large" class="wishlist-btn">
                                        Add to Wishlist
                                    </Button>
                                </div>

                                <div class="perks-section mt-5">
                                    <div class="perk-item">
                                        <ClockCircleOutlined class="perk-icon" />
                                        <div class="perk-text">
                                            <Text strong>Lifetime Access</Text>
                                            <Text type="secondary" class="d-block small">Watch anytime, anywhere</Text>
                                        </div>
                                    </div>
                                    <div class="perk-item">
                                        <UserOutlined class="perk-icon" />
                                        <div class="perk-text">
                                            <Text strong>Instructor Support</Text>
                                            <Text type="secondary" class="d-block small">Direct Q&A access</Text>
                                        </div>
                                    </div>
                                    <div class="perk-item">
                                        <DollarCircleOutlined class="perk-icon" />
                                        <div class="perk-text">
                                            <Text strong>Money-Back Guarantee</Text>
                                            <Text type="secondary" class="d-block small">30-day satisfaction policy</Text>
                                        </div>
                                    </div>
                                </div>
                            </Card>
                        </div>
                    </div>
                </div>

                <!-- More from this Seller Section -->
                <div v-if="relatedProducts?.length > 0" class="more-from-seller-section mt-5 pt-5 border-top">
                    <div class="d-flex justify-content-between align-items-center mb-5">
                        <Title :level="2" class="fw-bold m-0">More from this Seller</Title>
                        <Link v-if="product.store" :href="route('digital-marketplace.store.public', product.store.slug)">
                            <Button type="link" class="fw-bold d-flex align-items-center gap-2">
                                Visit Store <ArrowLeftOutlined style="transform: rotate(180deg)" />
                            </Button>
                        </Link>
                    </div>

                    <div class="row g-4">
                        <div v-for="rel in relatedProducts" :key="rel.id" class="col-12 col-md-6 col-lg-3">
                            <!-- Movie Card Style -->
                            <div v-if="rel.type === 'video' && rel.category === 'Movie'" class="movie-poster-card compact animate__animated animate__fadeIn">
                                <Link :href="route('digital-marketplace.show', rel)">
                                    <div class="poster-wrapper">
                                        <img :src="rel.thumbnail || '/placeholder-thumb.png'" :alt="rel.title" class="poster-img">
                                        <div class="poster-overlay">
                                            <div class="play-btn small">
                                                <PlayCircleOutlined />
                                            </div>
                                            <div class="poster-details">
                                                <Text strong class="text-white m-0 text-truncate d-block">{{ rel.title }}</Text>
                                                <Text class="text-white-50 x-small">{{ rel.child_category || 'Movie' }}</Text>
                                            </div>
                                        </div>
                                        <div class="poster-badges">
                                            <Tag v-if="rel.is_free" color="success" class="rounded-pill border-0 m-0 fw-bold x-small">FREE</Tag>
                                            <Tag v-else color="blue" class="rounded-pill border-0 m-0 fw-bold x-small">${{ rel.price }}</Tag>
                                        </div>
                                    </div>
                                </Link>
                            </div>

                            <!-- Image Card Style -->
                            <div v-else-if="rel.type === 'image'" class="image-premium-card compact animate__animated animate__fadeIn">
                                <Link :href="route('digital-marketplace.show', rel)">
                                    <div class="image-wrapper">
                                        <img :src="rel.thumbnail || '/placeholder-thumb.png'" :alt="rel.title">
                                        <div class="image-info-overlay p-3">
                                            <div class="d-flex justify-content-between align-items-end w-full">
                                                <div class="flex-grow-1 overflow-hidden">
                                                    <Title :level="5" class="text-white m-0 text-truncate fs-6">{{ rel.title }}</Title>
                                                </div>
                                                <div class="image-price-badge">
                                                    <Tag v-if="rel.is_free" color="success" class="rounded-pill border-0 m-0 fw-bold x-small">FREE</Tag>
                                                    <Tag v-else color="blue" class="rounded-pill border-0 m-0 fw-bold x-small">${{ rel.price }}</Tag>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </Link>
                            </div>

                            <!-- Audio Card Style -->
                            <div v-else-if="rel.type === 'audio'" class="audio-modern-card compact animate__animated animate__fadeIn">
                                <Link :href="route('digital-marketplace.show', rel)">
                                    <div class="audio-art-wrapper">
                                        <img :src="rel.thumbnail || '/music-placeholder.png'" class="audio-art">
                                        <div class="audio-play-trigger">
                                            <CustomerServiceOutlined />
                                        </div>
                                    </div>
                                    <div class="audio-meta p-3">
                                        <Text strong class="d-block text-truncate m-0 small">{{ rel.title }}</Text>
                                        <div class="mt-2 d-flex justify-content-between align-items-center">
                                            <Text strong class="text-primary small">${{ rel.price }}</Text>
                                            <Tag color="blue" class="border-0 rounded-pill m-0 x-small">Audio</Tag>
                                        </div>
                                    </div>
                                </Link>
                            </div>

                            <!-- Standard Product Card -->
                            <Card v-else hoverable class="product-card border-0 shadow-sm overflow-hidden rounded-4 h-100">
                                <template #cover>
                                    <div class="product-thumb-wrapper small">
                                        <img :alt="rel.title" :src="rel.thumbnail || '/placeholder-thumb.png'" class="product-thumb" />
                                    </div>
                                </template>
                                <div class="p-2">
                                    <Text strong class="d-block text-truncate mb-2 small">{{ rel.title }}</Text>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <Text v-if="rel.is_free" strong type="success" class="small">FREE</Text>
                                        <Text v-else strong class="text-primary small">${{ rel.price }}</Text>
                                        <Link :href="route('digital-marketplace.show', rel)">
                                            <Button type="text" size="small" icon="EyeOutlined" />
                                        </Link>
                                    </div>
                                </div>
                            </Card>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>

/* Video Container & Modern UI */
.main-visual-container {
    background-color: #000;
    overflow: hidden;
    position: relative;
    transition: all 0.4s ease;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
}

.video-player-box {
    width: 100%;
    height: 100%;
    position: relative;
    background-color: #000;
}

.native-video-element {
    width: 100%;
    height: 100%;
    max-height: 80vh;
    display: block;
    object-fit: contain;
}

/* Overlays */
.video-top-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    padding: 2rem;
    background: linear-gradient(to bottom, rgba(0,0,0,0.7) 0%, transparent 100%);
    opacity: 0;
    transition: opacity 0.3s;
    z-index: 10;
    pointer-events: none;
}

.video-player-box:hover .video-top-overlay {
    opacity: 1;
}

.ep-tag {
    background: rgba(79, 70, 229, 0.9);
    border: none;
    color: white;
    border-radius: 6px;
    font-weight: 700;
}

.ep-name {
    color: white;
    font-weight: 600;
    font-size: 1.1rem;
    text-shadow: 0 2px 4px rgba(0,0,0,0.3);
}

/* Locked View Modernization */
.locked-view {
    width: 100%;
    height: 100%;
    position: relative;
}

.thumbnail-bg {
    width: 100%;
    height: 100%;
    object-fit: cover;
    filter: blur(8px) brightness(0.5);
}

.glass-card {
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(15px);
    border: 1px solid rgba(255, 255, 255, 0.15);
    padding: 4rem 2rem;
    border-radius: 2.5rem;
    max-width: 550px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.3);
}

.lock-circle {
    width: 80px;
    height: 80px;
    background: rgba(255,255,255,0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
}

.lock-icon { font-size: 2.5rem; color: white; }

.action-btn-premium {
    height: auto !important;
    padding: 1.25rem 3rem !important;
    border-radius: 1.25rem !important;
    font-weight: 800 !important;
    color: #4f46e5 !important;
    border: none !important;
    box-shadow: 0 10px 25px rgba(255,255,255,0.2) !important;
}

/* Lessons UI */
.lesson-card {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    padding: 1.25rem;
    border-radius: 1.5rem;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    border: 1px solid #f1f5f9;
    margin-bottom: 1rem;
}

.lesson-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px rgba(0,0,0,0.05);
    border-color: #e2e8f0;
}

.lesson-card.is-active {
    border-color: #4f46e5;
    box-shadow: 0 10px 20px rgba(79, 70, 229, 0.08);
}

.lesson-thumb {
    width: 140px;
    height: 85px;
    border-radius: 1rem;
    overflow: hidden;
    position: relative;
    flex-shrink: 0;
}

.lesson-thumb img { width: 100%; height: 100%; object-fit: cover; }

.thumb-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0,0,0,0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    color: white;
    opacity: 0;
    transition: 0.3s;
}

.lesson-card:hover .thumb-overlay { opacity: 1; }

.lesson-meta { flex-grow: 1; }
.lesson-number { font-weight: 700; font-size: 0.8rem; color: #94a3b8; text-transform: uppercase; }
.lesson-title { font-weight: 700; color: #1e293b; margin-top: 2px; }

.lesson-status .status-icon { font-size: 1.5rem; color: #cbd5e1; }
.lesson-status .status-icon.active { color: #4f46e5; }

/* Sidebar UI */
.sticky-sidebar {
    position: sticky;
    top: 2rem;
}

.purchase-sidebar {
    padding: 2rem;
    border-radius: 2rem;
}

.price-section { display: flex; justify-content: space-between; align-items: center; }
.price-currency { font-size: 1.75rem; font-weight: 800; color: #1e293b; margin-right: 2px; }
.price-amount { font-size: 3.5rem; font-weight: 900; color: #1e293b; letter-spacing: -2px; }
.product-type-tag { font-weight: 800; border-radius: 8px; text-transform: uppercase; padding: 4px 12px; }

.buy-btn {
    height: auto !important;
    padding: 1.25rem !important;
    border-radius: 1.25rem !important;
    font-size: 1.2rem !important;
    font-weight: 800 !important;
    background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%) !important;
    border: none !important;
    box-shadow: 0 10px 25px rgba(79, 70, 229, 0.3) !important;
}

.buy-btn:hover { transform: translateY(-2px); box-shadow: 0 15px 30px rgba(79, 70, 229, 0.4) !important; }

.perk-item { display: flex; align-items: flex-start; gap: 1rem; margin-bottom: 1.5rem; }
.perk-icon { font-size: 1.25rem; color: #4f46e5; margin-top: 3px; }

/* Seek Aura */
.seek-aura-overlay {
    position: absolute;
    top: 0;
    bottom: 0;
    width: 35%;
    display: flex;
    align-items: center;
    justify-content: center;
    pointer-events: none;
    opacity: 0;
    z-index: 5;
    background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 80%);
}

.seek-aura-overlay.active { opacity: 1; }
.seek-aura-overlay.left { left: 0; border-radius: 0 50% 50% 0; }
.seek-aura-overlay.right { right: 0; border-radius: 50% 0 0 50%; }

.aura-pulse { text-align: center; color: white; }
.aura-pulse span { display: block; font-weight: 900; font-size: 1.2rem; }

.seek-aura-overlay.active .aura-pulse {
    animation: auraPulse 0.8s ease-out forwards;
}

@keyframes auraPulse {
    0% { transform: scale(0.8); opacity: 0; }
    50% { transform: scale(1.1); opacity: 1; }
    100% { transform: scale(1); opacity: 0; }
}

/* Seller Card */
.seller-card {
    border-radius: 2rem;
}

.seller-banner {
    height: 60px;
    opacity: 0.8;
}

.seller-avatar-wrapper {
    position: relative;
    width: 80px;
    height: 80px;
    margin: -40px auto 0;
}

.seller-logo {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background: white;
    padding: 4px;
    object-fit: cover;
}

.official-badge {
    position: absolute;
    bottom: 0;
    right: 0;
    background: #4f46e5;
    color: white;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8rem;
    border: 2px solid white;
}

/* Seller Card */
.seller-card {
    border-radius: 2rem;
    background: white;
}

.seller-banner {
    height: 60px;
    opacity: 0.8;
}

.seller-avatar-wrapper {
    position: relative;
    width: 80px;
    height: 80px;
    margin: -40px auto 0;
}

.seller-logo {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background: white;
    padding: 4px;
    object-fit: cover;
}

.official-badge {
    position: absolute;
    bottom: 0;
    right: 0;
    background: #4f46e5;
    color: white;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8rem;
    border: 2px solid white;
}

/* Image Viewer */
.image-viewer-box {
    width: 100%;
    height: 100%;
    position: relative;
    background: #1e293b;
    display: flex;
    align-items: center;
    justify-content: center;
}

.main-visual-image {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}

.image-actions-overlay {
    position: absolute;
    bottom: 2rem;
    left: 0;
    right: 0;
    display: flex;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s;
}

.image-viewer-box:hover .image-actions-overlay {
    opacity: 1;
}

.asset-download-card {
    transition: transform 0.2s;
}

.asset-download-card:hover {
    transform: translateX(5px);
}

.asset-icon-box {
    width: 48px;
    height: 48px;
    background: #f8fafc;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: #4f46e5;
}

/* Audio Hero */
.audio-player-hero {
    width: 100%;
    height: 100%;
    position: relative;
    overflow: hidden;
    background: #0f172a;
}

.audio-hero-bg {
    position: absolute;
    inset: 0;
    background-size: cover;
    background-position: center;
    filter: blur(40px) brightness(0.3);
    transform: scale(1.1);
}

.audio-hero-content {
    position: relative;
    z-index: 2;
}

.audio-artwork-lg {
    width: 220px;
    height: 220px;
    margin: 0 auto;
    border-radius: 2rem;
    overflow: hidden;
    position: relative;
}

.audio-artwork-lg img { width: 100%; height: 100%; object-fit: cover; }

.play-pulse {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 4rem;
    color: white;
    background: rgba(0,0,0,0.2);
}

.glass-card-mini {
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

/* PRO Account Hero */
.pro-account-hero {
    width: 100%;
    height: 100%;
    position: relative;
    background: #020617;
    overflow: hidden;
}

.pro-hero-gradient {
    position: absolute;
    top: -50%;
    right: -20%;
    width: 100%;
    height: 150%;
    background: radial-gradient(circle, rgba(99, 102, 241, 0.2) 0%, transparent 70%);
    transform: rotate(-15deg);
}

.pro-icon-shield {
    width: 200px;
    height: 200px;
    margin: 0 auto;
    position: relative;
    background: rgba(255,255,255,0.05);
    border-radius: 3rem;
    padding: 2rem;
    border: 1px solid rgba(255,255,255,0.1);
}

.pro-hero-img { width: 100%; height: 100%; object-fit: contain; }

.pro-crown {
    position: absolute;
    top: -20px;
    right: -20px;
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.75rem;
    box-shadow: 0 10px 20px rgba(245, 158, 11, 0.3);
    border: 4px solid #020617;
}

.pro-feature-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: white;
}

.pro-buy-btn {
    height: auto !important;
    padding: 1.25rem 3rem !important;
    border-radius: 1.25rem !important;
    font-weight: 800 !important;
    font-size: 1.1rem !important;
    background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%) !important;
    border: none !important;
    box-shadow: 0 10px 30px rgba(99, 102, 241, 0.4) !important;
}

.pro-buy-btn:hover { transform: translateY(-3px); box-shadow: 0 15px 40px rgba(99, 102, 241, 0.5) !important; }

.pro-buy-btn:hover { transform: translateY(-3px); box-shadow: 0 15px 40px rgba(99, 102, 241, 0.5) !important; }

/* Related Products Specialized Cards */
.movie-poster-card { position: relative; border-radius: 1rem; overflow: hidden; background: #000; transition: 0.3s; }
.movie-poster-card:hover { transform: translateY(-5px); }
.poster-wrapper { aspect-ratio: 2 / 3; position: relative; }
.poster-img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; }
.movie-poster-card:hover .poster-img { filter: brightness(0.6); }
.poster-overlay { position: absolute; inset: 0; display: flex; flex-direction: column; justify-content: center; align-items: center; opacity: 0; transition: 0.3s; background: linear-gradient(to top, rgba(0,0,0,0.8) 0%, transparent 60%); }
.movie-poster-card:hover .poster-overlay { opacity: 1; }
.play-btn.small { font-size: 2rem; color: white; }
.poster-details { position: absolute; bottom: 0; left: 0; right: 0; padding: 1rem; text-align: left; }
.poster-badges { position: absolute; top: 0.75rem; left: 0.75rem; z-index: 2; }
.x-small { font-size: 0.7rem !important; padding: 0 6px !important; line-height: 1.5 !important; }

.image-premium-card { border-radius: 1rem; overflow: hidden; aspect-ratio: 16 / 10; position: relative; transition: 0.3s; }
.image-premium-card:hover { transform: translateY(-5px); }
.image-wrapper { height: 100%; position: relative; }
.image-wrapper img { width: 100%; height: 100%; object-fit: cover; transition: 0.5s; }
.image-info-overlay { position: absolute; inset: 0; background: linear-gradient(to top, rgba(0,0,0,0.8) 0%, transparent 50%); display: flex; flex-direction: column; justify-content: flex-end; opacity: 0; transition: 0.3s; }
.image-premium-card:hover .image-info-overlay { opacity: 1; }
.res-badge { background: rgba(255,255,255,0.2); backdrop-filter: blur(4px); color: white; padding: 2px 6px; border-radius: 4px; font-size: 8px; font-weight: 800; margin-bottom: 0.4rem; width: fit-content; }

.audio-modern-card { background: white; border-radius: 1rem; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: 0.3s; }
.audio-modern-card:hover { transform: translateY(-5px); }
.audio-art-wrapper { aspect-ratio: 1 / 1; position: relative; }
.audio-art { width: 100%; height: 100%; object-fit: cover; }
.audio-play-trigger { position: absolute; inset: 0; background: rgba(79, 70, 229, 0.4); display: flex; align-items: center; justify-content: center; font-size: 2rem; color: white; opacity: 0; transition: 0.3s; }
.audio-modern-card:hover .audio-play-trigger { opacity: 1; }

.product-thumb-wrapper.small { height: 140px; }

@media (max-width: 768px) {
    .lesson-thumb { width: 100px; height: 60px; }
    .price-amount { font-size: 2.5rem; }
}
</style>






