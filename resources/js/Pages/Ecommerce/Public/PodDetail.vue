<template>
    <Layout>
        <div class="pod-detail-wrapper py-12 px-4 glass-page" data-aos="fade-up">
            <div class="main-container">

                <a-breadcrumb class="mb-4">
                    <a-breadcrumb-item @click="router.visit(route('shop.index'))" class="cursor-pointer">Home</a-breadcrumb-item>
                    <a-breadcrumb-item @click="router.visit('/Print-on-Demand')" class="cursor-pointer">Print-on-Demand</a-breadcrumb-item>
                    <a-breadcrumb-item>{{ product.name }}</a-breadcrumb-item>
                </a-breadcrumb>

                <a-row :gutter="[48, 32]">
                    <!-- Left Column: Mockup Canvas -->
                    <a-col :xs="24" :md="14" :lg="16">
                        <div class="mockup-canvas-wrapper glass-effect shadow-xl" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.4)' : '#fff' }">
                            <div class="mockup-main" ref="mockupContainer">
                                <!-- Base Product Image -->
                                <img :src="selectedVariant?.images[0]?.image_path ? '/storage/' + selectedVariant.images[0].image_path : '/storage/' + product.image" 
                                     class="product-base-img" 
                                     alt="Base mockup" />
                                
                                <!-- User Logo Floating Mockup -->
                                <div v-if="userLogoUrl" 
                                     class="user-logo-container" 
                                     :style="logoStyle"
                                     @mousedown="startDrag"
                                     @touchstart="startDrag">
                                    <img :src="userLogoUrl" class="user-logo" draggable="false" />
                                    <!-- Resize Handle -->
                                    <div class="resize-handle" @mousedown.stop="startResize"></div>
                                </div>

                                <!-- User Text Floating Mockup -->
                                <div v-if="customText" 
                                     class="user-text-container" 
                                     :style="textStyle"
                                     @mousedown="startDragText"
                                     @touchstart="startDragText">
                                    {{ customText }}
                                </div>

                                <div v-if="!userLogoUrl" class="mockup-guide">
                                    <p class="mb-0 text-secondary">Upload your logo to see the magic ✨</p>
                                </div>
                            </div>

                            <!-- Mockup Controls -->
                            <div class="mockup-toolbar p-4 flex gap-4 items-center">
                                <a-space>
                                    <a-button @click="resetMockup" size="small">Reset Logo</a-button>
                                    <a-button type="primary" size="small" @click="togglePreview">
                                        <template #icon><EyeOutlined /></template>
                                        {{ isPreviewMode ? 'Edit Mode' : 'View Preview' }}
                                    </a-button>
                                </a-space>
                                <div class="ml-auto text-secondary text-xs">Drag logo to reposition, use handle to resize.</div>
                            </div>
                        </div>
                    </a-col>

                    <!-- Right Column: Product Information & Customization Options -->
                    <a-col :xs="24" :md="10" :lg="8">
                        <div class="product-info-panel" :style="{ color: token.colorText }">
                            <h5 class="text-primary fw-bold text-uppercase mb-1" style="font-size: 13px; letter-spacing: 1px;">Print-on-Demand</h5>
                            <h1 class="display-6 fw-bold mb-2">{{ product.name }}</h1>
                            <div class="price-badge mb-6" :style="{ color: token.colorPrimary }">
                                <span class="currency">$</span>
                                <span class="amount h2 fw-bold mb-0">{{ selectedVariant?.price || product.price }}</span>
                            </div>

                            <!-- Variants Selector (Color) -->
                            <div class="variant-section mb-6" v-if="product.variants?.length">
                                <h6 class="fw-bold mb-3">ជ្រើសរើសពណ៌ (Color)</h6>
                                <div class="flex gap-3 flex-wrap">
                                    <div v-for="v in product.variants" 
                                         :key="v.id" 
                                         class="color-swatch-wrapper p-1 rounded-full cursor-pointer transition-all border-2"
                                         :style="{ borderColor: selectedVariant?.id === v.id ? token.colorPrimary : 'transparent' }"
                                         @click="selectedVariant = v">
                                        <div class="color-swatch rounded-full w-8 h-8 shadow-inner" 
                                             :style="{ background: v.color_code || '#ddd' }"
                                             :title="v.variant_name">
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-2 text-xs text-secondary">{{ selectedVariant?.variant_name }}</div>
                            </div>

                            <!-- Size Selector -->
                            <div class="size-section mb-6">
                                <h6 class="fw-bold mb-3">ទំហំ (Size)</h6>
                                <a-radio-group v-model:value="selectedSize" button-style="solid" size="middle">
                                    <a-radio-button value="S">S</a-radio-button>
                                    <a-radio-button value="M">M</a-radio-button>
                                    <a-radio-button value="L">L</a-radio-button>
                                    <a-radio-button value="XL">XL</a-radio-button>
                                    <a-radio-button value="XXL">XXL</a-radio-button>
                                </a-radio-group>
                            </div>

                            <!-- Customization Section -->
                            <div class="custom-section mb-8 p-6 rounded-2xl glass-effect border" 
                                 :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.4)' : '#f9fafb' }">
                                
                                <a-tabs v-model:activeKey="activeTab" size="small">
                                    <a-tab-pane key="logo" tab="Upload Logo">
                                        <a-upload-dragger
                                            name="file"
                                            :multiple="false"
                                            :show-upload-list="false"
                                            @change="handleLogoUpload"
                                            class="logo-dragger"
                                        >
                                            <p class="ant-upload-drag-icon">
                                                <InboxOutlined :style="{ color: token.colorPrimary }" />
                                            </p>
                                            <p class="ant-upload-text">Click or drag your logo</p>
                                        </a-upload-dragger>
                                        <div class="mt-4" v-if="userLogoUrl">
                                            <label class="text-xs text-secondary mb-1 block">Transparency</label>
                                            <a-slider v-model:value="logoOpacity" :min="0" :max="1" :step="0.1" />
                                        </div>
                                    </a-tab-pane>
                                    
                                    <a-tab-pane key="text" tab="Add Text">
                                        <div class="space-y-4 pt-2">
                                            <a-input v-model:value="customText" placeholder="Enter your text here..." />
                                            <div class="flex gap-4">
                                                <div class="flex-1">
                                                    <label class="text-xs text-secondary mb-1 block">Font Color</label>
                                                    <input type="color" v-model="textColor" class="w-full h-8 rounded border-none cursor-pointer" />
                                                </div>
                                                <div class="flex-1">
                                                    <label class="text-xs text-secondary mb-1 block">Font Size</label>
                                                    <a-input-number v-model:value="textSize" :min="12" :max="100" class="w-full" />
                                                </div>
                                            </div>
                                        </div>
                                    </a-tab-pane>
                                </a-tabs>
                            </div>

                            <!-- Quantity & Action -->
                            <div class="action-section">
                                <div class="qty-row flex items-center gap-4 mb-6 p-4 rounded-xl border bg-white/30 backdrop-blur-sm">
                                    <span class="fw-bold">ចំនួន (Quantity):</span>
                                    <a-input-number v-model:value="quantity" :min="1" :max="100" size="large" />
                                    <div class="ml-auto text-lg fw-bold" :style="{ color: token.colorPrimary }">
                                        Total: ${{ (selectedVariant?.price || product.price) * quantity }}
                                    </div>
                                </div>

                                <a-button type="primary" size="large" block class="h-14 rounded-xl fw-bold custom-order-btn" @click="handleOrder">
                                    <template #icon><PrinterOutlined /></template>
                                    Send to Print (Pre-order)
                                </a-button>
                                <p class="mt-4 text-center text-secondary small">
                                    Your design will be reviewed by our admin before printing.
                                </p>
                            </div>
                        </div>
                    </a-col>
                </a-row>
            </div>
        </div>
    </Layout>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme, message } from 'ant-design-vue'
