<template>
    <AuthenticatedLayout :showBottomNav="true">
        <div class="profile-page-wrapper" :style="{ background: token.colorBgLayout }">
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>

            <div class="page-container">
                <!-- 1. HERO HEADER -->
                <div class="profile-header px-4 pt-5 pb-5 text-center text-white" :style="{ background: 'linear-gradient(135deg, ' + token.colorPrimary + ' 0%, ' + token.colorPrimaryActive + ' 100%)' }">
                    <div class="d-flex justify-content-end mb-2">
                        <a-button type="text" shape="circle" class="text-white">
                            <template #icon><SettingOutlined style="font-size: 20px;" /></template>
                        </a-button>
                    </div>

                    <a-avatar :size="80" class="mb-3 border border-2 border-white shadow-lg" :src="$page.props.auth.user.avatar || 'https://api.dicebear.com/7.x/avataaars/svg?seed=' + $page.props.auth.user.name" />
                    
                    <h2 class="text-white fw-bold mb-0">{{ $page.props.auth.user.name }}</h2>
                    <p class="text-white-50 small mb-3">ID: {{ $page.props.auth.user.id }} | Member since {{ new Date($page.props.auth.user.created_at).getFullYear() }}</p>

                    <a-row :gutter="16" class="mt-4 text-white">
                        <a-col :span="8">
                            <div class="fw-bold fs-5">12</div>
                            <div class="small text-white-50">Orders</div>
                        </a-col>
                        <a-col :span="8" class="border-start border-end border-light border-opacity-25">
                            <div class="fw-bold fs-5 text-warning">450</div>
                            <div class="small text-white-50">Coins</div>
                        </a-col>
                        <a-col :span="8">
                            <div class="fw-bold fs-5">3</div>
                            <div class="small text-white-50">Vouchers</div>
                        </a-col>
                    </a-row>
                </div>

                <!-- 2. MAIN CONTENT -->
                <div class="profile-body px-3 pb-8" style="margin-top: -20px; position: relative; z-index: 10;">
                    
                    <!-- ORDER STATUS CARD -->
                    <a-card :bordered="false" class="shadow-sm rounded-4 mb-3 glass-card" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.8)' : 'rgba(255, 255, 255, 0.95)' }">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold" :style="{ color: token.colorTextHeading }">My Orders</span>
                            <a-button type="link" size="small" @click="$inertia.visit('/user/orders')" class="p-0">View All <RightOutlined /></a-button>
                        </div>
                        
                        <a-row justify="space-between" class="text-center">
                            <a-col :span="6" @click="$inertia.visit('/user/orders?status=pending')">
                                <a-badge count="1" :offset="[-5, 5]">
                                    <div class="status-icon mb-1"><WalletOutlined style="font-size: 24px;" :style="{ color: token.colorTextSecondary }" /></div>
                                </a-badge>
                                <div class="small" :style="{ color: token.colorTextDescription }">To Pay</div>
                            </a-col>
                            <a-col :span="6" @click="$inertia.visit('/user/orders?status=processing')">
                                <a-badge count="2" :offset="[-5, 5]">
                                    <div class="status-icon mb-1"><InboxOutlined style="font-size: 24px;" :style="{ color: token.colorTextSecondary }" /></div>
                                </a-badge>
                                <div class="small" :style="{ color: token.colorTextDescription }">To Ship</div>
                            </a-col>
                            <a-col :span="6" @click="$inertia.visit('/user/orders?status=shipped')">
                                <div class="status-icon mb-1"><CarOutlined style="font-size: 24px;" :style="{ color: token.colorTextSecondary }" /></div>
                                <div class="small" :style="{ color: token.colorTextDescription }">To Receive</div>
                            </a-col>
                            <a-col :span="6" @click="$inertia.visit('/user/orders?status=completed')">
                                <div class="status-icon mb-1"><StarOutlined style="font-size: 24px;" :style="{ color: token.colorTextSecondary }" /></div>
                                <div class="small" :style="{ color: token.colorTextDescription }">To Review</div>
                            </a-col>
                        </a-row>
                    </a-card>

                    <!-- MENU LINKS -->
                    <div class="menu-list rounded-4 overflow-hidden mb-4 shadow-sm glass-card" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.8)' : 'rgba(255, 255, 255, 0.95)' }">
                        <a-list item-layout="horizontal" :split="false">
                            <a-list-item class="cursor-pointer hover-bg px-3" @click="$inertia.visit('/favorites')">
                                <a-list-item-meta title="My Wishlist">
                                    <template #avatar><HeartOutlined class="text-danger fs-5" /></template>
                                </a-list-item-meta>
                                <RightOutlined class="text-secondary small" />
                            </a-list-item>
                            
                            <a-list-item class="cursor-pointer hover-bg px-3" @click="$inertia.visit('/user/addresses')">
                                <a-list-item-meta title="Shipping Addresses">
                                    <template #avatar><EnvironmentOutlined class="text-primary fs-5" /></template>
                                </a-list-item-meta>
                                <RightOutlined class="text-secondary small" />
                            </a-list-item>

                            <a-list-item class="cursor-pointer hover-bg px-3" @click="$inertia.visit('/user/settings')">
                                <a-list-item-meta title="Account Settings">
                                    <template #avatar><UserOutlined class="text-info fs-5" /></template>
                                </a-list-item-meta>
                                <RightOutlined class="text-secondary small" />
                            </a-list-item>
                            
                            <a-list-item class="cursor-pointer hover-bg px-3" @click="$inertia.visit('/help')">
                                <a-list-item-meta title="Help Centre">
                                    <template #avatar><QuestionCircleOutlined class="text-success fs-5" /></template>
                                </a-list-item-meta>
                                <RightOutlined class="text-secondary small" />
                            </a-list-item>
                        </a-list>
                    </div>

                    <a-button block size="large" type="primary" danger ghost class="rounded-pill fw-bold" @click="logout">
                        Log Out
                    </a-button>

                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
    import AuthenticatedLayout from '@/Pages/Ecommerce/layout/Index.vue'
    import { theme, message } from 'ant-design-vue'
    import { 
        SettingOutlined, WalletOutlined, InboxOutlined, 
        CarOutlined, StarOutlined, RightOutlined,
        HeartOutlined, EnvironmentOutlined, UserOutlined,
        QuestionCircleOutlined
    } from '@ant-design/icons-vue'
    import { isDarkMode } from '@/theme/store/theme'
    import { router } from '@inertiajs/vue3'

    const { useToken } = theme
    const { token } = useToken()

    const logout = () => {
        router.post('/logout');
    }
</script>

<style scoped>
    .profile-page-wrapper {
        min-height: 100vh;
        position: relative;
    }
    .page-container {
        max-width: 600px; /* Profile mostly looks best on narrow/mobile width, but centers on desktop */
        margin: 0 auto;
        min-height: 100vh;
        position: relative;
        z-index: 1;
    }
    .profile-header {
        border-bottom-left-radius: 30px;
        border-bottom-right-radius: 30px;
        position: relative;
        z-index: 5;
    }

    .glow-orb {
        position: absolute;
        border-radius: 50%;
        filter: blur(120px);
        z-index: 0;
        opacity: 0.15;
        pointer-events: none;
    }
    .orb-1 { width: 400px; height: 400px; background: v-bind('token.colorPrimary'); top: -100px; left: -100px; }
    .orb-2 { width: 500px; height: 500px; background: #FF3E3E; bottom: -100px; right: -100px; }

    .glass-card {
        backdrop-filter: blur(20px);
    }

    .hover-bg:hover {
        background: rgba(0,0,0,0.02);
    }
    .dark-mode .hover-bg :hover {
        background: rgba(255,255,255,0.05);
    }
</style>
