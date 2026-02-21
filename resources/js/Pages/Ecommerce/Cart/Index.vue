<template>
    <AuthenticatedLayout :showBottomNav="false">
        <div class="cart-page-wrapper" :style="{ background: token.colorBgLayout }">
            <!-- Background Orbs -->
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>

            <div class="page-container" :style="{ background: isDarkMode ? 'transparent' : token.colorBgContainer }">
                <!-- Header -->
                <div class="cart-header sticky-top" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.8)' : 'rgba(255, 255, 255, 0.9)', backdropFilter: 'blur(20px)', borderBottom: `1px solid ${token.colorBorderSecondary}` }">
                    <div class="px-3 py-3 d-flex align-items-center justify-content-between">
                         <a-button type="text" shape="circle" size="large" @click="$inertia.visit('/product')">
                            <template #icon><LeftOutlined :style="{ fontSize: '20px', color: token.colorText }" /></template>
                        </a-button>
                        
                        <div class="header-title flex-1 text-center">
                             <span class="fw-bold" style="font-size: 18px;" :style="{ color: token.colorTextHeading }">Shopping Cart</span>
                             <span class="ms-2 text-secondary" style="font-size: 14px;">({{ items.length }})</span>
                        </div>

                        <div style="width: 40px;"></div> <!-- Spacer to center title -->
                    </div>
                </div>

                <div class="cart-body px-3 py-4">
                    <!-- LOADING -->
                    <div v-if="loading" class="center-state py-10">
                        <a-spin size="large" />
                    </div>

                    <!-- EMPTY -->
                    <div v-else-if="items.length === 0" class="center-state empty-box py-10" data-aos="fade-up">
                        <a-empty description="Your cart is currently empty">
                            <a-button type="primary" danger shape="round" size="large" @click="$inertia.visit('/product')">Browse Products</a-button>
                        </a-empty>
                    </div>

                    <!-- CART LIST -->
                    <div v-else class="pb-32">
                        <a-row :gutter="24">
                            <!-- Left Column: Cart Items -->
                            <a-col :xs="24" :lg="16">
                                <div class="mb-3 d-flex justify-content-between align-items-center">
                                    <a-checkbox 
                                        :checked="items.length > 0 && selected.length === items.length"
                                        :indeterminate="selected.length > 0 && selected.length < items.length"
                                        @change="toggleGlobalSelect"
                                        :style="{ color: token.colorText }"
                                    >
                                        <span class="ms-1 fw-bold">Select All ({{ items.length }} items)</span>
                                    </a-checkbox>
                                    <a-button type="link" danger v-if="selected.length > 0" @click="removeSelected">Delete</a-button>
                                </div>

                                <!-- SHOP GROUP -->
                                <div 
                                    v-for="shop in grouped" 
                                    :key="shop.shop_id" 
                                    class="shop-group mb-6 rounded-4 border glass-card"
                                    :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.3)' : 'rgba(255, 255, 255, 0.5)', borderColor: token.colorBorderSecondary }"
                                    data-aos="fade-up"
                                >
                                    <!-- Shop Header -->
                                    <div class="shop-header px-4 py-3 d-flex align-items-center gap-3 border-bottom" :style="{ background: isDarkMode ? 'rgba(0,0,0,0.1)' : 'rgba(0,0,0,0.02)', borderBottomColor: token.colorBorderSecondary }">
                                        <a-checkbox 
                                            :checked="isShopFullySelected(shop)" 
                                            @click.stop="toggleShopSelect(shop)" 
                                        />
                                        <div class="shop-info d-flex align-items-center gap-2 cursor-pointer" @click="visitShop(shop.shop_id)">
                                            <ShopOutlined :style="{ color: token.colorPrimary }" />
                                            <span class="fw-bold" :style="{ color: token.colorTextHeading }">{{ shop.shop_name }}</span>
                                            <RightOutlined style="font-size: 10px;" :style="{ color: token.colorTextDescription }" />
                                        </div>
                                    </div>

                                    <!-- Items -->
                                    <div class="shop-items">
                                        <div 
                                            v-for="item in shop.items" 
                                            :key="item.variant_id" 
                                            class="cart-item p-4 d-flex gap-3 border-bottom last-child-no-border"
                                            :style="{ background: selected.includes(item.variant_id) ? (isDarkMode ? 'rgba(22, 119, 255, 0.1)' : 'rgba(22, 119, 255, 0.05)') : 'transparent', borderBottomColor: token.colorBorderSecondary }"
                                        >
                                            <div class="item-checkbox d-flex align-items-center">
                                                <a-checkbox 
                                                    :checked="selected.includes(item.variant_id)" 
                                                    @change="toggleItem(item.variant_id)" 
                                                />
                                            </div>

                                            <div class="item-img-box rounded-3 border" :style="{ width: '90px', height: '90px', overflow: 'hidden', flexShrink: 0, borderColor: token.colorBorderSecondary }">
                                                <img :src="item.image" class="w-100 h-100 object-fit-cover" />
                                            </div>

                                            <div class="item-content flex-1 d-flex flex-column justify-content-between">
                                                <div>
                                                    <div class="d-flex justify-content-between align-items-start">
                                                        <div class="item-title fw-medium text-truncate-2" :style="{ fontSize: '14px', color: token.colorText }">{{ item.name }}</div>
                                                        <a-button type="text" size="small" @click="removeItem(item.variant_id)">
                                                            <DeleteOutlined :style="{ color: token.colorTextDescription }" />
                                                        </a-button>
                                                    </div>
                                                    <div v-if="item.variant" class="mt-1">
                                                        <a-tag color="default" class="rounded-pill px-2" :style="{ fontSize: '11px', background: token.colorFillSecondary, border: 'none', color: token.colorTextSecondary }">{{ item.variant }}</a-tag>
                                                    </div>
                                                </div>

                                                <div class="d-flex justify-content-between align-items-end mt-2">
                                                    <div class="item-price fw-bold" :style="{ fontSize: '18px', color: '#ff4d4f' }">
                                                        ${{ item.price.toFixed(2) }}
                                                    </div>
                                                    <div class="qty-stepper">
                                                        <a-button-group size="middle" class="glass-btn-group">
                                                            <a-button :disabled="item.qty <= 1" @click="updateQty(item, -1)" :style="{ background: token.colorFillSecondary, border: 'none' }">
                                                                <MinusOutlined />
                                                            </a-button>
                                                            <div class="px-3 d-flex align-items-center" :style="{ minWidth: '40px', justifyContent: 'center', background: token.colorBgContainer, color: token.colorText }">
                                                                {{ item.qty }}
                                                            </div>
                                                            <a-button @click="updateQty(item, 1)" :style="{ background: token.colorFillSecondary, border: 'none' }">
                                                                <PlusOutlined />
                                                            </a-button>
                                                        </a-button-group>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </a-col>

                            <!-- Right Column: Order Summary (Desktop) -->
                            <a-col :xs="24" :lg="8" class="d-none d-lg-block">
                                <div class="order-summary p-4 rounded-4 border glass-card"
                                    :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.3)' : 'rgba(255, 255, 255, 0.5)', borderColor: token.colorBorderSecondary }"
                                >
                                    <h4 class="fw-bold mb-4" :style="{ color: token.colorTextHeading }">Order Summary</h4>
                                    
                                    <div class="d-flex justify-content-between mb-3">
                                        <span :style="{ color: token.colorTextDescription }">Subtotal</span>
                                        <span class="fw-bold" :style="{ color: token.colorText }">${{ grandTotal.toFixed(2) }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-3">
                                        <span :style="{ color: token.colorTextDescription }">Shipping</span>
                                        <span class="fw-bold" :style="{ color: token.colorText }">Calculated at checkout</span>
                                    </div>

                                    <a-divider :style="{ borderColor: token.colorBorderSecondary }" />

                                    <div class="d-flex justify-content-between mb-4">
                                        <span class="fw-bold fs-5" :style="{ color: token.colorTextHeading }">Total</span>
                                        <span class="fw-bold fs-4" :style="{ color: '#ff4d4f' }">${{ grandTotal.toFixed(2) }}</span>
                                    </div>

                                    <a-button 
                                        type="primary" 
                                        danger 
                                        shape="round" 
                                        size="large"
                                        block
                                        class="premium-checkout-btn fw-bold"
                                        style="height: 50px;"
                                        :disabled="selected.length === 0"
                                        @click="checkout"
                                    >
                                        Checkout Now ({{ selected.length }})
                                    </a-button>

                                    <div class="mt-3 text-center">
                                        <span class="small" :style="{ color: token.colorTextDescription }">
                                            <SafetyCertificateOutlined class="me-1" /> Secure Checkout
                                        </span>
                                    </div>
                                </div>
                            </a-col>
                        </a-row>
                    </div>
                </div>

                <!-- FOOTER (Mobile Only) -->
                <div 
                    v-if="items.length > 0" 
                    class="fixed-bottom-checkout border-top d-lg-none"
                    :style="{ background: isDarkMode ? 'rgba(15, 23, 42, 0.8)' : 'rgba(255, 255, 255, 0.8)', backdropFilter: 'blur(20px)', borderTopColor: token.colorBorderSecondary }"
                >
                    <a-flex align="center" justify="space-between" class="h-full px-4">
                        <div class="footer-left">
                            <a-checkbox 
                                :checked="items.length > 0 && selected.length === items.length"
                                :indeterminate="selected.length > 0 && selected.length < items.length"
                                @change="toggleGlobalSelect"
                                :style="{ color: token.colorText }"
                            >
                                <span class="ms-1" style="font-size: 14px;">All</span>
                            </a-checkbox>
                        </div>

                        <div class="footer-right d-flex align-items-center gap-3">
                            <div class="total-info text-end">
                                <div :style="{ fontSize: '10px', color: token.colorTextDescription }">Total</div>
                                <div class="fw-bold" :style="{ fontSize: '16px', color: '#ff4d4f' }">${{ grandTotal.toFixed(2) }}</div>
                            </div>
                            <a-button 
                                type="primary" 
                                danger 
                                shape="round" 
                                size="large"
                                :disabled="selected.length === 0"
                                @click="checkout"
                                class="premium-checkout-btn"
                            >
                                Checkout ({{ selected.length }})
                            </a-button>
                        </div>
                    </a-flex>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Pages/Ecommerce/layout/Index.vue'
    import { ref, computed, onMounted } from 'vue';
    import axios from 'axios';
    import { theme, Modal } from 'ant-design-vue';
    import { router } from '@inertiajs/vue3';
    import { 
        DeleteOutlined, RightOutlined, MinusOutlined, 
        PlusOutlined, ShopOutlined, LeftOutlined, EllipsisOutlined
    } from '@ant-design/icons-vue';
    import { isDarkMode } from '@/theme/store/theme'
    import AOS from 'aos'
    import 'aos/dist/aos.css'

    const { useToken } = theme;
    const { token } = useToken();

    const items = ref([]);
    const loading = ref(true);
    const selected = ref([]);

    const loadCart = async () => {
        loading.value = true;
        try {
            const res = await axios.get('/cart/list');
            items.value = (res.data.items || []).map(i => ({
                ...i,
                image: i.image ? (i.image.startsWith('http') ? i.image : `/storage/${i.image}`) : '/images/placeholder.png',
                price: Number(i.price || 0),
                qty: Number(i.qty || 1),
                shop_id: i.shop_id || 0,
                shop_name: i.shop_name || 'Official Store',
            }));
        } catch (e) {
            console.error("Cart Error", e);
        } finally {
            loading.value = false;
            selected.value = selected.value.filter(id => items.value.find(i => i.variant_id === id));
        }
    };

    onMounted(() => {
        loadCart();
        AOS.init({ duration: 800, once: true });
    });

    const grouped = computed(() => {
        const map = {};
        for (const it of items.value) {
            const sid = it.shop_id;
            if (!map[sid]) map[sid] = { ...it, items: [] };
            map[sid].items.push(it);
        }
        return Object.values(map);
    });

    const grandTotal = computed(() => {
        return items.value.reduce((total, item) => {
            return selected.value.includes(item.variant_id) ? total + (item.price * item.qty) : total;
        }, 0);
    });

    const toggleItem = (id) => {
        if (selected.value.includes(id)) {
            selected.value = selected.value.filter(i => i !== id);
        } else {
            selected.value = [...selected.value, id];
        }
    };

    const toggleGlobalSelect = () => {
        if (selected.value.length === items.value.length) {
            selected.value = [];
        } else {
            selected.value = items.value.map(i => i.variant_id);
        }
    };

    const isShopFullySelected = (shop) => shop.items.every(i => selected.value.includes(i.variant_id));

    const toggleShopSelect = (shop) => {
        const shopIds = shop.items.map(i => i.variant_id);
        if (isShopFullySelected(shop)) {
            selected.value = selected.value.filter(id => !shopIds.includes(id));
        } else {
            selected.value = [...new Set([...selected.value, ...shopIds])];
        }
    };

    const updateQty = async (item, change) => {
        const newQty = item.qty + change;
        if (newQty < 1) return;
        item.qty = newQty;
        try { await axios.post(`/cart/update/${item.variant_id}`, { qty: newQty }); } catch (e) {}
    };

    const removeItem = (id) => {
        Modal.confirm({
            title: 'Delete Item?',
            okText: 'Delete',
            okType: 'danger',
            onOk: async () => {
                try {
                    await axios.delete(`/cart/remove/${id}`);
                    items.value = items.value.filter(i => i.variant_id !== id);
                    selected.value = selected.value.filter(s => s !== id);
                } catch (e) {}
            }
        });
    };

    const checkout = () => {
        if (!selected.value.length) return;
        router.post('/checkout', { items: items.value.filter(i => selected.value.includes(i.variant_id)) });
    };

    const visitShop = (id) => window.location.href = `/shops/${id}`;
</script>

<style scoped>
    .cart-page-wrapper {
        min-height: 100vh;
        position: relative;
        overflow: hidden;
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
        max-width: 800px;
        margin: 0 auto;
        min-height: 100vh;
        position: relative;
        z-index: 1;
    }

    .sticky-top {
        position: sticky;
        top: 0;
        z-index: 1000;
    }

    .mobile-header {
        transition: all 0.3s;
    }

    .glass-card {
        backdrop-filter: blur(20px);
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    }

    .last-child-no-border:last-child {
        border-bottom: none !important;
    }

    .text-truncate-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .fixed-bottom-checkout {
        position: fixed;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 100%;
        max-width: 800px;
        height: 85px;
        z-index: 1000;
        box-shadow: 0 -4px 15px rgba(0,0,0,0.1);
    }

    .premium-checkout-btn {
        box-shadow: 0 8px 16px rgba(255, 77, 79, 0.2);
    }

    @media (max-width: 768px) {
        .page-container, .fixed-bottom-checkout {
            max-width: 100%;
        }
    }
</style>
