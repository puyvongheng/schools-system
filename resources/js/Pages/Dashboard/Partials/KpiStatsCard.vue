<template>
    <a-col :xs="24" :sm="12" :lg="6">
        <a-card :bordered="true" class="kpi-card hover-lift" :style="cardStyle">
            <a-skeleton :loading="loading" active avatar :paragraph="{ rows: 1 }">
                <div class="kpi-content">
                    <div>
                        <p class="kpi-label" :style="{ color: token.colorTextDescription }">{{ title }}</p>
                        <h2 class="kpi-value" :style="{ color: token.colorTextHeading }">{{ value }}</h2>
                        
                        <span v-if="diff" class="kpi-diff"
                            :class="diff.includes('+') ? 'text-green' : 'text-red'">
                            {{ diff }}
                        </span>
                    </div>

                    <div class="kpi-icon-box icon-animate" :style="{ background: iconBg }">
                        
                        <div v-if="customSvg" v-html="customSvg" class="custom-svg-wrapper"></div>

                        <component v-else :is="icon" class="kpi-icon-svg" />
                        
                    </div>
                </div>
            </a-skeleton>
        </a-card>
    </a-col>
</template>

<script setup>
    import { theme } from 'ant-design-vue';
    const { useToken } = theme;
    const { token } = useToken();

    defineProps({
        title: String,
        value: [String, Number],
        icon: Object,       // Standard Ant Design Icon
        customSvg: String,  // NEW: Raw SVG String
        iconBg: String,
        diff: {
            type: String,
            default: null
        },
        loading: {
            type: Boolean,
            default: false,
        },
        cardStyle: Object
    })
</script>

<style scoped>
    .kpi-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .kpi-label {
        font-size: 13px;
        margin-bottom: 4px;
        font-weight: 500;
    }

    .kpi-value {
        font-size: 26px;
        font-weight: 800;
        margin: 0;
    }

    .kpi-icon-box {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
    }

    /* Standard Ant Icon Size */
    .kpi-icon-svg {
        font-size: 24px;
        color: #fff;
    }

    /* Custom SVG Sizing to fit the box */
    .custom-svg-wrapper :deep(svg) {
        width: 24px;
        height: 24px;
        fill: #fff; /* Force white color if SVG doesn't have it */
    }

    /* --- ANIMATION SECTIONS --- */
    
    /* Animation 1: Floating Effect (Continuous) */
    @keyframes float {
        0% { transform: translateY(0px); }
        50% { transform: translateY(-4px); }
        100% { transform: translateY(0px); }
    }

    /* Animation 2: Pulse Effect (Subtle zoom) */
    @keyframes pulse-glow {
        0% { transform: scale(1); box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); }
        50% { transform: scale(1.05); box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2); }
        100% { transform: scale(1); box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); }
    }

    /* Apply the animation here */
    .icon-animate {
        /* Choose one of the animations below */
        animation: float 3s ease-in-out infinite;
        
        /* OR use this for pulse: */
        /* animation: pulse-glow 3s infinite; */
    }

    /* Hover Effect */
    .kpi-card:hover .kpi-icon-box {
        transform: scale(1.1) rotate(5deg);
    }
</style>





