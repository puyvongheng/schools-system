<template>
    <div class="profile-page">
        <!-- 1. PROFILE HEADER SECTION -->
        <div class="user-hero-section">
            <div class="container-xl">
                <div class="hero-flex">
                    <a-avatar :size="80" src="https://api.dicebear.com/7.x/avataaars/svg?seed=Felix">
                        <template #icon>
                            <UserOutlined />
                        </template>
                    </a-avatar>
                    <div class="hero-info">
                        <a-typography-title :level="4" style="margin: 0; color: white">សុខ ជា (Sok
                            Chea)</a-typography-title>
                        <a-typography-text style="color: rgba(255,255,255,0.8)">ID: 889900 | Member since
                            2023</a-typography-text>
                    </div>
                    <div class="settings-icon">
                        <a-button type="text" ghost>
                            <SettingOutlined style="font-size: 20px" />
                        </a-button>
                    </div>
                </div>
            </div>
        </div>

        <div class="container-xl main-content">
            <!-- 2. MODE SWITCHER (The 2-in-1 Toggle) -->
            <div class="mode-switcher-container">
                <a-segmented v-model:value="activeRole" block size="large" :options="[
                    { value: 'customer', label: 'ទិញទំនិញ (Customer)', payload: 'UserOutlined' },
                    { value: 'seller', label: 'អ្នកលក់ (Seller)', payload: 'ShopOutlined' }
                ]">
                    <template #label="{ label, payload }">
                        <div style="padding: 4px 0">
                            <component :is="payload" />
                            <span>{{ label }}</span>
                        </div>
                    </template>
                </a-segmented>
            </div>

            <!-- =========================================================
           3. CUSTOMER VIEW (Buying)
           ========================================================= -->
            <div v-if="activeRole === 'customer'" class="role-content animate-fade">
                <!-- Quick Stats -->
                <a-row :gutter="[16, 16]">
                    <a-col :span="8">
                        <a-card size="small" class="stat-card">
                            <a-statistic title="ការបញ្ជាទិញ" :value="12" />
                        </a-card>
                    </a-col>
                    <a-col :span="8">
                        <a-card size="small" class="stat-card">
                            <a-statistic title="កាក់ (Coins)" :value="450" :value-style="{ color: '#faad14' }" />
                        </a-card>
                    </a-col>
                    <a-col :span="8">
                        <a-card size="small" class="stat-card">
                            <a-statistic title="ប័ណ្ណបញ្ចុះតម្លៃ" :value="3" />
                        </a-card>
                    </a-col>
                </a-row>

                <!-- Order Tracking -->
                <a-card title="ស្ថានភាពទំនិញ" class="section-card" :bordered="false">
                    <div class="order-steps-grid">
                        <div class="step-item">
                            <a-badge :count="2">
                                <WalletOutlined />
                            </a-badge>
                            <span>រង់ចាំបង់ប្រាក់</span>
                        </div>
                        <div class="step-item">
                            <a-badge :count="1">
                                <InboxOutlined />
                            </a-badge>
                            <span>កំពុងរៀបចំ</span>
                        </div>
                        <div class="step-item">
                            <TruckOutlined />
                            <span>កំពុងដឹកជញ្ជូន</span>
                        </div>
                        <div class="step-item">
                            <StarOutlined />
                            <span>រង់ចាំការវាយតម្លៃ</span>
                        </div>
                    </div>
                </a-card>

                <!-- Account List -->
                <a-list item-layout="horizontal" :data-source="accountMenu" class="menu-list">
                    <template #renderItem="{ item }">
                        <a-list-item @click="goTo(item.path)">
                            <a-list-item-meta :title="item.title">
                                <template #avatar>
                                    <component :is="item.icon" class="menu-icon" />
                                </template>
                            </a-list-item-meta>
                            <template #actions>
                                <RightOutlined />
                            </template>
                        </a-list-item>
                    </template>
                </a-list>
            </div>

            <!-- =========================================================
           4. SELLER VIEW (Selling)
           ========================================================= -->
            <div v-else class="role-content animate-fade">
                <!-- Seller Dashboard Header -->
                <a-row :gutter="[16, 16]">
                    <a-col :span="12">
                        <a-card class="seller-metric-card primary">
                            <small>ចំណូលសរុប (Total Revenue)</small>
                            <div class="value">$1,240.50</div>
                            <div class="trend">
                                <RiseOutlined /> +12% this month
                            </div>
                        </a-card>
                    </a-col>
                    <a-col :span="12">
                        <a-card class="seller-metric-card secondary">
                            <small>ការបញ្ជាទិញថ្មី (New Orders)</small>
                            <div class="value">08</div>
                            <a-button size="small" type="primary" shape="round">ពិនិត្យ</a-button>
                        </a-card>
                    </a-col>
                </a-row>

                <!-- Seller Tools -->
                <a-typography-title :level="5" style="margin: 20px 0 10px 0">ឧបករណ៍អ្នកលក់ (Seller
                    Tools)</a-typography-title>
                <div class="tools-grid">
                    <div class="tool-box" @click="goTo('/seller/add-product')">
                        <div class="icon-wrap">
                            <PlusCircleOutlined />
                        </div>
                        <span>បន្ថែមផលិតផល</span>
                    </div>
                    <div class="tool-box" @click="goTo('/seller/inventory')">
                        <div class="icon-wrap">
                            <AppstoreOutlined />
                        </div>
                        <span>ស្តុកទំនិញ</span>
                    </div>
                    <div class="tool-box">
                        <div class="icon-wrap">
                            <LineChartOutlined />
                        </div>
                        <span>របាយការណ៍</span>
                    </div>
                    <div class="tool-box">
                        <div class="icon-wrap">
                            <BellOutlined />
                        </div>
                        <span>ការជូនដំណឹង</span>
                    </div>
                </div>

                <!-- Recent Listings -->
                <a-card title="ផលិតផលកំពុងលក់" :bordered="false" class="section-card">
                    <template #extra><a href="#">មើលទាំងអស់</a></template>
                    <a-list item-layout="horizontal" :data-source="sellerProducts">
                        <template #renderItem="{ item }">
                            <a-list-item>
                                <a-list-item-meta :description="'Price: $' + item.price">
                                    <template #title>{{ item.name }}</template>
                                    <template #avatar><a-image :width="50" :src="item.img" /></template>
                                </a-list-item-meta>
                                <div>Stock: {{ item.stock }}</div>
                            </a-list-item>
                        </template>
                    </a-list>
                </a-card>
            </div>
        </div>
    </div>
