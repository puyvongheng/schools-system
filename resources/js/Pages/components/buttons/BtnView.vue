





<script setup>
import { defineProps, defineEmits } from 'vue';
import { Button, Space } from 'ant-design-vue';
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
    <Button :type="type" :size="size" @click="handleClick" style="background: linear-gradient(135deg, #1890ff, #40a9ff); border: none; color: white; display: inline-flex; align-items: center; justify-content: center">
        <template #icon>
            <EyeOutlined />
        </template>
    </Button>
</template>
