<template>
    <a-layout-header class="nav-header" :class="{ 'scrolled': isScrolled }" :style="headerContainerStyle">
        <div class="header-container">
            <!-- 🔹 Left: Logo -->
            <div class="header-left">
                <Link href="/" class="logo-wrapper">
                    <div class="logo-circle">
                        <img src="/img/logo/logo.png" alt="NMU Logo" class="nav-logo" />
                    </div>
                    <div class="logo-text desktop-only">
                        <h1 class="main-title" :style="{ color: token.colorTextHeading }">សាកលវិទ្យាល័យជាតិមានជ័យ</h1>
                        <span class="sub-title" :style="{ color: token.colorTextDescription }">National Meanchey University</span>
                    </div>
                    <!-- Simplified Logo Text for Tablet/Small Desktop -->
                    <div class="logo-text-short mobile-only">
                        <h1 class="main-title" :style="{ color: token.colorTextHeading }">NMU</h1>
                    </div>
                </Link>
            </div>

            <!-- 🔹 Center: Primary Navigation -->
            <div class="header-center desktop-nav">
                <nav class="nav-links-wrapper" :style="navWrapperStyle">
                    <Link href="/" class="nav-item-link" :class="{ 'active': $page.url === '/' }" :style="navLinkStyle('/')">
                        ទំព័រដើម
                    </Link>

                    <!-- Academics Dropdown -->
                    <a-dropdown :trigger="['hover']" placement="bottom" :mouseEnterDelay="0.1" :mouseLeaveDelay="0.2">
                        <a class="nav-item-link dropdown-trigger" @click.prevent 
                           :class="{ 'active': $page.url.startsWith('/majors') || $page.url.startsWith('/teachers') }" 
                           :style="navLinkStyle(['/majors', '/teachers'])">
                            កម្មវិធីសិក្សា
                            <DownOutlined class="arrow-icon" />
                        </a>
                        <template #overlay>
                            <div class="dropdown-card" :style="{ background: token.colorBgElevated }">
                                <a-menu class="modern-dropdown-menu">
                                    <a-menu-item key="majors">
                                        <Link href="/majors-explorer" class="dropdown-item-link">
                                            <div class="item-icon blue">
                                                <ReadOutlined />
                                            </div>
                                            <div class="item-content">
                                                <span class="item-label" :style="{ color: token.colorTextHeading }">ជំនាញសិក្សា</span>
                                                <span class="item-desc" :style="{ color: token.colorTextDescription }">Academic Majors & Programs</span>
                                            </div>
                                        </Link>
                                    </a-menu-item>
                                    <a-menu-item key="teachers">
                                        <Link href="/teachers-explorer" class="dropdown-item-link">
                                            <div class="item-icon purple">
                                                <TeamOutlined />
                                            </div>
                                            <div class="item-content">
                                                <span class="item-label" :style="{ color: token.colorTextHeading }">គណៈអភិបាល</span>
                                                <span class="item-desc" :style="{ color: token.colorTextDescription }">Faculty & Leadership Team</span>
                                            </div>
                                        </Link>
                                    </a-menu-item>
                                </a-menu>
                            </div>
                        </template>
                    </a-dropdown>

                    <Link href="/news" class="nav-item-link" :class="{ 'active': $page.url.startsWith('/news') }" :style="navLinkStyle('/news')">
                        ព័ត៌មាន
                    </Link>

                    <Link href="/services" class="nav-item-link" :class="{ 'active': $page.url === '/services' }" :style="navLinkStyle('/services')">
                        សេវាកម្ម
                    </Link>

                    <Link href="/about" class="nav-item-link" :class="{ 'active': $page.url === '/about' }" :style="navLinkStyle('/about')">
                        អំពីយើង
                    </Link>

                    <Link href="/contact" class="nav-item-link" :class="{ 'active': $page.url === '/contact' }" :style="navLinkStyle('/contact')">
                        ទាក់ទង
                    </Link>
                </nav>
            </div>

            <!-- 🔹 Right: Utility & Auth -->
            <div class="header-right">
                <div class="utility-actions desktop-nav">
                    <Theme />
                    <Locale />
                </div>

                <!-- Guest Actions -->
                <div v-if="isGuest" class="auth-actions desktop-nav">
                    <Link href="/login" class="login-btn" :style="{ color: token.colorTextSecondary }">ចូលគណនី</Link>
                    <Link href="/public-register" class="signup-btn" :style="signupBtnStyle">
                        <span>ចុះឈ្មោះសិក្សា</span>
                        <ArrowRightOutlined class="btn-icon" />
                    </Link>
                </div>

                <!-- Authenticated User -->
                <div v-else class="user-actions">
                    <a-dropdown :trigger="['click']" placement="bottomRight">
                        <div class="user-profile-pill" :style="{ background: token.colorFillSecondary }">
                            <span class="user-name desktop-nav" :style="{ color: token.colorTextHeading }">{{ $page.props.auth.user.name }}</span>
                            <div class="user-avatar" :style="{ background: token.colorPrimary }">
                                {{ $page.props.auth.user.name.charAt(0).toUpperCase() }}
                            </div>
                        </div>
                        <template #overlay>
                            <a-menu class="user-dropdown-menu" :style="{ background: token.colorBgElevated }">
                                <div class="user-header-info mobile-only">
                                    <div class="info-name" :style="{ color: token.colorTextHeading }">{{ $page.props.auth.user.name }}</div>
                                    <div class="info-email" :style="{ color: token.colorTextDescription }">{{ $page.props.auth.user.email }}</div>
                                </div>
                                <a-menu-item key="dashboard">
                                    <Link href="/" class="user-link">
                                        <DashboardOutlined />
                                        <span>ផ្ទៃគ្រប់គ្រង</span>
                                    </Link>
                                </a-menu-item>
                                <a-menu-divider />
                                <a-menu-item key="logout" @click="logout" danger>
                                    <div class="user-link">
                                        <LogoutOutlined />
                                        <span>ចាកចេញ</span>
                                    </div>
                                </a-menu-item>
                            </a-menu>
                        </template>
                    </a-dropdown>
                </div>

                <!-- Mobile Toggle -->
                <div class="mobile-toggle mobile-only">
                    <a-button type="text" @click="showDrawer = true" class="menu-btn">
                        <MenuOutlined :style="{ fontSize: '22px', color: token.colorTextHeading }" />
                    </a-button>
                </div>
            </div>
        </div>

        <!-- 📱 Mobile Navigation Drawer -->
        <a-drawer 
            placement="right" 
            :open="showDrawer" 
            @close="showDrawer = false" 
            width="85%" 
            class="premium-drawer"
            :header-style="{ display: 'none' }" 
            :body-style="{ padding: 0 }"
        >
            <div class="drawer-layout" :style="{ background: token.colorBgLayout }">
                <div class="drawer-header" :style="{ borderBottomColor: token.colorBorderSecondary, background: token.colorBgContainer }">
                    <div class="drawer-logo">
                        <img src="/img/logo/logo.png" alt="Logo" width="44" />
                        <span class="drawer-title" :style="{ color: token.colorTextHeading }">NMU Menu</span>
                    </div>
                    <a-button type="text" @click="showDrawer = false" class="close-btn">
                        <CloseOutlined :style="{ color: token.colorTextDescription }" />
                    </a-button>
                </div>

                <div class="drawer-body">
                    <div class="drawer-section">
                        <h4 class="section-title" :style="{ color: token.colorTextDescription }">ស្វែងរកកម្មវិធី</h4>
                        <a-menu mode="inline" :selectedKeys="[$page.url]" @click="handleMobileMenuClick" class="mobile-menu">
                            <a-menu-item key="/">
                                <template #icon><HomeOutlined /></template>
                                ទំព័រដើម
                            </a-menu-item>
                            <a-sub-menu key="academics">
                                <template #icon><ReadOutlined /></template>
                                <template #title>កម្មវិធីសិក្សា</template>
                                <a-menu-item key="/majors-explorer">ជំនាញសិក្សា</a-menu-item>
                                <a-menu-item key="/teachers-explorer">គណៈអភិបាល</a-menu-item>
                            </a-sub-menu>
                            <a-menu-item key="/news">
                                <template #icon><NotificationOutlined /></template>
                                ព័ត៌មាន
                            </a-menu-item>
                            <a-menu-item key="/services">
                                <template #icon><AppstoreOutlined /></template>
                                សេវាកម្ម
                            </a-menu-item>
                            <a-menu-item key="/about">
                                <template #icon><InfoCircleOutlined /></template>
                                អំពីយើង
                            </a-menu-item>
                            <a-menu-item key="/contact">
                                <template #icon><PhoneOutlined /></template>
                                ទាក់ទង
                            </a-menu-item>
                        </a-menu>
                    </div>
                </div>

                <div class="drawer-footer" :style="{ borderTopColor: token.colorBorderSecondary, background: token.colorBgContainer }">
                    <div class="footer-utils">
                        <Theme />
                        <Locale />
                    </div>
                    <div v-if="isGuest" class="footer-auth">
                        <Link href="/login" style="width: 100%"><a-button block size="large">ចូលគណនី</a-button></Link>
                        <Link href="/public-register" style="width: 100%"><a-button type="primary" block size="large">ចុះឈ្មោះសិក្សា</a-button></Link>
                    </div>
                    <div v-else class="footer-user">
                        <a-button block @click="logout" danger size="large">
                            <LogoutOutlined /> ចាកចេញ
                        </a-button>
                    </div>
                </div>
            </div>
        </a-drawer>
    </a-layout-header>
