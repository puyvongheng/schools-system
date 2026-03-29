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
                        <h1 class="main-title" :style="{ color: token.colorTextHeading }">{{ $t('nmu') }}</h1>
                        <span class="sub-title" :style="{ color: token.colorTextDescription }">National Meanchey University</span>
                    </div>
                    <div class="logo-text-short mobile-only">
                        <h1 class="main-title" :style="{ color: token.colorTextHeading }">NMU</h1>
                    </div>
                </Link>
            </div>

            <!-- 🔹 Center: Primary Navigation -->
            <div class="header-center desktop-nav">
                <nav class="nav-links-wrapper" :style="navWrapperStyle">
                    <Link href="/" class="nav-item-link" :class="{ 'active': $page.url === '/' }" :style="navLinkStyle('/')">
                        {{ $t('home') }}
                    </Link>

                    <a-dropdown :trigger="['hover']" placement="bottom" :mouseEnterDelay="0.1" :mouseLeaveDelay="0.2">
                        <a class="nav-item-link dropdown-trigger" @click.prevent
                           :class="{ 'active': $page.url.startsWith('/majors') || $page.url.startsWith('/teachers') }"
                           :style="navLinkStyle(['/majors', '/teachers'])">
                            {{ $t('menu.academic_programs') }}
                            <DownOutlined class="arrow-icon" />
                        </a>
                        <template #overlay>
                            <div class="dropdown-card" :style="{ background: token.colorBgElevated }">
                                <a-menu class="modern-dropdown-menu">
                                    <a-menu-item key="majors">
                                        <Link href="/majors-explorer" class="dropdown-item-link">
                                            <div class="item-icon blue"><ReadOutlined /></div>
                                            <div class="item-content">
                                                <span class="item-label" :style="{ color: token.colorTextHeading }">{{ $t('menu.academic_majors') }}</span>
                                                <span class="item-desc" :style="{ color: token.colorTextDescription }">Academic Majors & Programs</span>
                                            </div>
                                        </Link>
                                    </a-menu-item>
                                    <a-menu-item key="teachers">
                                        <Link href="/teachers-explorer" class="dropdown-item-link">
                                            <div class="item-icon purple"><TeamOutlined /></div>
                                            <div class="item-content">
                                                <span class="item-label" :style="{ color: token.colorTextHeading }">{{ $t('menu.faculty_leadership') }}</span>
                                                <span class="item-desc" :style="{ color: token.colorTextDescription }">Faculty & Leadership Team</span>
                                            </div>
                                        </Link>
                                    </a-menu-item>
                                </a-menu>
                            </div>
                        </template>
                    </a-dropdown>

                    <Link href="/news" class="nav-item-link" :class="{ 'active': $page.url.startsWith('/news') }" :style="navLinkStyle('/news')">
                        {{ $t('menu.news') }}
                    </Link>
                    <Link href="/services" class="nav-item-link" :class="{ 'active': $page.url === '/services' }" :style="navLinkStyle('/services')">
                        {{ $t('menu.services') }}
                    </Link>
                    <Link href="/about" class="nav-item-link" :class="{ 'active': $page.url === '/about' }" :style="navLinkStyle('/about')">
                        {{ $t('menu.about_us') }}
                    </Link>
                    <Link href="/contact" class="nav-item-link" :class="{ 'active': $page.url === '/contact' }" :style="navLinkStyle('/contact')">
                        {{ $t('contact') }}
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
                    <Link href="/login" class="login-btn" :style="{ color: token.colorTextSecondary }">{{ $t('login_account') }}</Link>
                    <Link href="/public-register" class="signup-btn" :style="signupBtnStyle">
                        <span>{{ $t('register_study') }}</span>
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
                                        <span>{{ $t('dashboard') }}</span>
                                    </Link>
                                </a-menu-item>
                                <a-menu-divider />
                                <a-menu-item key="logout" @click="logout" danger>
                                    <div class="user-link">
                                        <LogoutOutlined />
                                        <span>{{ $t('sign_out') }}</span>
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

        <!-- ══════════════════════════════════════
             📱 Mobile Navigation Drawer
        ══════════════════════════════════════ -->
        <a-drawer
            placement="right"
            :open="showDrawer"
            @close="showDrawer = false"
            width="88%"
            class="premium-drawer"
            :header-style="{ display: 'none' }"
            :body-style="{ padding: 0 }"
        >
            <div class="drawer-layout" :style="{ background: token.colorBgLayout }">

                <!-- ── Header ── -->
                <div class="drawer-header" :style="{ background: token.colorBgContainer, borderBottomColor: token.colorBorderSecondary }">
                    <div class="drawer-header-brand">
                        <div class="drawer-logo-ring">
                            <img src="/img/logo/logo.png" alt="Logo" width="36" />
                        </div>
                        <div class="drawer-brand-text">
                            <span class="drawer-brand-km" :style="{ color: token.colorTextHeading }">{{ $t('nmu') }}</span>
                            <span class="drawer-brand-en" :style="{ color: token.colorTextDescription }">National Meanchey University</span>
                        </div>
                    </div>
                    <a-button type="text" @click="showDrawer = false" class="drawer-close-btn">
                        <CloseOutlined :style="{ fontSize: '18px', color: token.colorTextDescription }" />
                    </a-button>
                </div>

                <!-- ── User Banner (authenticated only) ── -->
                <div v-if="!isGuest" class="drawer-user-banner" :style="{ background: token.colorPrimary + '15', borderBottomColor: token.colorBorderSecondary }">
                    <div class="drawer-user-avatar" :style="{ background: token.colorPrimary }">
                        {{ $page.props.auth.user.name.charAt(0).toUpperCase() }}
                    </div>
                    <div class="drawer-user-info">
                        <span class="drawer-user-name" :style="{ color: token.colorTextHeading }">{{ $page.props.auth.user.name }}</span>
                        <span class="drawer-user-email" :style="{ color: token.colorTextDescription }">{{ $page.props.auth.user.email }}</span>
                    </div>
                    <div class="drawer-user-badge" :style="{ background: token.colorPrimary + '20', color: token.colorPrimary }">
                        Active
                    </div>
                </div>

                <!-- ── Nav Body ── -->
                <div class="drawer-body">
                    <p class="drawer-section-label" :style="{ color: token.colorTextDescription }">{{ $t('menu.explore_programs') }}</p>

                    <nav class="drawer-nav">
                        <!-- Home -->
                        <Link href="/" @click="showDrawer = false"
                            class="drawer-nav-item"
                            :style="$page.url === '/' ? activeNavStyle : inactiveNavStyle"
                            style="--i:0">
                            <span class="drawer-nav-icon"
                                :style="$page.url === '/' ? { background: token.colorPrimary, color: '#fff' } : { background: token.colorFillSecondary, color: token.colorTextSecondary }">
                                <HomeOutlined />
                            </span>
                            <span class="drawer-nav-label" :style="{ color: $page.url === '/' ? token.colorPrimary : token.colorTextHeading }">{{ $t('home') }}</span>
                            <span v-if="$page.url === '/'" class="drawer-nav-arrow" :style="{ color: token.colorPrimary }">›</span>
                        </Link>

                        <!-- Academics Group -->
                        <div class="drawer-nav-group" style="--i:1">
                            <div class="drawer-nav-group-title" :style="{ color: token.colorTextDescription }">
                                <ReadOutlined style="font-size:11px" />
                                <span>{{ $t('menu.academic_programs') }}</span>
                            </div>
                            <Link href="/majors-explorer" @click="showDrawer = false"
                                class="drawer-nav-item drawer-nav-sub"
                                :style="$page.url.startsWith('/majors') ? activeNavStyle : inactiveNavStyle">
                                <span class="drawer-nav-icon sub-icon"
                                    :style="$page.url.startsWith('/majors') ? { background: '#0284c7', color: '#fff' } : { background: '#e0f2fe', color: '#0284c7' }">
                                    <ReadOutlined />
                                </span>
                                <div class="drawer-nav-meta">
                                    <span class="drawer-nav-label" :style="{ color: $page.url.startsWith('/majors') ? token.colorPrimary : token.colorTextHeading }">{{ $t('menu.academic_majors') }}</span>
                                    <span class="drawer-nav-hint" :style="{ color: token.colorTextDescription }">Academic Majors</span>
                                </div>
                            </Link>
                            <Link href="/teachers-explorer" @click="showDrawer = false"
                                class="drawer-nav-item drawer-nav-sub"
                                :style="$page.url.startsWith('/teachers') ? activeNavStyle : inactiveNavStyle">
                                <span class="drawer-nav-icon sub-icon"
                                    :style="$page.url.startsWith('/teachers') ? { background: '#9333ea', color: '#fff' } : { background: '#f3e8ff', color: '#9333ea' }">
                                    <TeamOutlined />
                                </span>
                                <div class="drawer-nav-meta">
                                    <span class="drawer-nav-label" :style="{ color: $page.url.startsWith('/teachers') ? token.colorPrimary : token.colorTextHeading }">{{ $t('menu.faculty_leadership') }}</span>
                                    <span class="drawer-nav-hint" :style="{ color: token.colorTextDescription }">Faculty & Leadership</span>
                                </div>
                            </Link>
                        </div>

                        <!-- News -->
                        <Link href="/news" @click="showDrawer = false"
                            class="drawer-nav-item"
                            :style="$page.url.startsWith('/news') ? activeNavStyle : inactiveNavStyle"
                            style="--i:2">
                            <span class="drawer-nav-icon"
                                :style="$page.url.startsWith('/news') ? { background: token.colorPrimary, color: '#fff' } : { background: token.colorFillSecondary, color: token.colorTextSecondary }">
                                <NotificationOutlined />
                            </span>
                            <span class="drawer-nav-label" :style="{ color: $page.url.startsWith('/news') ? token.colorPrimary : token.colorTextHeading }">{{ $t('menu.news') }}</span>
                            <span v-if="$page.url.startsWith('/news')" class="drawer-nav-arrow" :style="{ color: token.colorPrimary }">›</span>
                        </Link>

                        <!-- Services -->
                        <Link href="/services" @click="showDrawer = false"
                            class="drawer-nav-item"
                            :style="$page.url === '/services' ? activeNavStyle : inactiveNavStyle"
                            style="--i:3">
                            <span class="drawer-nav-icon"
                                :style="$page.url === '/services' ? { background: token.colorPrimary, color: '#fff' } : { background: token.colorFillSecondary, color: token.colorTextSecondary }">
                                <AppstoreOutlined />
                            </span>
                            <span class="drawer-nav-label" :style="{ color: $page.url === '/services' ? token.colorPrimary : token.colorTextHeading }">{{ $t('menu.services') }}</span>
                            <span v-if="$page.url === '/services'" class="drawer-nav-arrow" :style="{ color: token.colorPrimary }">›</span>
                        </Link>

                        <!-- About -->
                        <Link href="/about" @click="showDrawer = false"
                            class="drawer-nav-item"
                            :style="$page.url === '/about' ? activeNavStyle : inactiveNavStyle"
                            style="--i:4">
                            <span class="drawer-nav-icon"
                                :style="$page.url === '/about' ? { background: token.colorPrimary, color: '#fff' } : { background: token.colorFillSecondary, color: token.colorTextSecondary }">
                                <InfoCircleOutlined />
                            </span>
                            <span class="drawer-nav-label" :style="{ color: $page.url === '/about' ? token.colorPrimary : token.colorTextHeading }">{{ $t('menu.about_us') }}</span>
                            <span v-if="$page.url === '/about'" class="drawer-nav-arrow" :style="{ color: token.colorPrimary }">›</span>
                        </Link>

                        <!-- Contact -->
                        <Link href="/contact" @click="showDrawer = false"
                            class="drawer-nav-item"
                            :style="$page.url === '/contact' ? activeNavStyle : inactiveNavStyle"
                            style="--i:5">
                            <span class="drawer-nav-icon"
                                :style="$page.url === '/contact' ? { background: token.colorPrimary, color: '#fff' } : { background: token.colorFillSecondary, color: token.colorTextSecondary }">
                                <PhoneOutlined />
                            </span>
                            <span class="drawer-nav-label" :style="{ color: $page.url === '/contact' ? token.colorPrimary : token.colorTextHeading }">{{ $t('contact') }}</span>
                            <span v-if="$page.url === '/contact'" class="drawer-nav-arrow" :style="{ color: token.colorPrimary }">›</span>
                        </Link>
                    </nav>
                </div>

                <!-- ── Footer ── -->
                <div class="drawer-footer" :style="{ background: token.colorBgContainer, borderTopColor: token.colorBorderSecondary }">
                    <div class="drawer-footer-utils">
                        <Theme />
                        <Locale />
                    </div>

                    <div v-if="isGuest" class="drawer-footer-auth">
                        <Link href="/login" style="flex:1" @click="showDrawer = false">
                            <a-button block size="large" class="drawer-auth-btn"
                                :style="{ borderColor: token.colorBorderSecondary, color: token.colorTextHeading }">
                                {{ $t('login_account') }}
                            </a-button>
                        </Link>
                        <Link href="/public-register" style="flex:1" @click="showDrawer = false">
                            <a-button type="primary" block size="large" class="drawer-auth-btn">
                                {{ $t('register_study') }}
                            </a-button>
                        </Link>
                    </div>

                    <div v-else class="drawer-footer-auth">
                        <Link href="/" style="flex:1" @click="showDrawer = false">
                            <a-button block size="large" class="drawer-auth-btn"
                                :style="{ borderColor: token.colorBorderSecondary, color: token.colorTextHeading }">
                                <DashboardOutlined /> {{ $t('dashboard') }}
                            </a-button>
                        </Link>
                        <a-button style="flex:1" block danger size="large" class="drawer-auth-btn" @click="logout">
                            <LogoutOutlined /> {{ $t('sign_out') }}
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
import { theme, message } from 'ant-design-vue';
import { isDarkMode } from '@/theme/store/theme';
import axios from 'axios';

