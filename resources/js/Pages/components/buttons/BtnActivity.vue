<script setup>
import { useI18n } from 'vue-i18n';
import { HistoryOutlined } from '@ant-design/icons-vue';
import { usePermission } from '@/Pages/Permissions/usePermission';
import Btn from './Btn.vue';

const { hasPermission } = usePermission();

const props = defineProps({
    text: { type: String },
    size: { type: String, default: 'middle' },
    type: { type: String, default: 'default' },
});

const emit = defineEmits(['click']);
const { t } = useI18n();
</script>

<template>
    <Btn 
        v-if="hasPermission('academic.activitylogs.view')"
        :type="type" 
        :size="size" 
        @click="emit('click')"
        :text="text || t('activity')"
        :icon-name="HistoryOutlined"
        :tooltip="t('activity_log')"
        gradient="purple"
    />
</template>






