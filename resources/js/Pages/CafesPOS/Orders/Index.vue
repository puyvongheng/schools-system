<template>
    <AuthenticatedLayout :header-title="t('cafe.orders')">
        <PageHeader :title="t('cafe.orders')">
            <template #subTitle>{{ t('cafe.pending_service') }}</template>
            <template #extra>
                <BtnCreate @click="showCreate = true"/>
                   
              
            </template>
        </PageHeader>

    
                <a-table :data-source="orders.data" row-key="id" :pagination="{ total: orders.total, pageSize: orders.per_page, current: orders.current_page, onChange: changePage }" size="middle">
                    <a-table-column :title="t('cafe.order_no')" data-index="id" :width="100">
                        <template #default="{ text }">
                            <Link :href="route('cafes-pos.orders.show', text)">
                                <span class="fw-black text-primary pointer hover-underline">#{{ text }}</span>
                            </Link>
                        </template>
                    </a-table-column>
                    <a-table-column :title="t('cafe.table_location')">
                        <template #default="{ record }">
                            <div class="small opacity-50" v-if="record.table">{{ record.table.table_number }} ({{ record.table.capacity }} {{ t('cafe.occupied') }})</div>
                            <div class="small opacity-50 text-uppercase fw-bold text-info" v-else>{{ t('cafe.' + record.order_type) }}</div>
                        </template>
                    </a-table-column>
                    <a-table-column :title="t('cafe.order_type')" data-index="order_type">
                        <template #default="{ text }">
                            <a-tag :color="typeColor(text)" class="rounded-pill border-0 px-2 fw-bold text-uppercase" style="font-size:10px">
                                {{ t('cafe.' + text) }}
                            </a-tag>
                        </template>
                    </a-table-column>
                    <a-table-column :title="t('cafe.total_bill')" data-index="total">
                        <template #default="{ text }"><span class="fw-black text-success fs-5">${{ text }}</span></template>
                    </a-table-column>
                    <a-table-column :title="t('cafe.status')" data-index="status">
                        <template #default="{ text }">
                            <a-tag :color="statusColor(text)" class="rounded-pill border-0 px-2 fw-bold text-uppercase" style="font-size:10px">
                                {{ text }}
                            </a-tag>
                        </template>
                    </a-table-column>
                    <a-table-column :title="t('cafe.time_passed')">
                        <template #default="{ record }">{{ fmtTime(record.created_at) }}</template>
                    </a-table-column>
                    <a-table-column :title="t('cafe.actions')" :width="200">
                        <template #default="{ record }">
                            <div class="d-flex gap-2">
                                <Link :href="route('cafes-pos.orders.show', record.id)">
                                    <a-button shape="circle"><eye-outlined /></a-button>
                                </Link>
                                <a-select borderless :value="record.status" style="width:120px" class="status-select rounded-pill" @change="(v) => updateStatus(record.id, v)">
                                    <a-select-option v-for="s in ['pending', 'preparing', 'served', 'paid', 'cancelled']" :key="s" :value="s">
                                        <span class="text-uppercase fw-bold" style="font-size:10px">{{ s }}</span>
                                    </a-select-option>
                                </a-select>
                                <a-popconfirm :title="t('cafe.delete') + '?'" ok-type="danger" @confirm="deleteOrder(record.id)">
                                    <BtnDelete size="small" />
                                </a-popconfirm>
                            </div>
                        </template>
                    </a-table-column>
                </a-table>
    
        <!-- New Order Modal -->
        <a-modal v-model:open="showCreate" :title="t('cafe.process_order')" @ok="submit" :confirm-loading="processing" width="700px" centered class="premium-modal">
            <template #footer>
                <a-button @click="showCreate = false">{{ t('cafe.cancel') }}</a-button>
                <a-button type="primary" class="rounded-pill px-4 shadow-primary border-0" :loading="processing" @click="submit">
                    {{ t('cafe.process_order') }}
                </a-button>
            </template>
            <a-form layout="vertical" class="mt-3">
                <div class="row g-4">
                    <div class="col-md-6">
                        <a-form-item :label="t('cafe.order_type')" required>
                            <a-radio-group v-model:value="form.order_type" button-style="solid" class="w-100 d-flex">
                                <a-radio-button value="dine_in" class="flex-fill text-center">{{ t('cafe.dine_in') }}</a-radio-button>
                                <a-radio-button value="take_away" class="flex-fill text-center">T/A</a-radio-button>
                                <a-radio-button value="delivery" class="flex-fill text-center">Deliv.</a-radio-button>
                            </a-radio-group>
                        </a-form-item>
                    </div>
                    <div class="col-md-6" v-if="form.order_type === 'dine_in'">
                        <a-form-item :label="t('cafe.table_location')">
                            <a-select v-model:value="form.table_id" allow-clear :placeholder="t('cafe.available')" size="large">
                                <a-select-option v-for="tbl in availableTables" :key="tbl.id" :value="tbl.id">{{ tbl.table_number }} ({{ tbl.capacity }} seats)</a-select-option>
                            </a-select>
                        </a-form-item>
                    </div>
                </div>

                <div class="h6 fw-black text-uppercase tracking-wider opacity-50 mb-3 mt-2">{{ t('cafe.items') }}</div>
                <div class="items-list custom-scrollbar pe-2" style="max-height: 300px; overflow-y:auto">
                    <div v-for="(item, i) in form.items" :key="i" class="d-flex gap-3 align-items-center mb-3 p-3 rounded-4 bg-light shadow-sm">
                        <div class="flex-grow-1">
                            <a-select v-model:value="item.product_id" :placeholder="t('cafe.product_name')" size="large" class="w-100">
                                <a-select-option v-for="p in availableProducts" :key="p.id" :value="p.id">
                                    <div class="d-flex justify-content-between">
                                        <span>{{ p.name }}</span>
                                        <span class="fw-black text-primary">${{ p.price }}</span>
                                    </div>
                                </a-select-option>
                            </a-select>
                        </div>
                        <div style="width: 100px">
                            <a-input-number v-model:value="item.qty" :min="1" size="large" class="w-100" />
                        </div>
                        <a-button shape="circle" danger type="text" @click="removeItem(i)"><minus-outlined /></a-button>
                    </div>
                </div>
                <a-button type="dashed" block @click="addItem" size="large" class="rounded-pill mt-2">
                    <plus-outlined /> {{ t('cafe.add_product') }}
                </a-button>

                <div class="mt-4 p-3 rounded-4 bg-primary bg-opacity-10 d-flex justify-content-between align-items-center">
                    <span class="fw-black text-uppercase small opacity-50">{{ t('cafe.subtotal') }}</span>
                    <span class="h4 fw-black text-primary mb-0">${{ estimatedTotal.toFixed(2) }}</span>
                </div>
            </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, reactive, computed } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { PlusOutlined, MinusOutlined, EyeOutlined, DeleteOutlined } from '@ant-design/icons-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import BtnDelete from '@/Pages/components/buttons/BtnDelete.vue';
