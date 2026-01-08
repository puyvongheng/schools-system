<template>
    <div>
        <!-- ✅ Shop Dropdown -->
        <a-dropdown :trigger="['click']" placement="bottomRight">

            <!-- TRIGGER BUTTON -->
            <a-button type="text" class="shop-switcher-btn">
                <div class="btn-content">
                    <a-avatar :src="activeShop?.logo ? `/storage/${activeShop.logo}` : defaultLogo" :size="24"
                        class="shop-logo-btn">
                        {{ activeShop?.name?.charAt(0) }}
                    </a-avatar>

                    <span class="shop-name-label">
                        {{ activeShop?.name || 'Select Shop' }}
                    </span>
                    <DownOutlined class="arrow-icon" />
                </div>
            </a-button>

            <!-- DROPDOWN MENU -->
            <template #overlay>
                <a-menu class="shop-dropdown-menu">

                    <!-- 📦 LINK TO PRODUCTS PAGE -->
                    <a-menu-item key="products" @click="goToProducts" class="menu-highlight">
                        <template #icon>
                            <AppstoreOutlined />
                        </template>
                        <span>គ្រប់គ្រងផលិតផល (My Products)</span>
                    </a-menu-item>

                    <a-menu-divider />

                    <div class="menu-label">Switch Shop</div>

                    <!-- 🏪 SHOP LIST -->
                    <a-menu-item v-for="shop in shops" :key="shop.id" @click="switchShop(shop.id)">
                        <div class="shop-item" :class="{ 'item-active': shop.id === activeShop?.id }">
                            <div class="d-flex align-items-center gap-2">
                                <a-avatar :src="shop.logo ? `/storage/${shop.logo}` : defaultLogo" :size="28"
                                    shape="square" class="shop-logo-list">
                                    {{ shop.name.charAt(0) }}
                                </a-avatar>

                                <div class="shop-info">
                                    <span class="name">{{ shop.name }}</span>
                                    <a-tag v-if="shop.is_verified" color="success" class="verify-tag">Verified</a-tag>
                                </div>
                            </div>

                            <!-- Checkmark if active -->
                            <CheckCircleFilled v-if="shop.id === activeShop?.id" class="active-icon" />
                        </div>
                    </a-menu-item>

                    <a-divider />

                    <!-- ➕ CREATE NEW -->
                    <a-menu-item key="create" @click="showCreateModal = true" class="create-btn">
                        <PlusOutlined /> បង្កើតហាងថ្មី (Create Shop)
                    </a-menu-item>
                </a-menu>
            </template>
        </a-dropdown>

        <!-- 🟢 Popup Create Shop -->
        <a-modal v-model:open="showCreateModal" title="បង្កើតហាងថ្មី (Create New Shop)" ok-text="បង្កើត"
            cancel-text="បោះបង់" @ok="createShop">
            <a-form layout="vertical">
                <a-form-item label="ឈ្មោះហាង (Shop Name)" required>
                    <a-input v-model:value="form.name" placeholder="ឧទាហរណ៍: Heng Mobile Shop" />
                </a-form-item>

                <a-form-item label="Logo (Optional)">
                    <a-upload :before-upload="handleUpload" :show-upload-list="false">
                        <div class="upload-box">
                            <div v-if="form.logoPreview">
                                <img :src="form.logoPreview" class="logo-preview" />
                                <div class="upload-text">Click to Change</div>
                            </div>
                            <div v-else class="upload-placeholder">
                                <UploadOutlined class="fs-4 mb-2" />
                                <span>Upload Logo</span>
                            </div>
                        </div>
                    </a-upload>
                </a-form-item>
            </a-form>
        </a-modal>
    </div>
</template>

