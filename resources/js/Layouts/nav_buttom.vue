<template>
    <div class="position-fixed bottom-0 start-50 translate-middle-x w-100 pb-3 px-3" 
         :style="{ maxWidth: '450px', zIndex: 1050 }">
        
        <nav class="d-flex justify-content-between align-items-center px-2 py-2 shadow-lg" 
             :style="{
                 backgroundColor: isDarkMode ? 'rgba(30, 41, 59, 0.8)' : 'rgba(255, 255, 255, 0.9)',
                 backdropFilter: 'blur(10px)',
                 borderRadius: '24px',
                 border: `1px solid ${token.colorBorderSecondary}`
             }">

            <Link href="/" class="nav-item" :class="{ 'active': $page.url === '/' }">
                <div class="icon-container">
                    <div class="icon-bg" :style="{ backgroundColor: token.colorPrimary }"></div>
                    <svg viewBox="0 0 24 24" class="nav-icon">
                        <path d="M12 5.69L17 10.19V18H15V12H9V18H7V10.19L12 5.69ZM12 3L2 12H5V20H11V14H13V20H19V12H22L12 3Z" />
                    </svg>
                </div>
                <span class="nav-label" :style="{ color: $page.url === '/' ? token.colorPrimary : '#94a3b8' }">Home</span>
            </Link>


              <Link href="/map-shop" class="nav-item" :class="{ 'active': $page.url === '/map-shop' }">
                <div class="icon-container">
                    <div class="icon-bg" :style="{ backgroundColor: token.colorPrimary }"></div>
                <svg viewBox="0 0 24 24" class="nav-icon">
                        <!-- Storefront Icon -->
                        <path d="M20 4H4v2h16V4zm1 10v-2l-1-5H4l-1 5v2h1v6h10v-6h4v6h2v-6h1zm-9 4H6v-4h6v4z" />
                    </svg>
                </div>
                <span class="nav-label" :style="{ color: $page.url === '/map-shop' ? token.colorPrimary : '#94a3b8' }">shop</span>
            </Link>

            
            <Link href="/map-tracking" class="nav-item" :class="{ 'active': $page.url === '/map-tracking' }">
                <div class="icon-container">
                    <div class="icon-bg" :style="{ backgroundColor: token.colorPrimary }"></div>
                    <svg viewBox="0 0 24 24" class="nav-icon">
                        <!-- Motorcycle/Delivery Icon -->
                        <path
                            d="M19.44 9.03L15.41 5H11v2h3.59l2 2H5c-2.8 0-5 2.2-5 5s2.2 5 5 5c2.46 0 4.51-1.78 4.9-4h5.2c.39 2.22 2.44 4 4.9 4 2.8 0 5-2.2 5-5s-2.2-5-5-5zm-14.44 8c-1.66 0-3-1.34-3-3s1.34-3 3-3 3 1.34 3 3-1.34 3-3 3zm15 0c-1.66 0-3-1.34-3-3s1.34-3 3-3 3 1.34 3 3-1.34 3-3 3z" />
                    </svg>
                </div>
                <span class="nav-label"
                    :style="{ color: $page.url === '/map-tracking' ? token.colorPrimary : '#94a3b8' }">tracking</span>
            </Link>

            

            <Link href="/product" class="nav-item" :class="{ 'active': $page.url.startsWith('/product') }">
                <div class="icon-container">
                    <div class="icon-bg" :style="{ backgroundColor: token.colorPrimary }"></div>
                    <svg viewBox="0 0 24 24" class="nav-icon">
                        <path d="M15.5 14H14.71L14.43 13.73C15.41 12.59 16 11.11 16 9.5C16 5.91 13.09 3 9.5 3S3 5.91 3 9.5C3 13.09 5.91 16 9.5 16C11.11 16 12.59 15.41 13.73 14.43L14 14.71V15.5L19 20.5L20.5 19L15.5 14ZM9.5 14C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5S14 7.01 14 9.5S11.99 14 9.5 14Z" />
                    </svg>
                </div>
                <span class="nav-label" :style="{ color: $page.url.startsWith('/product') ? token.colorPrimary : '#94a3b8' }">Products</span>
            </Link>

            <Link href="/notifications" class="nav-item" :class="{ 'active': $page.url.startsWith('/notifications') }">
                <div class="icon-container">
                    <div class="icon-bg" :style="{ backgroundColor: token.colorPrimary }"></div>
                    <svg viewBox="0 0 24 24" class="nav-icon">
                        <path d="M12 22C13.1 22 14 21.1 14 20H10C10 21.1 10.9 22 12 22ZM18 16V11C18 7.93 16.36 5.36 13.5 4.68V4C13.5 3.17 12.83 2.5 12 2.5C11.17 2.5 10.5 3.17 10.5 4V4.68C7.63 5.36 6 7.92 6 11V16L4 18V19H20V18L18 16Z" />
                    </svg>
                </div>
                <span class="nav-label" :style="{ color: $page.url.startsWith('/notifications') ? token.colorPrimary : '#94a3b8' }">Alerts</span>
            </Link>

            <Link href="/profile" class="nav-item" :class="{ 'active': $page.url.startsWith('/profile') }">
                <div class="icon-container">
                    <div class="icon-bg" :style="{ backgroundColor: token.colorPrimary }"></div>
                    <svg viewBox="0 0 24 24" class="nav-icon">
                        <path d="M12 12C14.21 12 16 10.21 16 8S14.21 4 12 4S8 5.79 8 8S9.79 12 12 12ZM12 14C9.33 14 4 15.33 4 18V20H20V18C20 15.33 14.67 14 12 14Z" />
                    </svg>
                </div>
                <span class="nav-label" :style="{ color: $page.url.startsWith('/profile') ? token.colorPrimary : '#94a3b8' }">Profile</span>
            </Link>

        </nav>
    </div>
</template>

<script setup>
import { theme } from 'ant-design-vue'
import { Link, usePage } from '@inertiajs/vue3'
import { isDarkMode } from '@/theme/store/theme'

const { useToken } = theme
const { token } = useToken()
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
    /* This bezier curve creates the "Spring/Bounce" effect */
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

/* THE TEXT LABEL */
.nav-label {
    font-size: 0.65rem;
    font-weight: 500;
    margin-top: 4px;
    transition: font-weight 0.2s;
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