import dayjs from 'dayjs';
import relativeTime from 'dayjs/plugin/relativeTime';
import { message } from 'ant-design-vue';

dayjs.extend(relativeTime);
const { t } = useI18n();
const props = defineProps(['orders', 'tables', 'products']);

const showCreate = ref(false);
const processing = ref(false);

const form = reactive({
    order_type: 'dine_in',
    table_id: null,
    items: [{ product_id: null, qty: 1 }],
    discount: 0,
});

const availableTables   = computed(() => (props.tables ?? []).filter(tbl => tbl.status === 'available'));
const availableProducts = computed(() => props.products ?? []);

const estimatedTotal = computed(() => {
    return form.items.reduce((acc, item) => {
        const prod = availableProducts.value.find(p => p.id === item.product_id);
        return acc + (prod ? prod.price * item.qty : 0);
    }, 0);
});

const addItem    = () => form.items.push({ product_id: null, qty: 1 });
const removeItem = (i) => form.items.splice(i, 1);

const submit = () => {
    processing.value = true;
    router.post(route('cafes-pos.orders.store'), form, {
        onSuccess: () => {
            message.success(t('cafe.success'));
            showCreate.value = false;
            Object.assign(form, { order_type: 'dine_in', table_id: null, items: [{ product_id: null, qty: 1 }] });
        },
        onFinish: () => processing.value = false
    });
};

const updateStatus = (id, status) => router.post(route('cafes-pos.orders.update-status', id), { status }, {
    onSuccess: () => message.success(t('cafe.success'))
});

const deleteOrder  = (id) => router.delete(route('cafes-pos.orders.destroy', id), {
    onSuccess: () => message.success(t('cafe.success'))
});

const changePage   = (page) => router.get(route('cafes-pos.orders.index'), { page }, { preserveState: true });
const fmtTime      = (d) => dayjs(d).fromNow();

const statusColor = (s) => ({ pending:'orange', preparing:'blue', served:'cyan', paid:'green', cancelled:'red' }[s] ?? 'default');
const typeColor   = (type) => ({ dine_in:'purple', take_away:'geekblue', delivery:'volcano', online:'magenta' }[type] ?? 'default');
</script>

<style scoped>
.fw-black { font-weight: 900; }
.letter-tight { letter-spacing: -2px; }
.shadow-primary { box-shadow: 0 8px 24px -8px rgba(var(--bs-primary-rgb), 0.5) !important; }

:deep(.ant-table) { background: transparent !important; }

.status-select :deep(.ant-select-selector) {
    border-radius: 50px !important;
    background: rgba(var(--bs-primary-rgb), 0.05) !important;
    border: none !important;
    font-weight: 900;
}
</style>






