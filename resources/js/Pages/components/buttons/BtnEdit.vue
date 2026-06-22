<script setup>
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { EditOutlined } from '@ant-design/icons-vue';
import Btn from './Btn.vue';
const props = defineProps({
    id: [String, Number],
    editRoute: String,
    text: { type: String },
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
</script>
<template>
        <Btn 
            :type="type" 
            :size="size" 
            @click="useModal ? openModal() : null"
            :route-name="!useModal ? editRoute : null"
            :route-params="!useModal ? id : null"
            :text="text"
            :icon-name="EditOutlined"
            :tooltip="text || t('edit')"
        />
</template>




