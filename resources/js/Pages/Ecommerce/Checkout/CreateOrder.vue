<template>
    <AuthenticatedLayout :showBottomNav="false">
        <div class="page-container bg-white">
            <!-- Mobile-Style Top Header -->
            <div class="mobile-header sticky-top">
                <a-flex align="center" gap="small" class="px-3 py-2 bg-white">
                    <a-button type="text" shape="circle" @click="$inertia.visit('/myCart')">
                        <template #icon><LeftOutlined style="font-size: 20px;" /></template>
                    </a-button>
                    <div class="header-title flex-1 text-center fw-bold" style="font-size: 18px;">
                        {{ t('checkout_label') }}
                    </div>
                    <a-button type="text" shape="circle">
                        <template #icon><EllipsisOutlined style="font-size: 20px;" /></template>
                    </a-button>
                </a-flex>
            </div>

            <div class="checkout-body px-3 py-4 pb-32">
                <!-- 📍 ADDRESS SECTION -->
                <section class="mb-6" v-if="!isAllDigital">
                    <div class="section-title d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-bold d-flex align-items-center gap-2">
                            <EnvironmentOutlined class="text-danger" /> {{ t('delivery_address') }}
                        </span>
                        <a-button type="link" danger size="small" @click="$inertia.visit('/ShippingAddress')">{{ t('change_label') }}</a-button>
                    </div>
                    <div 
                        v-if="addresses.length" 
                        class="address-card p-3 rounded-3 border bg-light-subtle"
                    >
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="fw-bold">{{ addresses[0].title }}</span>
                            <a-tag v-if="addresses[0].is_default" color="error" class="rounded-pill" style="font-size: 10px;">{{ t('default_label') }}</a-tag>
                        </div>
                        <div class="text-secondary" style="font-size: 13px;">{{ addresses[0].phone }}</div>
                        <div class="text-secondary mt-1" style="font-size: 13px;">{{ addresses[0].detail }}</div>
                    </div>
                    <div v-else class="text-center py-4 border rounded-3 dashed">
                        <a-button type="link" danger @click="$inertia.visit('/ShippingAddress')">+ {{ t('add_shipping_address') }}</a-button>
                    </div>
                </section>

                <!-- 🌐 DIGITAL INFO SECTION -->
                <section class="mb-6" v-else>
                    <div class="p-3 rounded-3 border bg-info-subtle border-info">
                        <div class="d-flex align-items-center gap-2 mb-1 fw-bold text-info">
                            <CloudDownloadOutlined /> {{ t('digital_delivery_label') }}
                        </div>
                        <div class="text-secondary" style="font-size: 13px;">
                            {{ t('digital_order_msg') }}
                        </div>
                    </div>
                </section>

                <a-divider />

                <!-- 🛒 ITEMS SUMMARY -->
                <section class="mb-6">
                    <div class="section-title mb-3 fw-bold d-flex align-items-center gap-2">
                        <ShopOutlined /> {{ t('order_items') }}
                    </div>
                    <div class="item-list">
                        <div 
                            v-for="item in cartItems" 
                            :key="item.variant_id" 
                            class="d-flex gap-3 mb-4 last-child-no-margin"
                        >
                            <div class="item-img rounded border" style="width: 60px; height: 60px; overflow: hidden; flex-shrink: 0;">
                                <img :src="item.image" class="w-100 h-100 object-fit-cover" />
                            </div>
                            <div class="item-info flex-1">
                                <div class="name fw-medium text-truncate-2" style="font-size: 14px;">{{ item.name }}</div>
                                <div class="d-flex justify-content-between align-items-end mt-1">
                                    <div class="text-secondary" style="font-size: 12px;">
                                        <span v-if="item.variant" class="bg-light px-2 rounded-pill">{{ item.variant }}</span>
                                    </div>
                                    <div class="item-price">
                                        <span class="fw-bold d-block text-end">${{ item.price.toFixed(2) }}</span>
                                        <span class="text-secondary d-block text-end" style="font-size: 11px;">x{{ item.qty }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <a-divider />

                <!-- 💳 PAYMENT METHOD -->
                <section class="mb-6">
                    <div class="section-title mb-3 fw-bold d-flex align-items-center gap-2">
                        <CreditCardOutlined class="text-primary" /> {{ t('payment_method') }}
                    </div>
                    <a-radio-group v-model:value="payment_method_id" class="w-100">
                        <a-flex vertical gap="small">
                            <div 
                                v-for="method in paymentMethods" 
                                :key="method.id" 
                                class="payment-item p-3 border rounded-3 transition"
                                :class="{ 
                                    'active-method border-primary bg-primary-subtle': payment_method_id === method.id,
                                    'opacity-50 cursor-not-allowed grayscale': method.disabled,
                                    'cursor-pointer': !method.disabled
                                }"
                                @click="!method.disabled && (payment_method_id = method.id)"
                            >
                                <a-radio :value="method.id" :disabled="method.disabled">
                                    <span class="ms-2 fw-medium d-flex align-items-center gap-2">
                                        <component :is="method.icon" :style="{ color: method.color }" />
                                        {{ method.label }}
                                        <span v-if="method.id === 4" class="text-secondary fw-normal">(${{ wallet.balance }})</span>
                                        <a-tag v-if="method.disabled" color="default" style="font-size: 10px;">{{ t('not_available') }}</a-tag>
                                    </span>
                                </a-radio>
                            </div>
                        </a-flex>
                    </a-radio-group>

                    <!-- Bank Details UI -->
                    <div v-if="[2, 3].includes(payment_method_id)" class="bank-card mt-4 p-4 rounded-3 text-white shadow-lg text-center"
                         :style="{ background: bankDetails[payment_method_id].color }">
                        <div class="fw-bold mb-3" style="font-size: 16px;">{{ t('scan_to_pay') }}</div>
                        <div class="qr-container bg-white p-3 rounded-4 d-inline-block position-relative mb-3">
                            <img :src="bankDetails[payment_method_id].qr" style="width: 140px;" />
                            <div class="logo-overlay position-absolute top-50 start-50 translate-middle p-1 bg-white rounded shadow-sm">
                                <img src="/images/placeholder.png" style="width: 24px;" />
                            </div>
                        </div>
                        <div class="acc-info">
                            <div class="acc-name fw-medium opacity-75">{{ bankDetails[payment_method_id].acc_name }}</div>
                            <div class="acc-num fw-bold fs-5 d-flex align-items-center justify-content-center gap-2" @click="copyToClipboard(bankDetails[payment_method_id].acc_num)">
                                {{ bankDetails[payment_method_id].acc_num }}
                                <CopyOutlined class="cursor-pointer" style="font-size: 16px;" />
                            </div>
                        </div>
                    </div>

                    <!-- Receipt Upload -->
                    <div v-if="[2, 3, 5].includes(payment_method_id)" class="mt-4">
                        <div class="mb-2 fw-medium d-flex align-items-center gap-2">
                            <FileImageOutlined /> {{ t('payment_receipt') }}
                        </div>
                        <a-upload
                            :file-list="fileList"
                            :before-upload="beforeUpload"
                            @remove="handleRemove"
                            list-type="picture-card"
                            class="receipt-upload"
                        >
                            <div v-if="fileList.length < 1">
                                <PlusOutlined />
                                <div style="margin-top: 8px; font-size: 12px;">{{ t('upload_receipt') }}</div>
                            </div>
                        </a-upload>
                        <div class="text-muted mt-2" style="font-size: 11px;">
                            {{ payment_method_id === 5 ? t('optional_pickup') : t('required_bank') }}
                        </div>
                    </div>
                </section>

                <a-divider />

                <!-- 📝 REMARKS SECTION -->
                <section class="mb-6">
                    <div class="section-title mb-3 fw-bold d-flex align-items-center gap-2">
                        <EditOutlined class="text-warning" /> {{ t('order_remarks') }}
                    </div>
                    <a-textarea 
                        v-model:value="remarks" 
                        :placeholder="t('remarks_placeholder')" 
                        :rows="3" 
                        show-count 
                        :maxlength="200" 
                        class="rounded-3"
                    />
                </section>

                <!-- 🧾 ORDER BILL -->
                <section class="mt-10 p-4 rounded-3 border bg-light-subtle">
                    <a-flex vertical gap="middle">
                        <a-flex justify="space-between" class="text-secondary">
                            <span>{{ t('subtotal_label') }}</span>
                            <span>${{ total.toFixed(2) }}</span>
                        </a-flex>
                        <a-flex justify="space-between" class="text-secondary">
                            <span>{{ t('shipping_fee') }}</span>
                            <span>$0.00</span>
                        </a-flex>
                        <a-divider style="margin: 0;" />
                        <a-flex justify="space-between">
                            <span class="fw-bold">{{ t('total_payment') }}</span>
                            <span class="fw-bold text-danger fs-5">${{ total.toFixed(2) }}</span>
                        </a-flex>
                    </a-flex>
                </section>
            </div>

            <!-- STICKY FOOTER -->
            <div class="fixed-bottom-checkout border-top bg-white px-3 py-2 shadow-lg">
                <a-flex align="center" justify="space-between" class="h-full">
                    <div class="total-info">
                        <div class="text-secondary" style="font-size: 12px;">{{ t('total_payment') }}</div>
                        <div class="fw-bold text-danger" style="font-size: 18px;">${{ total.toFixed(2) }}</div>
                    </div>
                    <a-button 
                        type="primary" 
                        danger 
                        shape="round" 
                        size="large"
                        style="height: 48px; min-width: 150px; font-weight: 600;"
                        :loading="loading"
                        :disabled="payment_method_id === 4 && wallet.balance < total"
                        @click="submitOrder"
                    >
                        {{ t('place_order') }}
                    </a-button>
                </a-flex>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Pages/Ecommerce/layout/Index.vue'
    import { ref, computed, onMounted, reactive } from "vue";
    import { useI18n } from 'vue-i18n';
    import { notification, theme } from "ant-design-vue";
    import axios from "axios";
    import { router } from "@inertiajs/vue3";
    import { 
        CreditCardOutlined, WalletOutlined, EnvironmentOutlined, 
        DollarOutlined, CopyOutlined, ShopOutlined, CheckOutlined,
        PlusOutlined, UploadOutlined, FileImageOutlined, LeftOutlined,
        EllipsisOutlined, CloudDownloadOutlined, EditOutlined
    } from '@ant-design/icons-vue';

    const props = defineProps({
        items: { type: Array, default: () => [] }
    });

    const { t } = useI18n();

    const cartItems = ref(
        (props.items || []).map(item => ({
            ...item,
            qty: item.qty || 1,
            price: Number(item.price || 0),
            image: item.image?.startsWith("http") ? item.image : `/storage/${item.image}`
        }))
    );

    const addresses = ref([]);
    const selectedAddressId = ref(null);
    onMounted(async () => {
        try {
            const res = await axios.get('/user/addresses');
            if (res.data.success) {
                addresses.value = res.data.data.map(a => ({
                    id: a.id,
                    title: a.name,
                    phone: a.phone,
                    detail: `${a.address_line1}${a.address_line2 ? ', ' + a.address_line2 : ''}, ${a.city}, ${a.country}`,
                    is_default: a.is_default
                }));
                if (addresses.value.length) selectedAddressId.value = addresses.value[0].id;
            }
        } catch (e) {}
    });

    const wallet = ref({ balance: 0, currency: "USD" });
    axios.get("/wallet").then(res => wallet.value = res.data.wallet).catch(() => {});

    const total = computed(() => cartItems.value.reduce((sum, i) => sum + i.qty * i.price, 0));

    const isAllDigital = computed(() => {
        return cartItems.value.length > 0 && cartItems.value.every(i => i.product_type === 'digital');
    });

    const hasDigital = computed(() => {
        return cartItems.value.some(i => i.product_type === 'digital');
    });

    const payment_method_id = ref(1);

    const paymentMethods = computed(() => [
        { id: 1, label: t('cod_label'), icon: DollarOutlined, color: '#52c41a', disabled: hasDigital.value },
        { id: 2, label: t('aba_label'), icon: CheckOutlined, color: '#00579c' },
        { id: 3, label: t('wing_label'), icon: CheckOutlined, color: '#9bc33b' },
        { id: 4, label: t('wallet_label'), icon: WalletOutlined, color: '#ff4d4f' },
        { id: 5, label: t('pickup_label'), icon: ShopOutlined, color: '#faad14', disabled: hasDigital.value },
    ]);

    const remarks = ref('');
    const paymentFlow = computed(() => {
        // If it's bank transfer or wallet, it's pre-pay. COD is on-delivery.
        return [2, 3, 4].includes(payment_method_id.value) ? 'pre-pay' : 'on-delivery';
    });

    const bankDetails = {
        2: { name: 'ABA Bank', acc_name: 'KOYKOY ONLINE', acc_num: '001 002 003', qr: 'https://upload.wikimedia.org/wikipedia/commons/d/d0/QR_code_for_mobile_English_Wikipedia.svg', color: '#00579c' },
        3: { name: 'Wing Bank', acc_name: 'KOYKOY ONLINE', acc_num: '012 345 678', qr: 'https://upload.wikimedia.org/wikipedia/commons/d/d0/QR_code_for_mobile_English_Wikipedia.svg', color: '#9bc33b' }
    };

    const fileList = ref([]);
    const beforeUpload = (file) => {
        const isImage = file.type.startsWith('image/');
        if (!isImage) {
            notification.error({ message: t('msg_upload_screenshot') });
            return false;
        }
        fileList.value = [file];
        return false;
    };
    const handleRemove = () => fileList.value = [];

    const loading = ref(false);
    const submitOrder = () => {
        if (!selectedAddressId.value && !isAllDigital.value) return notification.error({ message: t('msg_address_missing') });
        if ([2, 3].includes(payment_method_id.value) && fileList.value.length === 0) {
            return notification.warning({ message: t('msg_receipt_required'), description: t('msg_upload_screenshot') });
        }
        if (payment_method_id.value === 4 && wallet.value.balance < total.value) {
            return notification.error({ message: t('msg_insufficient_balance') });
        }

        loading.value = true;
        const formData = new FormData();
        formData.append('payment_method_id', payment_method_id.value);
        formData.append('address_id', selectedAddressId.value);
        formData.append('items', JSON.stringify(cartItems.value.map(i => ({ variant_id: i.variant_id, qty: i.qty }))));
        formData.append('remarks', remarks.value);
        formData.append('payment_flow', paymentFlow.value);
        if (fileList.value.length) formData.append('payment_proof', fileList.value[0]);

        axios.post("/createOrder", formData, { headers: { 'Content-Type': 'multipart/form-data' } })
            .then(res => {
                notification.success({ message: t('msg_order_success') });
                router.visit(`/user/Myorders`);
            })
            .catch(err => notification.error({ message: t('msg_failed'), description: err.response?.data?.message }))
            .finally(() => loading.value = false);
    };

    const copyToClipboard = (text) => {
        navigator.clipboard.writeText(text);
        notification.info({ message: t('msg_acc_copied') });
    };
</script>

<style scoped>
    .page-container {
        max-width: 800px;
        margin: 0 auto;
        min-height: 100vh;
        position: relative;
    }

    .sticky-top {
        position: sticky;
        top: 0;
        z-index: 1001;
    }

    .mobile-header {
        box-shadow: 0 2px 8px rgba(0,0,0,0.02);
    }

    .last-child-no-margin:last-child {
        margin-bottom: 0 !important;
    }

    .text-truncate-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .payment-item {
        transition: all 0.2s;
        border: 1px solid #f0f0f0;
    }

    .payment-item:hover {
        background-color: #fafafa;
    }

    .active-method {
        border-color: #ff4d4f !important;
        background-color: #fff1f0 !important;
    }

    .fixed-bottom-checkout {
        position: fixed;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 100%;
        max-width: 800px;
        height: 75px;
        z-index: 1000;
    }

    @media (max-width: 768px) {
        .page-container, .fixed-bottom-checkout {
            max-width: 100%;
        }
    }
</style>
