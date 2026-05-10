<script setup>
import { useI18n } from 'vue-i18n';
import Btn from './Btn.vue';

const props = defineProps({
    id: [String, Number],
    viewRoute: String,
    text: { type: String },
    size: { type: String, default: 'middle' },
    type: { type: String, default: 'primary' }
});

const { t } = useI18n();
</script>

<template>
    <Btn 
        :type="type" 
        :size="size" 
        :route-name="viewRoute" 
        :route-params="id"
        :text="text || t('buttons.save')"
        gradient="primary"
    />
</template>






