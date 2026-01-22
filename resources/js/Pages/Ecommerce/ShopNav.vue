<template>
    <a-layout :style="{ minHeight: '100vh', backgroundColor: '#f8f9fa' }">

        <a-affix :offset-top="0" style="z-index: 100;">
            <a-layout-header class="glass-header px-0">
                <div class="container-xl">
                    <a-flex justify="space-between" align="center" gap="middle" style="height: 100%;">

                        <div class="logo-wrapper cursor-pointer" @click="goTo('/')">
                            <span class="gradient-text">SHOP</span><span class="text-dark fw-bold">MART</span>
                        </div>

                        <div v-if="!isMobile" class="search-wrapper">
                            <a-input-search v-model:value="searchQuery" placeholder="Search for something..."
                                size="large" class="modern-search" :bordered="false" @search="onSearch">
                                <template #enterButton>
                                    <a-button type="primary" shape="round" size="large">
                                        <SearchOutlined />
                                    </a-button>
                                </template>
                            </a-input-search>
                        </div>

                        <a-space size="middle">
                            <a-button type="text" shape="circle" size="large" class="icon-btn">
                                <template #icon>
                                    <HeartOutlined />
                                </template>
                            </a-button>

                            <a-badge :count="cartCount" :offset="[-5, 5]" color="#ff4d4f">
                                <a-button type="text" shape="circle" size="large" class="icon-btn">
                                    <template #icon>
                                        <ShoppingCartOutlined />
                                    </template>
                                </a-button>
                            </a-badge>

                            <a-dropdown placement="bottomRight" :trigger="['click']">
                                <a-avatar size="large" class="user-avatar cursor-pointer"
                                    src="https://i.pravatar.cc/150?img=12" />
                                <template #overlay>
                                    <a-menu class="modern-dropdown">
                                        <div class="p-3 border-bottom">
                                            <div class="fw-bold">Vong Heng</div>
                                            <div class="text-muted small">Gold Member</div>
                                        </div>
                                        <a-menu-item key="1">
                                            <UserOutlined /> Profile
                                        </a-menu-item>
                                        <a-menu-item key="2">
                                            <ShoppingOutlined /> My Orders
                                        </a-menu-item>
                                        <a-menu-divider />
                                        <a-menu-item key="3" danger>
                                            <LogoutOutlined /> Logout
                                        </a-menu-item>
                                    </a-menu>
                                </template>
                            </a-dropdown>
                        </a-space>
                    </a-flex>
                </div>
            </a-layout-header>
        </a-affix>

        <div class="nav-bar bg-white shadow-sm d-none d-lg-block">
            <div class="container-xl">
                <a-flex gap="large" align="center">
                    <a-dropdown :trigger="['hover']">
                        <a-button type="primary" size="large" class="category-btn">
                            <AppstoreOutlined /> Categories
                        </a-button>
                        <template #overlay>
                            <div class="mega-menu-content shadow-lg">
                            </div>
                        </template>
                    </a-dropdown>

                    <a-space size="large" class="nav-links">
                        <a v-for="cat in categories.slice(0, 5)" :key="cat.id" :href="`/category/${cat.slug}`"
                            class="nav-item">
                            {{ cat.name }}
                        </a>
                        <a href="/deals" class="nav-item highlight">🔥 Flash Deals</a>
                    </a-space>
                </a-flex>
            </div>
        </div>

        <div class="container-xl mt-3">
            <div class="filter-wrapper hide-scrollbar">

                <a-select v-model:value="filters.location" :bordered="false" class="filter-pill-select"
                    placeholder="📍 Location">
                    <a-select-option value="pp">Phnom Penh</a-select-option>
                </a-select>

                <a-popover trigger="click" placement="bottomLeft">
                    <template #content>
                        <div class="p-3 w-64">
                            <a-slider range v-model:value="filters.priceRange" :max="500" />
                        </div>
                    </template>
                    <button class="filter-pill">
                        Price
                        <DownOutlined class="text-xs ml-1" />
                    </button>
                </a-popover>

                <button class="filter-pill" :class="{ active: filters.freeDelivery }"
                    @click="filters.freeDelivery = !filters.freeDelivery">
                    🚚 Free Delivery
                </button>

                <button class="filter-pill" :class="{ active: filters.discount }"
                    @click="filters.discount = !filters.discount">
                    🏷️ Discount
                </button>

                <div class="spacer"></div>

                <a-button type="text" class="text-muted" @click="showMoreFilters = true">
                    <FilterOutlined /> More Filters
                </a-button>

            </div>
        </div>

    </a-layout>
</template>

