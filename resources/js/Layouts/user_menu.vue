<template>
  <!-- Wrapper to ensure refs work -->
  <div class="user-menu-wrapper">
    
    <a-dropdown 
        :trigger="['click']" 
        placement="bottomRight" 
        overlayClassName="glass-dropdown-root"
        :getPopupContainer="(triggerNode) => triggerNode.parentNode"
    >
        
        <!-- 1. MODERN TRIGGER (Pill Shape) -->
                <a-avatar :size="38" :src="userAvatar" class="main-avatar">
                    {{ userInitials }}
                </a-avatar>
                <!-- Online Status Dot -->
        
                    <!-- Shop Switcher -->
                    <!-- <div class="px-2 pb-2">
                        <ShopSwitcher />
                    </div>
                     -->



        <!-- 2. GLASS DROPDOWN MENU -->
        <template #overlay>
            <div class="glass-menu-container">

                <a-menu class="custom-glass-menu" mode="vertical">
                    <div class="menu-header">
                         <AvatarInfo />
                    </div>

                    <!-- PROFILE GROUP -->
                    <a-sub-menu key="profile-sub">

                        <template #title>
                            <span class="menu-label-row">
                                <div class="icon-box gradient-blue"><SettingOutlined /></div>
                                <span>{{ t('profile') }}</span>
                            </span>
                        </template>

                        <a-menu-item key="edit-profile">
                            <Link href="/profile/user/page" prefetch class="w-100 flex align-center" style="color: inherit">
                                <span class="menu-label-row">
                                    <div class="icon-box gradient-blue"><UserOutlined /></div>
                                    <span>{{ t('edit') }} {{ t('profile') }}</span>
                                </span>
                            </Link>
                        </a-menu-item>
                        
                        <a-menu-item key="change-password">
                            <Link href="/profile" prefetch class="w-100 flex align-center" style="color: inherit">
                                <span class="menu-label-row">
                                    <div class="icon-box gradient-blue"><LockOutlined /></div>
                                    <span>{{ t('change') }} {{ t('password') }}</span>
                                </span>
                            </Link>
                        </a-menu-item>
                        <a-menu-item key="verify-email">
                            <Link href="/verify-email" prefetch class="w-100 flex align-center" style="color: inherit">
                                <span class="menu-label-row">
                                    <div class="icon-box gradient-blue"><MailOutlined /></div>
                                    <span>{{ t('verify_email') }}</span>
                                </span>
                            </Link>
                        </a-menu-item>
                    </a-sub-menu>

                    <!-- THEME GROUP -->
                    <a-sub-menu key="theme-sub" popupClassName="glass-submenu-popup">
                        <template #title>
                            <span class="menu-label-row">
                                <div class="icon-box gradient-purple"><BulbOutlined /></div>
                                <span>{{ t('theme') }}</span>
                            </span>
                        </template>
                        <a-menu-item key="light" @click="toggleTheme(false)">
                            <div class="d-flex justify-between w-100">
                                <span class="menu-label-row">
                                    <div class="icon-box gradient-purple"><BulbOutlined /></div>
                                    <span>☀️ {{ t('light') }}</span>
                                </span>
                                <CheckOutlined v-if="!isDarkMode" class="text-success" />
                            </div>
                        </a-menu-item>
                        <a-menu-item key="dark" @click="toggleTheme(true)">
                            <div class="d-flex justify-between w-100">
                                <span class="menu-label-row">
                                    <div class="icon-box gradient-purple"><BulbOutlined /></div>
                                    <span>🌙 {{ t('dark') }}</span>
                                </span>
                                <CheckOutlined v-if="isDarkMode" class="text-success" />
                            </div>
                        </a-menu-item>
                    </a-sub-menu>

                    <!-- LANGUAGE GROUP -->
                    <a-sub-menu key="lang-sub" popupClassName="glass-submenu-popup">
                        <template #title>
                            <span class="menu-label-row">
                                <div class="icon-box gradient-orange"><GlobalOutlined /></div>
                                <span>{{ t('language') }}</span>
                            </span>
                        </template>
                        <a-menu-item @click="switchLocale('en')">
                            <div class="d-flex justify-between w-100">
                                <span class="menu-label-row">
                                    <div class="icon-box gradient-orange">
                                        <img src="/icons/United-kingdom-circle-flag.png" class="menu-flag" />
                                    </div>
                                    <span>English</span>
                                </span>
                                <CheckOutlined v-if="currentLocale === 'en'" class="text-primary" />
                            </div>
                        </a-menu-item>
                        <a-menu-item @click="switchLocale('km')">
                            <div class="d-flex justify-between w-100">
                                <span class="menu-label-row">
                                    <div class="icon-box gradient-orange">
                                        <img src="/icons/cambodia-circle-flag.png" class="menu-flag" />
                                    </div>
                                    <span>ភាសាខ្មែរ</span>
                                </span>
                                <CheckOutlined v-if="currentLocale === 'km'" class="text-primary" />
                            </div>
                        </a-menu-item>
                    </a-sub-menu>

                    <!-- SUPPORT GROUP -->
                    <a-sub-menu key="help-sub" popupClassName="glass-submenu-popup">
                        <template #title>
                            <span class="menu-label-row">
                                <div class="icon-box gradient-green"><ExclamationCircleOutlined /></div>
                                <span>{{ t('help_support') }}</span>
                            </span>
                        </template>

                        <a-menu-item-group :title="t('school_support')">
                            <a-menu-item key="school-help">
                                <Link href="/school/help-center" prefetch class="w-100 flex align-center" style="color: inherit">
                                    <span class="menu-label-row">
                                        <div class="icon-box gradient-green"><ExclamationCircleOutlined /></div>
                                        <span>{{ t('help_center') }}</span>
                                    </span>
                                </Link>
                            </a-menu-item>
                            <a-menu-item key="exam-support" @click="visit('/school/exam-support')">
                                <span class="menu-label-row">
                                    <div class="icon-box gradient-green"><ExclamationCircleOutlined /></div>
                                    <span>{{ t('exam_support') }}</span>
                                </span>
                            </a-menu-item>
                        </a-menu-item-group>
                        

                        <a-menu-item-group :title="t('shop_support')">
                            <a-menu-item key="shop-help" @click="visit('/shop/help-center')">
                                <span class="menu-label-row">
                                    <div class="icon-box gradient-green"><ExclamationCircleOutlined /></div>
                                    <span>{{ t('shop_help') }}</span>
                                </span>
                            </a-menu-item>
                            <a-menu-item key="order-help" @click="visit('/shop/order-support')">
                                <span class="menu-label-row">
                                    <div class="icon-box gradient-green"><ExclamationCircleOutlined /></div>
                                    <span>{{ t('orders') }}</span>
                                </span>
                            </a-menu-item>
                        </a-menu-item-group>

                        <a-menu-item-group :title="t('general')">
                            <a-menu-item key="support-inbox" @click="visit('/support/inbox')">
                                <span class="menu-label-row">
                                    <div class="icon-box gradient-green"><ExclamationCircleOutlined /></div>
                                    <span>{{ t('inbox') }}</span>
                                </span>
                            </a-menu-item>
                        </a-menu-item-group>
                    </a-sub-menu>

                    <div class="menu-divider"></div>

                    <!-- LOGOUT -->
                    <div class="p-2">
                        <a-button size="large" block @click="logout" :disabled="isLoggingOut">
                            <span v-if="!isLoggingOut">
                                <LogoutOutlined /> {{ t('logout') }}
                            </span>
                            <span v-else>{{ t('signing_out') }}</span>
                        </a-button>
                    </div>

                </a-menu>


            </div>
        </template>
    </a-dropdown>
  </div>