</template>

<script setup>
    import { ref } from 'vue';
    import {
        UserOutlined, SettingOutlined, WalletOutlined,
        InboxOutlined,
        RiseOutlined, PlusCircleOutlined, AppstoreOutlined,
        LineChartOutlined, BellOutlined
    } from '@ant-design/icons-vue';

    const activeRole = ref('customer');

    const accountMenu = [
        { title: 'ផលិតផលដែលចូលចិត្ត', icon: 'HeartOutlined', path: '/fav' },
        { title: 'សារ និង ការជជែក', icon: 'MessageOutlined', path: '/chat' },
        { title: 'អាសយដ្ឋានដឹកជញ្ជូន', icon: 'EnvironmentOutlined', path: '/address' },
        { title: 'មជ្ឈមណ្ឌលជំនួយ', icon: 'StarOutlined', path: '/help' },
    ];

    const sellerProducts = [
        { name: 'iPhone 15 Pro Max', price: '1200', stock: 5, img: 'https://img.icons8.com/clouds/100/smartphone.png' },
        { name: 'MacBook Air M2', price: '999', stock: 2, img: 'https://img.icons8.com/clouds/100/laptop.png' },
    ];

    const goTo = (path) => console.log("Navigating to:", path);
</script>

<style scoped>
    .profile-page {
        background-color: #f5f7fa;
        min-height: 100vh;
        padding-bottom: 100px;
    }

    /* 1. Hero Header */
    .user-hero-section {
        background: linear-gradient(135deg, #1677ff 0%, #003eb3 100%);
        padding: 40px 0 60px 0;
        color: white;
    }

    .hero-flex {
        display: flex;
        align-items: center;
        gap: 20px;
        position: relative;
    }

    .settings-icon {
        margin-left: auto;
    }

    /* 2. Switcher */
    .main-content {
        margin-top: -30px;
    }

    .mode-switcher-container {
        background: white;
        padding: 8px;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        margin-bottom: 20px;
    }

    /* 3. Customer Styles */
    .section-card {
        margin-top: 16px;
        border-radius: 12px;
    }

    .stat-card {
        text-align: center;
        border-radius: 12px;
        border: none;
    }

    .order-steps-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        text-align: center;
        gap: 10px;
    }

    .step-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        font-size: 22px;
        color: #595959;
    }

    .step-item span {
        font-size: 11px;
        margin-top: 8px;
    }

    .menu-list {
        background: white;
        margin-top: 16px;
        border-radius: 12px;
        padding: 0 16px;
    }

    .menu-icon {
        font-size: 18px;
        color: #1677ff;
    }

    /* 4. Seller Styles */
    .seller-metric-card {
        border: none;
        border-radius: 12px;
        color: white;
    }

    .seller-metric-card.primary {
        background: #001529;
    }

    .seller-metric-card.secondary {
        background: #fff;
        color: #000;
        border: 1px solid #f0f0f0;
    }

    .seller-metric-card .value {
        font-size: 24px;
        font-weight: 800;
        margin: 5px 0;
    }

    .seller-metric-card .trend {
        font-size: 12px;
        color: #52c41a;
    }

    .tools-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
    }

    .tool-box {
        background: white;
        padding: 15px 5px;
        border-radius: 12px;
        display: flex;
        flex-direction: column;
        align-items: center;
        cursor: pointer;
        transition: 0.3s;
    }

    .tool-box:active {
        transform: scale(0.95);
    }

    .tool-box .icon-wrap {
        font-size: 24px;
        color: #1677ff;
        margin-bottom: 8px;
    }

    .tool-box span {
        font-size: 11px;
        font-weight: 500;
        text-align: center;
    }

    /* Animation */
    .animate-fade {
        animation: fadeIn 0.4s ease-out;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @media (max-width: 992px) {
        .hero-flex {
            flex-direction: column;
            text-align: center;
        }

        .settings-icon {
            position: absolute;
            top: -20px;
            right: 0;
        }
    }
</style>