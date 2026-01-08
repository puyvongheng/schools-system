<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { ref, computed, onMounted } from "vue";
import { notification, theme } from "ant-design-vue";
import axios from "axios";
import { router } from "@inertiajs/vue3";
import { 
    CreditCardOutlined, 
    WalletOutlined, 
    EnvironmentOutlined, 
    DollarOutlined,
    CopyOutlined,
    ShopOutlined,
    UploadOutlined,
    FileImageOutlined
} from '@ant-design/icons-vue';

const { useToken } = theme;
const { token } = useToken();

const props = defineProps({
    items: { type: Array, default: () => [] }
});

const cartItems = ref(
    (props.items || []).map(item => ({
        ...item,
        qty: item.qty || 1,
        price: Number(item.price || 0),
        image: item.image?.startsWith("http") ? item.image : `/storage/${item.image}`
    }))
);

// --- 📍 ADDRESS ---
const addresses = ref([]);
const selectedAddressId = ref(null);
// Mock Address
onMounted(() => {
    addresses.value = [
        { id: 1, title: 'Home', phone: '012 333 444', detail: '#12, St 2004, Phnom Penh' },
    ];
    if (addresses.value.length) selectedAddressId.value = addresses.value[0].id;
});

// --- 💰 WALLET ---
const wallet = ref({ balance: 0, currency: "USD" });
axios.get("/wallet").then(res => wallet.value = res.data.wallet).catch(() => {});

const total = computed(() => cartItems.value.reduce((sum, i) => sum + i.qty * i.price, 0));

// --- 💳 PAYMENT METHODS ---
// 1=COD, 2=ABA, 3=Wing, 4=Wallet, 5=Pay at Shop
const payment_method_id = ref(1);

const bankDetails = {
    2: { 
        name: 'ABA Bank', 
        acc_name: 'MY SHOP', 
        acc_num: '001 123 456', 
        qr: 'https://upload.wikimedia.org/wikipedia/commons/d/d0/QR_code_for_mobile_English_Wikipedia.svg', 
        color: '#00579c' 
    },
    3: { 
        name: 'Wing Bank', 
        acc_name: 'MY SHOP', 
        acc_num: '012 999 888', 
        qr: 'https://upload.wikimedia.org/wikipedia/commons/d/d0/QR_code_for_mobile_English_Wikipedia.svg', 
        color: '#9bc33b' 
    }
};

// --- 📸 UPLOAD PROOF LOGIC ---
const fileList = ref([]); // Store uploaded file

const beforeUpload = (file) => {
    const isImage = file.type === 'image/jpeg' || file.type === 'image/png';
    if (!isImage) {
        notification.error({ message: 'You can only upload JPG/PNG file!' });
        return false;
    }
    fileList.value = [file]; // Only allow 1 image
    return false; // Prevent auto upload
};

const handleRemove = () => {
    fileList.value = [];
};


// --- 🚀 SUBMIT ORDER (Using FormData) ---
const loading = ref(false);

const submitOrder = () => {
    if (cartItems.value.length === 0) return notification.error({ message: "Cart empty" });
    if (!selectedAddressId.value) return notification.error({ message: "Address Required" });

    // Validation: Require Image for Bank Transfer
    if ([2, 3].includes(payment_method_id.value) && fileList.value.length === 0) {
        return notification.warning({ 
            message: "Receipt Required", 
            description: "Please upload your payment receipt (វិក្កយបត្រ)." 
        });
    }

    if (payment_method_id.value === 4 && wallet.value.balance < total.value) {
        return notification.error({ message: "Insufficient Wallet Balance" });
    }

    loading.value = true;

    // Use FormData for File Upload
    const formData = new FormData();
    formData.append('payment_method_id', payment_method_id.value);
    formData.append('address_id', selectedAddressId.value);
    
    // Append Items as JSON string or Array loop
    formData.append('items', JSON.stringify(cartItems.value.map(item => ({
        variant_id: item.variant_id,
        qty: item.qty
    }))));

    // Append Image if exists
    if (fileList.value.length > 0) {
        formData.append('payment_proof', fileList.value[0]);
    }

    axios.post("/createOrder", formData, {
        headers: { 'Content-Type': 'multipart/form-data' }
    })
    .then(res => {
        notification.success({ message: "Order Placed!" });
        router.visit(`/orders/${res.data.order_id}`);
    })
    .catch(err => {
        notification.error({ message: "Failed", description: err.response?.data?.message });
    })
    .finally(() => loading.value = false);
};