import { 
    UploadOutlined, PrinterOutlined, InboxOutlined, 
    EyeOutlined, DragOutlined, FullscreenOutlined 
} from '@ant-design/icons-vue'
import Layout from '@/Pages/Ecommerce/layout/Index.vue'
import { isDarkMode } from '@/theme/store/theme'

const { useToken } = theme;
const { token } = useToken();

const props = defineProps({
    product: Object,
    mockup: Object
});

const selectedVariant = ref(props.product.variants?.[0] || null);
const selectedSize = ref('M');
const userLogoUrl = ref(null);
const userLogoFile = ref(null);
const isPreviewMode = ref(false);
const activeTab = ref('logo');

// Logo Manipulation State
const logoPosition = ref({ x: 50, y: 40 }); // in percentages
const logoSize = ref(20); // in percentage of container width
const logoOpacity = ref(1);

// Text Manipulation State
const customText = ref('');
const textColor = ref('#333333');
const textSize = ref(24);
const textPosition = ref({ x: 50, y: 60 });
const quantity = ref(1);

const logoStyle = computed(() => ({
    left: `${logoPosition.value.x}%`,
    top: `${logoPosition.value.y}%`,
    width: `${logoSize.value}%`,
    opacity: logoOpacity.value,
    transform: 'translate(-50%, -50%)',
    border: isPreviewMode.value ? 'none' : '1px dashed #1890ff',
    cursor: isPreviewMode.value ? 'default' : 'move'
}));

