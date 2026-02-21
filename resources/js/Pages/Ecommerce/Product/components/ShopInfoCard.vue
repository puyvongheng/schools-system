<template>
    <section class="shop-page-wrapper">
        <a-row justify="center">
            <a-col :xs="24" :sm="24" :md="22" :lg="20" :xl="24">

                <div class="shop-main-card">
                    <header class="shop-banner">
                        <img :src="shop?.banner ? '/storage/' + shop.banner : defaultBanner" class="html-banner-img"
                            alt="banner" />
                        <div class="banner-overlay"></div>
                    </header>

                    <div class="shop-content-layout">
                        <a-row :gutter="[24, 24]" align="bottom">

                            <a-col :xs="24" :lg="16">
                                <div class="identity-flex">


                                    <div class="logo-holder">
                                        <img v-if="shop?.logo" :src="`/storage/${shop.logo}`" class="html-logo-img"
                                            :alt="shop?.name" />
                                        <div v-else class="logo-placeholder">
                                            <ShopOutlined />
                                        </div>
                                        <span class="verify-tick" v-if="shop?.is_verified">
                                            <SafetyCertificateFilled />
                                        </span>
                                    </div>


                                    <div class="text-holder" >
                                        <h1 class="shop-title" >
                                            {{ shop?.name || 'Unnamed Shop' }}
                                        </h1>
                                        <div class="shop-meta-tags">
                                            <span class="status-tag" :style="statusStyle">
                                                {{ shop.status || 'Active' }}
                                            </span>
                                            <span class="follower-count"><b>2.5k</b> Followers</span>
                                        </div>
                                        <p class="shop-bio">{{ shop?.description || 'សូមស្វាគមន៍មកកាន់ហាងរបស់យើង!' }}
                                        </p>
                                    </div>

                                </div>
                            </a-col>

                            <a-col :xs="24" :lg="8">
                                <div class="actions-flex">
                                    <div class="btn-group">
                                        <a-button type="primary" class="follow-btn" size="large" block>
                                            <template #icon>
                                                <UserAddOutlined />
                                            </template>
                                            Follow
                                        </a-button>

                                        <a-button class="icon-btn" size="large">
                                            <MessageOutlined />
                                        </a-button>
                                        <a-button class="icon-btn" size="large">
                                            <ShareAltOutlined />
                                        </a-button>
                                    </div>

                                    <nav class="extra-actions" v-if="$slots.actions">
                                        <slot name="actions"></slot>
                                    </nav>
                                </div>
                            </a-col>

                        </a-row>
                    </div>
                </div>

                <div class="shop-tabs-section">
                </div>

            </a-col>
        </a-row>
    </section>
</template>

<script setup>
    import { computed } from 'vue'
    import { theme } from 'ant-design-vue'
    import {
        SafetyCertificateFilled, ShopOutlined,
        UserAddOutlined, MessageOutlined, ShareAltOutlined
    } from '@ant-design/icons-vue'

    const { useToken } = theme
    const { token } = useToken()

    const props = defineProps({
        shop: { type: Object, required: true },
        defaultBanner: { type: String, default: 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?q=80&w=1200' }
    })

    const statusStyle = computed(() => {
        const isActive = props.shop?.status === 'active' || !props.shop?.status
        return {
            color: isActive ? token.value.colorSuccess : token.value.colorError,
            background: isActive ? token.value.colorSuccessBg : token.value.colorErrorBg
        }
    })
</script>

<style scoped>
    .shop-page-wrapper {
        padding: 20px 0;
        background: transparent;
    }

    /* 🃏 Card Structure */
    .shop-main-card {
        overflow: hidden;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
    }

    /* 🖼️ Banner (Pure HTML) */
    .shop-banner {
        height: 220px;
        width: 100%;
        position: relative;
    }

    .html-banner-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .banner-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(to bottom, transparent 50%, rgba(0, 0, 0, 0.2) 100%);
    }

    .shop-content-layout {
        padding: 0 32px 30px 32px;
    }

    /* 👤 Identity Section (Left) */
    .identity-flex {
        display: flex;
        align-items: flex-end;
        gap: 24px;
        margin-top: -10px;
    }

    .logo-holder {
        position: relative;
        line-height: 0;
    }

    .html-logo-img,
    .logo-placeholder {
        width: 130px;
        height: 130px;
        border-radius: 22px;
        border: 1px solid #ffffff;
        background: #ffffff;
        object-fit: cover;
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.08);
    }

    .logo-placeholder {
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 40px;
  
    }

    .verify-tick {
        position: absolute;
        bottom: 5px;
        right: -5px;
        color: #1890ff;
        font-size: 24px;

        background: #fff;
        border-radius: 50%;
        line-height: 1;
    }

    .text-holder .shop-title {
        font-size: 28px;
        font-weight: 800;
        margin: 0;
    }

    .shop-meta-tags {
        display: flex;
        align-items: center;
        gap: 12px;
        margin: 4px 0 10px;
    }

    .status-tag {
        padding: 2px 10px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
    }

    .follower-count {
        font-size: 13px;
    }

    .shop-bio {
        font-size: 14px;
        line-height: 1.6;
        max-width: 500px;
        margin: 0;
    }

    /* 🔘 Actions Section (Right) */
    .actions-flex {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 15px;
    }

    .btn-group {
        display: flex;
        gap: 10px;
        width: 100%;
    }

    .follow-btn {
        border-radius: 12px;
        font-weight: 700;
        flex: 1;
    }

    .icon-btn {
        border-radius: 12px;
        width: 50px;
    }

    /* 📱 Responsive Adjustments */
    @media (max-width: 992px) {
        .identity-flex {
            flex-direction: column;
            align-items: center;
            text-align: center;
            margin-top: -65px;
        }

        .actions-flex {
            align-items: center;
            margin-top: 10px;
        }

        .shop-content-layout {
            padding: 0 20px 25px;
        }
    }

    @media (max-width: 576px) {
        .shop-banner {
            height: 150px;
        }

        .html-logo-img,
        .logo-placeholder {
            width: 110px;
            height: 110px;
        }

        .shop-title {
            font-size: 22px;
        }
    }
</style>
