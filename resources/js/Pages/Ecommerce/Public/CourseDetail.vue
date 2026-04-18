<template>
    <Layout>
        <div class="course-detail-wrapper py-12 px-4 modern-bg" data-aos="fade-up">
            <div class="main-container mx-auto" style="max-width: 1240px;">

                <!-- High-End Breadcrumb -->
                <div class="glass-breadcrumb mb-8 inline-flex items-center gap-2 px-6 py-3 rounded-full border border-white/20 shadow-sm backdrop-blur-md">
                    <span @click="router.visit('/')" class="hover:text-primary transition-colors cursor-pointer">Home</span>
                    <span class="opacity-30">/</span>
                    <span @click="router.visit('/Online Courses')" class="hover:text-primary transition-colors cursor-pointer">Education</span>
                    <span class="opacity-30">/</span>
                    <span class="font-bold text-primary">{{ product.name }}</span>
                </div>

                <a-row :gutter="[48, 48]">
                    <!-- Left Column: Course Preview -->
                    <a-col :xs="24" :lg="11">
                        <div class="premium-display-card group h-full">
                            <div class="image-showcase rounded-[40px] overflow-hidden shadow-2xl relative bg-black/5 p-2 border border-white/40 glass-effect">
                                <div class="relative overflow-hidden rounded-[32px] bg-white group cursor-pointer" @click="showPreview = true">
                                    <img :src="product.image ? '/storage/' + product.image : '/images/placeholder.png'" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" style="aspect-ratio: 16/9;" />
                                    
                                    <!-- Play Overlay -->
                                    <div class="absolute inset-0 flex items-center justify-center bg-black/20 group-hover:bg-black/40 transition-all">
                                        <div class="play-btn w-20 h-20 rounded-full bg-white/90 text-primary flex items-center justify-center shadow-2xl scale-100 group-hover:scale-110 transition-transform">
                                            <PlayCircleFilled class="text-4xl" />
                                        </div>
                                    </div>

                                    <div class="absolute bottom-6 left-6 z-10">
                                        <div class="badge-infinite px-4 py-2 rounded-2xl bg-purple-600 text-white font-bold text-xs flex items-center gap-2 shadow-lg">
                                            <VideoCameraOutlined /> VIDEO COURSE
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Course Attributes Grid -->
                            <div class="grid grid-cols-3 gap-6 mt-8">
                                <div class="glass-stat p-5 rounded-3xl border border-white/20 text-center backdrop-blur-xl">
                                    <div class="text-[10px] uppercase tracking-widest text-secondary mb-2 opacity-60">Duration</div>
                                    <ClockCircleFilled class="text-2xl text-blue-500 mb-2" />
                                    <div class="text-xs font-bold">{{ product.product_metadata?.duration || '12+ Hours' }}</div>
                                </div>
                                <div class="glass-stat p-5 rounded-3xl border border-white/20 text-center backdrop-blur-xl">
                                    <div class="text-[10px] uppercase tracking-widest text-secondary mb-2 opacity-60">Level</div>
                                    <RiseOutlined  class="text-2xl text-purple-500 mb-2" />
                                    <div class="text-xs font-bold">{{ product.product_metadata?.level || 'All Levels' }}</div>
                                </div>
                                <div class="glass-stat p-5 rounded-3xl border border-white/20 text-center backdrop-blur-xl">
                                    <div class="text-[10px] uppercase tracking-widest text-secondary mb-2 opacity-60">Access</div>
                                    <SafetyCertificateFilled class="text-2xl text-primary mb-2" />
                                    <div class="text-xs font-bold">{{ product.product_metadata?.access || 'Lifetime' }}</div>
                                </div>
                            </div>

                            <!-- Instructor Info -->
                            <div class="instructor-card mt-10 p-8 rounded-[40px] border border-white/30 backdrop-blur-2xl shadow-xl flex items-center gap-6"
                                 :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.4)' : 'rgba(255, 255, 255, 0.5)' }">
                                <a-avatar :size="80" src="https://api.dicebear.com/7.x/avataaars/svg?seed=instructor" class="border-4 border-white shadow-md" />
                                <div>
                                    <h4 class="m-0 font-black text-xl" :style="{ color: token.colorTextHeading }">KoyKoy Education</h4>
                                    <p class="text-secondary mb-0">Senior Professional Instructor</p>
                                    <div class="flex items-center gap-4 mt-2">
                                        <span class="text-xs font-bold"><StarFilled class="text-yellow-500" /> {{ (product.averageRating || 0).toFixed(1) }} Rating</span>
                                        <span class="text-xs font-bold"><TeamOutlined class="text-primary" /> {{ formatNumber(product.salesCount || 0) }} Students</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </a-col>

                    <!-- Right Column: Interactive Purchase Panel -->
                    <a-col :xs="24" :lg="13">
                        <div class="product-purchase-panel h-full flex flex-col pt-4">
                            <!-- Header Info -->
                            <div class="category-tag mb-4 flex items-center gap-3">
                                <GlobalOutlined class="text-primary text-xl" />
                                <span class="text-xs uppercase tracking-[3px] font-black text-secondary">Premium Certification Course</span>
                            </div>
                            
                            <h1 class="text-5xl lg:text-7xl font-black mb-6 tracking-tight leading-[1.05]" 
                                :style="{ color: token.colorTextHeading }">
                                {{ product.name }}
                            </h1>

                            <div class="flex items-center gap-6 mb-8">
                                <div class="price-hero flex items-baseline gap-1" :style="{ color: token.colorPrimary }">
                                    <span class="text-2xl font-black">$</span>
                                    <span class="text-6xl font-black leading-none">{{ product.price }}</span>
                                </div>
                                <div v-if="product.original_price" class="flex flex-col">
                                    <span class="text-secondary text-lg line-through opacity-40 font-bold">${{ product.original_price }}</span>
                                    <span class="text-red-500 text-xs font-black uppercase">Promotion End Soon</span>
                                </div>
                            </div>

                            <p class="text-lg text-secondary/80 leading-relaxed mb-10 max-w-xl">
                                {{ product.description || 'Master this subject with our comprehensive video curriculum. Designed for both beginners and professionals looking to sharpen their skills.' }}
                            </p>

                            <!-- Curriculum Preview -->
                            <div class="curriculum-preview mb-10">
                                <h6 class="text-xs font-black uppercase tracking-[4px] mb-6 opacity-40">Curriculum Highlights</h6>
                                <div class="space-y-4">
                                    <div v-for="i in 3" :key="i" class="flex items-center gap-4 p-4 rounded-2xl border border-white/20 bg-white/5 backdrop-blur-md">
                                        <div class="w-8 h-8 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold text-xs">{{ i }}</div>
                                        <div class="flex-grow font-bold text-sm">Module {{ i }}: Advanced Professional Techniques</div>
                                        <div class="text-xs text-secondary"><LockOutlined /></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Button Area -->
                            <div class="flex gap-4 mb-10">
                                <a-button v-if="!isPurchased" type="primary" size="large" class="h-20 flex-1 rounded-3xl text-xl font-black shadow-xl buy-btn-gradient flex items-center justify-center" @click="handleBuy">
                                    <template #icon><ThunderboltOutlined class="text-2xl" /></template>
                                    <span class="ml-2 uppercase tracking-widest">Enroll & Start Learning</span>
                                </a-button>

                                <a-button v-else type="primary" size="large" class="h-20 flex-1 rounded-3xl text-xl font-black bg-green-600 border-green-600 shadow-xl flex items-center justify-center" @click="handleWatch">
                                    <template #icon><PlayCircleOutlined class="text-2xl" /></template>
                                    <span class="ml-2 uppercase tracking-widest">Open Course Library</span>
                                </a-button>
                            </div>

                            <!-- Course Benefits -->
                            <div class="mt-8 grid grid-cols-2 gap-6">
                                <div class="flex items-center gap-3">
                                    <CheckCircleFilled class="text-green-500" />
                                    <span class="text-sm font-bold">Completion Certificate</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <CheckCircleFilled class="text-green-500" />
                                    <span class="text-sm font-bold">Downloadable Resources</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <CheckCircleFilled class="text-green-500" />
                                    <span class="text-sm font-bold">Mobile Application Access</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <CheckCircleFilled class="text-green-500" />
                                    <span class="text-sm font-bold">Direct Support Access</span>
                                </div>
                            </div>
                        </div>
                    </a-col>
                </a-row>
            </div>
        </div>
        
        <!-- Video Preview Modal -->
        <a-modal v-model:open="showPreview" footer="" width="1000px" class="premium-modal">
            <div class="p-6">
                <div class="aspect-video bg-black rounded-2xl overflow-hidden shadow-2xl">
                    <iframe v-if="product.product_metadata?.course_link" 
                            class="w-full h-full"
                            :src="product.product_metadata.course_link.replace('watch?v=', 'embed/')" 
                            frameborder="0" 
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                            allowfullscreen></iframe>
                    <div v-else class="w-full h-full flex items-center justify-center text-white">
                        <div class="text-center">
                            <PlayCircleOutlined class="text-6xl opacity-30 mb-4" />
                            <p class="text-xl font-bold">Preview Video Not Available</p>
                        </div>
                    </div>
                </div>
            </div>
        </a-modal>
    </Layout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import { 
    DownloadOutlined, ThunderboltOutlined, LockOutlined,
    SafetyCertificateOutlined, CheckCircleOutlined, InfoCircleOutlined,
    PlayCircleFilled, VideoCameraOutlined, RiseOutlined,
    ClockCircleFilled, TeamOutlined, StarFilled,
    GlobalOutlined, HeartOutlined, PlayCircleOutlined
} from '@ant-design/icons-vue'
import Layout from '@/Pages/Ecommerce/layout/Index.vue'
import { isDarkMode } from '@/theme/store/theme'

