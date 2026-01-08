<template>
    <a-layout-header :class="['app-header', isMobile ? 'mobile-mode' : 'desktop-mode']" :style="headerStyle">

        <!-- =========================== -->
        <!-- 📱 MOBILE VIEW              -->
        <!-- =========================== -->
        <div v-if="isMobile" class="mobile-wrapper">
            <!-- Left: Toggle & Back -->

            <div class="mobile-left">
                <a-button type="text" class="icon-btn" @click="toggleDrawer">
                    <MenuUnfoldOutlined />
                </a-button>
                <goBack v-if="headerTitle" />
            </div>

            <!-- Center: Title -->
            <div class="mobile-center" >
                <span class="header-title">{{ headerTitle }}</span>
            </div>

            <!-- Right: Notifications (Optional for mobile) -->
            <div class="mobile-right">
                <NotificationBell/>

                <Usermenu/>

            </div>
        </div>

        <!-- =========================== -->
        <!-- 💻 DESKTOP VIEW             -->
        <!-- =========================== -->
        <div v-else class="desktop-wrapper">
            <!-- Left: Back Button & Title -->
            <div class="desktop-left">
                <goBack :headerTitle="headerTitle" v-if="headerTitle" />
            </div>

            <!-- Right: Controls -->
            <div class="desktop-right">
                <div class="action-group">
                    <!-- <Locale />
                    <Theme /> -->
                    <NotificationBell  />
                    <Usermenu />
                </div>
            </div>
        </div>

    </a-layout-header>
</template>

<script setup>
    import { computed } from 'vue'
    import { MenuUnfoldOutlined } from '@ant-design/icons-vue'
    import { theme } from 'ant-design-vue'

    // Components
    import NotificationBell from '@/Pages/Notification/NotificationBell.vue'
    import Locale from './Locale.vue'
    import Theme from './Theme.vue'
    import Usermenu from './user_menu.vue'
    import goBack from './goBack.vue'

    const { useToken } = theme
    const { token } = useToken()

    // Props
    const props = defineProps({
        isMobile: Boolean,
        headerTitle: {
            type: String,
            default: ''
        }
    })

    // Emit
    const emit = defineEmits(['toggle-drawer'])

    function toggleDrawer() {
        emit('toggle-drawer')
    }

    // Dynamic Style based on mode
    const headerStyle = computed(() => {
        if (props.isMobile) {
            // Mobile: Transparent background to let the CSS blur work
            return {
                padding: '10px 16px',
                height: 'auto',
                background: 'transparent',
                lineHeight: 'normal'
            }
        } else {
            // Desktop: Solid primary color (or white depending on preference)
            return {
                padding: '0 24px',
                height: '64px',
                backgroundColor: token.value.colorBgContainer, // Use container bg instead of primary for cleaner look
                boxShadow: '0 1px 4px rgba(0,0,0,0.05)',
                zIndex: 10
            }
        }
    })
</script>

<style scoped>

    /* =========================================
   GLOBAL HEADER RESET
   ========================================= */
    .app-header {
        transition: all 0.3s ease;
        width: 100%;
    }

    /* =========================================
   📱 MOBILE STYLES (Glassmorphism)
   ========================================= */
    .mobile-mode {
        position: sticky;
        top: 0;
        z-index: 100;
    }

    .mobile-wrapper {
        display: flex;
        align-items: center;
        justify-content: space-between;

        /* GLASS EFFECT */
        backdrop-filter: blur(20px) saturate(180%);
        -webkit-backdrop-filter: blur(20px) saturate(180%);

        border-radius: 16px;
        padding: 8px 12px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    /* Dark mode adjustment for glass */
    :deep([data-theme='dark']) .mobile-wrapper {
        background: rgba(0, 0, 0, 0.6);
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .mobile-left,
    .mobile-right {
        display: flex;
        align-items: center;
        flex: 0 0 40px;
        gap: 10px;
        /* Fixed width for balance */
    }

    .mobile-center {
        flex: 1;
        display: flex;
        justify-content: center;
    }

    .header-title {
        font-weight: 700;
        font-size: 16px;
        background: linear-gradient(90deg, #1890ff, #0050b3);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .icon-btn {
        font-size: 18px;
        padding: 4px;
        height: auto;
        color: #1890ff;
    }

    /* =========================================
   💻 DESKTOP STYLES (Clean & Professional)
   ========================================= */
    .desktop-wrapper {
        display: flex;
        align-items: center;
        justify-content: space-between;
        height: 100%;
        width: 100%;
    }

    .desktop-right {
        display: flex;
        align-items: center;
    }

    .action-group {
        display: flex;
        align-items: center;
        gap: 16px;
        /* Spacing between icons */
    }

    /* Hover effects for icons */
    .action-group>* {
        cursor: pointer;
        transition: transform 0.2s;
    }

    .action-group>*:hover {
        transform: translateY(-2px);
    }
</style>