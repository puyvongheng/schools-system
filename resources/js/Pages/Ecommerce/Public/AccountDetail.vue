<template>
    <Layout>
        <div class="account-detail-wrapper py-12 px-4 modern-bg" data-aos="fade-up">
            <div class="main-container mx-auto" style="max-width: 1240px;">

                <!-- High-End Breadcrumb -->
                <div class="glass-breadcrumb mb-8 inline-flex items-center gap-2 px-6 py-3 rounded-full border border-white/20 shadow-sm backdrop-blur-md">
                    <span @click="router.visit('/')" class="hover:text-primary transition-colors cursor-pointer">Home</span>
                    <span class="opacity-30">/</span>
                    <span @click="router.visit('/Account Services')" class="hover:text-primary transition-colors cursor-pointer">Accounts</span>
                    <span class="opacity-30">/</span>
                    <span class="font-bold text-primary">{{ product.name }}</span>
                </div>

                <a-row :gutter="[48, 48]">
                    <!-- Left Column: Platform Visual -->
                    <a-col :xs="24" :lg="11">
                        <div class="premium-display-card group h-full">
                            <div class="image-showcase rounded-[40px] overflow-hidden shadow-2xl relative bg-black/5 p-2 border border-white/40 glass-effect">
                                <div class="relative overflow-hidden rounded-[32px] bg-white group cursor-pointer">
                                    <img :src="product.image ? '/storage/' + product.image : '/images/placeholder.png'" class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" style="aspect-ratio: 1/1;" />
                                    
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent"></div>

                                    <div class="absolute bottom-6 left-6 z-10">
                                        <div class="badge-infinite px-4 py-2 rounded-2xl bg-orange-600 text-white font-bold text-xs flex items-center gap-2 shadow-lg">
                                            <CloudOutlined /> PREMIUM SERVICE
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Account Attributes Grid -->
                            <div class="grid grid-cols-3 gap-6 mt-8">
                                <div class="glass-stat p-5 rounded-3xl border border-white/20 text-center backdrop-blur-xl">
                                    <div class="text-[10px] uppercase tracking-widest text-secondary mb-2 opacity-60">Delivery</div>
                                    <ThunderboltFilled class="text-2xl text-yellow-500 mb-2" />
                                    <div class="text-xs font-bold">{{ product.product_metadata?.delivery_time || '5-15 Mins' }}</div>
                                </div>
                                <div class="glass-stat p-5 rounded-3xl border border-white/20 text-center backdrop-blur-xl">
                                    <div class="text-[10px] uppercase tracking-widest text-secondary mb-2 opacity-60">Warranty</div>
                                    <SafetyCertificateFilled  class="text-2xl text-green-500 mb-2" />
                                    <div class="text-xs font-bold">{{ product.product_metadata?.warranty || 'Full Period' }}</div>
                                </div>
                                <div class="glass-stat p-5 rounded-3xl border border-white/20 text-center backdrop-blur-xl">
                                    <div class="text-[10px] uppercase tracking-widest text-secondary mb-2 opacity-60">Platform</div>
                                    <AppstoreFilled class="text-2xl text-primary mb-2" />
                                    <div class="text-xs font-bold">{{ product.product_metadata?.platform || 'All Devices' }}</div>
                                </div>
                            </div>
                        </div>
                    </a-col>

                    <!-- Right Column: Interactive Purchase Panel -->
                    <a-col :xs="24" :lg="13">
                        <div class="product-purchase-panel h-full flex flex-col pt-4">
                            <!-- Header Info -->
                            <div class="category-tag mb-4 flex items-center gap-3">
                                <KeyOutlined class="text-primary text-xl" />
                                <span class="text-xs uppercase tracking-[3px] font-black text-secondary">Verified Premium Account</span>
                            </div>

                            <div class="flex items-center gap-4 mb-2">
                                <a-rate :value="product.averageRating || 0" disabled allow-half style="font-size: 14px;" />
                                <span class="text-xs font-bold text-secondary opacity-60">({{ formatNumber(product.reviewCount || 0) }} Reviews)</span>
                                <a-divider type="vertical" />
                                <span class="text-xs font-black text-primary uppercase tracking-widest">Ordered: {{ formatNumber(product.salesCount || 0) }}</span>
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
                                    <span class="text-red-500 text-xs font-black uppercase">Low Price Guarantee</span>
                                </div>
                            </div>

                            <p class="text-lg text-secondary/80 leading-relaxed mb-10 max-w-xl">
                                {{ product.description || 'Get instant access to premium features with our hand-verified accounts. Fully private, secure, and covered by our satisfaction guarantee.' }}
                            </p>

                            <!-- Account Features -->
                            <div class="account-features p-8 rounded-[40px] border border-white/20 bg-white/5 backdrop-blur-xl mb-10">
                                <h6 class="text-xs font-black uppercase tracking-[4px] mb-6 opacity-40 text-center">Inclusions</h6>
                                <a-row :gutter="[24, 24]">
                                    <a-col :span="12">
                                        <div class="flex items-start gap-4 p-4 rounded-3xl bg-white/5 border border-white/10">
                                            <div class="text-primary"><LockOutlined /></div>
                                            <div class="text-xs font-bold">100% Private Account</div>
                                        </div>
                                    </a-col>
                                    <a-col :span="12">
                                        <div class="flex items-start gap-4 p-4 rounded-3xl bg-white/5 border border-white/10">
                                            <div class="text-green-500"><SafetyOutlined /></div>
                                            <div class="text-xs font-bold">Anti-Ban Protection</div>
                                        </div>
                                    </a-col>
                                    <a-col :span="12">
                                        <div class="flex items-start gap-4 p-4 rounded-3xl bg-white/5 border border-white/10">
                                            <div class="text-yellow-500"><GlobalOutlined /></div>
                                            <div class="text-xs font-bold">VPN Friendly</div>
                                        </div>
                                    </a-col>
                                    <a-col :span="12">
                                        <div class="flex items-start gap-4 p-4 rounded-3xl bg-white/5 border border-white/10">
                                            <div class="text-blue-500"><InteractionOutlined /></div>
                                            <div class="text-xs font-bold">Renewal Applicable</div>
                                        </div>
                                    </a-col>
                                </a-row>
                            </div>

                            <!-- Button Area -->
                            <div class="flex gap-4 mb-10">
                                <a-button v-if="!isPurchased" type="primary" size="large" class="h-20 flex-1 rounded-3xl text-xl font-black shadow-xl buy-btn-gradient flex items-center justify-center" @click="handleBuy">
                                    <template #icon><ShoppingCartOutlined class="text-2xl" /></template>
                                    <span class="ml-2 uppercase tracking-widest">Order Instant Access</span>
                                </a-button>

                                <a-button v-else type="primary" size="large" class="h-20 flex-1 rounded-3xl text-xl font-black bg-green-600 border-green-600 shadow-xl flex items-center justify-center" @click="handleAccess">
                                    <template #icon><UserOutlined class="text-2xl" /></template>
                                    <span class="ml-2 uppercase tracking-widest">View Login Credentials</span>
                                </a-button>
                            </div>

                        </div>
                    </a-col>
                </a-row>
            </div>
        </div>
    </Layout>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import { 
    ShoppingCartOutlined, KeyOutlined, LockOutlined,
    SafetyCertificateFilled, GlobalOutlined, ThunderboltFilled,
    AppstoreFilled, CloudOutlined, SafetyOutlined, InteractionOutlined,
    UserOutlined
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

const isPurchased = ref(props.isPurchased || false);

const handleBuy = () => {
    message.loading("Verifying account availability...", 1.2).then(() => {
        isPurchased.value = true;
        message.success("Purchase Confirmed! Access credentials sent to your email.");
    });
};

const handleAccess = () => {
    message.info("Login details: Check your registered email or profile dashboard.");
};
</script>

<style scoped>
.account-detail-wrapper {
    min-height: 100vh;
}
.modern-bg {
    background: radial-gradient(circle at 10% 20%, rgba(246, 173, 85, 0.08) 0%, transparent 40%),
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

@media (max-width: 992px) {
    .text-7xl { font-size: 3.5rem; }
    .product-purchase-panel { padding-top: 2rem; }
}
</style>
