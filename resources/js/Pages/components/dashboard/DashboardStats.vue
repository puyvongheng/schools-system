<template>
    <a-row :gutter="[16, 16]">
        <a-col v-for="(stat, i) in stats" :key="i" :xs="xs" :sm="sm" :lg="lg" :xl="xl">
            <transition name="stat-card" appear>
                <a-card 
                    class="modern-antd-stat-card relative overflow-hidden" 
                    :body-style="{ padding: '16px' }"
                    :style="{ transitionDelay: `${i * 100}ms`, background: stat.bg }"
                >
                    <div class="card-main-content flex flex-col justify-between h-full">
                        <div class="flex justify-between items-start mb-4">
                            <div class="stat-icon-wrapper flex-shrink-0" :style="{ color: stat.color, background: `${stat.color}15` }">
                                <component :is="stat.icon" />
                            </div>

                            <div v-if="stat.percent" class="progress-wrapper flex-shrink-0">
                                <a-progress 
                                    type="dashboard" 
                                    :size="52"
                                    :gapDegree="90"
                                    :percent="stat.percent"
                                    :stroke-color="stat.color" >
                                    <template #format="percent">
                                   {{ percent }}
                                    </template>
                                </a-progress>
                            </div>
                        </div>

                        <div class="mt-auto">
                            <a-typography-text type="secondary"  :title="stat.title">
                                {{ stat.title }}
                            </a-typography-text>
                            
                            <div class="stat-value-container flex items-baseline gap-1">
                                <a-typography-title :level="4" class=" stat-number ">
                                    {{ stat.value }}
                                </a-typography-title>
                                <a-typography-text v-if="stat.suffix" type="secondary" class="stat-suffix-text text-[10px] text-slate-400">
                                    {{ stat.suffix }}
                                </a-typography-text>
                            </div>
                        </div>
                    </div>
                </a-card>
            </transition>
        </a-col>
    </a-row>
</template>

<script setup>
import { ArrowUpOutlined } from '@ant-design/icons-vue'
import { isDarkMode } from '@/theme/store/theme'

const props = defineProps({
    stats: { type: Array, required: true },
    xs: { type: Number, default: 12 },
    sm: { type: Number, default: 12 },
    lg: { type: Number, default: 6 }, // 💡 ប្រើ 6 ដើម្បីចែកចេញជា ៤ កឡោនស្មើគ្នាលើ Desktop 
    xl: { type: Number, default: 6 }
})
</script>

<style scoped>
.modern-antd-stat-card {
    height: 145px; /* 💡 កំណត់កម្ពស់ឱ្យថេរដើម្បីឱ្យ Card ទាំងអស់ស្មើគ្នាស្អាត */
    border: none;
    border-radius: 20px;
}

.card-main-content {
    height: 100%;
}

.stat-icon-wrapper { 
    width: 38px; 
    height: 38px; 
    border-radius: 12px; 
    display: flex; 
    align-items: center; 
    justify-content: center; 
    font-size: 16px; 
}

.stat-label-text { 
    font-size: 12px; 
    font-weight: 500;
}

.stat-number { 
    font-size: 18px !important; 
    line-height: 1.2;
}

/* កែសម្រួលទំហំអក្សរ និងចន្លោះពេលនៅលើទូរស័ព្ទ */
@media (max-width: 576px) {
    .modern-antd-stat-card {
        height: 135px;
    }
    .stat-number {
        font-size: 16px !important;
    }
    :deep(.ant-progress-circle-info) {
        font-size: 10px !important;
    }
}

/* Stat Card Animation */
.stat-card-enter-active {
    transition: all 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.stat-card-enter-from {
    opacity: 0;
    transform: translateY(20px);
}
</style>