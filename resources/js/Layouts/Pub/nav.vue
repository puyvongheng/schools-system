<template>
    <a-layout-header class="glass-header" :class="{ 'scrolled': isScrolled }" :style="headerStyle">
        <div class="header-container">
            <!-- 🔹 Left: Logo -->
            <div class="header-left">
                <Link href="/" class="logo-wrapper">
                    <img src="/img/logo/tra.png" alt="NMU Logo" class="nav-logo" />
                    <div class="logo-text">
                        <span class="main-title" :style="{ color: token.colorTextHeading }">សាកលវិទ្យាល័យជាតិមានជ័យ</span>
                        <span class="sub-title" :style="{ color: token.colorTextDescription }">National Meanchey University</span>
                    </div>
                </Link>
                <div class="mobile-only">
                    <button class="hamburger-btn" @click="showDrawer = true" :style="{ color: token.colorText }">
                        <MenuOutlined />
                    </button>
                </div>
            </div>

            <!-- 🔹 Center: Navigation -->
            <div class="header-center desktop-only">
                <nav class="nav-links" :style="{ background: isDarkMode ? 'rgba(30, 41, 59, 0.5)' : 'rgba(241, 245, 249, 0.5)', borderColor: token.colorBorderSecondary }">
                    <Link href="/" class="nav-item" :class="{ 'active': $page.url === '/' }" :style="navLinkStyle('/')">
                        ទំព័រដើម
                    </Link>

                    <!-- Academics Dropdown -->
                    <a-dropdown :trigger="['hover']" placement="bottom">
                        <a class="nav-item dropdown-trigger" @click.prevent :class="{ 'active': $page.url.startsWith('/majors') || $page.url.startsWith('/teachers') }" :style="navLinkStyle(['/majors', '/teachers'])">
                            កម្មវិធីសិក្សា
                            <DownOutlined class="arrow-icon" />
                        </a>
                        <template #overlay>
                            <a-menu class="modern-dropdown" :style="{ background: token.colorBgElevated }">
                                <a-menu-item key="majors">
                                    <Link href="/majors-explorer" class="drop-link">
                                        <div class="flex-drop">
                                            <ReadOutlined class="drop-icon blue" />
                                            <div class="drop-content">
                                                <div class="label" :style="{ color: token.colorTextHeading }">ជំនាញសិក្សា</div>
                                                <div class="desc" :style="{ color: token.colorTextDescription }">Academic Majors</div>
                                            </div>
                                        </div>
                                    </Link>
                                </a-menu-item>
                                <a-menu-item key="teachers">
                                    <Link href="/teachers-explorer" class="drop-link">
                                        <div class="flex-drop">
                                            <TeamOutlined class="drop-icon purple" />
                                            <div class="drop-content">
                                                <div class="label" :style="{ color: token.colorTextHeading }">គណៈអភិបាល</div>
                                                <div class="desc" :style="{ color: token.colorTextDescription }">Faculty & Leadership</div>
                                            </div>
                                        </div>
                                    </Link>
                                </a-menu-item>
                            </a-menu>
                        </template>
                    </a-dropdown>

                    <Link href="/news" class="nav-item" :class="{ 'active': $page.url.startsWith('/news') }" :style="navLinkStyle('/news')">
                        ព័ត៌មាន
                    </Link>

                    <Link href="/services" class="nav-item" :class="{ 'active': $page.url === '/services' }" :style="navLinkStyle('/services')">
                        សេវាកម្ម
                    </Link>

                    <Link href="/about" class="nav-item" :class="{ 'active': $page.url === '/about' }" :style="navLinkStyle('/about')">
                        អំពីយើង
                    </Link>

                    <Link href="/contact" class="nav-item" :class="{ 'active': $page.url === '/contact' }" :style="navLinkStyle('/contact')">
                        ទាក់ទង
                    </Link>
                </nav>
            </div>

            <!-- 🔹 Right: Utility & Registration -->
            <div class="header-right desktop-only">
                <div class="utility-wrapper">
                    <Theme />
                    <Locale />
                </div>
                
                <div v-if="isGuest" class="auth-buttons">
                    <Link href="/login" class="login-link" :style="{ color: token.colorTextSecondary }">ចូលគណនី</Link>
                    <Link href="/public-register" class="register-btn" :style="{ background: token.colorTextHeading, color: token.colorBgContainer }">
                        <span>ចុះឈ្មោះសិក្សា</span>
                        <ArrowRightOutlined />
                    </Link>
                </div>

                <div v-else class="user-pill" :style="{ background: token.colorFillSecondary }">
                    <span class="user-greeting" :style="{ color: token.colorTextHeading }">សួស្តី, {{ $page.props.auth.user.name }}</span>
                    <a-button type="text" danger @click="logout" class="logout-btn">
                        <LogoutOutlined />
                    </a-button>
                </div>
            </div>
        </div>

        <!-- 📱 Mobile Drawer -->
        <a-drawer placement="right" :open="showDrawer" @close="showDrawer = false" width="300" 
            class="mobile-drawer" :header-style="{ display: 'none' }" :body-style="{ padding: 0 }">
            
            <div class="drawer-header" :style="{ background: token.colorBgContainer, borderBottomColor: token.colorBorderSecondary }">
                <img src="/img/logo/tra.png" alt="Logo" width="50" />
                <button class="close-drawer" @click="showDrawer = false" :style="{ color: token.colorTextDescription }">✕</button>
            </div>

            <div class="mobile-nav-content" :style="{ background: token.colorBgLayout }">
                <div class="drawer-section">
                    <div class="section-label" :style="{ color: token.colorTextDescription }">Main Menu</div>
                    <a-menu mode="inline" :selectedKeys="[$page.url]" @click="handleMobileMenuClick" :style="{ background: 'transparent' }">
                        <a-menu-item key="/">ទំព័រដើម</a-menu-item>
                        <a-sub-menu key="academics" title="កម្មវិធីសិក្សា">
                            <a-menu-item key="/majors-explorer">ជំនាញសិក្សា</a-menu-item>
                            <a-menu-item key="/teachers-explorer">គណៈអភិបាល</a-menu-item>
                        </a-sub-menu>
                        <a-menu-item key="/news">ព័ត៌មាន</a-menu-item>
                        <a-menu-item key="/services">សេវាកម្ម</a-menu-item>
                        <a-menu-item key="/about">អំពីយើង</a-menu-item>
                        <a-menu-item key="/contact">ទាក់ទង</a-menu-item>
                    </a-menu>
                </div>

                <div class="drawer-footer" :style="{ background: token.colorBgContainer, borderTopColor: token.colorBorderSecondary }">
                    <div class="utility-row">
                        <Theme />
                        <Locale />
                    </div>
                    <div v-if="isGuest" class="mobile-auth">
                        <Link href="/login" style="width: 100%"><a-button block>ចូលគណនី</a-button></Link>
                        <Link href="/public-register" style="width: 100%"><a-button type="primary" block>ចុះឈ្មោះសិក្សា</a-button></Link>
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
    LogoutOutlined
} from "@ant-design/icons-vue";
import Theme from "@/Layouts/Theme.vue";
import Locale from "@/Layouts/Locale.vue";
import { theme } from 'ant-design-vue';
import { isDarkMode } from '@/theme/store/theme';