</template>

<script setup>
import { ref, onMounted, onUnmounted, computed } from "vue";
import { Link, usePage, router } from "@inertiajs/vue3";
import { 
    MenuOutlined, 
    DownOutlined, 
    ArrowRightOutlined,
    ReadOutlined,
    TeamOutlined,
    LogoutOutlined,
    DashboardOutlined,
    CloseOutlined,
    HomeOutlined,
    NotificationOutlined,
    AppstoreOutlined,
    InfoCircleOutlined,
    PhoneOutlined
} from "@ant-design/icons-vue";
import Theme from "@/Layouts/Theme.vue";
import Locale from "@/Layouts/Locale.vue";
import { theme } from 'ant-design-vue';
import { isDarkMode } from '@/theme/store/theme';

const { useToken } = theme;
const { token } = useToken();

const page = usePage();
const isGuest = computed(() => !page.props.auth?.user);

const showDrawer = ref(false);
const isScrolled = ref(false);

const handleScroll = () => {
    isScrolled.value = window.scrollY > 40;
};

const headerContainerStyle = computed(() => {
    if (isScrolled.value) {
        return {
            height: '74px',
            background: isDarkMode.value ? 'rgba(15, 23, 42, 0.85)' : 'rgba(255, 255, 255, 0.9)',
            backdropFilter: 'blur(16px) saturate(180%)',
            borderBottom: `1px solid ${token.value.colorBorderSecondary}`,
            boxShadow: isDarkMode.value ? '0 8px 32px 0 rgba(0, 0, 0, 0.3)' : '0 8px 32px 0 rgba(31, 38, 135, 0.07)'
        };
    }
    return {
        height: '90px',
        borderBottom: '1px solid transparent'
    };
});