<script setup>
    import { ref, onMounted } from "vue";
    import { message } from "ant-design-vue";
    import {
        DownOutlined,
        UploadOutlined,
        PlusOutlined,
        CheckCircleFilled,
        AppstoreOutlined
    } from "@ant-design/icons-vue";
    import axios from "axios";

    // State
    const shops = ref([]);
    const activeShop = ref(null);
    const showCreateModal = ref(false);
    const defaultLogo = "/images/shop-default.png"; // Ensure you have a default image

    const form = ref({
        name: "",
        logo: null,
        logoPreview: null,
    });

    // 🚀 GO TO PRODUCTS PAGE
    const goToProducts = () => {
        // Uses standard navigation to the URL you requested
        window.location.href = '/my-products_page';
    };

    // 🔹 Fetch Data
    const fetchShops = async () => {
        try {
            const res = await axios.get("/shops/my");
            shops.value = res.data.shops;

            // Determine active shop (Logic: Window Global > Backend 'is_active' > First in list)
            activeShop.value =
                shops.value.find(s => s.id === window.active_shop_id) ||
                shops.value.find(s => s.is_active) ||
                shops.value[0] ||
                null;

        } catch (e) {
            console.error("Fetch shops error:", e);
        }
    };

    // 🔹 Create Shop
    const createShop = async () => {
        if (!form.value.name) return message.warning("សូមបញ្ចូលឈ្មោះហាង");

        const formData = new FormData();
        formData.append("name", form.value.name);
        if (form.value.logo) formData.append("logo", form.value.logo);

        try {
            const res = await axios.post("/shops/create", formData);
            message.success(res.data.message);
            showCreateModal.value = false;

            // Clear form
            form.value.name = "";
            form.value.logo = null;
            form.value.logoPreview = null;

            await fetchShops();
        } catch (e) {
            message.error(e.response?.data?.message || "បង្កើតហាងបរាជ័យ");
        }
    };

    // 🔹 Switch Shop
    const switchShop = async (shopId) => {
        // Don't switch if clicking the same shop
        if (activeShop.value && activeShop.value.id === shopId) return;

        try {
            const res = await axios.post("/shops/switch", { shop_id: shopId });
            message.success(res.data.message || "បានប្ដូរហាងជោគជ័យ!");
            window.location.reload();
        } catch (e) {
            handleError(e);
        }
    };

    // Error Handler
    const handleError = (e) => {
        if (e.response) {
            const status = e.response.status;
            const data = e.response.data;
            if (status === 403) message.error(data.error || "❌ មិនមានសិទ្ធិ");
            else if (status === 500) message.error("💥 Server Error");
            else message.error(data.error || "បរាជ័យ!");
        } else {
            message.error("Network Error");
        }
    };

    // 🔹 Upload Logic
    const handleUpload = (file) => {
        form.value.logo = file;
        const reader = new FileReader();
        reader.onload = (e) => (form.value.logoPreview = e.target.result);
        reader.readAsDataURL(file);
        return false;
    };

    onMounted(fetchShops);
</script>

<style scoped>

    /* Button Trigger */
    .shop-switcher-btn {
        height: 40px;
        padding: 0 12px;
        border-radius: 8px;
        transition: all 0.2s;
        border: 1px solid transparent;
    }

    .shop-switcher-btn:hover {
        background: rgba(0, 0, 0, 0.03);
        border-color: #eee;
    }

    .btn-content {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .shop-name-label {
        font-weight: 600;
        color: #333;
        max-width: 120px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .arrow-icon {
        font-size: 10px;
        color: #999;
    }

    /* Dropdown Menu */
    .shop-dropdown-menu {
        min-width: 260px;
        padding: 8px;
        border-radius: 12px;
    }

    .menu-label {
        font-size: 11px;
        color: #999;
        padding: 4px 12px;
        text-transform: uppercase;
        font-weight: 600;
    }

    .menu-highlight {
        font-weight: 500;
        color: #1677ff !important;
    }

    /* Shop List Item */
    .shop-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 4px 0;
    }

    .shop-item.item-active .name {
        color: #16a34a;
        font-weight: 600;
    }

    .shop-info {
        display: flex;
        flex-direction: column;
        line-height: 1.2;
    }

    .shop-info .name {
        font-size: 14px;
        margin-bottom: 2px;
    }

    .verify-tag {
        font-size: 10px;
        line-height: 14px;
        padding: 0 4px;
        width: fit-content;
    }

    .active-icon {
        color: #16a34a;
        font-size: 16px;
    }

    .create-btn {
        color: #666;
    }

    .create-btn:hover {
        color: #1677ff;
    }

    /* Upload Box */
    .upload-box {
        border: 2px dashed #d9d9d9;
        border-radius: 8px;
        padding: 16px;
        text-align: center;
        cursor: pointer;
        transition: border-color 0.3s;
        height: 120px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-direction: column;
    }

    .upload-box:hover {
        border-color: #1677ff;
    }

    .logo-preview {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 6px;
        margin-bottom: 8px;
    }

    .upload-placeholder {
        color: #999;
        display: flex;
        flex-direction: column;
        align-items: center;
    }
</style>