const textStyle = computed(() => ({
    left: `${textPosition.value.x}%`,
    top: `${textPosition.value.y}%`,
    color: textColor.value,
    fontSize: `${textSize.value}px`,
    transform: 'translate(-50%, -50%)',
    position: 'absolute',
    whiteSpace: 'nowrap',
    fontWeight: 'bold',
    zIndex: 5,
    border: isPreviewMode.value ? 'none' : '1px dashed #1890ff',
    cursor: isPreviewMode.value ? 'default' : 'move',
    userSelect: 'none'
}));

// Upload Logic
const handleLogoUpload = (info) => {
    const file = info.file.originFileObj;
    if (file) {
        userLogoFile.value = file;
        userLogoUrl.value = URL.createObjectURL(file);
        message.success("Logo uploaded for mockup!");
    }
};

const resetMockup = () => {
    userLogoUrl.value = null;
    userLogoFile.value = null;
    logoPosition.value = { x: 50, y: 40 };
    logoSize.value = 20;
};

const togglePreview = () => {
    isPreviewMode.value = !isPreviewMode.value;
};

// Drag & Drop Positioning and Resizing Logic (Simplified for demonstration)
let isDragging = false;
let isResizing = false;

const startDrag = (e) => {
    if (isPreviewMode.value || isResizing) return;
    isDragging = true;
    window.addEventListener('mousemove', onDrag);
    window.addEventListener('mouseup', stopDrag);
};

const onDrag = (e) => {
    if (!isDragging) return;
    const rect = document.querySelector('.mockup-main').getBoundingClientRect();
    const x = ((e.clientX - rect.left) / rect.width) * 100;
    const y = ((e.clientY - rect.top) / rect.height) * 100;
    logoPosition.value = {
        x: Math.max(0, Math.min(100, x)),
        y: Math.max(0, Math.min(100, y))
    };
};

const stopDrag = () => {
    isDragging = false;
    window.removeEventListener('mousemove', onDrag);
    window.removeEventListener('mouseup', stopDrag);
};

// Text Drag Logic
let isDraggingText = false;
const startDragText = (e) => {
    if (isPreviewMode.value) return;
    isDraggingText = true;
    window.addEventListener('mousemove', onDragText);
    window.addEventListener('mouseup', stopDragText);
};

const onDragText = (e) => {
    if (!isDraggingText) return;
    const rect = document.querySelector('.mockup-main').getBoundingClientRect();
    const x = ((e.clientX - rect.left) / rect.width) * 100;
    const y = ((e.clientY - rect.top) / rect.height) * 100;
    textPosition.value = {
        x: Math.max(0, Math.min(100, x)),
        y: Math.max(0, Math.min(100, y))
    };
};

const stopDragText = () => {
    isDraggingText = false;
    window.removeEventListener('mousemove', onDragText);
    window.removeEventListener('mouseup', stopDragText);
};

