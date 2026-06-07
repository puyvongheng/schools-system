<script setup>
import { 
    ArrowUpOutlined
} from '@ant-design/icons-vue'
import { isDarkMode } from '@/theme/store/theme'

const props = defineProps({
    stats: { type: Array, required: true },
    xs: { type: Number, default: 12 },
    sm: { type: Number, default: 12 },
    lg: { type: Number, default: 4 },
    xl: { type: Number, default: 4 }
})
</script>

<template>
    <a-row :gutter="[24, 24]">
        <a-col v-for="(stat, i) in stats" :key="i" :xs="xs" :sm="sm" :lg="lg" :xl="xl">
            <transition name="stat-card" appear>
                <a-card 
                    class="modern-antd-stat-card" 
                    :style="{ transitionDelay: `${i * 100}ms`, background: stat.bg }"
                    
                >
                    <div class="card-main-content">
                        <a-flex justify="space-between" align="center" class="mb-3">


                            <div class="stat-icon-wrapper"  :style="{ color: stat.color, background: `${stat.color}15` }">
                                <component :is="stat.icon" />
                            </div>

                            {{ stat.percent }}

                            <a-progress type="dashboard" 
                             :size="80"
                       
                                :percent="stat.percent" v-if="stat.percent">

                            <template #format="percent">
                            {{ percent }}
                            </template>
                            </a-progress>


                            <!-- <a-tag  :color="stat.color === '#ef4444' ? 'error' : 'success'" class="trend-pill d-none d-md-inline-block">
                                <ArrowUpOutlined v-if="stat.trend.includes('%')" /> {{ stat.trend }}
                            </a-tag> -->
                        </a-flex>
                        <a-typography-text type="secondary" class="stat-label-text text-truncate">{{ stat.title }}</a-typography-text>
                        <div class="stat-value-container">
                            <a-typography-title :level="4" class="m-0 stat-number">{{ stat.value }}</a-typography-title>
                            <a-typography-text v-if="stat.suffix" type="secondary" class="stat-suffix-text d-none d-lg-inline-block">{{ stat.suffix }}</a-typography-text>
                        </div>
                    </div>
                </a-card>
            </transition>
        </a-col>
    </a-row>
</template>

<style scoped>
.modern-antd-stat-card {
    height: 100%;
}

.card-bg-overlay { 
    position: absolute; 
    inset: 0; 
    opacity: 0.1; 
    
    z-index: 1; 
    pointer-events: none;
}
.card-main-content { position: relative; z-index: 2; }
.stat-icon-wrapper { 
    width: 40px; 
    height: 40px; 
    border-radius: 12px; 
    display: flex; 
    align-items: center; 
    justify-content: center; 
    font-size: 18px; 
}
.stat-label-text { font-size: 12px; display: block; margin-bottom: 2px; }
.stat-number { margin: 0 !important; font-size: 18px !important; }
.stat-suffix-text { font-size: 11px; margin-left: 4px; }

@media (max-width: 576px) {
    .modern-antd-stat-card {
        padding: 12px !important;
    }
    .stat-number {
        font-size: 16px !important;
    }
    .stat-icon-wrapper {
        width: 32px;
        height: 32px;
        font-size: 14px;
    }
}

/* Stat Card animation */
.stat-card-enter-active {
    transition: all 0.8s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.stat-card-enter-from {
    opacity: 0;
    transform: translateY(30px) scale(0.9);
}
</style>






