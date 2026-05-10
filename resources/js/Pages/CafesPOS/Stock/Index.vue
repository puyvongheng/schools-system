<template>
    <AuthenticatedLayout :header-title="t('cafe.inventory')">
        <PageHeader :title="t('cafe.inventory')">
            <template #subTitle>{{ t('cafe.batch_details') }}</template>
        </PageHeader>


            <div class="mb-4">
                <a-input-search
                    v-model:value="search"
                    :placeholder="t('cafe.search')"
                    size="large"
                    class="rounded-pill overflow-hidden shadow-sm max-w-md"
                    allow-clear
                />
            </div>

                <a-table 
                    :data-source="filteredProducts" 
                    row-key="id" 
                    size="middle"
                    :expand-column-width="50"
                >
                    <template #expandColumnTitle>
                        <span class="small opacity-50">{{ t('cafe.batches') }}</span>
                    </template>
                    
                    <a-table-column :title="t('cafe.product_name')">
                        <template #default="{ record }">
                            <div class="d-flex align-items-center">
                                <a-avatar :src="record.image" :size="40" class="me-3">
                                    <template #icon><coffee-outlined /></template>
                                </a-avatar>
                                <div>
                                    <div class="fw-black text-primary">{{ record.name }}</div>
                                    <div class="small opacity-50 fw-bold">{{ record.category?.name ?? 'NO CATEGORY' }}</div>
                                </div>
                            </div>
                        </template>
                    </a-table-column>

                    <a-table-column :title="t('cafe.unit')">
                        <template #default="{ record }">
                            <div class="small fw-bold">{{ record.unit_name ?? t('cafe.unit') }}</div>
                            <div class="small opacity-50" v-if="record.subunit_name">
                                1 Unit = {{ record.conversion_factor }} {{ record.subunit_name }}
                            </div>
                        </template>
                    </a-table-column>

                    <a-table-column title="Total On Hand">
                        <template #default="{ record }">
                            <div class="h5 fw-black mb-0" :class="totalQty(record) <= 5 ? 'text-danger' : 'text-success'">
                                {{ totalQty(record) }} <small class="fw-bold opacity-50">{{ record.unit_name ?? t('cafe.unit') }}</small>
                            </div>
                        </template>
                    </a-table-column>

                    <a-table-column :title="t('cafe.actions')" :width="180">
                        <template #default="{ record }">
                            <a-button type="primary" size="small" class="rounded-pill px-3" @click="openAddBatch(record)">
                                <plus-outlined /> {{ t('cafe.receive_stock') }}
                            </a-button>
                        </template>
                    </a-table-column>

                    <!-- Expanded Batches Table -->
                    <template #expandedRowRender="{ record }">
                        <div class="p-3 bg-white mx-3 mb-3 rounded-4 shadow-sm border border-secondary-subtle">
                            <div class="h6 fw-black text-uppercase small mb-3 opacity-50 border-bottom pb-2">{{ t('cafe.batch_details') }}</div>
                            <a-table :data-source="record.batches" :pagination="false" size="small" class="small-table">
                                <a-table-column :title="t('cafe.date_received')" data-index="purchase_date" />
                                <a-table-column :title="t('cafe.supplier')" data-index="supplier_name" />
                                <a-table-column :title="t('cafe.cost_price')" data-index="cost_price">
                                    <template #default="{ text }"><span class="fw-bold text-danger">${{ text }}</span></template>
                                </a-table-column>
                                <a-table-column title="Sale Price" data-index="selling_price">
                                    <template #default="{ text }"><span class="fw-bold text-success">${{ text }}</span></template>
                                </a-table-column>
                                <a-table-column title="Qty (Units)" data-index="qty_units" />
                                <a-table-column title="Qty (Sub)" data-index="qty_subunits" />
                                <a-table-column :title="t('cafe.expiry')" data-index="expiry_date">
                                    <template #default="{ text }">
                                        <a-tag :color="isExpired(text) ? 'red' : 'default'">{{ text ?? '—' }}</a-tag>
                                    </template>
                                </a-table-column>
                            </a-table>
                        </div>
                    </template>
                </a-table>

        <!-- Add Batch Modal -->
        <a-modal v-model:open="showBatchModal" :title="t('cafe.receive_stock') + ': ' + selectedProduct?.name" @ok="submitBatch" centered width="600px" class="premium-modal">
            <template #footer>
                <a-button @click="showBatchModal = false">{{ t('cafe.cancel') }}</a-button>
                <a-button type="primary" class="rounded-pill px-4 shadow-primary border-0" :loading="processing" @click="submitBatch">
                    {{ t('cafe.receive_stock') }}
                </a-button>
            </template>
            <a-form layout="vertical" class="mt-3">
                <div class="row g-3">
                    <div class="col-md-6">
                        <a-form-item :label="t('cafe.supplier')">
                            <a-input v-model:value="batchForm.supplier_name" :placeholder="t('cafe.supplier')" size="large" />
                        </a-form-item>
                    </div>
                    <div class="col-md-6">
                        <a-form-item :label="t('cafe.date_received')">
                            <a-date-picker v-model:value="batchForm.purchase_date" class="w-100" size="large" value-format="YYYY-MM-DD" />
                        </a-form-item>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <a-form-item :label="t('cafe.cost_price')">
                            <a-input-number v-model:value="batchForm.cost_price" :min="0" class="w-100" size="large" prefix="$" />
                        </a-form-item>
                    </div>
                    <div class="col-md-6">
                        <a-form-item label="Selling Price (Unit)">
                            <a-input-number v-model:value="batchForm.selling_price" :min="0" class="w-100" size="large" prefix="$" />
                        </a-form-item>
                    </div>
                </div>
                <div class="row g-3 border-top pt-3 mt-2">
                    <div class="col-md-6">
                        <a-form-item :label="'Quantity (' + (selectedProduct?.unit_name ?? t('cafe.unit')) + ')'">
                            <a-input-number v-model:value="batchForm.qty_units" :min="0" class="w-100" size="large" />
                        </a-form-item>
                    </div>
                    <div class="col-md-6">
                        <a-form-item :label="'Quantity (' + (selectedProduct?.subunit_name ?? t('cafe.subunit')) + ')'">
                            <a-input-number v-model:value="batchForm.qty_subunits" :min="0" class="w-100" size="large" />
                        </a-form-item>
                    </div>
                </div>
                <a-form-item :label="t('cafe.expiry')">
                    <a-date-picker v-model:value="batchForm.expiry_date" class="w-100" size="large" value-format="YYYY-MM-DD" />
                </a-form-item>
                <a-form-item :label="t('cafe.notes')">
                    <a-textarea v-model:value="batchForm.notes" rows="2" placeholder="Storage location, lot number..." />
                </a-form-item>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed, reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { 
    PlusOutlined, CoffeeOutlined, SearchOutlined, 
    MoreOutlined, WarningOutlined 
} from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import dayjs from 'dayjs';

