<script setup>
import { defineProps, defineEmits } from 'vue';
import { Modal, message } from 'ant-design-vue';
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
    <a-tooltip :title="text || t('delete')" placement="top" color="#ff4d4f">
        <a-button 
            type="primary" 
            danger 
            :size="size" 
            @click="destroy"
            class="btn-delete-premium"
        >
            <template #icon>
                <DeleteOutlined />
            </template>
            <span v-if="text" class="btn-text">{{ text }}</span>
        </a-button>
    </a-tooltip>
</template>

<style scoped>
.btn-delete-premium {
    background: linear-gradient(135deg, #ff4d4f, #ff7875);
    border: none;
    color: white;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    box-shadow: 0 2px 8px rgba(255, 77, 79, 0.2);
}

.btn-delete-premium:hover {
    transform: scale(1.1) translateY(-1px);
    box-shadow: 0 5px 15px rgba(255, 77, 79, 0.4);
    background: linear-gradient(135deg, #ff7875, #ff4d4f);
    color: white !important;
}

.btn-delete-premium:active {
    transform: scale(0.95);
}

.btn-text {
    margin-left: 4px;
}

/* Tooltip animation refinement */
:deep(.ant-tooltip-inner) {
    border-radius: 8px;
    font-weight: 600;
}
</style>
