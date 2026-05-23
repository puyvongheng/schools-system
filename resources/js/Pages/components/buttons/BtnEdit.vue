<script setup>
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { EditOutlined } from '@ant-design/icons-vue';
import Btn from './Btn.vue';

const props = defineProps({
    id: [String, Number],
    editRoute: String,
    text: { type: String },
    size: { type: String, default: 'middle' },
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
    <div class="btn-edit-wrapper">
        <Btn 
            :type="type" 
            :size="size" 
            @click="useModal ? openModal() : null"
            :route-name="!useModal ? editRoute : null"
            :route-params="!useModal ? id : null"
            :text="text"
            :icon-name="EditOutlined"
            :tooltip="text || t('edit')"
            gradient="warning"
        />

        <a-modal v-model:horizontal="modalVisible" v-model:open="modalVisible" :title="modalTitle || t('edit')" @cancel="closeModal" centered>
            <slot>
                <div class="p-4 text-center">
                    <p class="text-gray-500">No content provided</p>
                </div>
            </slot>
            <template #footer>
                <Btn @click="closeModal" :text="t('close')" />
            </template>
        </a-modal>
    </div>
</template>

<style scoped>
.btn-edit-wrapper {
    display: inline-block;
}
</style>






