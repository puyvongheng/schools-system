<script setup>
import { defineProps } from 'vue';
import { Button, Space } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    text: { type: String },       // Optional, fallback to i18n
    type: { type: String, default: 'default' },
    size: { type: String, default: 'middle' },
    goBack: { type: Boolean, default: true }, // If true, navigate back
    href: String,                  // Optional: go to a route instead
});

const { t } = useI18n();

function handleCancel() {
    if (props.href) {
        router.get(route(props.href));
    } else if (props.goBack) {
        router.back();
    }
}
</script>

<template>
    <Space>
        <Button :type="type" :size="size" @click="handleCancel">
            {{ text || t('buttons.cancel') }}
        </Button>
    </Space>
</template>
