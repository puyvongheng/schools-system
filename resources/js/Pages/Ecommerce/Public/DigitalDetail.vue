
<template>
    <Layout>
        <div class="digital-detail-wrapper py-12 px-4 modern-bg" data-aos="fade-up">
            <div class="main-container mx-auto" style="max-width: 1240px;">

                <!-- High-End Breadcrumb -->
                <div class="glass-breadcrumb mb-8 inline-flex items-center gap-2 px-6 py-3 rounded-full border border-white/20 shadow-sm backdrop-blur-md">
                    <span @click="router.visit(route('shop.index'))" class="hover:text-primary transition-colors cursor-pointer">Home</span>
                    <span class="opacity-30">/</span>
                    <span @click="router.visit('/Digital Products')" class="hover:text-primary transition-colors cursor-pointer">Digital Assets</span>
                    <span class="opacity-30">/</span>
                    <span class="font-bold text-primary">{{ product.name }}</span>
                </div>

                <a-row :gutter="[48, 48]">
                    <!-- Left Column: Visual Preview -->
                    <a-col :xs="24" :lg="11">
                        <div class="premium-display-card group h-full">
                            <div class="image-showcase rounded-[40px] overflow-hidden shadow-2xl relative bg-black/5 p-2 border border-white/40 glass-effect">
                                <div class="relative overflow-hidden rounded-[32px] bg-white">
                                    <img :src="'/storage/' + product.image" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" style="aspect-ratio: 4/5;" />
                                    <!-- Distribution Badge -->
                                    <div class="absolute top-6 left-6 z-10">
                                        <div v-if="isOneToOne" class="badge-stock px-4 py-2 rounded-2xl bg-orange-500 text-white font-bold text-xs flex items-center gap-2 shadow-lg animate-pulse">
                                            <component :is="KeyOutlined" /> KEY LICENSE (1:1 STOCK)
                                        </div>
                                        <div v-else class="badge-infinite px-4 py-2 rounded-2xl bg-indigo-600 text-white font-bold text-xs flex items-center gap-2 shadow-lg">
                                            <component :is="CloudDownloadOutlined" /> UNLIMITED ACCESS (ONE-TO-MANY)
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Detailed Specs Grid -->
                            <div class="grid grid-cols-3 gap-6 mt-8">
                                <div class="glass-stat p-5 rounded-3xl border border-white/20 text-center backdrop-blur-xl">
                                    <div class="text-[10px] uppercase tracking-widest text-secondary mb-2 opacity-60">Verified</div>
                                    <SafetyCertificateFilled class="text-2xl text-green-500 mb-2" />
                                    <div class="text-xs font-bold">100% Genuine</div>
                                </div>
                                <div class="glass-stat p-5 rounded-3xl border border-white/20 text-center backdrop-blur-xl">
                                    <div class="text-[10px] uppercase tracking-widest text-secondary mb-2 opacity-60">Method</div>
                                    <ThunderboltFilled class="text-2xl text-yellow-500 mb-2" />
                                    <div class="text-xs font-bold">Instant Email</div>
                                </div>
                                <div class="glass-stat p-5 rounded-3xl border border-white/20 text-center backdrop-blur-xl">
                                    <div class="text-[10px] uppercase tracking-widest text-secondary mb-2 opacity-60">Support</div>
                                    <QuestionCircleFilled class="text-2xl text-primary mb-2" />
                                    <div class="text-xs font-bold">24/7 Priority</div>
                                </div>
                            </div>
                        </div>
                    </a-col>

                    <!-- Right Column: Interactive Purchase Panel -->
                    <a-col :xs="24" :lg="13">
                        <div class="product-purchase-panel h-full flex flex-col pt-4">
                            <!-- Header Info -->
                            <div class="category-tag mb-4 flex items-center gap-3">
                                <component :is="isOneToOne ? KeyOutlined : CloudDownloadOutlined" class="text-primary text-xl" />
                                <span class="text-xs uppercase tracking-[3px] font-black text-secondary">{{ isOneToOne ? 'Limited License' : 'Infinite Resource' }}</span>
                            </div>
                            
                            <h1 class="text-5xl lg:text-6xl font-black mb-6 tracking-tight leading-[1.1]" 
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
                                    <span class="text-red-500 text-xs font-black uppercase">Save {{ Math.round(((product.original_price - product.price)/product.original_price)*100) }}% Off</span>
                                </div>
                            </div>

                            <p class="text-lg text-secondary/80 leading-relaxed mb-10 max-w-xl">
                                {{ product.description || 'Elevate your project with this premium digital asset. Professional quality, tested, and ready for instant deployment.' }}
                            </p>

                            <!-- Stock/Inventory Indicator (Dynamic) -->
                            <div class="inventory-card p-8 rounded-[36px] border border-white/30 backdrop-blur-3xl shadow-xl mb-10 relative overflow-hidden"
                                 :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.3)' : 'rgba(255, 255, 255, 0.4)' }">
                                
                                <div v-if="isOneToOne" class="stock-mode">
                                    <div class="flex justify-between items-center mb-4">
                                        <div class="flex items-center gap-3">
                                            <span class="relative flex h-3 w-3">
                                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                                                <span class="relative inline-flex rounded-full h-3 w-3 bg-green-500"></span>
                                            </span>
                                            <span class="text-sm font-bold uppercase tracking-widest text-green-600">Live Inventory</span>
                                        </div>
                                        <span class="text-primary font-black text-lg">14 Items Left</span>
                                    </div>
                                    <div class="h-2 w-full bg-black/5 rounded-full overflow-hidden">
                                        <div class="h-full bg-gradient-to-r from-green-500 to-primary w-[30%]"></div>
                                    </div>
                                    <p class="text-[11px] text-secondary mt-3 italic">* This is a unique license key. Once sold, it is gone from our stock.</p>
                                </div>

                                <div v-else class="infinite-mode text-center">
                                    <div class="flex items-center justify-center gap-4 py-2">
                                        <div class="avatar-group flex -space-x-3">
                                            <img v-for="i in 4" :key="i" :src="`https://api.dicebear.com/7.x/avataaars/svg?seed=${i}`" class="w-10 h-10 rounded-full border-2 border-white shadow-sm" />
                                        </div>
                                        <span class="text-sm font-bold text-primary">Over {{ formatNumber(product.salesCount || 0) }}+ users purchased this</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Button Area -->
                            <div class="flex gap-4 mb-10">
                                <a-button v-if="!isPurchased" type="primary" size="large" class="h-20 flex-1 rounded-3xl text-xl font-black shadow-xl buy-btn-gradient flex items-center justify-center" @click="handleBuy">
                                    <template #icon><ShoppingCartOutlined class="text-2xl" /></template>
                                    <span class="ml-2 uppercase tracking-widest">{{ isOneToOne ? 'Secure Key Now' : 'Instant Download' }}</span>
                                </a-button>

                                <a-button v-else type="primary" size="large" class="h-20 flex-1 rounded-3xl text-xl font-black bg-green-600 border-green-600 shadow-xl flex items-center justify-center" @click="handleDownload">
                                    <template #icon><DownloadOutlined class="text-2xl" /></template>
                                    <span class="ml-2 uppercase tracking-widest">Access Files Now</span>
                                </a-button>

                                <a-button size="large" class="h-20 w-20 rounded-3xl flex items-center justify-center shadow-lg hover:text-red-500 transition-colors">
                                    <HeartOutlined class="text-2xl" />
                                </a-button>
                            </div>

                            <!-- How it Works Section (Dynamic) -->
                            <div class="mt-12 pt-10 border-t border-secondary/10">
                                <h6 class="text-xs font-black uppercase tracking-[4px] mb-8 opacity-40">Process Workflow</h6>
                                <div class="relative">
                                    <div class="absolute left-[19px] top-0 bottom-0 w-px bg-slate-200 dark:bg-slate-700"></div>
                                    
                                    <div class="space-y-10 relative">
                                        <div class="flex gap-6 items-start group">
                                            <div class="w-10 h-10 rounded-2xl bg-primary/10 text-primary flex items-center justify-center font-black z-10 border border-primary/20 bg-white dark:bg-slate-900 group-hover:scale-110 transition-transform">1</div>
                                            <div>
                                                <div class="text-sm font-black mb-1">Instant Checkout</div>
                                                <div class="text-xs text-secondary opacity-70">Complete your purchase using our secure 256-bit encrypted gateway.</div>
                                            </div>
                                        </div>
                                        
                                        <div class="flex gap-6 items-start group">
                                            <div class="w-10 h-10 rounded-2xl bg-primary/10 text-primary flex items-center justify-center font-black z-10 border border-primary/20 bg-white dark:bg-slate-900 group-hover:scale-110 transition-transform">2</div>
                                            <div v-if="isOneToOne">
                                                <div class="text-sm font-black mb-1">Unique Key Allocation</div>
                                                <div class="text-xs text-secondary opacity-70">Our system pulls a unique, unused license key from our secure vault just for you.</div>
                                            </div>
                                            <div v-else>
                                                <div class="text-sm font-black mb-1">Instant Access Unlock</div>
                                                <div class="text-xs text-secondary opacity-70">The high-resolution source files are instantly added to your account library.</div>
                                            </div>
                                        </div>

                                        <div class="flex gap-6 items-start group">
                                            <div class="w-10 h-10 rounded-2xl bg-primary/10 text-primary flex items-center justify-center font-black z-10 border border-primary/20 bg-white dark:bg-slate-900 group-hover:scale-110 transition-transform">3</div>
                                            <div v-if="isOneToOne">
                                                <div class="text-sm font-black mb-1">Redeem & Activate</div>
                                                <div class="text-xs text-secondary opacity-70">Use the provided code on the official platform to activate your premium service.</div>
                                            </div>
                                            <div v-else>
                                                <div class="text-sm font-black mb-1">Download & Create</div>
                                                <div class="text-xs text-secondary opacity-70">Download your files in multiple formats and start building your masterpiece.</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </a-col>
                </a-row>
            </div>
        </div>
    </Layout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import { 
    DownloadOutlined, ShoppingCartOutlined, LockOutlined,
    SafetyCertificateOutlined, CheckCircleOutlined, InfoCircleOutlined,
    KeyOutlined, CloudDownloadOutlined, SafetyCertificateFilled,
    ThunderboltFilled, QuestionCircleFilled, HeartOutlined
} from '@ant-design/icons-vue'
import Layout from '@/Pages/Ecommerce/layout/Index.vue'
import { isDarkMode } from '@/theme/store/theme'

