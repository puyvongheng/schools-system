<template>
    <AuthenticatedLayout>

        <!-- 🌟 PAGE HEADER -->
        <a-page-header class="site-page-header mb-4" :title="product.name || t('edit_product')"
            :sub-title="t('manage_product_details')" @back="() => router.visit('/indexadmin')">
            <template #extra>
                <a-button key="1" type="primary" @click="router.visit('/indexadmin')">
                    {{ t('back_to_list') }}
                </a-button>
            </template>
        </a-page-header>

        <div class="p-6">
            <a-card :bordered="false" class="shadow-sm rounded-lg">
                <a-tabs v-model:activeKey="activeTab" type="card" size="large">

                    <!-- =====================================================
                         TAB 1 — PRODUCT INFORMATION
                    ====================================================== -->
                    <a-tab-pane key="1" :tab="t('product_information')">
                        <a-form layout="vertical" @finish="updateProduct">
                            <a-row :gutter="24">
                                <!-- LEFT COLUMN: DETAILS -->
                                <a-col :xs="24" :md="16">
                                    <a-row :gutter="16">
                                        <a-col :span="12">
                                            <a-form-item :label="t('product_name_label')" required>
                                                <a-input v-model:value="form.name" size="large" />
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="12">
                                            <a-form-item :label="t('slug_url_friendly')">
                                                <a-input v-model:value="form.slug" size="large" />
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="24">
                                            <a-form-item :label="t('description')">
                                                <a-textarea v-model:value="form.description" :rows="6" show-count
                                                    :maxlength="1000" />
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="12">
                                            <a-form-item :label="t('base_price')" required>
                                                <a-input-number v-model:value="form.price" :min="0" class="w-full"
                                                    size="large" :precision="2" />
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="12">
                                            <a-form-item :label="t('product_type')">
                                                <a-select v-model:value="form.product_type" size="large">
                                                    <a-select-option value="physical">{{ t('physical_type') }}</a-select-option>
                                                    <a-select-option value="digital">{{ t('digital_type') }}</a-select-option>
                                                    <a-select-option value="food">{{ t('food_cooking_type') }}</a-select-option>
                                                </a-select>
                                            </a-form-item>
                                        </a-col>

                                        <!-- TYPE SPECIFIC METADATA -->
                                        <a-col :span="24" v-if="form.product_type === 'food'">
                                            <a-form-item :label="t('prep_time_minutes')">
                                                <a-input-number v-model:value="form.product_metadata.prep_time" :min="0" class="w-full" />
                                            </a-form-item>
                                        </a-col>
                                        <a-col :span="24" v-if="form.product_type === 'digital'">
                                            <a-form-item :label="t('download_link')">
                                                <a-input v-model:value="form.product_metadata.download_url" placeholder="https://..." />
                                            </a-form-item>
                                        </a-col>
                                    </a-row>
                                </a-col>

                                <!-- RIGHT COLUMN: IMAGE -->
                                <a-col :xs="24" :md="8">
                                    <a-card :title="t('product_thumbnail')" size="small" class="bg-gray-50">
                                        <a-form-item class="mb-0 text-center">
                                            <a-radio-group v-model:value="imageMode" button-style="solid" class="mb-3">
                                                <a-radio-button value="upload">{{ t('upload') }}</a-radio-button>
                                                <a-radio-button value="url">{{ t('external_url') }}</a-radio-button>
                                            </a-radio-group>

                                            <!-- UPLOAD MODE -->
                                            <div v-if="imageMode === 'upload'">
                                                <a-upload name="file" list-type="picture-card" :show-upload-list="false"
                                                    action="/api/upload-temp" @change="handleUpload"
                                                    :before-upload="beforeUpload">
                                                    <img v-if="previewImage" :src="previewImage"
                                                        class="w-full h-full object-cover rounded" />
                                                    <div v-else>
                                                        <plus-outlined />
                                                        <div class="mt-2">{{ t('upload') }}</div>
                                                    </div>
                                                </a-upload>
                                            </div>

                                            <!-- URL MODE -->
                                            <div v-else>
                                                <a-input v-model:value="form.image_url"
                                                    placeholder="https://example.com/image.jpg"
                                                    @change="previewImage = form.image_url">
                                                    <template #prefix><link-outlined /></template>
                                                </a-input>
                                                <div v-if="previewImage" class="mt-2 border rounded p-1 bg-white">
                                                    <img :src="previewImage" class="w-full h-40 object-contain" />
                                                </div>
                                            </div>
                                        </a-form-item>
                                    </a-card>
                                </a-col>
                            </a-row>

                            <a-divider />
                            <div class="text-right">
                                <a-button type="primary" html-type="submit" size="large" :loading="loading">{{ t('save_changes') }}</a-button>
                            </div>
                        </a-form>
                    </a-tab-pane>

                    <!-- =====================================================
                         TAB 2 — PRODUCT VARIANTS
                    ====================================================== -->
                    <a-tab-pane key="2" :tab="t('product_variants')">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="font-bold text-lg m-0">{{ t('manage_variants') }}</h3>
                            <a-button type="primary" @click="openVariantModal()">
                                <plus-outlined /> {{ t('add_variant') }}
                            </a-button>
                        </div>

                        <a-table :columns="variantColumns" :data-source="variants" row-key="id" bordered
                            :pagination="false">
                            <template #bodyCell="{ column, record }">
                                <template v-if="column.key === 'price'">
                                    <span class="text-green-600 font-medium">${{ Number(record.price).toFixed(2)
                                        }}</span>
                                </template>
                                <template v-if="column.key === 'actions'">
                                    <a-space>
                                        <a-button type="link" size="small" @click="editVariant(record)">{{ t('edit') }}</a-button>
                                        <a-popconfirm :title="t('msg_confirm_delete_variant')"
                                            :ok-text="t('yes')" :cancel-text="t('no')" @confirm="deleteVariant(record.id)">
                                            <a-button type="link" danger size="small">{{ t('delete') }}</a-button>
                                        </a-popconfirm>
                                    </a-space>
                                </template>
                            </template>
                        </a-table>
                    </a-tab-pane>

                    <!-- =====================================================
                         TAB 3 — STOCK MANAGEMENT
                    ====================================================== -->
                    <a-tab-pane key="3" :tab="t('stock_control')">
                        <a-row :gutter="24">
                            <!-- STOCK LIST -->
                            <a-col :xs="24" :lg="14">
                                <div class="flex justify-between items-center mb-4">
                                    <h3 class="font-bold text-lg m-0">{{ t('current_stock_levels') }}</h3>
                                </div>
                                <a-table :columns="stockColumns" :data-source="flatStocks" row-key="id" bordered
                                    size="middle" :scroll="{ x: 600 }">
                                    <template #bodyCell="{ column, record }">
                                        <template v-if="column.key === 'variant'">
                                            <a-tag color="blue">{{ record.variant_name }}</a-tag>
                                        </template>
                                        <template v-if="column.key === 'cost_price'">
                                            ${{ Number(record.cost_price).toFixed(2) }}
                                        </template>
                                        <template v-if="column.key === 'actions'">
                                            <a-space>
                                                <a-button type="text" size="small" @click="editStock(record)">
                                                    <edit-outlined class="text-blue-500" />
                                                </a-button>
                                                <a-popconfirm :title="t('msg_confirm_delete_stock')"
                                                    @confirm="deleteStock(record.id)">
                                                    <a-button type="text" size="small" danger>
                                                        <delete-outlined />
                                                    </a-button>
                                                </a-popconfirm>
                                            </a-space>
                                        </template>
                                    </template>
                                </a-table>
                            </a-col>

                            <!-- ADD/EDIT STOCK FORM -->
                            <a-col :xs="24" :lg="10">
                                <a-card :title="t('add_update_stock')" class="bg-gray-50 border-t-4 border-blue-500">
                                    <a-form layout="vertical">
                                        <a-form-item :label="t('select_variant')" required>
                                            <a-select v-model:value="stockForm.product_variant_id"
                                                :placeholder="t('choose_variant')" size="large">
                                                <a-select-option v-for="v in variants" :key="v.id" :value="v.id">
                                                    {{ v.variant_name }}
                                                </a-select-option>
                                            </a-select>
                                        </a-form-item>

                                        <a-row :gutter="16">
                                            <a-col :span="12">
                                                <a-form-item :label="t('quantity')" required>
                                                    <a-input-number v-model:value="stockForm.quantity" :min="1"
                                                        class="w-full" size="large" />
                                                </a-form-item>
                                            </a-col>
                                            <a-col :span="12">
                                                <a-form-item :label="t('cost_price_label')" required>
                                                    <a-input-number v-model:value="stockForm.cost_price" :min="0"
                                                        class="w-full" size="large" />
                                                </a-form-item>
                                            </a-col>
                                        </a-row>

                                        <a-row :gutter="16">
                                            <a-col :span="12">
                                                <a-form-item :label="t('wholesale_price')">
                                                    <a-input-number v-model:value="stockForm.wholesale_price" :min="0"
                                                        class="w-full" />
                                                </a-form-item>
                                            </a-col>
                                            <a-col :span="12">
                                                <a-form-item :label="t('retail_price_label')">
                                                    <a-input-number v-model:value="stockForm.retail_price" :min="0"
                                                        class="w-full" />
                                                </a-form-item>
                                            </a-col>
                                        </a-row>

                                        <a-button type="primary" block size="large" @click="submitStock"
                                            :loading="loading">
                                            <save-outlined /> {{ t('save_stock_entry') }}
                                        </a-button>
                                        <a-button v-if="stockForm.id" type="dashed" block class="mt-2"
                                            @click="resetStockForm">
                                            {{ t('cancel_edit') }}
                                        </a-button>
                                    </a-form>
                                </a-card>
                            </a-col>
                        </a-row>
                    </a-tab-pane>

                </a-tabs>
            </a-card>
        </div>

        <!-- ===============================
             MODALS
        ================================ -->

        <!-- VARIANT MODAL -->
        <a-modal v-model:open="variantModal.visible" :title="variantModal.isEdit ? t('edit_category') : t('add_variant')" @ok="submitVariant"
            :confirm-loading="loading">
            <a-form layout="vertical">
                <a-form-item :label="t('variant_name_hint')" required>
                    <a-input v-model:value="variantForm.variant_name" placeholder="Red / XL" />
                </a-form-item>
                <a-form-item :label="t('price_adjustment')">
                    <a-input-number v-model:value="variantForm.price" :min="0" class="w-full" />
                </a-form-item>
                <a-form-item :label="t('initial_stock_level')" required>
                    <a-input-number v-model:value="variantForm.stock" :min="0" class="w-full" />
                </a-form-item>
            </a-form>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>
    import { ref, computed, onMounted } from 'vue'
    import { useI18n } from 'vue-i18n'
    import axios from 'axios'
    import { router } from '@inertiajs/vue3'
    import { message } from 'ant-design-vue'
    // import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
        import AuthenticatedLayout from '@/Pages/Ecommerce/layout/Index.vue'

    import {
        PlusOutlined,
        LinkOutlined,
        EditOutlined,
        DeleteOutlined,
        SaveOutlined
    } from '@ant-design/icons-vue'

    const { t } = useI18n()

    const props = defineProps({
        product: Object,
        variants: Array,
        stocks: Array // If stocks are passed separately, otherwise derived from variants
    })

    const activeTab = ref('1')
    const loading = ref(false)
    const imageMode = ref(props.product.image && props.product.image.startsWith('http') ? 'url' : 'upload')

    /* =====================================================
       PRODUCT FORM LOGIC
    ====================================================== */
    const form = ref({
        name: props.product.name,
        slug: props.product.slug,
        description: props.product.description,
        price: props.product.price,
        product_type: props.product.product_type || 'physical',
        product_metadata: props.product.product_metadata || { prep_time: '', download_url: '' },
        image: null,      // For file upload
        image_url: props.product.image && props.product.image.startsWith('http') ? props.product.image : '' // For URL
    })

    // Initialize preview (Local file path or URL)
    const previewImage = ref(
        props.product.image
            ? (props.product.image.startsWith('http') ? props.product.image : `/storage/${props.product.image}`)
            : null
    )

    // Handle Upload
    const beforeUpload = (file) => {
        const isJpgOrPng = file.type === 'image/jpeg' || file.type === 'image/png';
        if (!isJpgOrPng) {
            message.error(t('msg_upload_jpg_png'));
        }
        const isLt2M = file.size / 1024 / 1024 < 2;
        if (!isLt2M) {
            message.error(t('msg_image_size_small'));
        }
        return isJpgOrPng && isLt2M;
    };

    const handleUpload = (info) => {
        if (info.file.status === 'done') {
            // Assuming your backend returns { path: 'path/to/img', url: 'full/url' }
            form.value.image = info.file.response.path
            previewImage.value = info.file.response.url
            message.success(t('msg_image_uploaded'))
        }
    }

    const updateProduct = async () => {
        loading.value = true
        try {
            // Prepare payload: Decide between file path or URL
            const payload = {
                ...form.value,
                image: imageMode.value === 'url' ? form.value.image_url : form.value.image
            }

            await axios.put(`/api/products/${props.product.id}`, payload)
            message.success(t('msg_product_updated'))
        } catch (err) {
            console.error(err)
            message.error(t('msg_product_update_failed'))
        } finally {
            loading.value = false
        }
    }

    /* =====================================================
       VARIANTS LOGIC
    ====================================================== */
    const variantModal = ref({ visible: false, title: 'Add Variant', isEdit: false })
    const variantForm = ref({ id: null, variant_name: '', price: 0, stock: 0 })

    const variantColumns = [
        { title: "ID", dataIndex: "id", key: "id", width: 60 },
        { title: t('variant_label'), dataIndex: "variant_name", key: "variant_name" },
        { title: t('price_label_no_cap'), key: "price" },
        { title: t('stock_status'), dataIndex: "stock", key: "stock" },
        { title: t('action_label'), key: "actions", width: 150 }
    ]

    const openVariantModal = (v = null) => {
        if (v) {
            variantForm.value = { ...v }
            variantModal.value = { visible: true, title: 'Edit Variant', isEdit: true }
        } else {
            variantForm.value = { id: null, variant_name: '', price: 0, stock: 0 }
            variantModal.value = { visible: true, title: 'Add Variant', isEdit: false }
        }
    }
    const editVariant = (v) => openVariantModal(v)

    const submitVariant = async () => {
        loading.value = true
        const url = variantModal.value.isEdit
            ? `/api/products/${props.product.id}/variants/${variantForm.value.id}`
            : `/api/products/${props.product.id}/variants`
        const method = variantModal.value.isEdit ? 'put' : 'post'

        try {
            await axios[method](url, variantForm.value)
            message.success(t('msg_variant_saved'))
            variantModal.value.visible = false
            router.reload({ only: ['variants'] })
        } catch (err) {
            message.error(t('msg_save_variant_failed'))
        } finally {
            loading.value = false
        }
    }

    const deleteVariant = async (id) => {
        try {
            await axios.delete(`/api/products/${props.product.id}/variants/${id}`)
            message.success(t('variant_deleted'))
            router.reload({ only: ['variants'] })
        } catch (err) {
            message.error(t('msg_delete_failed'))
        }
    }

    /* =====================================================
       STOCK LOGIC
    ====================================================== */
    // Flatten stocks for the table display
    const flatStocks = computed(() => {
        // If you pass 'stocks' prop directly from backend:
        if (props.stocks) return props.stocks;

        // Or derive from variants if nested:
        return (props.variants || []).flatMap(v => {
            return (v.stocks || []).map(s => ({
                ...s,
                variant_name: v.variant_name
            }))
        })
    })

    const stockColumns = [
        { title: t('variant_label'), key: "variant" },
        { title: t('qty_label'), dataIndex: "quantity", key: "quantity" },
        { title: t('cost_label'), key: "cost_price" },
        { title: t('retail_label'), dataIndex: "retail_price", key: "retail_price" },
        { title: t('action_label'), key: "actions", width: 100 }
    ]

    const stockForm = ref({
        id: null,
        product_variant_id: props.variants.length ? props.variants[0].id : null,
        quantity: 1,
        cost_price: 0,
        wholesale_price: 0,
        retail_price: 0
    })

    const resetStockForm = () => {
        stockForm.value = {
            id: null,
            product_variant_id: props.variants.length ? props.variants[0].id : null,
            quantity: 1,
            cost_price: 0,
            wholesale_price: 0,
            retail_price: 0
        }
    }

    const editStock = (s) => {
        stockForm.value = { ...s }
    }

    const submitStock = async () => {
        loading.value = true
        const isEdit = !!stockForm.value.id
        const url = isEdit
            ? `/api/products_Stock/${props.product.id}/stocks/${stockForm.value.id}`
            : `/api/products_Stock/${props.product.id}/stocks`
        const method = isEdit ? 'put' : 'post'

        try {
            await axios[method](url, stockForm.value)
            message.success(t('msg_stock_updated'))
            resetStockForm()
            router.reload({ only: ['variants', 'stocks'] }) // Reload necessary data
        } catch (err) {
            message.error(t('msg_save_stock_failed'))
        } finally {
            loading.value = false
        }
    }

    const deleteStock = async (id) => {
        try {
            await axios.delete(`/api/products_Stock/${props.product.id}/stocks/${id}`)
            message.success(t('msg_stock_removed'))
            router.reload({ only: ['variants', 'stocks'] })
        } catch (err) {
            message.error(t('msg_delete_failed'))
        }
    }
</script>

<style scoped>
    .w-full {
        width: 100%;
    }

    .shadow-sm {
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    }

    .rounded-lg {
        border-radius: 0.5rem;
    }

    .bg-gray-50 {
        background-color: #f9fafb;
    }

    .text-green-600 {
        color: #059669;
    }

    .text-blue-500 {
        color: #3b82f6;
    }

    .text-right {
        text-align: right;
    }
</style>
