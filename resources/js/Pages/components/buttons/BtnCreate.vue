<script setup>
import { defineProps, defineEmits } from 'vue';
import { Button, Space } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';
import { PlusOutlined } from '@ant-design/icons-vue';

const props = defineProps({
    text: { type: String },            // fallback to i18n
    size: { type: String, default: 'middle' },
    type: { type: String, default: 'primary' },
});

const emit = defineEmits(['click']); // emit click event

const { t } = useI18n();

function handleClick() {
    emit('click');
}
</script>

<template>
    <Space>
        <Button :type="type" :size="size" shape="round" @click="handleClick"  style="background:linear-gradient(135deg,#6366f1,#8b5cf6);border:none" >
       <PlusOutlined />
            {{ text || t('buttons.create') }}
        </Button>
    </Space>
</template>

