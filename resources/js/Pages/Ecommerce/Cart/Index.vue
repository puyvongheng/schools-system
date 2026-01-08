<template>
    <AuthenticatedLayout>
        <div class="cart-wrapper" :style="{ backgroundColor: token.colorBgLayout }">
            
            <div class="cart-container">

                <!-- Header -->
                <div class="header-section">
                    <a-typography-title :level="3" class="m-0">
                        Shopping Cart <span class="count-badge" :style="{ background: token.colorFillAlter, color: token.colorTextSecondary }">({{ items.length }})</span>
                    </a-typography-title>
                </div>

                <!-- LOADING -->
                <div v-if="loading" class="center-state">
                    <a-spin size="large" />
                </div>

                <!-- EMPTY -->
                <div v-else-if="items.length === 0" class="center-state empty-box" :style="{ background: token.colorBgContainer, borderRadius: token.borderRadiusLG + 'px' }">
                    <a-empty description="Your cart is currently empty">
                        <a-button type="primary" href="/products">Browse Products</a-button>
                    </a-empty>
                </div>

                <!-- CART LIST -->
                <div v-else>
                    
                    <!-- SHOP GROUP -->
                    <div 
                        v-for="shop in grouped" 
                        :key="shop.shop_id" 
                        class="shop-card"
                        :style="{ background: token.colorBgContainer, borderRadius: token.borderRadiusLG + 'px', border: `1px solid ${token.colorBorderSecondary}` }"
                    >
                        <!-- Shop Header -->
                        <div class="shop-header" :style="{ borderBottom: `1px solid ${token.colorSplit}` }">
                            <!-- ✅ FIX 1: Shop Checkbox -->
                            <a-checkbox 
                                :checked="isShopFullySelected(shop)" 
                                @click.stop="toggleShopSelect(shop)" 
                            />
                            
                            <div class="shop-info" @click="visitShop(shop.shop_id)">
                                <a-avatar :src="shop.shop_logo" :size="24" shape="square">
                                    {{ shop.shop_name?.charAt(0) }}
                                </a-avatar>
                                <a-typography-text strong>{{ shop.shop_name }}</a-typography-text>
                                <RightOutlined :style="{ fontSize: '10px', color: token.colorTextQuaternary }" />
                            </div>
                        </div>

                        <!-- Items -->
                        <div class="shop-items">
                            <div 
                                v-for="item in shop.items" 
                                :key="item.variant_id" 
                                class="cart-item"
                                :class="{ 'item-selected': selected.includes(item.variant_id) }"
                                :style="{ borderBottom: `1px solid ${token.colorSplit}` }"
                            >
                                <!-- ✅ FIX 2: Individual Item Checkbox -->
                                <div class="item-checkbox">
                                    <a-checkbox 
                                        :checked="selected.includes(item.variant_id)" 
                                        @change="toggleItem(item.variant_id)" 
                                    />
                                </div>

                                <!-- Image -->
                                <div class="item-img-box" :style="{ border: `1px solid ${token.colorBorderSecondary}` }">
                                    <a-image :src="item.image" :preview="false" class="full-img" />
                                </div>

                                <!-- Content -->
                                <div class="item-content">
                                    <div class="item-row-top">
                                        <a-typography-text class="item-title" :style="{ color: token.colorText }" ellipsis :content="item.name" />
                                        <a-button type="text" size="small" class="del-btn" @click="removeItem(item.variant_id)">
                                            <DeleteOutlined :style="{ color: token.colorTextTertiary }" />
                                        </a-button>
                                    </div>

                                    <div v-if="item.variant" class="mb-2">
                                        <a-tag :bordered="false" :color="token.colorFillAlter">
                                            <span :style="{ color: token.colorTextSecondary }">{{ item.variant }}</span>
                                        </a-tag>
                                    </div>

                                    <div class="item-row-bottom">
                                        <div class="price-box">
                                            <a-typography-text strong :style="{ color: token.colorPrimary, fontSize: '16px' }">
                                                ${{ item.price.toFixed(2) }}
                                            </a-typography-text>
                                        </div>

                                        <div class="stepper-box">
                                            <a-button-group size="small">
                                                <a-button :disabled="item.qty <= 1" @click="updateQty(item, -1)">
                                                    <MinusOutlined />
                                                </a-button>
                                                <a-button type="default" style="pointer-events: none; width: 40px;" :style="{ color: token.colorText }">
                                                    {{ item.qty }}
                                                </a-button>
                                                <a-button @click="updateQty(item, 1)">
                                                    <PlusOutlined />
                                                </a-button>
                                            </a-button-group>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FOOTER -->
            <div 
                v-if="items.length > 0" 
                class="checkout-footer"
                :style="{ background: token.colorBgContainer, borderTop: `1px solid ${token.colorSplit}`, boxShadow: token.boxShadow }"
            >
                <div class="footer-inner">
                    <div class="footer-left">
                        <!-- ✅ FIX 3: Global Select Checkbox -->
                        <a-checkbox 
                            :checked="items.length > 0 && selected.length === items.length"
                            :indeterminate="selected.length > 0 && selected.length < items.length"
                            @change="toggleGlobalSelect"
                        >
                            Select All
                        </a-checkbox>
                    </div>

                    <div class="footer-right">
                        <div class="total-section">
                            <a-typography-text type="secondary" class="total-label">Total:</a-typography-text>
                            <a-typography-text strong :style="{ color: token.colorPrimary, fontSize: '18px', lineHeight: 1 }">
                                ${{ grandTotal.toFixed(2) }}
                            </a-typography-text>
                        </div>
                        
                        <a-button 
                            type="primary" 
                            shape="round" 
                            size="large"
                            class="checkout-btn"
                            :disabled="selected.length === 0"
                            @click="checkout"
                        >
                            Checkout ({{ selected.length }})
                        </a-button>
                    </div>
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';
import { theme, notification, Modal } from 'ant-design-vue';
import { router } from '@inertiajs/vue3';
import { DeleteOutlined, RightOutlined, MinusOutlined, PlusOutlined } from '@ant-design/icons-vue';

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
        // Sync selected items in case item was removed
        selected.value = selected.value.filter(id => items.value.find(i => i.variant_id === id));
    }
};