</template>

<script setup>
    import { ref, watch, computed } from 'vue'
    import { useI18n } from 'vue-i18n'
    import { usePage, router } from '@inertiajs/vue3'
    import { message } from 'ant-design-vue'
    import axios from 'axios'
    import { isDarkMode } from '../theme/store/theme'

    // Components
    import AvatarInfo from './name_email_profile.vue'
    import ShopSwitcher from './ShopSwitcher.vue'

    // Icons
    import {
        SettingOutlined, BulbOutlined, GlobalOutlined,
        ExclamationCircleOutlined, LogoutOutlined, CheckOutlined, DownOutlined,
        UserOutlined, LockOutlined, MailOutlined
    } from "@ant-design/icons-vue"

    const { t, locale } = useI18n()
    const page = usePage()

    // --- State ---
    const currentLocale = ref(locale.value)
    const isLoggingOut = ref(false)

    // --- Computed ---
    const userAvatar = computed(() => {
        const user = page.props.auth?.user
        const info = page.props.auth?.information
        if (info?.avatar) return info.avatar
        if (user?.avatar) return user.avatar
        return null
    })

    const userInitials = computed(() => {
        const name = page.props.auth?.user?.name || 'User'
        return name.charAt(0).toUpperCase()
    })

    // --- Actions ---
    const visit = (url) => { router.get(url) }

    const toggleTheme = (enableDark) => { isDarkMode.value = enableDark }

    const switchLocale = (lang) => {
        locale.value = lang
        currentLocale.value = lang
        localStorage.setItem("app-locale", lang)
    }

    // Init Locale
    const savedLocale = localStorage.getItem("app-locale")
    if (savedLocale) switchLocale(savedLocale)

    watch(locale, (val) => currentLocale.value = val)

    const logout = async () => {
        isLoggingOut.value = true
        try {
            await axios.post(route('logout'))
            message.success(t('msg_logout_success'))
            window.location.href = '/'
        } catch (error) {
            console.error(error)
            message.error(t('msg_logout_failed'))
            isLoggingOut.value = false
        }
    }
    