const navWrapperStyle = computed(() => ({
    background: isScrolled.value 
        ? (isDarkMode.value ? 'rgba(30, 41, 59, 0.4)' : 'rgba(241, 245, 249, 0.6)')
        : (isDarkMode.value ? 'rgba(255, 255, 255, 0.05)' : 'rgba(0, 0, 0, 0.03)'),
    borderColor: isScrolled.value ? token.value.colorBorderSecondary : 'transparent',
    backdropFilter: isScrolled.value ? 'none' : 'blur(8px)'
}));

const navLinkStyle = (path) => {
    const currentPath = page.url;
    const isActive = Array.isArray(path) 
        ? path.some(p => currentPath.startsWith(p))
        : currentPath === path || (path !== '/' && currentPath.startsWith(path));

    if (isActive) {
        return {
            background: token.value.colorPrimary,
            color: '#ffffff',
            boxShadow: `0 4px 14px 0 ${token.value.colorPrimary}40`
        };
    }
    return {
        color: token.value.colorTextSecondary
    };
};

const signupBtnStyle = computed(() => ({
    background: token.value.colorTextHeading,
    color: token.value.colorBgContainer,
    boxShadow: `0 4px 12px ${token.value.colorTextHeading}30`
}));

onMounted(() => {
    window.addEventListener('scroll', handleScroll, { passive: true });
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
});

