<template>
    <a-layout-header 
        class="app-header" 
        :class="{ 'mobile-mode': isMobile, 'desktop-mode': !isMobile, 'dark-mode': isDarkMode }"
        :style="headerStyle"
    >
        <div class="header-container">
            <!-- Left side: Menu button -->
            <div class="left-section">



                <a-button type="text"  v-if="isMobile" class="menu-btn" @click="isMobile ? toggleDrawer() : sidebar()">
                    <template #icon>
                        <MenuUnfoldOutlined :rotate="isMobile ? 0 : collapsed ? 180 : 0" />
                    </template>
                </a-button>

                
                <!-- Center: Logo or Title (Mobile) -->
                <div v-if="isMobile" class="title-section">
                    <span class="header-title">{{ headerTitle || 'PayWay' }}</span>
                </div>

            </div>

            <!-- Center: Logo (Desktop) -->
            <div v-if="!isMobile" class="center-section">
            <!-- <img src="/assets/images/logo/ប្រព័ន្ធគ្រប់គ្រងសាលា.png"
            alt="Logo"
            class="header-logo" /> -->
                    </div>

            <!-- Right side: Actions -->
            <div class="right-section">
                <a-space :size="12" align="center">
                    <div class="action-items" v-if="!isMobile">
                        <Locale />
                        <Theme />
                    </div>

                    <div class="divider" v-if="!isMobile"></div>

                    <a-space :size="16">
                        <NotificationBell />
                        <Usermenu />
                    </a-space>
                </a-space>
            </div>
        </div>
    </a-layout-header>
</template>

<script setup>
    import { computed } from 'vue'
    import { MenuUnfoldOutlined } from '@ant-design/icons-vue'
    import { theme } from 'ant-design-vue'
    import { isDarkMode } from '../theme/store/theme'

    import NotificationBell from '@/Pages/Notification/NotificationBell.vue'
    import Usermenu from './user_menu.vue'
    import Locale from './Locale.vue'
    import Theme from './Theme.vue'

    const { useToken } = theme
    const { token } = useToken()

    const props = defineProps({
        isMobile: Boolean,
        headerTitle: {
            type: String,
            default: ''
        },
        collapsed: {
            type: Boolean,
            default: false
        }
    })

    const emit = defineEmits(['toggle-drawer', 'sidebar'])

    const headerStyle = computed(() => {
        const isDark = isDarkMode.value

        return {
            backgroundColor: isDark ? 'rgba(21, 25, 30, 0.75)' : 'rgba(255, 255, 255, 0.8)',
            backdropFilter: 'blur(12px) saturate(180%)',
            WebkitBackdropFilter: 'blur(12px) saturate(180%)',
            borderBottom: `1px solid ${isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(0, 0, 0, 0.06)'}`,
            color: token.value.colorText,
            padding: isDark ? '0 20px' : '0 16px',
            height: '64px',
            transition: 'all 0.3s ease'
        }
    })

    function toggleDrawer() {
        emit('toggle-drawer')
    }

    function sidebar() {
        emit('sidebar')
    }
</script>

<style scoped>
    .app-header {
        position: sticky;
        top: 0;
        z-index: 1000;
        width: 100%;
        line-height: normal;
        display: flex;
        align-items: center;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);
    }

    .header-container {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        max-width: 1920px;
        margin: 0 auto;
        height: 100%;
    }

    /* Sections */
    .left-section {
        display: flex;
        align-items: center;
        gap: 12px;
        flex: 1;
    }

    .center-section {
        flex: 1;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .right-section {
        flex: 1;
        display: flex;
        justify-content: flex-end;
        align-items: center;
    }

    /* Menu button */
    .menu-btn {
        font-size: 20px;
        color: inherit;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        transition: all 0.2s;
        background: transparent;
    }

    .menu-btn:hover {
        background: rgba(0, 0, 0, 0.04);
        transform: scale(1.05);
    }

    .dark-mode .menu-btn:hover {
        background: rgba(255, 255, 255, 0.08);
    }

    /* Logo & Title */
    .header-logo {
        height: 50px;
        object-fit: contain;
        transition: transform 0.3s ease;
    }

    .header-logo:hover {
        transform: scale(1.05);
    }

    .header-title {
        font-size: 18px;
        font-weight: 700;
        letter-spacing: -0.5px;
        color: var(--ant-primary-color);
        background: linear-gradient(135deg, #2563eb, #3b82f6);
        background-clip: text;
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    /* Action Items */
    .action-items {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .divider {
        width: 1px;
        height: 24px;
        background: rgba(0, 0, 0, 0.06);
        margin: 0 8px;
    }

    .dark-mode .divider {
        background: rgba(255, 255, 255, 0.1);
    }

    /* Mobile specific adjustments */
    @media (max-width: 768px) {
        .left-section {
            flex: 2;
        }
        .right-section {
            flex: 1;
        }
    }
</style>
