<script setup>
import { useI18n } from 'vue-i18n';
import { ReloadOutlined } from '@ant-design/icons-vue';
import Btn from './Btn.vue';

const props = defineProps({
    text: { type: String },
    size: { type: String, default: 'middle' },
    type: { type: String, default: 'default' },
});

const emit = defineEmits(['click']);
const { t } = useI18n();
</script>

<template>
    <Btn 
        :type="type" 
        :size="size" 
        @click="emit('click')"
        :icon-name="ReloadOutlined"
    />
            <!-- :text="text || t('buttons.reset')" -->

</template>






