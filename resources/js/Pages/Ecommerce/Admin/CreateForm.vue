<template>
    <div class="product-create-container">
        <h1 class="page-title">
            <AppstoreAddOutlined /> {{ t('create_new_product') }}
        </h1>

        <!-- FORM START -->
        <a-form layout="vertical" @submit.prevent="submitProduct" enctype="multipart/form-data">

            <!-- 📦 MAIN PRODUCT INFO -->
            <a-card class="modern-card mb-6" :title="t('basic_info')" :bordered="false">
                <a-row :gutter="24">

                    <!-- 🖼️ LEFT: MAIN IMAGE (Dual Mode: Upload or URL) -->
                    <a-col :xs="24" :md="8">
                        <a-form-item :label="t('product_thumbnail')">
                            <a-radio-group v-model:value="product.imageType" class="mb-3 w-full text-center">
                                <a-radio-button value="upload">{{ t('upload_file') }}</a-radio-button>
                                <a-radio-button value="url">{{ t('external_url') }}</a-radio-button>
                            </a-radio-group>

                            <!-- MODE 1: Upload Component -->
                            <div v-if="product.imageType === 'upload'">
                                <ImageUploader v-model="product.imageFile" name-prefix="product_thumb"
                                    :preview="productPreview" @optimized="file => (product.imageFile = file)" />
                                <div class="helper-text">{{ t('recommended_size') }}</div>
                            </div>

                            <!-- MODE 2: URL Input -->
                            <div v-else class="url-input-wrapper">
                                <a-input v-model:value="product.imageUrl" placeholder="https://example.com/image.jpg">
                                    <template #prefix>
                                        <LinkOutlined />
                                    </template>
                                </a-input>
                                <div v-if="product.imageUrl" class="url-preview mt-2">
                                    <img :src="product.imageUrl" alt="Preview" @error="handleImageError" />
                                </div>
                            </div>
                        </a-form-item>
                    </a-col>

                    <!-- 📝 RIGHT: DETAILS -->
                    <a-col :xs="24" :md="16">

                        <!-- Row 1: Name & Category -->
                        <a-row :gutter="16">
                            <a-col :xs="24" :md="12">
                                <a-form-item :label="t('product_name_label')" required>
                                    <a-input v-model:value="product.name" placeholder="e.g. Sony Headphones XM5"
                                        size="large" />
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :md="12">
                                <a-form-item :label="t('category')" required>
                                    <a-select v-model:value="product.category_id" :placeholder="t('select_category')"
                                        size="large" show-search :filter-option="filterOption">
                                        <a-select-option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                            {{ cat.name }}
                                        </a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                        </a-row>

                        <!-- Row 2: Price, Stock, SKU, Type -->
                        <a-row :gutter="16">
                            <a-col :xs="24" :md="6">
                                <a-form-item :label="t('base_price')" required>
                                    <a-input-number v-model:value="product.price" :min="0" class="w-full"
                                        size="large" />
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :md="6">
                                <a-form-item :label="t('total_stock')">
                                    <a-input-number v-model:value="product.stock" :min="0" class="w-full"
                                        size="large" />
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :md="6">
                                <a-form-item :label="t('sku_code')">
                                    <a-input v-model:value="product.sku" :placeholder="t('auto_if_empty')" size="large" />
                                </a-form-item>
                            </a-col>
                            <a-col :xs="24" :md="6">
                                <a-form-item :label="t('product_type')">
                                    <a-select v-model:value="product.product_type" size="large">
                                        <a-select-option value="physical">{{ t('physical_type') }}</a-select-option>
                                        <a-select-option value="digital">{{ t('digital_type') }}</a-select-option>
                                        <a-select-option value="food">{{ t('food_cooking_type') }}</a-select-option>
                                    </a-select>
                                </a-form-item>
                            </a-col>
                        </a-row>

                        <!-- TYPE SPECIFIC METADATA -->
                        <a-row :gutter="16" v-if="product.product_type === 'food'">
                            <a-col :span="24">
                                <a-form-item :label="t('prep_time_minutes')">
                                    <a-input-number v-model:value="product.product_metadata.prep_time" :min="0" class="w-full" />
                                </a-form-item>
                            </a-col>
                        </a-row>
                        <a-row :gutter="16" v-if="product.product_type === 'digital'">
                            <a-col :span="24">
                                <a-form-item :label="t('download_link')">
                                    <a-input v-model:value="product.product_metadata.download_url" placeholder="https://..." />
                                </a-form-item>
                            </a-col>
                        </a-row>

                        <!-- Row 3: Description -->
                        <a-form-item :label="t('product_description')">
                            <a-textarea v-model:value="product.description" rows="5"
                                :placeholder="t('detailed_features_ph')" />
                        </a-form-item>

                    </a-col>
                </a-row>
            </a-card>

            <!-- 🧩 VARIANTS SECTION -->
            <div class="variant-section-header">
                <h3>{{ t('product_variants') }}</h3>
                <a-button type="dashed" @click="addVariant">
                    <PlusOutlined /> {{ t('add_variant_btn') }}
                </a-button>
            </div>

            <div v-if="variants.length === 0" class="empty-variants">
                <p>{{ t('no_variants_msg') }}</p>
            </div>

            <div v-else class="variant-list">
                <transition-group name="list">
                    <a-card v-for="(variant, index) in variants" :key="index" class="variant-card mb-4" size="small">
                        <template #title>
                            <span class="variant-title-badge">{{ t('variant_label') }} #{{ index + 1 }}</span>
                        </template>
                        <template #extra>
                            <a-button type="text" danger @click="removeVariant(index)">
                                <DeleteOutlined /> {{ t('remove') }}
                            </a-button>
                        </template>

                        <a-row :gutter="24">
                            <!-- Variant Image (Switchable) -->
                            <a-col :xs="24" :md="6" class="text-center border-r border-gray-100 pr-4">
                                <a-radio-group v-model:value="variant.imageType" size="small" class="mb-2 w-full">
                                    <a-radio-button value="upload">{{ t('upload') }}</a-radio-button>
                                    <a-radio-button value="url">{{ t('url') }}</a-radio-button>
                                </a-radio-group>

                                <div v-if="variant.imageType === 'upload'" class="variant-upload-box">
                                    <ImageUploader v-model="variant.tempImageFile" :preview="variant.previewUrl"
                                        @optimized="file => handleVariantImageUpdate(file, index)" />
                                </div>

                                <div v-else>
                                    <a-input v-model:value="variant.imageUrl" placeholder="Image URL" size="small">
                                        <template #prefix>
                                            <LinkOutlined />
                                        </template>
                                    </a-input>
                                    <div v-if="variant.imageUrl" class="mini-preview mt-2">
                                        <img :src="variant.imageUrl" />
                                    </div>
                                </div>
                            </a-col>

                            <!-- Variant Fields -->
                            <a-col :xs="24" :md="18">
                                <a-row :gutter="16">
                                    <a-col :span="12">
                                        <a-form-item :label="t('variant_name_size_color')" required>
                                            <a-input v-model:value="variant.variant_name" placeholder="e.g. Red / XL" />
                                        </a-form-item>
                                    </a-col>
                                    <a-col :span="12">
                                        <a-form-item :label="t('sku_code')">
                                            <a-input v-model:value="variant.sku" :placeholder="t('optional')" />
                                        </a-form-item>
                                    </a-col>
                                    <a-col :span="12">
                                        <a-form-item :label="t('price_override')">
                                            <a-input-number v-model:value="variant.price" class="w-full" :min="0" />
                                        </a-form-item>
                                    </a-col>
                                    <a-col :span="12">
                                        <a-form-item :label="t('stock_quantity')">
                                            <a-input-number v-model:value="variant.stock" class="w-full" :min="0" />
                                        </a-form-item>
                                    </a-col>
                                </a-row>
                            </a-col>
                        </a-row>
                    </a-card>
                </transition-group>
            </div>

            <!-- 🚀 ACTION BAR -->
            <div class="form-actions">
                <a-button size="large" @click="$emit('close')">{{ t('cancel') }}</a-button>
                <a-button type="primary" size="large" html-type="submit" :loading="loading">
                    🚀 {{ t('publish_product') }}
                </a-button>
            </div>

        </a-form>
    </div>