const { useToken } = theme;
const { token } = useToken();

const page = usePage();
const isGuest = computed(() => !page.props.auth?.user)

const showDrawer = ref(false);
const isScrolled = ref(false);

const handleScroll = () => {
    isScrolled.value = window.scrollY > 20;
};

const headerStyle = computed(() => {
    if (isScrolled.value) {
        return {
            background: isDarkMode.value ? 'rgba(15, 23, 42, 0.9)' : 'rgba(255, 255, 255, 0.85)',
            backdropFilter: 'blur(20px)',
            borderBottom: `1px solid ${token.value.colorBorderSecondary}`,
            boxShadow: isDarkMode.value ? '0 4px 6px -1px rgba(0, 0, 0, 0.3)' : '0 4px 6px -1px rgba(0, 0, 0, 0.05)'
        };
    }
    return {
        background: 'transparent',
        borderBottom: '1px solid transparent'
    };
});

const navLinkStyle = (path) => {
    const currentPath = page.url;
    const isActive = Array.isArray(path) 
        ? path.some(p => currentPath.startsWith(p))
        : currentPath === path || (path !== '/' && currentPath.startsWith(path));

    if (isActive) {
        return {
            background: token.value.colorPrimary,
            color: '#ffffff',
            boxShadow: `0 4px 12px ${token.value.colorPrimary}40`
        };
    }
    return {
        color: token.value.colorTextSecondary
    };
};

