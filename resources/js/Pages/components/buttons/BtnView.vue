<script setup>
import { defineProps, defineEmits } from 'vue';
import { useI18n } from 'vue-i18n';
import { EyeOutlined } from '@ant-design/icons-vue';

const props = defineProps({
    text: { type: String },            // fallback to i18n
    size: { type: String, default: 'small' },
    type: { type: String, default: 'primary' },
});

const emit = defineEmits(['click']); // emit click event
const { t } = useI18n();

function handleClick() {
    emit('click');
}
</script>

<template>
    <a-tooltip :title="text || t('view')" placement="top">
        <a-button 
            :type="type" 
            :size="size" 
            @click="handleClick" 
            class="btn-view-premium"
        >
            <template #icon>
                <EyeOutlined />
            </template>
            <span v-if="text" class="btn-text">{{ text }}</span>
        </a-button>
    </a-tooltip>
</template>

<style scoped>
.btn-view-premium {
    background: linear-gradient(135deg, #1890ff, #40a9ff);
    border: none;
    color: white;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    box-shadow: 0 2px 8px rgba(24, 144, 255, 0.2);
}

.btn-view-premium:hover {
    transform: scale(1.1) translateY(-1px);
    box-shadow: 0 5px 15px rgba(24, 144, 255, 0.4);
    background: linear-gradient(135deg, #40a9ff, #1890ff);
    color: white !important;
}

.btn-view-premium:active {
    transform: scale(0.95);
}

.btn-text {
    margin-left: 4px;
}

/* Tooltip animation refinement */
:deep(.ant-tooltip-inner) {
    border-radius: 8px;
    font-weight: 600;
}
</style>
