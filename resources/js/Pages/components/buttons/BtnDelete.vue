<script setup>
import { defineProps, defineEmits } from 'vue';
import { Button, Modal, message } from 'ant-design-vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { DeleteOutlined } from '@ant-design/icons-vue';

const props = defineProps({
    id: [String, Number],
    deleteRoute: String,
    text: { type: String },
    size: { type: String, default: 'small' }
});

const emit = defineEmits(['delete']);
const { t } = useI18n();

function destroy() {
    if (!props.id && !props.deleteRoute) {
        emit('delete');
        return;
    }
    Modal.confirm({
        title: t('buttons.delete_confirmation'),
        okText: t('buttons.yes'),
        cancelText: t('buttons.no'),
        okType: 'danger',
        onOk() {
            if (props.deleteRoute && props.id !== undefined) {
                router.delete(route(props.deleteRoute, props.id), {
                    onSuccess: () => message.success(t('buttons.deleted_success')),
                    onError: (errors) => message.error(errors?.message || t('buttons.deleted_failed'))
                });
            } else {
                emit('delete');
            }
        }
    });
}
</script>

<template>
    <Button 
        type="primary" 
        danger 
        :size="size" 
        @click="destroy"
        style="background: linear-gradient(135deg, #ff4d4f, #ff7875); border: none; color: white; display: inline-flex; align-items: center; justify-content: center"
    >
        <template #icon>
            <DeleteOutlined />
        </template>
        <span v-if="text" style="margin-left: 4px">{{ text }}</span>
    </Button>
</template>
