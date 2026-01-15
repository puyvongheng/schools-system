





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
    <Space>
        <Button :type="type" :size="size" @click="handleClick">
           <template #icon>
                <EyeOutlined />
            </template>
            <!-- 👁️{{ text || t('buttons.view') }} -->
        </Button>
    </Space>
</template>