function handleMobileMenuClick(e) {
    showDrawer.value = false;
    if (e.key && e.key.startsWith('/')) {
        router.get(e.key);
    }
}


    const logout = async () => {
        isLoggingOut.value = true
        try {
            await axios.post(route('logout'))
            message.success(t('logout_success') || 'Logged out successfully')
            window.location.href = '/'
        } catch (error) {
            message.error(t('logout_failed') || 'Logout failed')
        }
    }


</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&display=swap');

.nav-header {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    z-index: 1000;
    transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    padding: 0;
    display: flex;
    justify-content: center;
    font-family: 'Kantumruy Pro', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
}

.header-container {
    width: 100%;
    max-width: 1440px;
    height: 100%;
    padding: 0 40px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

/* 🔹 Left: Logo */
.header-left {
    flex-shrink: 0;
}

.logo-wrapper {
    display: flex;
    align-items: center;
    gap: 14px;
    text-decoration: none;
    transition: transform 0.3s ease;
}

.logo-wrapper:hover {
    transform: scale(1.02);
}

.logo-circle {
    width: 50px;
    height: 50px;
    background: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 10px rgba(0,0,0,0.08);
    transition: all 0.3s ease;
}

.nav-header.scrolled .logo-circle {
    width: 42px;
    height: 42px;
}

.nav-logo {
    height: 80%;
    object-fit: contain;
}

.logo-text {
    display: flex;
    flex-direction: column;
}

.main-title {
    font-size: 18px;
    font-weight: 700;
    line-height: 1.2;
    margin: 0;
}

.sub-title {
    font-size: 11px;
    font-weight: 500;
    letter-spacing: 0.5px;
    text-transform: uppercase;
}

/* 🔹 Center: Navbar */
.header-center {
    flex-grow: 1;
    display: flex;
    justify-content: center;
}

.nav-links-wrapper {
    display: flex;
    gap: 4px;
    padding: 6px;
    border-radius: 50px;
    border: 1px solid;
    transition: all 0.3s ease;
}

.nav-item-link {
    font-size: 15px;
    font-weight: 600;
    padding: 10px 22px;
    border-radius: 30px;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    white-space: nowrap;
}

.nav-item-link:hover {
    color: v-bind('token.colorPrimary');
    background: v-bind('token.colorFillSecondary');
}

.nav-item-link.active:hover {
    color: #ffffff;
}

.dropdown-trigger .arrow-icon {
    font-size: 10px;
    transition: transform 0.2s ease;
}

.ant-dropdown-open .dropdown-trigger .arrow-icon {
    transform: rotate(180deg);
}

/* Dropdown Menu */
.dropdown-card {
    padding: 12px;
    border-radius: 20px;
    min-width: 280px;
    box-shadow: 0 20px 40px -10px rgba(0,0,0,0.12);
    border: 1px solid v-bind('token.colorBorderSecondary');
    margin-top: 10px;
}

.modern-dropdown-menu {
    border: none !important;
    background: transparent !important;
}

.modern-dropdown-menu :deep(.ant-dropdown-menu-item) {
    padding: 0 !important;
    margin-bottom: 6px;
    border-radius: 12px;
}

.dropdown-item-link {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 12px 14px;
    text-decoration: none;
    width: 100%;
}

.item-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}

