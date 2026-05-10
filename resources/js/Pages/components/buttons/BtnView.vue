<script setup>
import { useI18n } from 'vue-i18n';
import { EyeOutlined } from '@ant-design/icons-vue';
import Btn from './Btn.vue';

const props = defineProps({
    text: { type: String },
    size: { type: String, default: 'small' },
    type: { type: String, default: 'primary' },
});

const emit = defineEmits(['click']);
const { t } = useI18n();
</script>

<template>
    <Btn 
        :type="type" 
        :size="size" 
        @click="emit('click')"
        :text="text"
        :icon-name="EyeOutlined"
        :tooltip="text || t('view')"
        gradient="primary"
    />
</template>






