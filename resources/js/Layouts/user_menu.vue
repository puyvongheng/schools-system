<template>
    <a-dropdown :trigger="['click']" placement="bottomRight">

        <!-- 🧑 Clickable Avatar -->
        <div class="avatar-trigger">

            <a-avatar :size="30" class="user-avatar shadow-sm" :src="userAvatar ? getImageUrl(userAvatar, '50') : null"
             alt="User Avatar">

                {{ userInitials }}
            </a-avatar>
        </div>

        <!-- 📂 Dropdown Menu -->
        <template #overlay>
            <a-menu     class="user-dropdown-menu">

                <!-- 1. User Info Header -->
                <div class="px-3 py-2">
                    <AvatarInfo />
                </div>
                <a-menu-divider />

                <!-- 2. Shop Switcher -->
                <div class="px-3 pb-2">
                    <ShopSwitcher />
                </div>
                <a-menu-divider />



                <!-- 3. Profile Submenu -->
                <a-sub-menu  :trigger="['click']" key="profile-sub">
                    <template #title>
                        <span>
                            <SettingOutlined /> {{ t('profile') }}
                        </span>
                    </template>

                    <a-menu-item key="edit-profile" @click="visit('/profile/user/page')">
                        <template #icon>
                            <UserOutlined />
                        </template>
                        {{ t('edit') }} {{ t('profile') }}
                    </a-menu-item>

                    <a-menu-item key="change-password" @click="visit('/profile')">
                        <template #icon>
                            <KeyOutlined />
                        </template>
                        {{ t('change') }} {{ t('password') }}
                    </a-menu-item>

                    <a-menu-item key="verify-email" @click="visit('/verify-email')">
                        <template #icon>
                            <MailOutlined />
                        </template>
                        {{ t('verify_email') || 'Verify Email' }}
                    </a-menu-item>
                </a-sub-menu>

                <!-- 4. Theme Submenu -->
                <a-sub-menu key="theme-sub">
                    <template #title>
                        <span>
                            <BulbOutlined /> {{ t('theme') }}
                        </span>
                    </template>

                    <a-menu-item key="light" @click="toggleTheme(false)">
                        <template #icon>
                            <BulbOutlined />
                        </template>
                        {{ t('light') }}
                        <CheckOutlined v-if="!isDarkMode" class="ms-auto text-success" />
                    </a-menu-item>

                    <a-menu-item key="dark" @click="toggleTheme(true)">
                        <template #icon>
                            <BgColorsOutlined />
                        </template>
                        {{ t('dark') }}
                        <CheckOutlined v-if="isDarkMode" class="ms-auto text-success" />
                    </a-menu-item>
                </a-sub-menu>

                <!-- 5. Language Submenu -->
                <a-sub-menu key="lang-sub">
                    <template #title>
                        <span>
                            <GlobalOutlined /> {{ t('language') }}
                        </span>
                    </template>

                    <a-menu-item @click="switchLocale('en')" :class="{ 'fw-bold': currentLocale === 'en' }">
                        <template #icon>🇺🇸</template>
                        English
                        <CheckOutlined v-if="currentLocale === 'en'" class="ms-auto text-primary" />
                    </a-menu-item>

                    <a-menu-item @click="switchLocale('km')" :class="{ 'fw-bold': currentLocale === 'km' }">
                        <template #icon>🇰🇭</template>
                        ភាសាខ្មែរ
                        <CheckOutlined v-if="currentLocale === 'km'" class="ms-auto text-primary" />
                    </a-menu-item>
                </a-sub-menu>

                <!-- 6. Help & Support Submenu -->
                <a-sub-menu key="help-sub">
                    <template #title>
                        <span>
                            <ExclamationCircleOutlined /> {{ t('help_support') }}
                        </span>
                    </template>

                    <!-- School Group -->
                    <a-menu-item-group :title="t('school_support') || 'School Support'">
                        <a-menu-item key="school-help" @click="visit('/school/help-center')">
                            <template #icon>
                                <BookOutlined />
                            </template> Help Center
                        </a-menu-item>
                        <a-menu-item key="exam-support" @click="visit('/school/exam-support')">
                            <template #icon>
                                <FileSearchOutlined />
                            </template> Exam Support
                        </a-menu-item>
                    </a-menu-item-group>

                    <!-- Shop Group -->
                    <a-menu-item-group :title="t('shop_support') || 'Shop Support'">
                        <a-menu-item key="shop-help" @click="visit('/shop/help-center')">
                            <template #icon>
                                <ShoppingCartOutlined />
                            </template> Shop Help
                        </a-menu-item>
                        <a-menu-item key="order-help" @click="visit('/shop/order-support')">
                            <template #icon>
                                <ProfileOutlined />
                            </template> Orders
                        </a-menu-item>
                    </a-menu-item-group>

                    <!-- General Group -->
                    <a-menu-item-group :title="t('general') || 'General'">
                        <a-menu-item key="support-inbox" @click="visit('/support/inbox')">
                            <template #icon>
                                <MailOutlined />
                            </template> Inbox
                        </a-menu-item>
                    </a-menu-item-group>
                </a-sub-menu>

                <a-menu-divider />

                <!-- 7. Logout Button -->
                <div class="p-2">
                    <a-button type="primary" danger block @click="logout" :loading="isLoggingOut">
                        <LogoutOutlined /> {{ t('logout') }}
                    </a-button>
                </div>

            </a-menu>
        </template>
    </a-dropdown>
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
        SettingOutlined, KeyOutlined, UserOutlined, BgColorsOutlined, BulbOutlined, GlobalOutlined,
        BookOutlined, FileSearchOutlined, ShoppingCartOutlined, ProfileOutlined,
        MailOutlined, ExclamationCircleOutlined, LogoutOutlined, CheckOutlined
    } from "@ant-design/icons-vue"

    // Hooks
    const { t, locale } = useI18n()
    const page = usePage()

    const getImageUrl = (path, size = 'auto') => {
        if (!path) return '/default-avatar.jpg';
        const filename = path.split('/').pop();
        return `/img/avatar/${filename}?size=${size}`;
    };

    // State
    const currentLocale = ref(locale.value)
    const isLoggingOut = ref(false)

    // --- Avatar Logic ---
    const userAvatar = computed(() => {
        const user = page.props.auth?.user
        const info = page.props.auth?.information

        if (info?.avatar) return info.avatar
        if (user?.avatar) return user.avatar
        return null // Fallback to initials if null
    })

    const userInitials = computed(() => {
        const name = page.props.auth?.user?.name || 'User'
        return name.charAt(0).toUpperCase()
    })

    // --- Navigation Helper ---
    const visit = (url) => {
        router.get(url)
    }

    // --- Theme Logic ---
    const toggleTheme = (enableDark) => {
        isDarkMode.value = enableDark
    }

    // --- Locale Logic ---
    const switchLocale = (lang) => {
        locale.value = lang
        currentLocale.value = lang
        localStorage.setItem("app-locale", lang)
        // Optional: Reload page if translations are server-side
        // window.location.reload() 
    }

    // Init Locale
    const savedLocale = localStorage.getItem("app-locale")
    if (savedLocale) switchLocale(savedLocale)

    watch(locale, (val) => currentLocale.value = val)

    // --- Logout Logic ---
    const logout = async () => {
        isLoggingOut.value = true
        try {
            await axios.post(route('logout'))
            message.success(t('logout_success') || 'Logged out successfully')
            window.location.href = '/' // Hard reload to clear state
        } catch (error) {
            console.error('Logout error:', error)
            message.error(t('logout_failed') || 'Logout failed')
            isLoggingOut.value = false
        }
    }
</script>

<style scoped>
    .avatar-trigger {
        cursor: pointer;
        display: inline-block;
        transition: transform 0.2s;
    }

    .avatar-trigger:hover {
        transform: scale(1.05);
    }

    .user-avatar {
        border: 2px solid #fff;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    }

    /* Menu Customization */
    .user-dropdown-menu {
        min-width: 260px;
        border-radius: 12px;
        overflow: hidden;
        padding-bottom: 0;
    }

    /* Group Title Styling */
    :deep(.ant-dropdown-menu-item-group-title) {
        font-size: 11px;
        font-weight: 600;
        color: #999;
        padding: 8px 12px 4px;
    }
</style>