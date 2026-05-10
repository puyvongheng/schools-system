<script setup>
import { ref, reactive, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { 
    ExperimentOutlined, 
    AlertOutlined, 
    DollarOutlined,
    HistoryOutlined
} from '@ant-design/icons-vue';
import { message } from 'ant-design-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Pages/components/PageHeader.vue';
import BtnCreate from '@/Pages/components/buttons/BtnCreate.vue';
import DashboardStats from '@/Pages/components/dashboard/DashboardStats.vue';
import IngredientsTable from './components/IngredientsTable.vue';
import { isDarkMode } from '@/theme/store/theme';

const { t } = useI18n();
const props = defineProps(['ingredients', 'categories', 'available_tags']);

// State
const showModal = ref(false);
const showStockModal = ref(false);
const selected = ref(null);
const processing = ref(false);

const dashboardStats = computed(() => [
    { 
        title: t('cafe.items'), 
        value: props.ingredients.length, 
        icon: ExperimentOutlined, 
        color: '#6366f1',
        trend: 'Total',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #1e1b4b 0%, #111827 100%)' : 'linear-gradient(135deg, #e0e7ff 0%, #ffffff 100%)'
    },
    { 
        title: t('cafe.low_stock'), 
        value: props.ingredients.filter(i => (i.stock?.qty || 0) <= 10).length, 
        icon: AlertOutlined, 
        color: '#ef4444',
        trend: 'Warning',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #450a0a 0%, #111827 100%)' : 'linear-gradient(135deg, #fee2e2 0%, #ffffff 100%)'
    },
    { 
        title: 'Inventory Value', 
        value: '$' + props.ingredients.reduce((acc, i) => acc + ((i.stock?.qty || 0) * (i.stock?.cost_price || 0)), 0).toFixed(2), 
        icon: DollarOutlined, 
        color: '#10b981',
        trend: 'Assets',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #064e3b 0%, #111827 100%)' : 'linear-gradient(135deg, #d1fae5 0%, #ffffff 100%)'
    },
    { 
        title: t('cafe.view_history'), 
        value: 'Activity', 
        icon: HistoryOutlined, 
        color: '#f59e0b',
        trend: 'Today',
        bg: isDarkMode.value ? 'linear-gradient(135deg, #451a03 0%, #111827 100%)' : 'linear-gradient(135deg, #fef3c7 0%, #ffffff 100%)'
    }
]);

const form = reactive({
    id: null, name: '', category_id: null, price: 0, unit_name: '', is_available: true
});

const stockForm = reactive({ qty_units: 0, cost_price: 0 });

// Logic
const openCreate = () => {
    Object.assign(form, { id: null, name: '', category_id: null, price: 0, unit_name: '', is_available: true });
    showModal.value = true;
};

const editIngredient = (i) => {
    Object.assign(form, { id: i.id, name: i.name, category_id: i.category_id, price: i.price, unit_name: i.unit_name, is_available: i.is_available });
    showModal.value = true;
};

const openStock = (i) => {
    selected.value = i;
    stockForm.qty_units = 0;
    stockForm.cost_price = i.stock?.cost_price || 0;
    showStockModal.value = true;
};

const submit = () => {
    processing.value = true;
    const url = form.id ? route('cafes-pos.products.update', form.id) : route('cafes-pos.products.store');
    router.post(url, { ...form, _method: form.id ? 'put' : 'post' }, {
        onSuccess: () => { message.success(t('cafe.success')); showModal.value = false; },
        onFinish: () => processing.value = false
    });
};

const submitStock = () => {
    router.post(route('cafes-pos.stock.store-batch', selected.value.id), {
        ...stockForm,
        purchase_date: new Date().toISOString().split('T')[0]
    }, {
        onSuccess: () => { message.success(t('cafe.success')); showStockModal.value = false; }
    });
};

const deleteIngredient = (id) => router.delete(route('cafes-pos.products.destroy', id), { onSuccess: () => message.success(t('cafe.success')) });
</script>

<template>
    <AuthenticatedLayout :header-title="t('cafe.ingredients')">
        <PageHeader :title="t('cafe.ingredients')">
            <template #subTitle>{{ t('cafe.recipe') }}</template>
            <template #extra>
                <BtnCreate size="large" @click="openCreate">
                    {{ t('cafe.add_product') }}
                </BtnCreate>
            </template>
        </PageHeader>

            <!-- STATS GRID -->
            <DashboardStats :stats="dashboardStats" />

            <!-- Main Inventory Table -->
            <div class="mt-8">
                    <IngredientsTable 
                        :ingredients="ingredients" 
                        @edit="editIngredient" 
                        @delete="deleteIngredient" 
                        @receive-stock="openStock" 
                    />
            </div>

        <!-- Create / Edit Modal -->
        <a-modal v-model:open="showModal" :title="form.id ? t('cafe.edit_product') : t('cafe.add_product')" @ok="submit" :confirm-loading="processing" centered width="500px">
            <a-form layout="vertical" class="mt-3">
                <a-form-item :label="t('cafe.product_name')" required>
                    <a-input v-model:value="form.name" :placeholder="t('cafe.product_name')" size="large" class="rounded-pill px-4" />
                </a-form-item>
                <div class="row">
                    <div class="col-6">
                        <a-form-item :label="t('cafe.unit')">
                            <a-input v-model:value="form.unit_name" :placeholder="t('cafe.unit')" size="large" class="rounded-pill px-4" />
                        </a-form-item>
                    </div>
                    <div class="col-6">
                        <a-form-item :label="t('cafe.price') + ' ($)'">
                             <a-input-number v-model:value="form.price" :min="0" class="w-100 rounded-pill px-2" size="large" />
                        </a-form-item>
                    </div>
                </div>
                <a-form-item :label="t('cafe.category')">
                     <a-select v-model:value="form.category_id" :placeholder="t('cafe.category')" size="large" class="rounded-pill">
                         <a-select-option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</a-select-option>
                     </a-select>
                </a-form-item>
            </a-form>
        </a-modal>

        <!-- Stock Logic Modal -->
        <a-modal v-model:open="showStockModal" :title="t('cafe.receive_stock') + ': ' + selected?.name" @ok="submitStock" centered>
             <a-form layout="vertical">
                 <div class="alert alert-info border-0 rounded-4 shadow-inner small">
                    {{ t('cafe.batch_details') }}
                 </div>
                 <a-form-item :label="t('cafe.inventory')">
                     <a-input-number v-model:value="stockForm.qty_units" :min="0" class="w-100 rounded-pill" size="large" />
                 </a-form-item>
                 <a-form-item :label="t('cafe.cost_price') + ' ($)'">
                      <a-input-number v-model:value="stockForm.cost_price" :min="0" class="w-100 rounded-pill" size="large" />
                 </a-form-item>
             </a-form>
        </a-modal>
    </AuthenticatedLayout>
</template>

<style scoped>

.mt-8 { margin-top: 32px; }

</style>






