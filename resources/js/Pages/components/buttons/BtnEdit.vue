<script setup>
import { defineProps, ref } from 'vue';
import { Button, Space, Modal } from 'ant-design-vue';
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { EditOutlined } from '@ant-design/icons-vue';

const props = defineProps({
    id: [String, Number],
    editRoute: String,        // optional
    text: { type: String },   // optional
    size: { type: String, default: 'small' },
    type: { type: String, default: 'primary' },
    useModal: { type: Boolean, default: false },
    modalTitle: { type: String, default: '' },
});

const { t } = useI18n();
const modalVisible = ref(false);

function openModal() {
    modalVisible.value = true;
}

function closeModal() {
    modalVisible.value = false;
}
</script>

<template>
    <Space>
        <Button 
            :type="type" 
            :size="size" 
            @click="useModal ? openModal() : null"
            style="background: linear-gradient(135deg, #faad14, #ffc53d); border: none; color: white; display: inline-flex; align-items: center; justify-content: center"
        >
            <template #icon>
                <EditOutlined />
            </template>
            <template v-if="!useModal && editRoute">
                <Link :href="route(editRoute, id)" style="color: inherit; margin-left: 4px">
                    {{ text }}
                </Link>
            </template>
            <template v-else-if="text">
                <span style="margin-left: 4px">{{ text }}</span>
            </template>
        </Button>

        <Modal v-model:open="modalVisible" :title="modalTitle || t('buttons.edit')" @cancel="closeModal">
            <slot>
                <p>No content provided</p>
            </slot>
        </Modal>
    </Space>
</template>
