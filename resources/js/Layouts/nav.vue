<template>
    <a-layout-header 
        class="app-header" 
        :class="{ 'dark-mode': isDarkMode }"
        :style="headerStyle"
    >
        <div class="header-container">
            <!-- Left side: Brand & Menu -->
            <div class="left-section">
                <a-button 
                    v-if="isMobile" 
                    type="text" 
                    class="premium-btn menu-btn" 
                    @click="$emit('toggle-drawer')"
                >
                    <template #icon><MenuOutlined /></template>
                </a-button>



                <Link href="/"  style="text-decoration: none;">
                <div class="brand-wrapper">
                    <h1 class="brand-logo">NMU</h1>
                    <div class="brand-dot"></div>
                </div>
            </Link>

                <div v-if="headerTitle && !isMobile" class="header-breadcrumb">
                    <div class="slash-divider">/</div>
                    <span class="page-title">{{ t(headerTitle) }}</span>
                </div>
            </div>

            <!-- Right side: Premium Actions -->
            <div class="right-section">
                <a-space :size="isMobile ? 12 : 24" align="center">
                    <div v-if="!isMobile" class="action-group">
                        <Locale class="action-item" />
                        <Theme class="action-item" />
                        <div class="premium-divider"></div>
                    </div>

                    <div class="user-actions">
                        <NotificationBell class="action-item" />
                        <Usermenu class="user-menu-trigger" />
                    </div>
                </a-space>
            </div>
        </div>
    </a-layout-header>
</template>

<script setup>
    import { computed } from 'vue'
    import { MenuOutlined } from '@ant-design/icons-vue'
    import { theme } from 'ant-design-vue'
    import { useI18n } from 'vue-i18n'
    import { isDarkMode } from '../theme/store/theme'
    import NotificationBell from '@/Pages/Notification/NotificationBell.vue'
    import Usermenu from './user_menu.vue'
    import Locale from './Locale.vue'
    import Theme from './Theme.vue'

    const { t } = useI18n()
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
    const headerStyle = computed(() => {
        const isDark = isDarkMode.value
        return {
            backgroundColor: isDark ? 'rgba(15, 18, 22, 0.65)' : 'rgba(255, 255, 255, 0.75)',
            backdropFilter: 'blur(20px) saturate(200%)',
            WebkitBackdropFilter: 'blur(20px) saturate(200%)',
            borderBottom: `1px solid ${isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(0, 0, 0, 0.04)'}`,
            color: token.value.colorText,
            padding: props.isMobile ? '0 16px' : '0 32px',
            height: '70px',
        }
    })
</script>

<style scoped>
    .app-header {
        position: sticky;
        top: 0;
        z-index: 1000;
        width: 100%;
        display: flex;
        align-items: center;
        padding: 0;
        box-shadow: 0 4px 30px rgba(0, 0, 0, 0.03);
    }




    .app-header::before {
        content: '';
        position: absolute;
        inset: 0;
        z-index: -1;
        opacity: 0.15;
        background-image: url('https://www.transparenttextures.com/patterns/escheresque.png');
        pointer-events: none;
    }

    .dark-mode.app-header::before {
        opacity: 0.2;
        filter: invert(1);
    }



    .dark-mode.app-header {
        box-shadow: 0 4px 30px rgba(0, 0, 0, 0.2);
    }

    .header-container {
        display: flex;
        align-items: center;
        justify-content: space-between;
        width: 100%;
        height: 100%;
    }

    /* Brand Section */
    .left-section {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .brand-wrapper {
        display: flex;
        align-items: baseline;
        gap: 2px;
        cursor: pointer;
        transition: transform 0.3s ease;
    }

    .brand-wrapper:hover {
        transform: translateY(-1px);
    }

    .brand-logo {
        margin: 0;
        font-size: 24px;
        font-weight: 800;
        letter-spacing: -1.5px;
        background: linear-gradient(135deg, #f6b724 0%, #cd7b00 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        font-family: 'Inter', sans-serif;
    }

    .brand-dot {
        width: 6px;
        height: 6px;
        background: #a855f7;
        border-radius: 50%;
        box-shadow: 0 0 10px rgba(168, 85, 247, 0.5);
    }

    .header-breadcrumb {
        display: flex;
        align-items: center;
        gap: 12px;
        opacity: 0.8;
    }

    .slash-divider {
        font-size: 18px;
        font-weight: 300;
        color: #64748b;
        transform: rotate(15deg);
    }

    .page-title {
        font-size: 15px;
        font-weight: 500;
        color: #64748b;
        letter-spacing: -0.2px;
    }

    .dark-mode .page-title {
        color: #94a3b8;
    }

    /* Actions Section */
    .right-section {
        display: flex;
        align-items: center;
    }

    .action-group {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .user-actions {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .action-item {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        cursor: pointer;
    }

    .action-item:hover {
        transform: translateY(-2px) scale(1.05);
    }

    .premium-divider {
        width: 1px;
        height: 24px;
        background: linear-gradient(to bottom, transparent, rgba(0,0,0,0.1), transparent);
        margin: 0 8px;
    }

    .dark-mode .premium-divider {
        background: linear-gradient(to bottom, transparent, rgba(255,255,255,0.1), transparent);
    }

    /* Buttons */
    .premium-btn {
        border-radius: 12px;
        background: rgba(0, 0, 0, 0.03);
        border: 1px solid rgba(0, 0, 0, 0.05);
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
    }

    .dark-mode .premium-btn {
        background: rgba(255, 255, 255, 0.05);
        border-color: rgba(255, 255, 255, 0.08);
    }

    .premium-btn:hover {
        background: rgba(99, 102, 241, 0.1);
        border-color: rgba(99, 102, 241, 0.2);
        color: #6366f1;
        transform: scale(1.05);
    }

    .user-menu-trigger {
        transition: transform 0.3s ease;
    }

    .user-menu-trigger:hover {
        transform: scale(1.02);
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
        .brand-logo {
            font-size: 20px;
        }
        .brand-dot {
            width: 4px;
            height: 4px;
        }
        .app-header {
            height: 60px !important;
        }
    }
</style>