.item-icon.blue { background: #e0f2fe; color: #0284c7; }
.item-icon.purple { background: #f3e8ff; color: #9333ea; }

.item-content {
    display: flex;
    flex-direction: column;
}

.item-label {
    font-weight: 700;
    font-size: 15px;
    line-height: 1.2;
}

.item-desc {
    font-size: 12px;
    opacity: 0.8;
}

/* 🔹 Right: Utility & Auth */
.header-right {
    display: flex;
    align-items: center;
    gap: 20px;
    flex-shrink: 0;
}

.utility-actions {
    display: flex;
    gap: 8px;
}

.auth-actions {
    display: flex;
    align-items: center;
    gap: 20px;
}

.login-btn {
    font-weight: 700;
    text-decoration: none;
    transition: color 0.2s ease;
    font-size: 15px;
}

.login-btn:hover {
    color: v-bind('token.colorPrimary') !important;
}

.signup-btn {
    padding: 12px 24px;
    border-radius: 16px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    text-decoration: none;
    font-size: 15px;
}

.signup-btn:hover {
    transform: translateY(-3px) scale(1.02);
    box-shadow: 0 12px 20px -5px rgba(0, 0, 0, 0.2);
}

.signup-btn:active {
    transform: translateY(-1px);
}

/* User Pill */
.user-profile-pill {
    padding: 6px 6px 6px 18px;
    border-radius: 40px;
    display: flex;
    align-items: center;
    gap: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.user-profile-pill:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}

.user-name {
    font-weight: 700;
    font-size: 14px;
}

.user-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 800;
    font-size: 18px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.user-dropdown-menu {
    min-width: 220px;
    border-radius: 16px;
    padding: 8px;
    box-shadow: 0 15px 30px rgba(0,0,0,0.1);
    border: 1px solid v-bind('token.colorBorderSecondary');
}

.user-header-info {
    padding: 12px 16px;
    border-bottom: 1px solid v-bind('token.colorBorderSecondary');
    margin-bottom: 8px;
}

.info-name {
    font-weight: 700;
    font-size: 16px;
}

.info-email {
    font-size: 12px;
    word-break: break-all;
}

.user-link {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 12px;
    font-weight: 600;
    text-decoration: none;
    color: inherit;
    width: 100%;
}

/* 🔹 Mobile Menu Toggle */
.menu-btn {
    height: 48px !important;
    width: 48px !important;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px !important;
}

/* 🔹 Premium Drawer */
.drawer-layout {
    display: flex;
    flex-direction: column;
    height: 100%;
}

.drawer-header {
    height: 74px;
    padding: 0 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid;
}

.drawer-logo {
    display: flex;
    align-items: center;
    gap: 12px;
}

.drawer-title {
    font-weight: 800;
    font-size: 18px;
}

.drawer-body {
    flex: 1;
    overflow-y: auto;
    padding: 24px 0;
}

.drawer-section {
    margin-bottom: 30px;
}

.section-title {
    font-size: 12px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1px;
    padding: 0 24px 12px;
}

.mobile-menu {
    border-right: none !important;
}

.mobile-menu :deep(.ant-menu-item),
.mobile-menu :deep(.ant-menu-submenu-title) {
    height: 54px;
    line-height: 54px;
    margin: 4px 16px !important;
    border-radius: 12px !important;
    font-weight: 600;
    font-size: 16px;
}

.mobile-menu :deep(.ant-menu-item-selected) {
    background: v-bind('token.colorPrimary') !important;
    color: white !important;
}

.drawer-footer {
    padding: 24px;
    border-top: 1px solid;
}

.footer-utils {
    display: flex;
    justify-content: space-between;
    margin-bottom: 24px;
}

.footer-auth, .footer-user {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

/* 🔹 Breakpoints */
.mobile-only {
    display: none;
}

@media (max-width: 1200px) {
    .header-container {
        padding: 0 24px;
    }
    .main-title {
        font-size: 16px;
    }
    .sub-title {
        font-size: 10px;
    }
    .nav-item-link {
        padding: 10px 16px;
    }
}

@media (max-width: 1024px) {
    .desktop-nav {
        display: none !important;
    }
    .mobile-only {
        display: flex;
    }
    .nav-header {
        height: 74px !important;
    }
    .header-container {
        height: 74px;
    }
    .logo-circle {
        width: 44px;
        height: 44px;
    }
}
</style>

