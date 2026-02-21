<template>
    <!-- 🔄 Loading State -->
    <div v-if="loading" class="banner-skeleton">
        <a-skeleton-button active :block="true" style="height: 50px; border-radius: 50px;" />
    </div>

    <!-- ⚡ Compact Active Banner -->
    <div v-else class="flash-banner" :class="variantClass" :style="customStyle">

        <div class="banner-content-left">
            <div class="icon-box">
                <ThunderboltFilled />
            </div>
            <div class="text-content">
                <h3 class="banner-title">{{ title }}</h3>
                <span v-if="subtitle" class="banner-subtitle">{{ subtitle }}</span>
            </div>
        </div>

        <div class="banner-center-timer" v-if="endTime">
            <div class="timer-digits">
                <span class="digit-box">{{ hours }}</span>
                <span class="separator">:</span>
                <span class="digit-box">{{ minutes }}</span>
                <span class="separator">:</span>
                <span class="digit-box">{{ seconds }}</span>
            </div>
        </div>

        <div class="banner-action">
            <button class="mini-fab" @click="$emit('click')">
                <span class="btn-text">Shop</span>
                <ArrowRightOutlined />
            </button>
        </div>

    </div>
</template>

<script setup>
    import { computed, ref, onMounted, onUnmounted } from 'vue';
    import { ThunderboltFilled, ArrowRightOutlined } from '@ant-design/icons-vue';

    const props = defineProps({
        loading: { type: Boolean, default: false },
        variant: { type: String, default: 'neon' },
        bgColor: { type: String, default: '' },
        title: { type: String, default: 'FLASH SALE' },
        subtitle: { type: String, default: '' },
        endTime: { type: String, default: null }
    });

    const emit = defineEmits(['click']);

    const variantClass = computed(() => `variant-${props.variant}`);
    const customStyle = computed(() => props.bgColor ? { backgroundColor: props.bgColor } : {});

    const hours = ref('00');
    const minutes = ref('00');
    const seconds = ref('00');
    let timerInterval = null;

    const updateTimer = () => {
        if (!props.endTime) return;
        const total = Date.parse(props.endTime) - Date.parse(new Date());
        if (total <= 0) {
            clearInterval(timerInterval);
            return;
        }
        const h = Math.floor((total / (1000 * 60 * 60)) % 24);
        const m = Math.floor((total / 1000 / 60) % 60);
        const s = Math.floor((total / 1000) % 60);
        hours.value = String(h).padStart(2, '0');
        minutes.value = String(m).padStart(2, '0');
        seconds.value = String(s).padStart(2, '0');
    };

    onMounted(() => {
        updateTimer();
        timerInterval = setInterval(updateTimer, 1000);
    });
    onUnmounted(() => clearInterval(timerInterval));
</script>

<style scoped>

    /* Modern Compact Layout */
    .flash-banner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 12px;
        border-radius: 0px;
        /* Pill shape for app-like look */
        margin: 8px;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        overflow: hidden;
        gap: 8px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    }

    /* Left Section: Icon + Title */
    .banner-content-left {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 1;
        min-width: 0;
        /* Allows truncation */
    }

    .icon-box {
        font-size: 18px;
        display: flex;
        align-items: center;
        animation: pulse 1.5s infinite;
    }

    .text-content {
        display: flex;
        flex-direction: column;
        line-height: 1.2;
    }

    .banner-title {
        margin: 0;
        font-size: 13px;
        font-weight: 800;
        white-space: nowrap;
        text-transform: uppercase;
    }

    .banner-subtitle {
        font-size: 10px;
        opacity: 0.8;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 80px;
    }

    /* Timer: Compact Style */
    .banner-center-timer {
        display: flex;
        align-items: center;
        flex-shrink: 0;
    }

    .timer-digits {
        display: flex;
        align-items: center;
        gap: 2px;
        font-family: 'Monaco', monospace;
    }

    .digit-box {
        background: rgba(0, 0, 0, 0.1);
        padding: 2px 4px;
        border-radius: 4px;
        font-weight: 700;
        font-size: 12px;
        min-width: 20px;
        text-align: center;
    }

    .separator {
        font-size: 12px;
        font-weight: bold;
    }

    /* Action Button: Mini Fab */
    .banner-action {
        flex-shrink: 0;
    }

    .mini-fab {
        border: none;
        display: flex;
        align-items: center;
        gap: 4px;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        background: #000;
        color: #fff;
        transition: opacity 0.2s;
    }

    /* --- VARIANTS --- */
    .variant-neon {
        background: #ccff00;
        color: #000;
    }

    .variant-neon .digit-box {
        background: #000;
        color: #ccff00;
    }

    .variant-neon .mini-fab {
        background: #000;
        color: #fff;
    }

    .variant-gradient {
        background: linear-gradient(90deg, #ff4d4f, #ff7875);
        color: #fff;
    }

    .variant-gradient .digit-box {
        background: #fff;
        color: #ff4d4f;
    }

    .variant-gradient .mini-fab {
        background: #fff;
        color: #ff4d4f;
    }

    .variant-clean {
        background: #fff;
        border: 1px solid #eee;
        color: #333;
    }

    .variant-clean .icon-box {
        color: #ff4d4f;
    }

    .variant-clean .digit-box {
        background: #f5f5f5;
        color: #333;
    }

    .variant-clean .mini-fab {
        background: #333;
        color: #fff;
    }

    /* Skeleton Wrapper */
    .banner-skeleton {
        padding: 8px;
    }

    @keyframes pulse {

        0%,
        100% {
            transform: scale(1);
        }

        50% {
            transform: scale(1.15);
        }
    }

    /* Mobile Specific Overrides */
    @media (max-width: 480px) {
        .banner-subtitle {
            display: none;
        }

        /* Hide subtitle to keep row clean */
        .btn-text {
            display: none;
        }

        /* Show only arrow on very small screens */
        .mini-fab {
            padding: 6px;
            border-radius: 50%;
        }

        .banner-title {
            font-size: 11px;
        }
    }
</style>