</script>

<style scoped>
/* Meta Data */
.user-meta {
    display: flex;
    flex-direction: column;
    line-height: 1.1;
}

.user-name {
    font-weight: 700;
    font-size: 13px;
    color: #1e293b;
}

.user-role-badge {
    font-size: 10px;
    color: #64748b;
    background: rgba(0,0,0,0.04);
    padding: 1px 6px;
    border-radius: 8px;
    width: fit-content;
    margin-top: 2px;
}

.arrow-box {
    margin-left: 4px;
    color: #94a3b8;
    font-size: 10px;
}

/* 2. GLASS DROPDOWN CONTAINER */
/* NOTE: Use global styles or ::v-deep if scoped doesn't reach overlay */
.glass-menu-container {
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-radius: 16px;
    padding: 6px;
    box-shadow: 
        0 20px 40px rgba(0,0,0,0.12), 
        0 0 0 1px rgba(255,255,255,0.6) inset;
    width: 280px;
    overflow: hidden;
    margin-top: 8px;
}

/* Override Ant Menu Styles */
:deep(.ant-menu.custom-glass-menu) {
    background: transparent !important;
    border-inline-end: none !important;
    padding: 4px 0 !important;
}

:deep(.ant-menu-submenu-title), 
:deep(.ant-menu-item) {
    border-radius: 12px;
    margin: 4px 8px; /* Added horizontal margin to "fit" better and not touch edges */
    color: #334155;
    font-weight: 500;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    height: 44px;
    line-height: 44px;
}

:deep(.ant-menu-item:hover), 
:deep(.ant-menu-submenu-title:hover) {
    background: rgba(0,0,0,0.04) !important;
    color: #0f172a !important;
}

/* 3. ICON BOXES (The "3D" Feel) */
.menu-label-row {
    display: flex;
    align-items: center;
    gap: 12px;
}

.icon-box {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 14px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.gradient-blue { background: linear-gradient(135deg, #3b82f6, #2563eb); }
.gradient-purple { background: linear-gradient(135deg, #a855f7, #7c3aed); }
.gradient-orange { background: linear-gradient(135deg, #f97316, #ea580c); }
.gradient-green { background: linear-gradient(135deg, #22c55e, #16a34a); }

.menu-flag {
    width: 20px;
    height: 20px;
    border-radius: 50%;
    object-fit: cover;
}

/* 4. UTILS & BUTTONS */
.menu-header {
    padding: 8px;
    border-radius: 12px;
    margin-bottom: 8px;
}

.menu-divider {
    height: 1px;
    background: rgba(0,0,0,0.06);
    margin: 8px 4px;
}

.logout-btn-modern {
    width: 100%;
    padding: 10px;
    border-radius: 10px;
    border: none;
    background: #fee2e2;
    color: #dc2626;
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.logout-btn-modern:hover {
    background: #fecaca;
    transform: translateY(-1px);
}

.logout-btn-modern:active {
    transform: translateY(1px);
}

/* Mobile Hide */
@media (max-width: 600px) {
    .hidden-mobile { display: none; }
    .user-trigger-pill { padding: 4px; border-radius: 50%; }
    .arrow-box { display: none; }
}

/* Dark Mode Adjustments (Optional) */
.dark-mode .user-trigger-pill {
    background: rgba(30, 41, 59, 0.7);
    border-color: rgba(255, 255, 255, 0.1);
}
.dark-mode .user-name { color: #f1f5f9; }
</style>

<style>
/* Global overlay styles for submenus to ensure they match */
.glass-submenu-popup .ant-menu {
    background: rgba(255, 255, 255, 0.9) !important;
    backdrop-filter: blur(20px) !important;
    border-radius: 12px;
}
</style>