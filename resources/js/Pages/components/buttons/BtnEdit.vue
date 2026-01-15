



<script setup>
import { defineProps, ref } from 'vue';
import { Button, Space, Modal } from 'ant-design-vue';
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
    import { EditOutlined } from '@ant-design/icons-vue';
const props = defineProps({
    id: [String, Number],
    editRoute: String,        // optional, can be ignored if using modal
    text: { type: String },   // optional, fallback to i18n
    size: { type: String, default: 'small' },
    type: { type: String, default: 'primary' },
    useModal: { type: Boolean, default: false }, // open popup instead of link
    modalTitle: { type: String, default: '' },   // optional modal title

});

const { t } = useI18n();
const modalVisible = ref(false);

function openModal() {
    if (!props) {
        // No props, just emit event to parent without showing modal
        emit('delete');
        return;
    }
    modalVisible.value = true;
}

function closeModal() {
    modalVisible.value = false;
}



</script>



<template>
    <Space>

        <Button :type="type" :size="size" @click="useModal ? openModal() : null">
           <template #icon>
                <EditOutlined />
            </template>
            <template v-if="!useModal & !props" >
                <Link :href="route(editRoute, id)">
                   <!-- {{ text || t('buttons.edit') }} -->
                </Link>
            </template>
            <template v-else >
               <!-- ✏️      {{ text || t('buttons.edit') }} -->
            </template>
        </Button>

        <!-- Modal -->
        <Modal v-model:open="modalVisible" :title="modalTitle || t('buttons.edit')" @cancel="closeModal">
            <!-- Slot content: passed from parent -->
            <slot>
                <p>No content provided</p>
            </slot>
        </Modal>
    </Space>

    <!-- :footer="null" -->
</template>
