<script setup>
import { defineProps, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { EditOutlined } from '@ant-design/icons-vue';
import { Link } from '@inertiajs/vue3';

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
    <div class="btn-edit-wrapper">
        <a-tooltip :title="text || t('edit')" placement="top">
            <a-button 
                :type="type" 
                :size="size" 
                @click="useModal ? openModal() : null"
                class="btn-edit-premium"
            >
                <template #icon>
                    <EditOutlined />
                </template>
                <template v-if="!useModal && editRoute">
                    <Link :href="route(editRoute, id)" class="btn-link">
                        {{ text }}
                    </Link>
                </template>
                <template v-else-if="text">
                    <span class="btn-text">{{ text }}</span>
                </template>
            </a-button>
        </a-tooltip>

        <a-modal v-model:horizontal="modalVisible" v-model:open="modalVisible" :title="modalTitle || t('edit')" @cancel="closeModal" centered>
            <slot>
                <div class="p-4 text-center">
                    <p class="text-gray-500">No content provided</p>
                </div>
            </slot>
            <template #footer>
                <a-button @click="closeModal">{{ t('close') }}</a-button>
            </template>
        </a-modal>
    </div>
</template>

<style scoped>
.btn-edit-wrapper {
    display: inline-block;
}

.btn-edit-premium {
    background: linear-gradient(135deg, #faad14, #ffc53d);
    border: none;
    color: white;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    box-shadow: 0 2px 8px rgba(250, 173, 20, 0.2);
}

.btn-edit-premium:hover {
    transform: scale(1.1) translateY(-1px);
    box-shadow: 0 5px 15px rgba(250, 173, 20, 0.4);
    background: linear-gradient(135deg, #ffc53d, #faad14);
    color: white !important;
}

.btn-edit-premium:active {
    transform: scale(0.95);
}

.btn-link {
    color: inherit;
    margin-left: 4px;
    text-decoration: none;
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
