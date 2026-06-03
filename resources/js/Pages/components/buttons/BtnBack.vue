<script setup>
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { ArrowLeftOutlined } from '@ant-design/icons-vue';
import Btn from './Btn.vue';

const props = defineProps({
    text: { type: String },
    routeName: { type: String },
    routeParams: { type: [Object, Array, String, Number] },
    href: { type: String },
    goBack: { type: Boolean, default: null },
    size: { type: String, default: 'middle' },
    shape: { type: String, default: 'round' },
});

const { t } = useI18n();

// Default to browser back if no navigation target is provided
const shouldGoBack = computed(() => {
    if (props.goBack !== null) return props.goBack;
    return !props.routeName && !props.href;
});
</script>

<template>
    <!--         :text="text || t('back') || 'ត្រលប់ក្រោយ'"
 -->
    <Btn 
        v-bind="$attrs"
        :icon-name="ArrowLeftOutlined"
        :route-name="routeName"
        :route-params="routeParams"
        :href="href"
        :go-back="shouldGoBack"
        :size="size"
    />
</template>