const { t } = useI18n();
const props = defineProps(['products']);

const search = ref('');
const showBatchModal = ref(false);
const processing = ref(false);
const selectedProduct = ref(null);

const batchForm = reactive({
    supplier_name: '',
    purchase_date: dayjs().format('YYYY-MM-DD'),
    expiry_date: null,
    cost_price: 0,
    selling_price: 0,
    qty_units: 0,
    qty_subunits: 0,
    notes: ''
});

const filteredProducts = computed(() =>
    search.value
        ? props.products.filter(p => 
            p.name.toLowerCase().includes(search.value.toLowerCase()) || 
            (p.category && p.category.name.toLowerCase().includes(search.value.toLowerCase()))
          )
        : props.products
);

const totalQty = (p) => {
    return (p.batches ?? []).reduce((acc, b) => acc + (b.qty_units ?? 0), 0);
};

const isExpired = (date) => {
    if (!date) return false;
    return dayjs().isAfter(dayjs(date));
};

const openAddBatch = (p) => {
    selectedProduct.value = p;
    Object.assign(batchForm, {
        supplier_name: '',
        purchase_date: dayjs().format('YYYY-MM-DD'),
        expiry_date: null,
        cost_price: 0,
        selling_price: p.price ?? 0,
        qty_units: 0,
        qty_subunits: 0,
        notes: ''
    });
    showBatchModal.value = true;
};

const submitBatch = () => {
    processing.value = true;
    router.post(route('cafes-pos.stock.store-batch', selectedProduct.value.id), batchForm, {
        onSuccess: () => {
            message.success(t('cafe.success'));
            showBatchModal.value = false;
        },
        onFinish: () => processing.value = false
    });
};
</script>

<style scoped>
.fw-black { font-weight: 900; }
.letter-tight { letter-spacing: -2px; }
.shadow-primary { box-shadow: 0 8px 24px -8px rgba(var(--bs-primary-rgb), 0.5) !important; }

:deep(.ant-table) { background: transparent !important; }

.small-table :deep(.ant-table-thead > tr > th) {
    background: rgba(var(--bs-primary-rgb), 0.05) !important;
}

/* Modal styling */
:deep(.premium-modal .ant-modal-content) {
    border-radius: 24px;
    background: var(--bs-body-bg);
}
</style>






