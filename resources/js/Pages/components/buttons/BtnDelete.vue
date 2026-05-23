<script setup>
import { Modal, message } from 'ant-design-vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { DeleteOutlined } from '@ant-design/icons-vue';
import Btn from './Btn.vue';

const props = defineProps({
    id: [String, Number],
    deleteRoute: String,
    text: { type: String },
    size: { type: String, default: 'middle' }
});

const emit = defineEmits(['delete']);
const { t } = useI18n();

function destroy() {
    if (!props.id && !props.deleteRoute) {
        emit('delete');
        return;
    }
    Modal.confirm({
        title: t('buttons.delete_confirmation') || 'Are you sure?',
        okText: t('buttons.yes') || 'Yes',
        cancelText: t('buttons.no') || 'No',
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
    <Btn 
        type="primary" 
        danger 
        :size="size" 
        @click="destroy"
        :text="text"
        :icon-name="DeleteOutlined"
        :tooltip="text || t('delete')"
        tooltip-color="#ff4d4f"
        gradient="danger"
    />
</template>






