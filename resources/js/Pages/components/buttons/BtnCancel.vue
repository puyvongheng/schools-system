<script setup>
import { useI18n } from 'vue-i18n';
import Btn from './Btn.vue';

const props = defineProps({
    text: { type: String },
    type: { type: String, default: 'default' },
    size: { type: String, default: 'middle' },
    goBack: { type: Boolean, default: true },
    href: String,
});

const { t } = useI18n();
</script>

<template>
    <Btn 
        :type="type" 
        :size="size" 
        :go-back="goBack" 
        :route-name="href"
        :text="text || t('buttons.cancel')"
    />
</template>