const startResize = (e) => {
    isResizing = true;
    window.addEventListener('mousemove', onResize);
    window.addEventListener('mouseup', stopResize);
};

const onResize = (e) => {
    if (!isResizing) return;
    const rect = document.querySelector('.mockup-main').getBoundingClientRect();
    const newWidth = ((e.clientX - (rect.left + (logoPosition.value.x / 100) * rect.width)) / rect.width) * 100 * 2;
    logoSize.value = Math.max(5, Math.min(60, newWidth));
};

const stopResize = () => {
    isResizing = false;
    window.removeEventListener('mousemove', onResize);
    window.removeEventListener('mouseup', stopResize);
};

// Handle Final Order (POD Request)
const handleOrder = () => {
    if (!userLogoUrl.value && !customText.value) {
        message.warning("Please upload a logo or enter custom text!");
        return;
    }

    message.loading("Processing your unique design...", 1.5).then(() => {
        const orderData = {
            product_id: props.product.id,
            variant_id: selectedVariant.value?.id,
            size: selectedSize.value,
            quantity: quantity.value,
            custom_text: customText.value,
            logo_opacity: logoOpacity.value
        };
        console.log("Order Data:", orderData);
        message.success(`Sent to Admin! Order for ${quantity.value} items.`);
        router.visit('/checkout');
    });
};
</script>

<style scoped>
.color-swatch-wrapper {
    cursor: pointer;
    transition: transform 0.2s;
}
.color-swatch-wrapper:hover {
    transform: scale(1.1);
}
.color-swatch {
    border: 1px solid rgba(0,0,0,0.1);
}

.user-text-container {
    padding: 4px 8px;
    line-height: 1;
}

:deep(.ant-radio-button-wrapper) {
    min-width: 60px;
    text-align: center;
    border-radius: 8px !important;
    margin-right: 8px;
    border-left: 1px solid #d9d9d9 !important;
}

:deep(.ant-radio-button-wrapper:first-child) {
    border-radius: 8px 0 0 8px !important;
}

:deep(.ant-radio-button-wrapper:last-child) {
    border-radius: 0 8px 8px 0 !important;
    margin-right: 0;
}

.custom-order-btn {
    box-shadow: 0 4px 14px 0 rgba(24, 144, 255, 0.39);
}
</style>

<style scoped>
.pod-detail-wrapper {
    max-width: 1400px;
    margin: 0 auto;
}

.glass-page {
    background: radial-gradient(circle at top right, rgba(24, 144, 255, 0.05), transparent 40%),
                radial-gradient(circle at bottom left, rgba(114, 46, 209, 0.05), transparent 40%);
}

.mockup-canvas-wrapper {
    position: relative;
    border-radius: 32px;
    overflow: hidden;
    height: 700px;
    display: flex;
    flex-direction: column;
}

.mockup-main {
    flex: 1;
    position: relative;
    background: #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.product-base-img {
    max-width: 90%;
    max-height: 90%;
    object-fit: contain;
    pointer-events: none;
    z-index: 1;
}

.user-logo-container {
    position: absolute;
    z-index: 2;
    display: flex;
    align-items: center;
    justify-content: center;
    user-select: none;
}

.user-logo {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.resize-handle {
    position: absolute;
    right: -5px;
    bottom: -5px;
    width: 12px;
    height: 12px;
    background: #1890ff;
    border: 2px solid white;
    border-radius: 50%;
    cursor: nwse-resize;
}

.mockup-guide {
    position: absolute;
    bottom: 20%;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(255, 255, 255, 0.8);
    padding: 8px 16px;
    border-radius: 20px;
    backdrop-filter: blur(4px);
    z-index: 3;
}

.glass-effect {
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.1);
}

.variant-option {
    min-width: 80px;
    text-align: center;
}

.active-variant {
    background: rgba(24, 144, 255, 0.1);
}

.mockup-toolbar {
    background: rgba(255, 255, 255, 0.5);
    backdrop-filter: blur(8px);
    z-index: 10;
}

@media (max-width: 768px) {
    .mockup-canvas-wrapper {
        height: 500px;
    }
}
</style>