<script setup>
    import { ref, reactive, onMounted, shallowRef } from 'vue';
    import { theme } from 'ant-design-vue';
    import {
        SearchOutlined, HeartOutlined, ShoppingCartOutlined, UserOutlined,
        LogoutOutlined, ShoppingOutlined, AppstoreOutlined, DownOutlined, FilterOutlined
    } from '@ant-design/icons-vue';

    const { useToken } = theme;
    const { token } = useToken();

    const categories = shallowRef([
        { id: 1, name: 'Electronics', slug: 'electronics' },
        { id: 2, name: 'Fashion', slug: 'fashion' },
        { id: 3, name: 'Home & Living', slug: 'home' },
        { id: 4, name: 'Beauty', slug: 'beauty' }
    ]);
    const isMobile = ref(false);
    const searchQuery = ref('');
    const cartCount = ref(2);
    const filters = reactive({ location: undefined, priceRange: [0, 500], discount: false, freeDelivery: false });

    const onSearch = () => { };
    const goTo = (url) => window.location.href = url;
</script>

<style scoped>

    /* --- 1. GLASS HEADER --- */
    .glass-header {
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(12px);
        /* 🌟 The Modern Blur Effect */
        border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        height: 72px;
        line-height: 72px;
        padding: 0;
        transition: all 0.3s ease;
    }

    /* --- 2. LOGO --- */
    .logo-wrapper {
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .gradient-text {
        background: linear-gradient(45deg, #1677ff, #00d2ff);
        /* Modern Gradient */
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        font-weight: 900;
        font-size: 24px;
        letter-spacing: -1px;
    }

    /* --- 3. MODERN SEARCH --- */
    .search-wrapper {
        flex: 1;
        max-width: 600px;
        margin: 0 40px;
    }

    .modern-search :deep(.ant-input) {
        background: #f3f4f6;
        /* Light Grey BG */
        border-radius: 50px 0 0 50px !important;
        /* Round Left */
        padding-left: 20px;
        transition: all 0.3s;
    }

    .modern-search :deep(.ant-input):focus {
        background: #fff;
        box-shadow: 0 0 0 2px rgba(22, 119, 255, 0.1);
    }

    .modern-search :deep(.ant-input-search-button) {
        border-radius: 0 50px 50px 0 !important;
        /* Round Right */
        height: 40px;
        width: 60px;
    }

    /* --- 4. ICONS & AVATAR --- */
    .icon-btn {
        color: #4b5563;
        transition: transform 0.2s;
    }

    .icon-btn:hover {
        background: rgba(0, 0, 0, 0.03);
        color: #1677ff;
        transform: scale(1.1);
    }

    .user-avatar {
        border: 2px solid #fff;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    /* --- 5. NAV BAR --- */
    .nav-bar {
        padding: 10px 0;
    }

    .category-btn {
        border-radius: 12px;
        font-weight: 600;
        box-shadow: none;
    }

    .nav-item {
        color: #4b5563;
        font-weight: 500;
        text-decoration: none;
        font-size: 15px;
        padding: 8px 12px;
        border-radius: 8px;
        transition: all 0.2s;
    }

    .nav-item:hover {
        background: rgba(0, 0, 0, 0.03);
        color: #1677ff;
    }

    .nav-item.highlight {
        color: #ff4d4f;
        font-weight: 700;
    }

    /* --- 6. FILTER PILLS (VERY MODERN) --- */
    .filter-wrapper {
        display: flex;
        gap: 12px;
        overflow-x: auto;
        align-items: center;
        padding-bottom: 5px;
    }

    .filter-pill {
        background: #fff;
        border: 1px solid #e5e7eb;
        padding: 6px 16px;
        border-radius: 100px;
        /* Fully Round */
        font-size: 14px;
        color: #374151;
        cursor: pointer;
        transition: all 0.2s;
        display: flex;
        align-items: center;
    }

    .filter-pill:hover {
        border-color: #d1d5db;
        background: #f9fafb;
    }

    .filter-pill.active {
        background: #eff6ff;
        border-color: #1677ff;
        color: #1677ff;
        font-weight: 500;
    }

    /* Select override for pill look */
    .filter-pill-select :deep(.ant-select-selector) {
        background: #fff !important;
        border: 1px solid #e5e7eb !important;
        border-radius: 100px !important;
        padding: 0 16px !important;
        height: 36px !important;
        display: flex;
        align-items: center;
    }

    .spacer {
        flex: 1;
    }

    .hide-scrollbar::-webkit-scrollbar {
        display: none;
    }

    .container-xl {
        max-width: 1280px;
        margin: 0 auto;
        padding: 0 16px;
    }
</style>