onMounted(() => {
    window.addEventListener('scroll', handleScroll);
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
    router.post(route('logout'))
}
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&display=swap');

/* Header Base */
.glass-header {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 80px;
    z-index: 1000;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    padding: 0;
    display: flex;
    justify-content: center;
    font-family: 'Kantumruy Pro', sans-serif;
}

.glass-header.scrolled {
    height: 70px;
}

/* Header Inner Container */
.header-container {
    width: 100%;
    max-width: 1400px;
    padding: 0 40px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

/* Header Left - Logo Section */
.logo-wrapper {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
}

.nav-logo {
    height: 48px;
    transition: all 0.3s ease;
}

.glass-header.scrolled .nav-logo {
    height: 40px;
}

.logo-text {
    display: flex;
    flex-direction: column;
}

.main-title {
    font-size: 18px;
    font-weight: 700;
    line-height: 1.2;
}

.sub-title {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Header Center - Navigation */
.nav-links {
    display: flex;
    gap: 4px;
    padding: 6px;
    border-radius: 50px;
    border: 1px solid;
}

.nav-item {
    font-size: 15px;
    font-weight: 600;
    padding: 10px 20px;
    border-radius: 30px;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
}

.nav-item:hover {
    color: v-bind('token.colorPrimary');
    background: v-bind('token.colorBgContainer');
}

.nav-item.active:hover {
    color: #ffffff;
    background: v-bind('token.colorPrimary');
}

/* Dropdown specific styles */
.dropdown-trigger .arrow-icon {
    font-size: 12px;
    transition: transform 0.2s ease;
}

.ant-dropdown-open .dropdown-trigger .arrow-icon {
    transform: rotate(180deg);
}

.modern-dropdown {
    padding: 12px;
    border-radius: 20px;
    min-width: 260px;
    box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04);
    border: none;
}

.modern-dropdown :deep(.ant-dropdown-menu-item) {
    padding: 0 !important;
    margin-bottom: 8px;
}

.modern-dropdown :deep(.ant-dropdown-menu-item:last-child) {
    margin-bottom: 0;
}

.drop-link {
    display: block;
    padding: 8px 16px;
    text-decoration: none;
    border-radius: 12px;
    transition: background 0.2s ease;
}

.drop-link:hover {
    background: v-bind('token.colorFillSecondary');
}

.flex-drop {
    display: flex;
    align-items: center;
    gap: 16px;
}

.drop-icon {
    font-size: 24px;
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.drop-icon.blue { background: #eff6ff; color: #3b82f6; }
.drop-icon.purple { background: #f5f3ff; color: #8b5cf6; }

.drop-content .label {
    font-weight: 700;
    font-size: 15px;
    line-height: 1;
    margin-bottom: 4px;
}
.drop-content .desc {
    font-size: 12px;
}

/* Header Right - Utility & Auth */
.header-right {
    display: flex;
    align-items: center;
    gap: 24px;
}

.utility-wrapper {
    display: flex;
    gap: 12px;
}

.auth-buttons {
    display: flex;
    align-items: center;
    gap: 24px;
}

.login-link {
    font-weight: 700;
    text-decoration: none;
    transition: color 0.2s ease;
}

.login-link:hover {
    color: v-bind('token.colorPrimary');
}

.register-btn {
    padding: 12px 24px;
    border-radius: 14px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
    text-decoration: none;
}

.register-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 15px -3px rgba(30, 41, 59, 0.3);
}

.user-pill {
    padding: 6px 6px 6px 16px;
    border-radius: 50px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.user-greeting {
    font-weight: 700;
    font-size: 14px;
}

.logout-btn.ant-btn-text {
    border-radius: 50%;
    width: 38px;
    height: 38px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
}

/* Mobile Specific Styles */
.mobile-only {
    display: none;
}

.hamburger-btn {
    background: transparent;
    border: none;
    font-size: 24px;
    cursor: pointer;
    display: flex;
    align-items: center;
    padding: 0;
}

/* Ant Design Drawer Overrides */
.mobile-drawer :deep(.ant-drawer-content-wrapper) {
    box-shadow: -10px 0 25px rgba(0,0,0,0.1);
}

.drawer-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 24px;
    border-bottom: 1px solid;
}

.close-drawer {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
}

.mobile-nav-content {
    display: flex;
    flex-direction: column;
    height: calc(100% - 70px);
}

.drawer-section {
    flex-grow: 1;
    padding: 20px 0;
}

.section-label {
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 0 24px 10px;
}

.mobile-drawer :deep(.ant-menu) {
    border-right: none;
}

.mobile-drawer :deep(.ant-menu-item),
.mobile-drawer :deep(.ant-menu-submenu-title) {
    font-size: 16px;
    font-weight: 600;
    padding-left: 24px !important;
    margin: 4px 0;
}

.mobile-drawer :deep(.ant-menu-item-selected) {
    background-color: v-bind('token.colorPrimary') !important;
    color: white !important;
    border-radius: 8px;
    margin: 4px 16px;
}

.mobile-drawer :deep(.ant-menu-item:hover),
.mobile-drawer :deep(.ant-menu-submenu-title:hover) {
    color: v-bind('token.colorPrimary');
    background-color: v-bind('token.colorFillSecondary');
}

.drawer-footer {
    padding: 20px 24px;
    border-top: 1px solid;
    margin-top: auto;
}

.utility-row {
    display: flex;
    justify-content: space-around;
    align-items: center;
    margin-bottom: 20px;
}

.mobile-auth {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.mobile-auth .ant-btn {
    height: 44px;
    font-weight: 600;
    border-radius: 8px;
}

/* Media Queries for Responsiveness */
@media (max-width: 1024px) {
    .desktop-only {
        display: none;
    }
    .mobile-only {
        display: block;
    }
    .header-container {
        padding: 0 24px;
    }
    .glass-header {
        height: 70px;
    }
    .glass-header.scrolled {
        height: 70px;
    }
    .nav-logo {
        height: 40px;
    }
    .glass-header.scrolled .nav-logo {
        height: 40px;
    }
    .main-title {
        font-size: 16px;
    }
    .sub-title {
        font-size: 10px;
    }
}
</style>
