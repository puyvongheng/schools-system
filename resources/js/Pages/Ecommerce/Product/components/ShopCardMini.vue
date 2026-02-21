<template>
    <div class="shop-card-responsive">
        <div class="card-inner">
            <div class="avatar-side">
                <div class="image-box">
                    <img v-if="shop?.logo" :src="`/storage/${shop.logo}`" class="html-img" :alt="shop?.name" />
                    <div v-else class="placeholder-box">
                        {{ shop?.name?.charAt(0) }}
                    </div>
                </div>

                <div v-if="shop?.is_verified" class="v-badge">
                    <CheckCircleFilled />
                </div>
            </div>

            <div class="info-side">
                <h4 class="shop-name">{{ shop?.name || 'Unknown Shop' }}</h4>
                <div class="meta-row">
                    <div class="status-indicator">
                        <span class="dot"></span>
                        <span class="label">Online</span>
                    </div>
                    <span class="sep"></span>
                    <span class="official-label">Official Store</span>
                </div>
            </div>

            <div class="action-side">
                <a-button type="primary" class="visit-btn" @click="$inertia.visit(`/shops/${shop?.slug}`)">
                    <span>Visit Shop</span>
                    <template #icon>
                        <ArrowRightOutlined class="mobile-icon" />
                    </template>
                </a-button>
            </div>
        </div>
    </div>
</template>

<script setup>
    import { CheckCircleFilled, ArrowRightOutlined } from '@ant-design/icons-vue';
    defineProps({
        shop: { type: Object, required: true }
    });
</script>

<style scoped>
    .shop-card-responsive {
        border-radius: 18px;
        transition: all 0.3s ease;
        width: 100%;
        /* ឱ្យវាពេញ Col របស់ Ant Design */
    }


    .card-inner {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    /* 🖼️ Avatar Logic */
    .avatar-side {
        position: relative;
        flex-shrink: 0;
    }

    .image-box {
        width: 56px;
        height: 56px;
        border-radius: 14px;
        overflow: hidden;
        border: 1px solid #f1f5f9;
    }

    .html-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .placeholder-box {
        width: 100%;
        height: 100%;
        background: #eff6ff;
        color: #3b82f6;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 20px;
    }

    .v-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        color: #3b82f6;
        background: #fff;
        border-radius: 50%;
        font-size: 16px;
        display: flex;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    /* 📝 Info Logic */
    .info-side {
        flex: 1;
        min-width: 0;
        /* សំខាន់ណាស់សម្រាប់ Responsive */
    }

    .shop-name {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        color: #1e293b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        /* បើឈ្មោះវែងពេក វានឹងចេញ ... */
    }

    .meta-row {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 2px;
    }

    .status-indicator {
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 12px;
        color: #64748b;
    }

    .dot {
        width: 8px;
        height: 8px;
        background: #22c55e;
        border-radius: 50%;
    }

    .sep {
        width: 1px;
        height: 10px;
        background: #cbd5e1;
    }

    .official-label {
        font-size: 12px;
        color: #3b82f6;
        font-weight: 600;
    }

    /* 🔘 Action Logic */
    .visit-btn {
        height: 36px;
        border-radius: 10px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .mobile-icon {
        display: none;
    }

    /* 📱 RESPONSIVE BREAKPOINTS */

    @media (max-width: 768px) {
        .card-inner {
            gap: 12px;
        }

        .image-box {
            width: 48px;
            height: 48px;
        }

        .shop-name {
            font-size: 14px;
        }

        .sep,
        .official-label {
            display: none;
        }

        /* លាក់ខ្លះលើ Tablet/Mobile */
    }

    @media (max-width: 480px) {

        /* នៅលើទូរស័ព្ទតូច ប្តូរប៊ូតុងមកជា Icon វិញដើម្បីសន្សំ space */
        .visit-btn span {
            display: none;
        }

        .visit-btn {
            width: 36px;
            padding: 0;
            justify-content: center;
        }

        .mobile-icon {
            display: block;
            font-size: 16px;
            margin: 0;
        }

        .shop-card-responsive {
            padding: 8px 12px;
        }
    }
</style>
