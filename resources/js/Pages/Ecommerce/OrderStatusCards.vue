<script setup>
    import { defineProps, computed } from 'vue'
    import { theme } from 'ant-design-vue'

    // Ant Icons
    import {
        ClockCircleOutlined,
        DollarOutlined,
        CheckCircleOutlined,
        CloseCircleOutlined,
        CarOutlined,
        ShoppingCartOutlined,
    } from '@ant-design/icons-vue'

    const { useToken } = theme
    const { token } = useToken()

    // Icon map
    const iconMap = {
        ClockCircleOutlined,
        DollarOutlined,
        CheckCircleOutlined,
        CloseCircleOutlined,
        CarOutlined,
        ShoppingCartOutlined,
    }

    const props = defineProps({
        statuses: {
            type: Array,
            required: true,
        }
    })

    // គណនា Style សម្រាប់ Card ឱ្យស៊ីជាមួយ Theme
    const cardStyle = computed(() => ({
        backgroundColor: token.value.colorBgContainer,
        border: `1px solid ${token.value.colorBorderSecondary}`,
        borderRadius: '14px',
        transition: 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)'
    }))
</script>

<template>
    <a-row :gutter="[16, 16]">
        <a-col v-for="(status, index) in statuses" :key="status.key" :xs="12" :sm="8" :lg="4">
            <a-card class="mini-card hover-lift" :bordered="false" :style="cardStyle">
                <div class="mini-wrap">
                    <div class="mini-info">
                        <p class="mini-title" :style="{ color: token.colorTextDescription }">
                            {{ status.label }}
                        </p>
                        <h3 class="mini-value" :style="{ color: token.colorTextHeading }">
                            {{ status.count }}
                        </h3>
                    </div>

                    <div class="mini-icon-box" :style="{
                        background: `linear-gradient(135deg, ${status.color} 0%, #6E6E6E 100%)`,
                    }">
                        <component :is="iconMap[status.icon]" />
                    </div>
                </div>
            </a-card>
        </a-col>
    </a-row>
</template>

<style scoped>
    .mini-card {
        padding: 0px;
        /* Card របស់ Antdv មាន padding ស្រាប់ */
        overflow: hidden;
    }

    /* ជំនួស AOS ដោយ Smooth Hover Lift */
    .hover-lift:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1) !important;
    }

    .mini-wrap {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 16px;
    }

    .mini-title {
        font-size: 13px;
        margin-bottom: 4px;
        font-weight: 500;
        white-space: nowrap;
    }

    .mini-value {
        font-size: 22px;
        font-weight: 800;
        margin: 0;
    }

    .mini-icon-box {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 20px;
        flex-shrink: 0;
        /* បន្ថែមស្រមោលបែប 3D បន្តិច */
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15),
            inset 0 2px 4px rgba(255, 255, 255, 0.3);
        transition: transform 0.3s ease;
    }

    .mini-card:hover .mini-icon-box {
        transform: scale(1.1) rotate(5deg);
    }

    @media (max-width: 576px) {
        .mini-wrap {
            padding: 12px;
        }

        .mini-value {
            font-size: 18px;
        }
    }
</style>
