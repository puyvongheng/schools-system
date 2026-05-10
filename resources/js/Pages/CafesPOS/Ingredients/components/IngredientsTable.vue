<script setup>
import { 
    ExperimentOutlined
} from '@ant-design/icons-vue'
import { useI18n } from 'vue-i18n'
import BtnEdit from '@/Pages/components/buttons/BtnEdit.vue'
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue'

const { t } = useI18n()
const props = defineProps({
    ingredients: { type: Array, required: true }
})

const emit = defineEmits(['edit', 'delete', 'receiveStock'])

const calculateMargin = (i) => {
    const cost = i.stock?.cost_price || 0;
    if (cost === 0 || i.price === 0) return 0;
    return (((i.price - cost) / i.price) * 100).toFixed(0);
};

const getMarginColor = (i) => {
    const margin = calculateMargin(i);
    if (margin > 50) return 'text-success';
    if (margin > 20) return 'text-primary';
    return 'text-danger';
};
</script>

<template>
    <a-table :data-source="ingredients" :pagination="{ pageSize: 10 }" size="middle" >
        <a-table-column :title="t('cafe.product_name')" :width="300">
            <template #default="{ record }">
                <div class="d-flex align-items-center gap-3 py-2">
                    <div class="rounded-4 bg-light overflow-hidden shadow-inner d-flex align-items-center justify-content-center" style="width:40px;height:40px">
                        <img v-if="record.image" :src="record.image.startsWith('/') ? '/storage' + record.image : record.image" class="w-100 h-100 object-fit-cover" />
                        <experiment-outlined v-else style="font-size: 20px; opacity: 0.2" />
                    </div>
                    <div class="flex-grow-1 text-truncate">
                        <div class="fw-black text-body mb-0 h6 text-truncate">{{ record.name }}</div>
                        <div class="small text-primary fw-bold uppercase opacity-75" style="font-size: 9px">{{ record.category?.name || t('cafe.ingredients') }}</div>
                    </div>
                </div>
            </template>
        </a-table-column>

        <a-table-column :title="t('cafe.inventory')" align="center">
            <template #default="{ record }">
                <div class="d-flex flex-column align-items-center">
                    <a-tag :color="(record.stock?.qty ?? 0) <= 10 ? 'error' : 'success'" class="rounded-pill border-0 px-3 fw-black m-0 shadow-sm">
                        {{ record.stock?.qty ?? 0 }} {{ record.unit_name || t('cafe.unit') }}
                    </a-tag>
                    <div v-if="record.stock?.qty <= 10" class="small text-danger fw-black uppercase mt-1 animate__animated animate__pulse animate__infinite" style="font-size: 8px">{{ t('cafe.low_stock') }}</div>
                </div>
            </template>
        </a-table-column>

        <a-table-column :title="t('cafe.cost_price')" align="center">
            <template #default="{ record }">
                <div class="fw-black text-secondary fs-6">${{ record.stock?.cost_price || '0.00' }}</div>
                <div class="small opacity-50 fw-bold uppercase" style="font-size: 9px">{{ t('cafe.average_cost') }}</div>
            </template>
        </a-table-column>

        <a-table-column :title="t('cafe.price')" align="center">
            <template #default="{ record }">
                <div class="fw-black text-primary fs-6">${{ record.price }}</div>
                <div class="small opacity-50 fw-bold uppercase" style="font-size: 9px">{{ t('cafe.unit') }}</div>
            </template>
        </a-table-column>

        <a-table-column :title="t('cafe.profit_margin')" align="center">
            <template #default="{ record }">
                <div class="fw-black" :class="getMarginColor(record)">
                    {{ calculateMargin(record) }}%
                </div>
            </template>
        </a-table-column>

        <a-table-column :title="t('cafe.actions')" align="right">
            <template #default="{ record }">
                <div class="d-flex gap-2 justify-content-end">
                    <a-button type="primary" shape="round" size="small" @click="emit('receiveStock', record)" class="px-3 fw-bold">{{ t('cafe.receive_stock') }}</a-button>
                    <BtnEdit size="small" @click="emit('edit', record)" />
                    <a-popconfirm :title="t('cafe.delete') + '?'" ok-type="danger" @confirm="emit('delete', record.id)">
                        <BtnDelete size="small" />
                    </a-popconfirm>
                </div>
            </template>
        </a-table-column>
    </a-table>
</template>







