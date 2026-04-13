<template>
    <div class="position-fixed bottom-0 start-50 translate-middle-x w-100  " 
         :style="{ maxWidth: '450px', zIndex: 1050 }">
        

        <nav class="d-flex justify-content-between align-items-center px-2  " 
             :style="{
                 backgroundColor: isDarkMode ? 'rgba(30, 41, 59, 0.8)' : 'rgba(255, 255, 255, 0.9)',
                 backdropFilter: 'blur(10px)',
             }">
             

             
            <Link href="/shop" class="nav-item" :class="{ 'active': $page.url === '/' }">
                <div class="icon-container">
                    <div class="icon-bg" :style="{ backgroundColor: token.colorPrimary }"></div>
                    <svg viewBox="0 0 24 24" class="nav-icon">
                        <path d="M12 5.69L17 10.19V18H15V12H9V18H7V10.19L12 5.69ZM12 3L2 12H5V20H11V14H13V20H19V12H22L12 3Z" />
                    </svg>
                </div>
                <span class="nav-label" :style="{ color: $page.url === '/' ? token.colorPrimary : '#94a3b8' }">{{ t('home') }}</span>
            </Link>

            <Link href="/ecommerce/profile" class="nav-item" :class="{ 'active': $page.url.startsWith('/profile') }">
                <div class="icon-container">
                    <div class="icon-bg" :style="{ backgroundColor: token.colorPrimary }"></div>
                    <svg viewBox="0 0 24 24" class="nav-icon">
                        <path d="M12 12C14.21 12 16 10.21 16 8S14.21 4 12 4S8 5.79 8 8S9.79 12 12 12ZM12 14C9.33 14 4 15.33 4 18V20H20V18C20 15.33 14.67 14 12 14Z" />
                    </svg>
                </div>
                <span class="nav-label" :style="{ color: $page.url.startsWith('/profile') ? token.colorPrimary : '#94a3b8' }">{{ t('profile_label') }}</span>
            </Link>

        </nav>
    </div>
</template>

<script setup>
import { theme } from 'ant-design-vue'
import { Link } from '@inertiajs/vue3'
import { useI18n } from 'vue-i18n'
import { isDarkMode } from '@/theme/store/theme'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()
</script>

<style scoped>
.nav-item {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    cursor: pointer;
    position: relative;
    -webkit-tap-highlight-color: transparent;
}

/* CONTAINER FOR ICON & BG */
.icon-container {
    position: relative;
    width: 48px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* THE COLORED PILL BACKGROUND */
.icon-bg {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    border-radius: 16px;
    opacity: 0;
    transform: scale(0.5);
    transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
}

/* THE ICON SVG */
.nav-icon {
    width: 22px;
    height: 22px;
    fill: #94a3b8; /* Default Gray */
    z-index: 2;
    transition: fill 0.3s ease;
}

.nav-label {
    font-size: 0.65rem;
}

/* --- ACTIVE STATE ANIMATIONS --- */

/* 1. Show the background bubble with a bounce */
.nav-item.active .icon-bg {
    opacity: 1;
    transform: scale(1);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

/* 2. Change icon color to white */
.nav-item.active .nav-icon {
    fill: #ffffff;
    animation: bounceIcon 0.4s ease forwards;
}

/* 3. Bold the text */
.nav-item.active .nav-label {
    font-weight: 600;
}

/* Keyframe for subtle icon pop */
@keyframes bounceIcon {
    0% { transform: scale(1); }
    50% { transform: scale(1.15); }
    100% { transform: scale(1); }
}
</style>