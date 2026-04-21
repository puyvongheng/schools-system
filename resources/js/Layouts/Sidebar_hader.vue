<template>
    <div ref="logoContainer" class="logo flex-column align-items-center justify-content-center" @click="goHome"
        style="cursor:pointer;">

        <div class="d-flex align-items-center p-2">
            <img :src="'/img/logo/logo.png'" alt="Logo" class="rounded-circle me-2"
                style="height:55px; width:55px; border-radius:50%" />
        </div>

        
        <span class="logo-text" :style="{ fontSize: fontSize + 'px' }">
           <a-typography-text>{{ appName }}</a-typography-text>

        </span>

    </div>
</template>

<script setup>

    const appName = import.meta.env.VITE_APP_NAME;

    import { theme } from 'ant-design-vue';
    import { router } from '@inertiajs/vue3'

    // Get Ant Design Vue theme token
    const { useToken } = theme;
    const { token } = useToken();
    const yieldTask = () => {
        return new Promise(resolve => {
            // @ts-ignore
            if (window.scheduler?.yield) {
                window.scheduler.yield().then(resolve)
            } else {
                setTimeout(resolve, 0)
            }
        })
    }

    const goHome = async () => {
        await yieldTask()
        router.visit('/')
    }


    import { ref, onMounted, onUnmounted } from 'vue'
    const logoContainer = ref(null)
    const fontSize = ref(16) // default font size

    let resizeTimer = null
    const resizeObserver = new ResizeObserver(entries => {
        if (resizeTimer) return;
        
        resizeTimer = setTimeout(() => {
            for (let entry of entries) {
                const width = entry.contentRect.width
                // Adjust font size based on width
                if (width < 150) fontSize.value = 0
                else if (width < 200) fontSize.value = 14
                else fontSize.value = 16
            }
            resizeTimer = null;
        }, 50); // Small debounce to avoid thrashing during rapid resize animations
    })

    onMounted(() => {
        if (logoContainer.value) resizeObserver.observe(logoContainer.value)
    })

    onUnmounted(() => {
        if (logoContainer.value) resizeObserver.unobserve(logoContainer.value)
    })
</script>






<style scoped>


    .logo {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 12px;
       /* background-color: v-bind('token.colorPrimary');
        color: v-bind('token.colorText'); */
    }

    .logo-img {
        height: 32px;
        width: 32px;
        margin-right: 8px;
    }

    .logo-text {
        font-size: 16px;
        font-weight: bold;
        white-space: nowrap;
    }



</style>
