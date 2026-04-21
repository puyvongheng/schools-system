<script setup>
import { defineProps, defineEmits } from 'vue';
import { useI18n } from 'vue-i18n';
import { HistoryOutlined } from '@ant-design/icons-vue';
import { usePermission } from '@/Pages/Permissions/usePermission';

const { hasPermission } = usePermission();

const props = defineProps({
    text: { type: String },            // Optional override text
    size: { type: String, default: 'middle' },
    type: { type: String, default: 'default' },
});

const emit = defineEmits(['click']);
const { t } = useI18n();

function handleClick() {
    emit('click');
}
</script>

<template>
    <a-tooltip :title="t('activity_log')" placement="top" v-if="hasPermission('view_activitylog')">
        <a-button 
            :type="type" 
            :size="size" 
            @click="handleClick"
            class="btn-activity-premium"
        >
            <template #icon>
                <HistoryOutlined />
            </template>
            <span v-if="text || t('activity')" class="btn-text">
                {{ text || t('activity') }}
            </span>
        </a-button>
    </a-tooltip>
</template>

<style scoped>
.btn-activity-premium {
    background: linear-gradient(135deg, #722ed1, #9254de);
    border: none;
    color: white;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    box-shadow: 0 2px 8px rgba(114, 46, 209, 0.2);
    font-weight: 500;
}

.btn-activity-premium:hover {
    transform: scale(1.05) translateY(-1px);
    box-shadow: 0 5px 15px rgba(114, 46, 209, 0.4);
    background: linear-gradient(135deg, #9254de, #722ed1);
    color: white !important;
}

.btn-activity-premium:active {
    transform: scale(0.98);
}

.btn-text {
    margin-left: 6px;
}

/* Tooltip animation refinement */
:deep(.ant-tooltip-inner) {
    border-radius: 8px;
    font-weight: 600;
}
</style>
