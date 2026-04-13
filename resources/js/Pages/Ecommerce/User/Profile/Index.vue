<template>
    <AuthenticatedLayout :showBottomNav="true">

        <ShopHeader />

        <div class="profile-wrapper" >
            <div class="glow-orb orb-1"></div>
            <div class="glow-orb orb-2"></div>

            <!-- ══════════════════════════════════════════════════
                 WIDE DESKTOP CONTAINER (2 columns on lg+)
            ══════════════════════════════════════════════════ -->
            <div class="profile-wide-container">

                <!-- ── HERO BANNER ── -->
                <div class="profile-hero text-white"
                    :style="{ background: `linear-gradient(135deg, ${token.colorPrimary} 0%, ${token.colorPrimaryActive} 100%)` }">

                    <div class="d-flex justify-content-end px-5 pt-3">
                        <a-button type="text" class="text-white" @click="settingsOpen = true">
                            <template #icon><SettingOutlined style="font-size:20px" /></template>
                        </a-button>
                    </div>

                    <div class="hero-inner px-5 pb-6">
                        <a-flex :gap="32" align="center" wrap="wrap">
                            <!-- Avatar Block -->
                            <div class="text-center flex-shrink-0">
                                <div class="avatar-wrapper mb-2">
                                    <a-avatar
                                        :size="96"
                                        :src="user.avatar || `https://api.dicebear.com/7.x/avataaars/svg?seed=${user.name}`"
                                        class="profile-avatar"
                                    />
                                    <div class="avatar-ring"></div>
                                </div>
                                <h2 class="text-white fw-bold mb-0" style="font-size:20px">{{ user.name }}</h2>
                                <p class="text-white-50 mb-0" style="font-size:13px">{{ user.email }}</p>
                                <p class="text-white-50" style="font-size:11px">
                                    ID #{{ user.id }} · {{ t('member_since', { year: memberSince }) }}
                                </p>
                            </div>

                            <!-- Stats Section -->
                            <div class="hero-stats-row flex-1">
                                <div class="stat-item" @click="router.visit('/user/orders')">
                                    <div class="stat-value">{{ stats.orders }}</div>
                                    <div class="stat-label">{{ t('orders_label') }}</div>
                                </div>
                                <div class="stat-divider"></div>
                                <div class="stat-item" @click="router.visit('/favorites')">
                                    <div class="stat-value text-warning">{{ stats.wishlist }}</div>
                                    <div class="stat-label">{{ t('wishlist_stat') }}</div>
                                </div>
                                <div class="stat-divider"></div>
                                <div class="stat-item">
                                    <div class="stat-value">{{ stats.reviews }}</div>
                                    <div class="stat-label">{{ t('reviews_stat') }}</div>
                                </div>
                                <div class="stat-divider d-none d-lg-block"></div>
                                <div class="d-none d-lg-flex align-items-center px-3">
                                    <a-button shape="round" ghost size="small" @click="router.visit('/user/orders')"
                                        style="border-color:rgba(255,255,255,0.5);color:#fff;font-size:12px">
                                        <template #icon><OrderedListOutlined /></template>
                                        {{ t('my_orders') }}
                                    </a-button>
                                </div>
                            </div>
                        </a-flex>
                    </div>
                </div>

                <!-- ── TWO-COLUMN BODY ── -->
                <div class="profile-body px-4 py-4">
                    <a-row :gutter="[24, 20]">

                        <!-- LEFT Column: Orders + Wallet + Quick Links -->
                        <a-col :xs="24" :lg="15">

                            <!-- MY ORDERS -->
                            <div class="profile-card mb-4 glass-card"
                                :style="{ background: isDarkMode ? 'rgba(30,41,59,0.85)' : '#fff', border: `1px solid ${token.colorBorderSecondary}` }">
                                <div class="px-4 pt-4 pb-2 d-flex align-items-center justify-content-between">
                                    <span class="fw-bold" style="font-size:15px" :style="{ color: token.colorTextHeading }">
                                        <OrderedListOutlined style="margin-right:6px" />{{ t('my_orders') }}
                                    </span>
                                    <a-button type="link" size="small" @click="router.visit('/user/orders')" class="p-0">
                                        {{ t('view_all_label') }} <RightOutlined />
                                    </a-button>
                                </div>
                                <div class="order-status-grid px-2 pb-4">
                                    <div
                                        v-for="s in orderStatuses" :key="s.key"
                                        class="order-status-item"
                                        @click="router.visit(`/user/orders?status=${s.key}`)"
                                    >
                                        <a-badge :count="s.count" :offset="[-4, 4]" color="#ff4d4f">
                                            <div class="status-icon-box" :style="{ background: isDarkMode ? 'rgba(255,255,255,0.06)' : token.colorFillSecondary }">
                                                <component :is="s.icon" :style="{ fontSize: '24px', color: s.count ? token.colorPrimary : token.colorTextSecondary }" />
                                            </div>
                                        </a-badge>
                                        <div class="status-label" :style="{ color: token.colorTextSecondary }">{{ s.label }}</div>
                                    </div>
                                </div>
                            </div>

                            <!-- WALLET -->
                            <div class="profile-card mb-4 glass-card px-4 py-3 d-flex align-items-center justify-content-between cursor-pointer"
                                :style="{ background: isDarkMode ? 'rgba(30,41,59,0.85)' : '#fff', border: `1px solid ${token.colorBorderSecondary}` }">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="wallet-icon-box" :style="{ background: 'linear-gradient(135deg,#faad14,#d48806)' }">
                                        <WalletOutlined style="font-size:20px;color:#fff" />
                                    </div>
                                    <div>
                                        <div class="fw-bold" :style="{ color: token.colorTextHeading }">{{ t('my_wallet_label') }}</div>
                                        <div style="font-size:12px" :style="{ color: token.colorTextSecondary }">
                                            <span class="text-warning fw-bold">{{ t('coins_count', { n: stats.coins }) }}</span>&nbsp;·&nbsp;
                                            <span>{{ t('vouchers_count', { n: stats.vouchers }) }}</span>
                                        </div>
                                    </div>
                                </div>
                                <RightOutlined :style="{ color: token.colorTextSecondary }" />
                            </div>

                            <!-- QUICK LINKS (desktop only) -->
                            <div class="profile-card mb-4 glass-card p-4 d-none d-lg-block"
                                :style="{ background: isDarkMode ? 'rgba(30,41,59,0.85)' : '#fff', border: `1px solid ${token.colorBorderSecondary}` }">
                                <div class="fw-bold mb-3" style="font-size:15px" :style="{ color: token.colorTextHeading }">
                                    <AppstoreOutlined style="margin-right:6px" />{{ t('quick_links_label') }}
                                </div>
                                <a-row :gutter="[12, 12]">
                                    <a-col :span="12" v-for="q in quickLinks" :key="q.path">
                                        <div class="quick-link-item"
                                            :style="{ background: isDarkMode ? 'rgba(255,255,255,0.04)' : token.colorFillSecondary, borderColor: token.colorBorderSecondary }"
                                            @click="router.visit(q.path)">
                                            <div class="ql-icon" :style="{ background: q.bg }">
                                                <component :is="q.icon" :style="{ color: q.color, fontSize: '18px' }" />
                                            </div>
                                            <span style="font-size:13px;font-weight:600" :style="{ color: token.colorText }">{{ t(q.labelKey) }}</span>
                                        </div>
                                    </a-col>
                                </a-row>
                            </div>

                        </a-col>

                        <!-- RIGHT Column: Menu + Dark Mode + Logout -->
                        <a-col :xs="24" :lg="9">

                            <!-- MENU ITEMS -->
                            <div class="profile-card mb-4 glass-card overflow-hidden"
                                :style="{ background: isDarkMode ? 'rgba(30,41,59,0.85)' : '#fff', border: `1px solid ${token.colorBorderSecondary}` }">
                                <div class="px-4 pt-3 pb-1 fw-semibold" style="font-size:11px;letter-spacing:0.08em;"
                                    :style="{ color: token.colorTextSecondary }">{{ t('account_menu_header') }}</div>
                                <div
                                    v-for="(item, idx) in menuItems" :key="idx"
                                    class="menu-row px-4 py-3 d-flex align-items-center gap-3 cursor-pointer"
                                    :style="{ borderBottom: idx < menuItems.length - 1 ? `1px solid ${token.colorBorderSecondary}` : 'none' }"
                                    @click="router.visit(item.path)"
                                >
                                    <div class="menu-icon-box" :style="{ background: item.bgColor }">
                                        <component :is="item.icon" :style="{ fontSize:'16px', color: item.color }" />
                                    </div>
                                    <div class="flex-1">
                                        <div class="fw-medium" style="font-size:14px" :style="{ color: token.colorText }">{{ item.title }}</div>
                                        <div v-if="item.sub" style="font-size:11px" :style="{ color: token.colorTextSecondary }">{{ item.sub }}</div>
                                    </div>
                                    <a-badge v-if="item.badge" :count="item.badge" color="#ff4d4f" />
                                    <RightOutlined style="font-size:11px" :style="{ color: token.colorTextDescription }" />
                                </div>
                            </div>

                            <!-- DARK MODE -->
                            <div class="profile-card mb-4 glass-card px-4 py-3 d-flex align-items-center justify-content-between"
                                :style="{ background: isDarkMode ? 'rgba(30,41,59,0.85)' : '#fff', border: `1px solid ${token.colorBorderSecondary}` }">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="menu-icon-box" :style="{ background: isDarkMode ? 'rgba(99,102,241,0.15)' : '#f0f0ff' }">
                                        <component :is="isDarkMode ? BulbFilled : BulbOutlined" style="font-size:16px;color:#6366f1" />
                                    </div>
                                    <div>
                                        <div class="fw-medium" style="font-size:14px" :style="{ color: token.colorText }">{{ t('dark_mode_label') }}</div>
                                        <div style="font-size:12px" :style="{ color: token.colorTextSecondary }">{{ isDarkMode ? t('currently_on') : t('currently_off') }}</div>
                                    </div>
                                </div>
                                <a-switch :checked="isDarkMode" @change="toggleDark" />
                            </div>

                            <!-- APP VERSION -->
                            <div class="text-center mb-3" style="font-size:11px" :style="{ color: token.colorTextDescription }">
                                {{ t('app_version_label') }}
                            </div>

                            <!-- LOGOUT -->
                            <a-button block size="large" danger ghost shape="round" class="fw-bold logout-btn" @click="logout">
                                <template #icon><LogoutOutlined /></template>
                                {{ t('log_out_label') }}
                            </a-button>

                        </a-col>
                    </a-row>
                </div>
            </div>
        </div>

        <!-- ══ SETTINGS MODAL ══ -->
        <a-modal v-model:open="settingsOpen" :title="t('account_settings_title')" centered :footer="null" width="440px">
            <div class="settings-drawer-body p-2">
                <div class="mb-4">
                    <div class="fw-semibold mb-2" :style="{ color: token.colorTextHeading }">{{ t('display_name_label') }}</div>
                    <a-input v-model:value="editName" size="large" :placeholder="t('your_name_placeholder')" allow-clear style="border-radius:10px" />
                </div>
                <div class="mb-4">
                    <div class="fw-semibold mb-2" :style="{ color: token.colorTextHeading }">Email</div>
                    <a-input v-model:value="editEmail" size="large" disabled style="border-radius:10px" />
                </div>
                <a-button type="primary" danger block size="large" shape="round" :loading="savingSettings" @click="saveSettings">
                    {{ t('save_changes_label') }}
                </a-button>
            </div>
        </a-modal>

    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Pages/Ecommerce/layout/Index.vue'