onMounted(loadCart);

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

// ✅ FIX 4: Single Toggle Logic
const toggleItem = (id) => {
    if (selected.value.includes(id)) {
        selected.value = selected.value.filter(i => i !== id);
    } else {
        selected.value = [...selected.value, id];
    }
};

// ✅ FIX 5: Global Toggle Logic
const toggleGlobalSelect = () => {
    if (selected.value.length === items.value.length) {
        selected.value = [];
    } else {
        selected.value = items.value.map(i => i.variant_id);
    }
};

const isShopFullySelected = (shop) => shop.items.every(i => selected.value.includes(i.variant_id));

// ✅ FIX 6: Shop Toggle Logic
const toggleShopSelect = (shop) => {
    const shopIds = shop.items.map(i => i.variant_id);
    if (isShopFullySelected(shop)) {
        // Unselect all items in this shop
        selected.value = selected.value.filter(id => !shopIds.includes(id));
    } else {
        // Select all items in this shop (merge unique)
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
.cart-wrapper { min-height: 100vh; padding-bottom: 100px; transition: background-color 0.3s; }
.cart-container { max-width: 800px; margin: 0 auto; padding: 24px 16px; }
.header-section { display: flex; align-items: center; margin-bottom: 24px; }
.count-badge { font-size: 14px; padding: 2px 8px; border-radius: 12px; margin-left: 8px; }
.center-state { text-align: center; padding: 60px 0; }
.shop-card { margin-bottom: 16px; overflow: hidden; transition: all 0.3s ease; }
.shop-header { padding: 12px 16px; display: flex; align-items: center; gap: 12px; }
.shop-info { display: flex; align-items: center; gap: 8px; cursor: pointer; }
.cart-item { display: flex; padding: 16px; transition: background-color 0.2s; }
.cart-item.item-selected { background-color: rgba(24, 144, 255, 0.02); }
.item-checkbox { display: flex; align-items: center; margin-right: 12px; }
.item-img-box { width: 80px; height: 80px; border-radius: 8px; overflow: hidden; margin-right: 16px; flex-shrink: 0; }
.full-img { width: 100%; height: 100%; object-fit: cover; }
.item-content { flex: 1; display: flex; flex-direction: column; justify-content: space-between; }
.item-row-top { display: flex; justify-content: space-between; align-items: flex-start; }
.item-title { font-size: 14px; line-height: 1.4; margin-right: 8px; flex: 1; }
.item-row-bottom { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 8px; }
.checkout-footer { position: fixed; bottom: 0; left: 0; width: 100%; z-index: 100; padding: 12px 0; }
.footer-inner { max-width: 800px; margin: 0 auto; padding: 0 16px; display: flex; justify-content: space-between; align-items: center; }
.footer-right { display: flex; align-items: center; gap: 20px; }
.total-section { text-align: right; display: flex; flex-direction: column; justify-content: center; }
</style>