const { useToken } = theme;
const { token } = useToken();

const props = defineProps({
    product: Object,
    isPurchased: Boolean
});

const isPurchased = ref(props.isPurchased || false);
const showPreview = ref(false);

const formatNumber = (num) => {
    if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M'
    if (num >= 1000) return (num / 1000).toFixed(1) + 'K'
    return num
}

const handleBuy = () => {
    message.loading("Processing enrollment...", 1.2).then(() => {
        isPurchased.value = true;
        message.success("Enrollment Successful! Welcome to the class.");
    });
};

const handleWatch = () => {
    if (props.product.product_metadata?.course_link) {
        window.open(props.product.product_metadata.course_link, '_blank');
    } else {
        message.info("Your course files are being prepared.");
    }
};
</script>

<style scoped>
.course-detail-wrapper {
    min-height: 100vh;
}
.modern-bg {
    background: radial-gradient(circle at 10% 20%, rgba(114, 46, 209, 0.08) 0%, transparent 40%),
                radial-gradient(circle at 90% 80%, rgba(24, 144, 255, 0.08) 0%, transparent 40%),
                linear-gradient(to bottom, transparent, v-bind('isDarkMode ? "#0f172a" : "#f8fafc"'));
}

.glass-breadcrumb {
    font-size: 11px;
    letter-spacing: 1px;
    text-transform: uppercase;
    font-weight: 800;
}

.premium-display-card .image-showcase {
    background: v-bind('isDarkMode ? "rgba(255, 255, 255, 0.05)" : "rgba(255, 255, 255, 0.8)"');
}

.glass-effect {
    backdrop-filter: blur(20px);
}

.buy-btn-gradient {
    background: linear-gradient(135deg, v-bind('token.colorPrimary') 0%, v-bind('token.colorPrimaryHover') 100%) !important;
    border: none !important;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.buy-btn-gradient:hover {
    transform: translateY(-4px) scale(1.02);
    box-shadow: 0 20px 40px -10px v-bind('token.colorPrimary + "80"');
}

.instructor-card {
    transition: transform 0.3s;
}
.instructor-card:hover { transform: translateY(-5px); }

@media (max-width: 992px) {
    .text-7xl { font-size: 3.5rem; }
    .product-purchase-panel { padding-top: 2rem; }
}
</style>