</template>

<script setup>
    import { ref, onMounted, computed } from 'vue';
    import axios from 'axios';
    import { message } from 'ant-design-vue';
    import { useI18n } from 'vue-i18n';
    import { AppstoreAddOutlined, PlusOutlined, DeleteOutlined, LinkOutlined } from '@ant-design/icons-vue';
    import ImageUploader from '@/Pages/ImageUploader.vue'; // Your component

    // --- STATE ---
    const { t } = useI18n();
    const loading = ref(false);
    const categories = ref([]);

    const product = ref({
        name: '',
        category_id: null,
        price: 0,
        stock: 0,
        sku: '',
        description: '',
        product_type: 'physical',
        product_metadata: { prep_time: '', download_url: '' },
        imageType: 'upload', // 'upload' or 'url'
        imageFile: null,     // For file upload
        imageUrl: '',        // For external URL
    });

    const variants = ref([]);

    // --- COMPUTED ---
    const productPreview = computed(() => {
        // Only used for upload preview
        return product.value.imageFile instanceof File ? URL.createObjectURL(product.value.imageFile) : null;
    });

    // --- LIFECYCLE ---
    onMounted(async () => {
        try {
            const res = await axios.get('/categories');
            categories.value = res.data;
        } catch (err) {
            console.error(err);
            message.error(t('msg_failed_to_load_categories'));
        }
    });

    // --- METHODS ---
    const filterOption = (input, option) => {
        return option.children[0].children.toLowerCase().indexOf(input.toLowerCase()) >= 0;
    };

    const handleImageError = (e) => {
        e.target.src = 'https://via.placeholder.com/150?text=Invalid+URL';
    };

    // Variants Logic
    const addVariant = () => {
        variants.value.push({
            variant_name: '',
            price: product.value.price || 0,
            stock: 0,
            sku: '',
            imageType: 'upload',
            tempImageFile: null,
            imageUrl: '',
            previewUrl: null
        });
    };

    const removeVariant = (index) => {
        variants.value.splice(index, 1);
    };

    const handleVariantImageUpdate = (file, index) => {
        variants.value[index].tempImageFile = file;
        variants.value[index].previewUrl = URL.createObjectURL(file);
    };

    // --- SUBMIT ---
    const emit = defineEmits(['created', 'close']);

    const submitProduct = async () => {
        if (!product.value.name) return message.error(t('msg_product_name_req'));
        if (!product.value.category_id) return message.error(t('msg_category_req'));

        loading.value = true;
        const formData = new FormData();

        // Main Product Fields
        formData.append('name', product.value.name);
        formData.append('category_id', product.value.category_id);
        formData.append('price', product.value.price);
        formData.append('stock', product.value.stock);
        formData.append('description', product.value.description || '');
        formData.append('sku', product.value.sku || '');
        formData.append('product_type', product.value.product_type);
        formData.append('product_metadata', JSON.stringify(product.value.product_metadata));

        // Handle Main Image (File vs URL)
        if (product.value.imageType === 'upload' && product.value.imageFile) {
            formData.append('image', product.value.imageFile);
        } else if (product.value.imageType === 'url' && product.value.imageUrl) {
            formData.append('image_url', product.value.imageUrl); // Ensure backend supports 'image_url'
        }

        // Variants Data
        variants.value.forEach((v, idx) => {
            formData.append(`variants[${idx}][variant_name]`, v.variant_name);
            formData.append(`variants[${idx}][price]`, v.price);
            formData.append(`variants[${idx}][stock]`, v.stock);
            formData.append(`variants[${idx}][sku]`, v.sku || '');

            // Handle Variant Image
            if (v.imageType === 'upload' && v.tempImageFile) {
                formData.append(`variants[${idx}][image]`, v.tempImageFile);
            } else if (v.imageType === 'url' && v.imageUrl) {
                formData.append(`variants[${idx}][image_url]`, v.imageUrl);
            }
        });

        try {
            await axios.post('/products', formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });
            message.success(t('msg_product_created'));
            emit('created');

            // Reset Form
            product.value = {
                name: '', category_id: null, price: 0, stock: 0, description: '',
                product_type: 'physical', product_metadata: { prep_time: '', download_url: '' },
                imageType: 'upload', imageFile: null, imageUrl: ''
            };
            variants.value = [];

        } catch (err) {
            console.error(err);
            const msg = err.response?.data?.message || 'Failed to create product';
            message.error(msg);
        } finally {
            loading.value = false;
        }
    };
