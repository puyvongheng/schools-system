<template>
    <a-col :xs="24" :sm="12" :lg="6">
        <a-card :bordered="true" class="kpi-card hover-lift" :style="cardStyle">
            <a-skeleton :loading="loading" active avatar :paragraph="{ rows: 1 }">
                <div class="kpi-content">
                    <div>
                        <p class="kpi-label" :style="{ color: token.colorTextDescription }">{{ title }}</p>
                        <h2 class="kpi-value" :style="{ color: token.colorTextHeading }">{{ value }}</h2>
                     
                        <!-- <span v-if="diff" class="kpi-diff"
                            :class="props.diff && props.diff.includes('+') ? 'text-green' : 'text-red'">
                            {{ diff }}
                        </span> -->

                    </div>
                    <div class="kpi-icon-box" :style="{ background: iconBg }">
                        <component :is="icon" class="kpi-icon-svg" />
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
        icon: Object,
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

    .kpi-diff {
        font-size: 12px;
        font-weight: 600;
        padding: 2px 8px;
        border-radius: 6px;
        background: rgba(0, 0, 0, 0.05);
    }

    .kpi-icon-box {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .kpi-icon-svg {
        font-size: 24px;
        color: #fff;
    }

    .text-green {
        color: #52c41a;
    }

    .text-red {
        color: #ff4d4f;
    }
</style>