const { useToken } = theme;
const { token } = useToken();

const page = usePage();
const isGuest = computed(() => !page.props.auth?.user);

const showDrawer = ref(false);
const isScrolled = ref(false);

// ── Scroll handler ──────────────────────────────
const handleScroll = () => {
    isScrolled.value = window.scrollY > 40;
};

onMounted(() => window.addEventListener('scroll', handleScroll, { passive: true }));
onUnmounted(() => window.removeEventListener('scroll', handleScroll));

// ── Header style ────────────────────────────────
const headerContainerStyle = computed(() => {
    if (isScrolled.value) {
        return {
            height: '74px',
            background: isDarkMode.value ? 'rgba(15, 23, 42, 0.85)' : 'rgba(255, 255, 255, 0.9)',
            backdropFilter: 'blur(16px) saturate(180%)',
            borderBottom: `1px solid ${token.value.colorBorderSecondary}`,
            boxShadow: isDarkMode.value
                ? '0 8px 32px 0 rgba(0,0,0,0.3)'
                : '0 8px 32px 0 rgba(31,38,135,0.07)'
        };
    }
    return { height: '90px', borderBottom: '1px solid transparent' };
});

const navWrapperStyle = computed(() => ({
    background: isScrolled.value
        ? (isDarkMode.value ? 'rgba(30,41,59,0.4)' : 'rgba(241,245,249,0.6)')
        : (isDarkMode.value ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.03)'),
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
    return { color: token.value.colorTextSecondary };
};

const signupBtnStyle = computed(() => ({
    background: token.value.colorTextHeading,
    color: token.value.colorBgContainer,
    boxShadow: `0 4px 12px ${token.value.colorTextHeading}30`
}));

// ── Drawer nav styles ────────────────────────────
const activeNavStyle = computed(() => ({
    background: token.value.colorPrimary + '12',
    borderLeftColor: token.value.colorPrimary,
}));

const inactiveNavStyle = computed(() => ({
    background: 'transparent',
    borderLeftColor: 'transparent',
}));

// ── Auth ─────────────────────────────────────────
const logout = async () => {
    try {
        await axios.post(route('logout'));
        message.success('Logged out successfully');
        window.location.href = '/';
    } catch (error) {
        console.error(error);
    }
};
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&display=swap');

/* ══════════════════════════════════════════
   NAVBAR BASE
══════════════════════════════════════════ */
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

/* ══ Logo ══ */
.header-left { flex-shrink: 0; }

.logo-wrapper {
    display: flex;
    align-items: center;
    gap: 14px;
    text-decoration: none;
    transition: transform 0.3s ease;
}
.logo-wrapper:hover { transform: scale(1.02); }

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
.nav-header.scrolled .logo-circle { width: 42px; height: 42px; }
.nav-logo { height: 80%; object-fit: contain; }

.logo-text { display: flex; flex-direction: column; }
.main-title { font-size: 18px; font-weight: 700; line-height: 1.2; margin: 0; }
.sub-title { font-size: 11px; font-weight: 500; letter-spacing: 0.5px; text-transform: uppercase; }

/* ══ Center Nav ══ */
.header-center { flex-grow: 1; display: flex; justify-content: center; }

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
.nav-item-link.active:hover { color: #ffffff; }

.dropdown-trigger .arrow-icon { font-size: 10px; transition: transform 0.2s ease; }
.ant-dropdown-open .dropdown-trigger .arrow-icon { transform: rotate(180deg); }

/* ══ Dropdown ══ */
.dropdown-card {
    padding: 12px;
    border-radius: 20px;
    min-width: 280px;
    box-shadow: 0 20px 40px -10px rgba(0,0,0,0.12);
    border: 1px solid v-bind('token.colorBorderSecondary');
    margin-top: 10px;
}
.modern-dropdown-menu { border: none !important; background: transparent !important; }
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
.item-icon.blue  { background: #e0f2fe; color: #0284c7; }
.item-icon.purple{ background: #f3e8ff; color: #9333ea; }
.item-content { display: flex; flex-direction: column; }
.item-label { font-weight: 700; font-size: 15px; line-height: 1.2; }
.item-desc  { font-size: 12px; opacity: 0.8; }

/* ══ Right: Utility & Auth ══ */
.header-right  { display: flex; align-items: center; gap: 20px; flex-shrink: 0; }
.utility-actions { display: flex; gap: 8px; }
.auth-actions  { display: flex; align-items: center; gap: 20px; }

.login-btn {
    font-weight: 700;
    text-decoration: none;
    transition: color 0.2s ease;
    font-size: 15px;
}
.login-btn:hover { color: v-bind('token.colorPrimary') !important; }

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
.signup-btn:hover  { transform: translateY(-3px) scale(1.02); box-shadow: 0 12px 20px -5px rgba(0,0,0,0.2); }
.signup-btn:active { transform: translateY(-1px); }

/* ══ User Pill ══ */
.user-profile-pill {
    padding: 6px 6px 6px 18px;
    border-radius: 40px;
    display: flex;
    align-items: center;
    gap: 12px;
    cursor: pointer;
    transition: all 0.3s ease;
}
.user-profile-pill:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
.user-name   { font-weight: 700; font-size: 14px; }
.user-avatar {
    width: 36px; height: 36px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    color: white; font-weight: 800; font-size: 18px;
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
.info-name  { font-weight: 700; font-size: 16px; }
.info-email { font-size: 12px; word-break: break-all; }
.user-link  {
    display: flex; align-items: center; gap: 10px;
    padding: 8px 12px; font-weight: 600;
    text-decoration: none; color: inherit; width: 100%;
}

/* ══ Mobile Toggle ══ */
.menu-btn {
    height: 48px !important;
    width: 48px !important;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px !important;
}

/* ══════════════════════════════════════════
   DRAWER
══════════════════════════════════════════ */
.drawer-layout {
    display: flex;
    flex-direction: column;
    height: 100%;
    overflow: hidden;
}

/* ── Drawer Header ── */
.drawer-header {
    padding: 14px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid;
    flex-shrink: 0;
}
.drawer-header-brand { display: flex; align-items: center; gap: 12px; }
.drawer-logo-ring {
    width: 48px; height: 48px;
    border-radius: 14px;
    background: white;
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    flex-shrink: 0;
}
.drawer-brand-text { display: flex; flex-direction: column; }
.drawer-brand-km   { font-size: 13px; font-weight: 700; line-height: 1.3; }
.drawer-brand-en   { font-size: 10px; font-weight: 500; letter-spacing: 0.4px; text-transform: uppercase; }
.drawer-close-btn  {
    width: 40px !important; height: 40px !important;
    border-radius: 12px !important;
    display: flex; align-items: center; justify-content: center;
}

/* ── User Banner ── */
.drawer-user-banner {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 20px;
    border-bottom: 1px solid;
    flex-shrink: 0;
}
.drawer-user-avatar {
    width: 44px; height: 44px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    color: white; font-weight: 800; font-size: 18px;
    flex-shrink: 0;
}
.drawer-user-info  { flex: 1; display: flex; flex-direction: column; min-width: 0; }
.drawer-user-name  { font-weight: 700; font-size: 15px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.drawer-user-email { font-size: 11px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.drawer-user-badge {
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 11px; font-weight: 700;
    flex-shrink: 0;
}

/* ── Drawer Body ── */
.drawer-body { flex: 1; overflow-y: auto; padding: 20px 16px; }

.drawer-section-label {
    font-size: 11px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 1.2px;
    margin: 0 4px 14px;
}

.drawer-nav { display: flex; flex-direction: column; gap: 4px; }

.drawer-nav-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 13px 16px;
    border-radius: 14px;
    text-decoration: none;
    transition: all 0.22s ease;
    border-left: 3px solid transparent;
    animation: drawerItemIn 0.35s ease both;
    animation-delay: calc(var(--i, 0) * 55ms);
}
.drawer-nav-item:hover { opacity: 0.85; }

@keyframes drawerItemIn {
    from { opacity: 0; transform: translateX(18px); }
    to   { opacity: 1; transform: translateX(0); }
}

.drawer-nav-icon {
    width: 38px; height: 38px;
    border-radius: 11px;
    display: flex; align-items: center; justify-content: center;
    font-size: 17px;
    flex-shrink: 0;
    transition: all 0.2s ease;
}
.drawer-nav-icon.sub-icon {
    width: 34px; height: 34px;
    border-radius: 9px; font-size: 15px;
}
.drawer-nav-label { font-size: 16px; font-weight: 700; flex: 1; }
.drawer-nav-arrow { font-size: 20px; font-weight: 300; opacity: 0.6; }
.drawer-nav-meta  { display: flex; flex-direction: column; flex: 1; }
.drawer-nav-hint  { font-size: 11px; font-weight: 500; }

/* ── Nav Group ── */
.drawer-nav-group {
    margin: 6px 0;
    animation: drawerItemIn 0.35s ease both;
    animation-delay: calc(var(--i, 0) * 55ms);
}
.drawer-nav-group-title {
    font-size: 11px; font-weight: 700;
    text-transform: uppercase; letter-spacing: 0.8px;
    padding: 6px 16px 8px;
    display: flex; align-items: center; gap: 6px;
}
.drawer-nav-sub { margin-left: 8px; }

/* ── Drawer Footer ── */
.drawer-footer {
    padding: 16px 20px 28px;
    border-top: 1px solid;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.drawer-footer-utils {
    display: flex; align-items: center;
    justify-content: space-between;
    padding-bottom: 2px;
}
.drawer-footer-auth { display: flex; gap: 10px; }
.drawer-auth-btn { border-radius: 12px !important; font-weight: 700 !important; }

/* ══════════════════════════════════════════
   BREAKPOINTS
══════════════════════════════════════════ */
.mobile-only { display: none; }

@media (max-width: 1200px) {
    .header-container { padding: 0 24px; }
    .main-title { font-size: 16px; }
    .sub-title  { font-size: 10px; }
    .nav-item-link { padding: 10px 16px; }
}

@media (max-width: 1024px) {
    .desktop-nav { display: none !important; }
    .mobile-only { display: flex; }
    .nav-header  { height: 74px !important; }
    .header-container { height: 74px; }
    .logo-circle { width: 44px; height: 44px; }
}
</style>