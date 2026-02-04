<template>
    <a-layout-header class="app-header" :class="{ 'mobile-mode': isMobile, 'desktop-mode': !isMobile }"
        :style="headerStyle">
        <a-flex :gap="isMobile ? 12 : 16" align="center" justify="space-between" class="header-container">
            <!-- Left side: Menu button -->
            <a-button type="text" class="menu-btn" @click="isMobile ? toggleDrawer() : sidebar()">
                <MenuUnfoldOutlined :rotate="isMobile ? 0 : collapsed ? 180 : 0" />
            </a-button>

            <!-- Center: Logo or Title -->
            <div class="center-part">
                <!-- <img v-if="!isMobile" src="https://sandbox.payway.com.kh/images/pw-logo-header.svg" alt="PayWay"
                    class="header-logo" />
                <span v-else class="header-title">
                    {{ headerTitle || 'PayWay' }}
                </span> -->
            </div>

            <!-- Right side: Actions -->
            <a-space :size="[8, 8]" wrap>
                
       <div v-if="!isMobile" class="switch-row">
  <Locale />
  <Theme />
</div>


                <NotificationBell />
                <Usermenu />
            </a-space>
        </a-flex>
    </a-layout-header>
</template>
<style>
.switch-row {
  display: flex;
  align-items: center;
  gap: 12px;
}
</style>

<script setup>
    import { ref, computed } from 'vue'
    import { MenuUnfoldOutlined } from '@ant-design/icons-vue'
    import { theme } from 'ant-design-vue'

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
        // Optional: for desktop sidebar collapse state
        collapsed: {
            type: Boolean,
            default: false
        }
    })

    const emit = defineEmits(['toggle-drawer', 'sidebar'])

    // Replace with your real theme state later
    const isDarkMode = ref(false)

    const headerStyle = computed(() => {
        const isDark = isDarkMode.value

        return {
            background: `linear-gradient(
        135deg,
        ${token.value.colorPrimary}cc,
        ${token.value.colorPrimaryHover || token.value.colorPrimary}99
    )`,

    
            WebkitBackdropFilter: 'blur(16px) saturate(180%)',
            borderBottom: `1px solid ${token.value.colorBorderSecondary || 'rgba(255,255,255,0.14)'}`,
            color: token.value.colorText,
            padding: '0 16px',
            height: '56px',
            transition: 'background 0.4s ease'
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
    }

    /* Common container */
    .header-container {
        height: 100%;
        width: 100%;
        max-width: 1600px;
        margin: 0 auto;
    }

    /* Menu button */
    .menu-btn {
        font-size: 22px;
        color: inherit;
        padding: 4px 8px;
        border-radius: 8px;
        min-width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .menu-btn:hover {
        background: rgba(255, 255, 255, 0.1);
    }

    /* Center area */
    .center-part {
        flex: 1;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .header-logo {
        height: 34px;
        object-fit: contain;
    }

    .header-title {
        font-size: 18px;
        font-weight: 600;
        color: inherit;
    }

    /* Mobile specific */
    .mobile-mode .center-part {
        justify-content: flex-start;
    }

    .mobile-mode .header-title {
        margin-left: 12px;
    }

    /* Desktop specific */
    .desktop-mode .menu-btn {
        margin-right: 8px;
    }

    /* Hover fine-tuning for dark mode */
    :deep(.dark-mode) .menu-btn:hover {
        background: rgba(255, 255, 255, 0.08);
    }
</style>