const copyToClipboard = (text) => {
    navigator.clipboard.writeText(text);
    notification.info({ message: 'Copied' });
};
</script>

<template>
    <AuthenticatedLayout>
        <div class="checkout-wrapper" :style="{ background: token.colorBgLayout }">
            <div class="checkout-container">

                <h2 class="page-title">🧾 Checkout</h2>

                <!-- 📍 ADDRESS -->
                <a-card class="mb-4 modern-card" :bordered="false">
                    <template #title>
                        <span class="card-title"><EnvironmentOutlined /> Delivery Address</span>
                    </template>
                    <a-radio-group v-model:value="selectedAddressId" class="w-100">
                        <div v-for="addr in addresses" :key="addr.id" 
                             class="address-item" :class="{ 'selected-addr': selectedAddressId === addr.id }"
                             @click="selectedAddressId = addr.id">
                            <a-radio :value="addr.id">
                                <strong>{{ addr.title }}</strong> - {{ addr.phone }} <br>
                                <span class="text-muted">{{ addr.detail }}</span>
                            </a-radio>
                        </div>
                    </a-radio-group>
                </a-card>

                <!-- 🛒 ITEMS SUMMARY -->
                <a-card class="mb-4 modern-card" :bordered="false">
                    <template #title><span class="card-title"><WalletOutlined /> Order Summary</span></template>
                    <div v-for="item in cartItems" :key="item.variant_id" class="cart-row">
                        <a-image :src="item.image" :preview="false" class="item-img" />
                        <div class="cart-info">
                            <div class="name">{{ item.name }}</div>
                            <div class="price">${{ item.price.toFixed(2) }} x {{ item.qty }}</div>
                        </div>
                        <div class="subtotal">${{ (item.price * item.qty).toFixed(2) }}</div>
                    </div>
                    <a-divider />
                    <div class="total-row">
                        <span>Total Amount</span>
                        <span class="total-price">${{ total.toFixed(2) }}</span>
                    </div>
                </a-card>

                <!-- 💳 PAYMENT METHOD -->
                <a-card class="mb-4 modern-card" :bordered="false">
                    <template #title>
                        <span class="card-title"><CreditCardOutlined /> Payment Method</span>
                    </template>

                    <a-radio-group v-model:value="payment_method_id" class="payment-grid">
                        
                        <!-- 1. COD -->
                        <div class="payment-option" :class="{ active: payment_method_id === 1 }" @click="payment_method_id = 1">
                            <a-radio :value="1"><DollarOutlined /> Cash On Delivery</a-radio>
                        </div>

                        <!-- 2. ABA -->
                        <div class="payment-option" :class="{ active: payment_method_id === 2 }" @click="payment_method_id = 2">
                            <a-radio :value="2"><b style="color:#00579c">ABA Pay</b> (Scan)</a-radio>
                        </div>

                        <!-- 3. Wing -->
                        <div class="payment-option" :class="{ active: payment_method_id === 3 }" @click="payment_method_id = 3">
                            <a-radio :value="3"><b style="color:#9bc33b">Wing Pay</b> (Scan)</a-radio>
                        </div>

                        <!-- 4. Wallet -->
                        <div class="payment-option" :class="{ active: payment_method_id === 4 }" @click="payment_method_id = 4">
                            <a-radio :value="4">My Wallet (${{ wallet.balance }})</a-radio>
                        </div>

                        <!-- 5. SHOP DIRECT -->
                        <div class="payment-option" :class="{ active: payment_method_id === 5 }" @click="payment_method_id = 5">
                            <a-radio :value="5"><ShopOutlined /> Pay at Shop / Pickup</a-radio>
                        </div>

                    </a-radio-group>

                    <!-- 🏦 BANK TRANSFER UI (For ABA & Wing) -->
                    <div v-if="[2, 3].includes(payment_method_id)" class="bank-info-box mt-4">
                        <div class="bank-header" :style="{ backgroundColor: bankDetails[payment_method_id].color }">
                            Scan to Pay
                        </div>
                        <div class="bank-body text-center">
                            <img :src="bankDetails[payment_method_id].qr" class="qr-code" />
                            <div class="mb-2">
                                <div>{{ bankDetails[payment_method_id].acc_name }}</div>
                                <div class="font-bold text-lg">
                                    {{ bankDetails[payment_method_id].acc_num }} 
                                    <CopyOutlined class="copy-icon" @click="copyToClipboard(bankDetails[payment_method_id].acc_num)" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 🏪 SHOP DIRECT INFO -->
                    <div v-if="payment_method_id === 5" class="shop-info-box mt-4">
                        <EnvironmentOutlined /> 
                        <b>Shop Location:</b> #123, Street ABC, Phnom Penh.
                        <div class="text-xs text-muted mt-1">Open: 8:00 AM - 8:00 PM</div>
                    </div>

                    <!-- 📸 UPLOAD RECEIPT (Required for Banks, Optional for Shop) -->
                    <div v-if="[2, 3, 5].includes(payment_method_id)" class="upload-section mt-4">
                        <a-divider>Upload Payment Proof (វិក្កយបត្រ)</a-divider>
                        
                        <a-upload
                            :file-list="fileList"
                            :before-upload="beforeUpload"
                            @remove="handleRemove"
                            list-type="picture-card"
                            class="upload-box"
                        >
                            <div v-if="fileList.length < 1">
                                <UploadOutlined />
                                <div style="margin-top: 8px">Upload Receipt</div>
                            </div>
                        </a-upload>
                        <div class="text-xs text-muted mt-1 text-center">
                            {{ payment_method_id === 5 ? '(Optional if paying cash at shop)' : '(Required for Bank Transfer)' }}
                        </div>
                    </div>

                    <!-- 👛 WALLET CHECK -->
                    <div v-if="payment_method_id === 4" class="mt-4 text-center">
                        <div v-if="wallet.balance < total" class="text-danger">
                            Insufficient Balance. Needs ${{ (total - wallet.balance).toFixed(2) }} more.
                        </div>
                        <div v-else class="text-success">
                            Balance Sufficient. Remaining: ${{ (wallet.balance - total).toFixed(2) }}
                        </div>
                    </div>

                </a-card>

                <!-- SUBMIT -->
                <a-button 
                    type="primary" block size="large" class="submit-btn"
                    :loading="loading"
                    :disabled="payment_method_id === 4 && wallet.balance < total" 
                    @click="submitOrder"
                >
                    Place Order (${{ total.toFixed(2) }})
                </a-button>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.checkout-wrapper { min-height: 100vh; padding-bottom: 50px; }