import ShopHeader from '@/Pages/Ecommerce/layout/ShopHeader.vue'
import { ref, computed, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { theme, message } from 'ant-design-vue'
import { usePage, router } from '@inertiajs/vue3'
import axios from 'axios'
import {
    SettingOutlined, RightOutlined, WalletOutlined, OrderedListOutlined,
    HeartOutlined, EnvironmentOutlined, UserOutlined, QuestionCircleOutlined,
    BellOutlined, LockOutlined, StarOutlined, CarOutlined, InboxOutlined,
    ShopOutlined, LogoutOutlined, BulbOutlined, BulbFilled, AppstoreOutlined, ShoppingOutlined, MessageOutlined
} from '@ant-design/icons-vue'
import { isDarkMode } from '@/theme/store/theme'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

// Toggle dark mode by flipping the shared ref directly
const toggleDark = (val) => { isDarkMode.value = val }

const page = usePage()
const user = computed(() => page.props.auth?.user ?? {})

// ── Member since year ─────────────────────────────────────────────
const memberSince = computed(() => {
    if (!user.value.created_at) return '–'
    return new Date(user.value.created_at).getFullYear()
})

// ── Stats (fetched from API) ──────────────────────────────────────
const stats = ref({ orders: 0, wishlist: 0, reviews: 0, coins: 0, vouchers: 0 })

onMounted(async () => {
    try {
        const res = await axios.get('/api/user/orders')
        if (res.data.success) {
            const orders = res.data.data ?? []
            stats.value.orders = orders.length
            // Count per-status for badges
            orderStatuses.value.forEach(s => {
                s.count = orders.filter(o => o.status?.toUpperCase() === s.key).length
            })
        }
    } catch {}
})

// ── Order status shortcuts ────────────────────────────────────────
const orderStatuses = computed(() => [
    { key: 'PENDING',    label: t('to_pay_label'),     icon: WalletOutlined, count: 0 },
    { key: 'PROCESSING', label: t('to_ship_label'),    icon: InboxOutlined,  count: 0 },
    { key: 'SHIPPED',    label: t('to_receive_label'), icon: CarOutlined,    count: 0 },
    { key: 'COMPLETED',  label: t('to_review_label'),  icon: StarOutlined,   count: 0 },
])

// ── Menu items ────────────────────────────────────────────────────
const menuItems = computed(() => [
    {
        title: t('wishlist_label'),     sub: t('wishlist_sub'),
        icon: HeartOutlined,      path: '/favorites',
        color: '#ff4d4f',         bgColor: '#fff1f0',
    },
    {
        title: t('shipping_addresses_label'), sub: t('shipping_addresses_sub'),
        icon: EnvironmentOutlined,   path: '/ShippingAddress',
        color: '#1677ff',            bgColor: '#e6f4ff',
    },
    {
        title: t('my_shop_label'),         sub: t('my_shop_sub'),
        icon: ShopOutlined,       path: '/admin/dashboard',
        color: '#52c41a',         bgColor: '#f6ffed',
    },
    {
        title: t('notifications_label'),   sub: t('notifications_sub'),
        icon: BellOutlined,       path: '/notifications',
        color: '#faad14',         bgColor: '#fffbe6',
        badge: 0,
    },
    {
        title: t('privacy_security_label'), sub: t('privacy_security_sub'),
        icon: LockOutlined,          path: '/user/settings',
        color: '#722ed1',            bgColor: '#f9f0ff',
    },
    {
        title: t('help_centre_label'),     sub: t('help_centre_sub'),
        icon: QuestionCircleOutlined, path: '/help',
        color: '#0958d9',              bgColor: '#e6f4ff',
    },
])

// ── Quick Links (Desktop only extra) ──────────────────────────────
const quickLinks = [
    { labelKey: 'favorites_label', icon: HeartOutlined,  color: '#ff4d4f', bg: '#fff1f0', path: '/favorites' },
    { labelKey: 'messages_label',  icon: MessageOutlined, color: '#1677ff', bg: '#e6f4ff', path: '/chat' },
    { labelKey: 'tracking_label',  icon: CarOutlined,    color: '#faad14', bg: '#fffbe6', path: '/user/orders' },
    { labelKey: 'coupons_label',   icon: ShoppingOutlined, color: '#52c41a', bg: '#f6ffed', path: '/vouchers' },
]

// ── Settings Drawer ───────────────────────────────────────────────
const settingsOpen    = ref(false)
const editName        = ref('')
const editEmail       = ref('')
const savingSettings  = ref(false)

onMounted(() => {
    editName.value  = user.value.name  ?? ''
    editEmail.value = user.value.email ?? ''
})

const saveSettings = async () => {
    savingSettings.value = true
    try {
        await axios.patch('/user/profile', { name: editName.value })
        message.success(t('msg_profile_updated'))
        settingsOpen.value = false
        // Update local state without reload
        user.value.name = editName.value
    } catch {
        message.error(t('msg_failed_to_save'))
    } finally {
        savingSettings.value = false
    }
}

// ── Logout ────────────────────────────────────────────────────────
const logout = () => router.post('/logout')
</script>

<style scoped>
.profile-wrapper {
    min-height: 100vh;
    position: relative;
    overflow: hidden;
}
.glow-orb {
    position: absolute;
    border-radius: 50%;
    filter: blur(130px);
    z-index: 0;
    opacity: 0.12;
    pointer-events: none;
}
.orb-1 { width: 450px; height: 450px; background: v-bind('token.colorPrimary'); top: -120px; left: -100px; }
.orb-2 { width: 550px; height: 550px; background: #ff4d4f; bottom: -150px; right: -100px; }

.profile-wide-container {
    max-width: 1200px;
    margin: 0 auto;
    min-height: 100vh;
    position: relative;
    z-index: 1;
}

.profile-hero {
    border-bottom-left-radius: 32px;
    border-bottom-right-radius: 32px;
    position: relative;
    z-index: 5;
    box-shadow: 0 12px 40px rgba(0,0,0,0.15);
}

.avatar-wrapper {
    position: relative;
    display: inline-block;
}
.profile-avatar {
    border: 3px solid rgba(255,255,255,0.6);
    box-shadow: 0 8px 24px rgba(0,0,0,0.2);
}
.avatar-ring {
    position: absolute;
    inset: -6px;
    border-radius: 50%;
    border: 2px solid rgba(255,255,255,0.3);
    animation: ring-spin 8s linear infinite;
}
@keyframes ring-spin {
    from { transform: rotate(0deg); }
    to   { transform: rotate(360deg); }
}

.hero-stats-row {
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,0.12);
    border-radius: 16px;
    padding: 12px 0;
}
.stat-item {
    flex: 1;
    text-align: center;
    cursor: pointer;
}
.stat-value { font-size: 20px; font-weight: 800; color: #fff; }
.stat-label { font-size: 11px; color: rgba(255,255,255,0.7); margin-top: 2px; }
.stat-divider { width: 1px; height: 36px; background: rgba(255,255,255,0.25); }

.profile-body {
    padding-bottom: 120px;
}

.profile-card {
    border-radius: 16px;
    overflow: hidden;
}
.glass-card {
    backdrop-filter: blur(20px);
    box-shadow: 0 4px 20px rgba(0,0,0,0.06);
}

.order-status-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 8px;
    text-align: center;
}
.order-status-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    padding: 8px 4px;
    border-radius: 12px;
    transition: background 0.2s;
}
.order-status-item:hover { background: rgba(0,0,0,0.04); }
.status-icon-box {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.2s;
}
.order-status-item:hover .status-icon-box { transform: scale(1.08); }
.status-label { font-size: 11px; font-weight: 500; }

.wallet-icon-box {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.quick-link-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    border-radius: 12px;
    border: 1px solid transparent;
    cursor: pointer;
    transition: all 0.2s;
}
.quick-link-item:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
.ql-icon {
    width: 36px; height: 36px;
    border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
}

.menu-row {
    transition: background 0.15s;
    cursor: pointer;
}
.menu-row:hover { background: v-bind('isDarkMode ? "rgba(255,255,255,0.04)" : "rgba(0,0,0,0.02)"'); }
.menu-icon-box {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.logout-btn {
    box-shadow: 0 4px 16px rgba(255,77,79,0.15);
    font-weight: 700;
}

@media (max-width: 991px) {
    .hero-inner { flex-direction: column; text-align: center; }
    .hero-stats-row { width: 100%; margin-top: 20px; }
}
</style>
