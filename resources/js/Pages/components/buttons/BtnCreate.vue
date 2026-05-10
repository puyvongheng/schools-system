<script setup>
import { useI18n } from 'vue-i18n';
import { PlusOutlined } from '@ant-design/icons-vue';
import Btn from './Btn.vue';

const props = defineProps({
    text: { type: String },
    size: { type: String, default: 'middle' },
    type: { type: String, default: 'primary' },
    loading: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    block: { type: Boolean, default: false },
});

const emit = defineEmits(['click']);
const { t } = useI18n();
</script>

<template>
    <Btn 
        :type="type" 
        :size="size"
        :loading="loading"
        :disabled="disabled"
        :block="block"
        @click="emit('click')"
        :text="text || t('create')"
        :icon-name="PlusOutlined"
    />
</template>






