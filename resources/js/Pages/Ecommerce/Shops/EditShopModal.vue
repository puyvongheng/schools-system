<template>
    <div class="edit-shop-container">
        <a-form layout="vertical" class="edit-shop-form">

          
                    <ImageUploader v-model="form.banner" name-prefix="banner" :max-width="1200" :max-height="400"
                        :quality="0.9" :preview="form.previewBanner" class="banner-uploader"
                        @optimized="(file) => (form.banner = file)" />
            



           



                <ImageUploader v-model="form.logo" name-prefix="logo" :max-width="500" :max-height="500" :quality="0.9"
                    :preview="form.previewLogo" class="logo-uploader" @optimized="(file) => (form.logo = file)" />
                    <CameraFilled />
                    

            <!-- 📝 FORM DETAILS (Padded top to account for logo) -->
            <div class="form-content">
                <a-row :gutter="24">
                    <a-col :xs="24" :sm="16">
                        <a-form-item label="Shop Name" required>
                            <a-input v-model:value="form.name" placeholder="E.g. My Awesome Store" size="large">
                                <template #prefix>
                                    <ShopOutlined class="text-gray-400" />
                                </template>
                            </a-input>
                        </a-form-item>
                    </a-col>

                    <a-col :xs="24" :sm="8">
                        <a-form-item label="Status">
                            <a-select v-model:value="form.status" size="large">
                                <a-select-option value="active">
                                    <a-space>
                                        <a-badge status="success" /> Active
                                    </a-space>
                                </a-select-option>
                                <a-select-option value="inactive">
                                    <a-space>
                                        <a-badge status="error" /> Inactive
                                    </a-space>
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>
                </a-row>

                <!-- Clean Textarea Description -->
                <a-form-item label="About the Shop">
                    <a-textarea v-model:value="form.description"
                        placeholder="Tell your customers what makes your shop special..." :rows="4" show-count
                        :maxlength="500" class="custom-textarea" />
                </a-form-item>

                <!-- ✅ Optional Footer -->
                <a-divider v-if="showFooter" />
                <div v-if="showFooter" class="flex justify-end gap-3">
                    <a-button @click="$emit('cancel')" size="large">Cancel</a-button>
                    <a-button type="primary" size="large" @click="updateShop" :loading="loading">
                        Save Changes
                    </a-button>
                </div>
            </div>
        </a-form>
    </div>
</template>

<script setup>
    import { ref, watch, defineProps, defineEmits, defineExpose } from 'vue'
    import { message } from 'ant-design-vue'
    import { ShopOutlined, CameraOutlined, CameraFilled } from '@ant-design/icons-vue'
    import axios from 'axios'
    import ImageUploader from '@/Pages/ImageUploader.vue'

    // Props
    const props = defineProps({
        shop: { type: Object, required: true },
        showFooter: { type: Boolean, default: true },
    })

    // Emits
    const emit = defineEmits(['updated', 'cancel'])

    // State
    const loading = ref(false)
    const form = ref({
        id: null,
        name: '',
        description: '',
        status: 'active',
        logo: null,
        banner: null,
        previewLogo: null,
        previewBanner: null,
    })

    // ✅ Watch for shop prop updates
    watch(
        () => props.shop,
        (val) => {
            if (val) {
                form.value.id = val.id
                form.value.name = val.name || ''
                form.value.description = val.description || ''
                form.value.status = val.status || 'inactive'
                form.value.previewLogo = val.logo ? `/storage/${val.logo}` : null
                form.value.previewBanner = val.banner ? `/storage/${val.banner}` : null
            }
        },
        { immediate: true, deep: true }
    )

    // ✅ Update Shop API
    const updateShop = async () => {
        loading.value = true
        try {
            const formData = new FormData()

            // Use Method Spoofing for Laravel File Uploads via PUT
            formData.append('_method', 'PUT')

            formData.append('name', form.value.name)
            formData.append('description', form.value.description)
            formData.append('status', form.value.status)

            // Only append files if they are actually new File objects
            if (form.value.logo instanceof File) {
                formData.append('logo', form.value.logo)
            }
            if (form.value.banner instanceof File) {
                formData.append('banner', form.value.banner)
            }

            // Use POST with _method: PUT for FormData
            await axios.post(`/shops/${form.value.id}/update`, formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            })

            message.success('✅ Shop updated successfully!')
            emit('updated')
        } catch (err) {
            console.error(err)
            message.error('❌ Failed to update shop.')
        } finally {
            loading.value = false
        }
    }

    // Expose method for parent modal
    defineExpose({ updateShop })
</script>

<style scoped>

    /* Main Container */
    .edit-shop-container {
        max-width: 100%;
    }

    /* 🖼️ Visual Header (Banner + Logo) */
    .shop-visuals {
        position: relative;
        /* Space for the overlapping logo */
    }

    /* Banner Styling */
    .banner-area {
        position: relative;
        width: 100%;
        height: 160px;
        background-color: #f0f2f5;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #e5e7eb;
    }

    .banner-uploader {
        width: 100% !important;
        height: 100% !important;
        object-fit: cover;
    }

    /* Hover effect to show "Change Banner" hint */
    .banner-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.3);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        color: white;
        opacity: 0;
        transition: opacity 0.3s;
        pointer-events: none;
        /* Let clicks pass through to uploader */
        z-index: 10;
    }

    .banner-area:hover .banner-overlay {
        opacity: 1;
    }

    /* Logo Styling - Profile Picture Style */
    .logo-area {
        position: absolute;
        bottom: -45px;
        left: 24px;
        z-index: 20;
    }

    .logo-wrapper {
        position: relative;
        width: 100px;
        height: 100px;
        border-radius: 50%;
        border: 4px solid #ffffff;
        background: #fff;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .logo-uploader {
        width: 100% !important;
        height: 100% !important;
        border-radius: 50%;
        object-fit: cover;
    }

    .logo-badge {
        position: absolute;
        bottom: 0;
        right: 0;
        background: #1890ff;
        color: white;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid white;
        font-size: 14px;
    }

    /* 📝 Form Content */
    .form-content {
        padding: 0 12px;
    }

    .text-gray-400 {
        color: #9ca3af;
    }

    /* Tailwind Utilities (if not available globally) */
    .flex {
        display: flex;
    }

    .justify-end {
        justify-content: flex-end;
    }

    .gap-3 {
        gap: 12px;
    }
</style>s
