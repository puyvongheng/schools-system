<template>
    <div ref="logoContainer" class="sidebar-header" @click="goHome">
        <!-- Logo Icon -->
        <div class="logo-icon-wrapper" :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary }">
            <img src="/img/logo/logo.png" alt="Logo" class="logo-img" />
        </div>

        <!-- Logo Text (Hides when collapsed based on fontSize logic) -->
        <div class="logo-text-wrapper" :class="{ 'collapsed': fontSize === 0 }">
            <h1 class="logo-title" :style="{ color: token.colorTextHeading }">
                {{ appName || 'NMU' }}
            </h1>
            <span class="logo-subtitle" :style="{ color: token.colorPrimary }">
                Management System
            </span>
        </div>
    </div>
</template>

<script setup>
    const appName = import.meta.env.VITE_APP_NAME;

    import { theme } from 'ant-design-vue';
    import { router } from '@inertiajs/vue3';
    import { ref, onMounted, onUnmounted } from 'vue';

    // Get Ant Design Vue theme token
    const { useToken } = theme;
    const { token } = useToken();

    const yieldTask = () => {
        return new Promise(resolve => {
            if (window.scheduler?.yield) {
                window.scheduler.yield().then(resolve);
            } else {
                setTimeout(resolve, 0);
            }
        });
    }

    const goHome = async () => {
        await yieldTask();
        router.visit('/');
    }

    const logoContainer = ref(null);
    const fontSize = ref(16); // default font size

    let resizeTimer = null;
    const resizeObserver = new ResizeObserver(entries => {
        if (resizeTimer) return;
        
        resizeTimer = setTimeout(() => {
            for (let entry of entries) {
                const width = entry.contentRect.width;
                // Adjust font size based on width
                if (width < 80) fontSize.value = 0;
                else fontSize.value = 16;
            }
            resizeTimer = null;
        }, 50); // Small debounce to avoid thrashing during rapid resize animations
    });

    onMounted(() => {
        if (logoContainer.value) resizeObserver.observe(logoContainer.value);
    });

    onUnmounted(() => {
        if (logoContainer.value) resizeObserver.unobserve(logoContainer.value);
    });
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@500;700;800&display=swap');

.sidebar-header {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
    border-bottom: 1px solid transparent; /* Keeps layout stable */
    overflow: hidden;
}

.sidebar-header:hover {
    background: rgba(0, 0, 0, 0.02);
}

/* Logo Icon */
.logo-icon-wrapper {
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    border-radius: 12px;
    border: 1px solid;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #fff;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
    transition: all 0.3s ease;
}

.sidebar-header:hover .logo-icon-wrapper {
    transform: scale(1.05);
    box-shadow: 0 6px 14px rgba(0, 0, 0, 0.08);
}

.logo-img {
    width: 32px;
    height: 32px;
    object-fit: contain;
    transition: transform 0.3s ease;
}

/* Logo Text */
.logo-text-wrapper {
    display: flex;
    flex-direction: column;
    justify-content: center;
    white-space: nowrap;
    opacity: 1;
    transition: opacity 0.2s ease, transform 0.2s ease;
    transform: translateX(0);
}

.logo-text-wrapper.collapsed {
    opacity: 0;
    pointer-events: none;
    transform: translateX(-10px);
    width: 0;
}

.logo-title {
    margin: 0;
    font-size: 18px;
    font-weight: 800;
    line-height: 1.1;
    font-family: 'Inter', sans-serif;
    letter-spacing: -0.5px;
}

.logo-subtitle {
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-top: 2px;
}

/* Dark mode subtle adjustments */
:global(.dark-mode) .sidebar-header:hover {
    background: rgba(255, 255, 255, 0.03);
}

:global(.dark-mode) .logo-icon-wrapper {
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
}
</style>
