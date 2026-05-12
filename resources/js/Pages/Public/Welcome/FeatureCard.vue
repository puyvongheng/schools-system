<template>
    <div class="feature-card" :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary, borderRadius: token.borderRadiusLG * 3 + 'px' }">
        <div class="card-accent" :style="{ background: color }"></div>
        <div class="card-content">
            <div class="icon-wrapper" :style="{ background: `${color}15`, color: color, borderRadius: token.borderRadiusLG + 'px' }">
                <slot name="icon"></slot>
            </div>
            <a-typography-title :level="3" class="feature-title" :style="{ color: token.colorTextHeading }">{{ title }}</a-typography-title>
            <a-typography-paragraph class="feature-desc" :style="{ color: token.colorTextDescription }">{{ desc }}</a-typography-paragraph>
            <div class="card-action">
                <a-typography-text class="action-text" :style="{ color: color }">ស្វែងយល់បន្ថែម</a-typography-text>
                <ArrowRightOutlined class="action-arrow" :style="{ color: color }" />
            </div>
        </div>
    </div>
</template>

<script setup>
import { ArrowRightOutlined } from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()

defineProps({
    title: String,
    desc: String,
    color: {
        type: String,
        default: '#2d9bd9'
    }
})
</script>

<style scoped>
.feature-card {
    position: relative;
    border: 1px solid;
    padding: 40px;
    height: 100%;
    overflow: hidden;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    cursor: pointer;
}

.feature-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 20px 40px rgba(0,0,0,0.06);
}

.card-accent {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 4px;
    opacity: 0.6;
}

.icon-wrapper {
    width: 64px;
    height: 64px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    margin-bottom: 24px;
    transition: transform 0.4s ease;
}

.feature-card:hover .icon-wrapper {
    transform: scale(1.1) rotate(5deg);
}

.feature-title {
    font-size: 20px;
    margin-bottom: 12px;
}

.feature-desc {
    font-size: 15px;
    line-height: 1.7;
    margin-bottom: 24px;
}

.card-action {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: auto;
}

.action-text {
    font-size: 14px;
}

.action-arrow {
    transition: transform 0.2s ease;
}

.feature-card:hover .action-arrow {
    transform: translateX(4px);
}
</style>