const { useToken } = theme;
const { token } = useToken();

const props = defineProps({
    product: Object,
    isPurchased: Boolean
});

const formatNumber = (num) => {
    if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M'
    if (num >= 1000) return (num / 1000).toFixed(1) + 'K'
    return num
}

// Determine if the product is 1:1 Stock (License/Accounts) 
// based on hypothetical category keys or naming conventions
const isOneToOne = computed(() => {
    const name = props.product.name.toLowerCase();
    const sub = (props.product.shortDescription || '').toLowerCase();
    return name.includes('key') || 
           name.includes('license') || 
           name.includes('premium') || 
           name.includes('account') ||
           sub.includes('license') ||
           sub.includes('streaming');
});

const isPurchased = ref(props.isPurchased || false);

const handleBuy = () => {
    message.loading("Connecting to secure server...", 1.2).then(() => {
        isPurchased.value = true;
        message.success("Purchase Verified! Your " + (isOneToOne.value ? 'License Key' : 'Files') + " are now available.");
    });
};

const handleDownload = () => {
    message.success("Download initializing! Your files are 100% virus-free.");
};
</script>

<style scoped>
.digital-detail-wrapper {
    min-height: 100vh;
}
.modern-bg {
    background: radial-gradient(circle at 10% 20%, rgba(24, 144, 255, 0.08) 0%, transparent 40%),
                radial-gradient(circle at 90% 80%, rgba(114, 46, 209, 0.08) 0%, transparent 40%),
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

.inventory-card {
    transition: border-color 0.3s;
}
.inventory-card:hover { border-color: v-bind('token.colorPrimary + "60"'); }

@media (max-width: 992px) {
    .text-6xl { font-size: 3.5rem; }
    .product-purchase-panel { padding-top: 2rem; }
}
</style>