</script>

<style scoped>

    /* 🎨 CONTAINER */

    .page-title {
        font-size: 24px;
        font-weight: 700;
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    /* 🖼️ IMAGE INPUTS */
    .url-input-wrapper {
        padding: 12px;
        border-radius: 8px;
        border: 1px dashed #d9d9d9;
    }

    .url-preview img {
        max-width: 100%;
        max-height: 200px;
        border-radius: 8px;
        object-fit: cover;
        margin: 0 auto;
        display: block;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .helper-text {
        font-size: 12px;
        color: #999;
        margin-top: 4px;
        text-align: center;
    }

    /* 🧩 VARIANTS */
    .variant-section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin: 30px 0 16px;
        border-bottom: 1px solid #eee;
        padding-bottom: 10px;
    }

    .empty-variants {
        text-align: center;
        padding: 20px;
        border-radius: 8px;
        color: #999;
        font-style: italic;
    }

    .variant-card {
        border-radius: 12px;
        border: 1px solid #e0e0e0;
        transition: all 0.2s;
    }

    .variant-card:hover {
        border-color: #1890ff;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
    }

    .mini-preview img {
        width: 60px;
        height: 60px;
        border-radius: 4px;
        object-fit: cover;
        margin: 0 auto;
    }

    /* 🚀 ACTIONS */
    .form-actions {
        margin-top: 40px;
        padding-top: 20px;
        border-top: 1px solid #f0f0f0;
        display: flex;
        justify-content: flex-end;
        gap: 16px;
    }

    .list-enter-active,
    .list-leave-active {
        transition: all 0.3s ease;
    }

    .list-enter-from,
    .list-leave-to {
        opacity: 0;
        transform: translateY(20px);
    }
</style>
