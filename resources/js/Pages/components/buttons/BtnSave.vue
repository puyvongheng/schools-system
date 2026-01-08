<script setup>
import { defineProps } from 'vue';
import { Button, Space } from 'ant-design-vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

const props = defineProps({
    id: [String, Number],
    viewRoute: String,          // route name
    text: { type: String },     // optional, fallback to i18n
    size: { type: String, default: 'middle' },
    type: { type: String, default: 'primary' }
});

const { t } = useI18n();

function goToRoute() {
    if (props.viewRoute) {
        router.get(route(props.viewRoute, props.id));
    }
}
</script>

<template>
    <Space>
        <Button :type="type" :size="size" @click="goToRoute">
            {{ text || t('buttons.save') }}
        </Button>
    </Space>
</template>
