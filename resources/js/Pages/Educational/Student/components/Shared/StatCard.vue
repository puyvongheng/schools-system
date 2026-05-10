<template>
    <a-col :xs="12"
        :sm="12"
        :md="8"
        :lg="6"
        :xl="4"
        :xxl="4" >

         <a-card class="stat-card" :class="type">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-title">{{ title }}</div>
                    <div class="stat-value">{{ value }}</div>
                </div>
                <component :is="iconComponent" class="stat-icon" />
            </div>
        </a-card>
    </a-col>
</template>

<script setup>
    import {
        DatabaseOutlined,
        CheckCircleOutlined,
        ClockCircleOutlined,
        ExclamationCircleOutlined,
        CloseCircleOutlined,
        FireOutlined
    } from '@ant-design/icons-vue'

    const props = defineProps({
        title: String,
        value: Number,
        icon: String,
        type: String
    })

    const icons = {
        DatabaseOutlined,
        CheckCircleOutlined,
        ClockCircleOutlined,
        ExclamationCircleOutlined,
        CloseCircleOutlined,
        FireOutlined
    }

    const iconComponent = icons[props.icon]
</script>