.checkout-container { max-width: 600px; margin: 0 auto; padding: 20px 16px; }
.page-title { font-size: 24px; font-weight: 800; margin-bottom: 20px; }
.modern-card { border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.03); overflow: hidden; }

/* Address */
.address-item { border: 1px solid #f0f0f0; padding: 10px; border-radius: 8px; margin-bottom: 8px; cursor: pointer; }
.address-item.selected-addr { border-color: #1890ff; background: #f0f7ff; }

/* Cart Row */
.cart-row { display: flex; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px solid #f5f5f5; }
.item-img :deep(img) { width: 50px; height: 50px; border-radius: 6px; object-fit: cover; }
.cart-info { flex: 1; }
.subtotal { font-weight: 700; }
.total-row { display: flex; justify-content: space-between; font-size: 16px; font-weight: 700; margin-top: 10px; }
.total-price { color: #ff4d4f; font-size: 20px; }

/* Payment */
.payment-grid { display: flex; flex-direction: column; gap: 8px; width: 100%; }
.payment-option { border: 1px solid #eee; padding: 12px; border-radius: 8px; cursor: pointer; transition: 0.2s; }
.payment-option:hover { background: #fafafa; }
.payment-option.active { border-color: #1890ff; background: #f0f7ff; }

/* Bank & Upload */
.bank-info-box { border: 1px solid #eee; border-radius: 12px; overflow: hidden; }
.bank-header { color: #fff; padding: 8px; font-weight: 600; text-align: center; }
.qr-code { width: 150px; margin: 15px auto; display: block; }
.copy-icon { cursor: pointer; color: #1890ff; margin-left: 5px; }

.upload-section { background: #fafafa; padding: 15px; border-radius: 8px; border: 1px dashed #d9d9d9; display: flex; flex-direction: column; align-items: center; }
.upload-box { margin-top: 10px; }

.shop-info-box { background: #fffbe6; border: 1px solid #ffe58f; padding: 10px; border-radius: 8px; text-align: center; font-size: 13px; }

.submit-btn { height: 50px; font-size: 16px; font-weight: 700; border-radius: 25px; margin-top: 10px; box-shadow: 0 4px 15px rgba(24, 144, 255, 0.3); }
.text-danger { color: #ff4d4f; } .text-success { color: #52c41a; }
</style>