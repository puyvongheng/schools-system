<script setup>
import { defineProps, defineEmits } from 'vue';
import { Button, Space, Modal, message } from 'ant-design-vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
    import { DeleteOutlined } from '@ant-design/icons-vue';
const props = defineProps({
    id: [String, Number],
    deleteRoute: String,
    text: { type: String }   // optional custom text
});

const emit = defineEmits(['delete']); // parent can handle deletion
const { t } = useI18n();

function destroy() {

    if (!props.id && !props.deleteRoute) {
        // No props, just emit event to parent without showing modal
        emit('delete');
        return;
    }
    Modal.confirm({
        title: t('buttons.delete_confirmation'),
        okText: t('buttons.yes'),
        cancelText: t('buttons.no'),
        onOk() {
            if (props.deleteRoute && props.id !== undefined) {
                // If props provided, handle deletion via Inertia
                router.delete(route(props.deleteRoute, props.id), {
                    onSuccess: () => message.success(t('buttons.deleted_success')),
                    onError: (errors, response) => {
                        if (response?.status === 404) {
                            message.error('Item not found (404)');
                        } else {
                            message.error(errors?.message || t('buttons.deleted_failed'));
                        }
                    }
                });
            } else {
                // No props: emit event to parent
                emit('delete');
            }
        }
    });
}
</script>

<template>
    <Space>
        <Button type="primary" danger size="small" @click="destroy">
           <template #icon>
                <DeleteOutlined />
            </template>

            <!-- 
            {{ text || t('buttons.delete') }} -->
        </Button>
    </Space>
</template>
