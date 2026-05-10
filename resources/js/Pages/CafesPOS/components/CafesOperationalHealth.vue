<script setup>
import { useI18n } from 'vue-i18n'
import {
    WarningOutlined, CoffeeOutlined
} from '@ant-design/icons-vue'

const { t } = useI18n()
const props = defineProps({
    stats: { type: Object, required: true },
    lowStock: { type: Array, required: true }
})
</script>

<template>
    <a-space direction="vertical" :size="24" style="width: 100%">
        <a-card :title="t('cafe.operational_health')" class="inner-card text-center">
            <a-progress
                type="dashboard"
                :percent="Math.round((stats.tables.occupied / (stats.tables.total || 1)) * 100)"
                :stroke-color="{ '0%': '#108ee9', '100%': '#87d068' }"
            />
            <div class="row g-2 mt-4">
                <div class="col-6">
                    <div class="p-3 rounded-4 bg-body shadow-sm border">
                        <div class="h4 fw-black mb-0 text-danger">{{ stats.tables.occupied }}</div>
                        <div class="small fw-bold text-uppercase opacity-50" style="font-size:9px">{{ t('cafe.occupied') }}</div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-3 rounded-4 bg-body shadow-sm border">
                        <div class="h4 fw-black mb-0 text-success">{{ stats.tables.available }}</div>
                        <div class="small fw-bold text-uppercase opacity-50" style="font-size:9px">{{ t('cafe.available') }}</div>
                    </div>
                </div>
            </div>
        </a-card>

        <a-card class="inner-card">
            <template #title>
                <span class="text-danger fw-black"><warning-outlined /> {{ t('cafe.low_stock_alerts') }}</span>
            </template>
            <a-empty v-if="!lowStock.length" description="All stocks are healthy" />
            <div v-else class="stock-list">
                <div v-for="item in lowStock" :key="item.id" class="d-flex align-items-center justify-content-between p-3 mb-2 rounded-4 bg-body shadow-sm border transition-all hover-translate">
                    <div class="d-flex align-items-center">
                        <a-avatar :src="item.image" :size="40" class="me-3">
                            <template #icon><coffee-outlined /></template>
                        </a-avatar>
                        <div>
                            <div class="fw-bold">{{ item.name }}</div>
                            <div class="small text-secondary">{{ item.category?.name }}</div>
                        </div>
                    </div>
                    <div class="text-end">
                        <div class="fw-black text-danger">{{ item.stock?.qty ?? 0 }}</div>
                        <div class="small opacity-50 text-uppercase" style="font-size:8px">Left</div>
                    </div>
                </div>
            </div>
        </a-card>
    </a-space>
</template>

<style scoped>
.fw-black { font-weight: 900; }
.inner-card {
    border-radius: 20px !important;
    border: none !important;
    background: transparent !important;
}
.hover-translate:hover {
    transform: translateX(10px);
}
.transition-all {
    transition: all 0.3s ease;
}
</style>






