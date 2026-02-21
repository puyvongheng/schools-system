<script setup>
import { ref } from 'vue';
import { useForm, router, Link } from '@inertiajs/vue3';
import { 
    Descriptions, Tag, Table, Button, Modal, 
    Form, InputNumber, Input, message, Space, Card, Divider
} from 'ant-design-vue';
import { 
    ArrowLeftOutlined, PlusOutlined, HistoryOutlined,
    ShoppingOutlined, InfoCircleOutlined, DatabaseOutlined
} from '@ant-design/icons-vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    product: Object
});

const isModalVisible = ref(false);
const selectedVariant = ref(null);

const stockForm = useForm({
    variant_id: null,
    quantity: 1,
    reason: ''
});

const showStockModal = (variant) => {
    selectedVariant.value = variant;
    stockForm.variant_id = variant.id;
    stockForm.quantity = 1;
    stockForm.reason = '';
    isModalVisible.value = true;
};

const handleAddStock = () => {
    stockForm.post(`/admin/products/${props.product.id}/add-stock`, {
        onSuccess: () => {
            message.success('Stock updated successfully');
            isModalVisible.value = false;
        },
        onError: (err) => {
            console.error(err);
            message.error('Failed to update stock');
        }
    });
};

const columns = [
    { title: 'SKU', dataIndex: 'sku', key: 'sku' },
    { title: 'Variant', key: 'variant_name' },
    { title: 'Current Stock', dataIndex: 'stock', key: 'stock' },
    { title: 'Price', dataIndex: 'price', key: 'price' },
    { title: 'Action', key: 'action' }
];

const getVariantDisplay = (variant) => {
    const values = variant.attribute_values || variant.attributeValues;
    if (values && values.length > 0) {
        return values.map(av => av.value).join(' / ');
    }
    return variant.variant_name || 'Default Product';
};
</script>

<template>
    <AuthenticatedLayout header-title="Product Details">
        <div class="p-6 max-w-7xl mx-auto">
            <!-- Header with Back Button -->
    


     <a-page-header
        title=" Products"
        sub-title='{{  product.name }}'
        style="padding: 0 0 24px 0;"
      >
        <template #extra>
          <a-space>

               <Link href="/admin/products" class="text-secondary hover:text-primary transition-colors">
                        <ArrowLeftOutlined style="font-size: 20px" />
                    </Link>
          <Link :href="route('admin.stock-logs.index', { product_id: product.id })">
                        <a-button shape="round">
                            <template #icon><HistoryOutlined /></template>
                            History
                        </a-button>
                    </Link>

          </a-space>
        </template>
        </a-page-header>






            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <a-row>
                    <a-col :lg="12">

                           <Card class="border-0 shadow-sm rounded-xl overflow-hidden mb-6">
                        <div class="aspect-square bg-slate-50 relative overflow-hidden flex items-center justify-center">
                            <img 
                                :src="product.image ? `/storage/${product.image}` : '/images/default-product.png'" 
                                class="w-full h-full object-contain"
                                :alt="product.name"
                            />
                        </div>
                        <div class="p-4">
                            <Descriptions title="Product Info" :column="1" size="small">
                                <Descriptions.Item label="Category">
                                    <Tag color="blue">{{ product.category?.name || 'N/A' }}</Tag>
                                </Descriptions.Item>
                                <Descriptions.Item label="Base Price">
                                    <span class="font-bold text-lg">${{ product.price }}</span>
                                </Descriptions.Item>
                                <Descriptions.Item label="Total Stock">
                                    <Tag :color="product.variants.reduce((acc, v) => acc + (Number(v.stock) || 0), 0) > 10 ? 'green' : 'orange'">
                                        {{ product.variants.reduce((acc, v) => acc + (Number(v.stock) || 0), 0) }} Units
                                    </Tag>
                                </Descriptions.Item>
                            </Descriptions>
                        </div>
                    </Card>

                    </a-col>
                    <a-col :lg="12">
                      <Card title="Description" class="border-0 shadow-sm rounded-xl">
                        <div class="text-secondary whitespace-pre-wrap">
                            {{ product.description || 'No description available.' }}
                        </div>
                    </Card>

                    </a-col>
                </a-row>

                
            
                <!-- Right: Variants & Stock Management -->
                <div class="lg:col-span-2">
                    <Card class="border-0 shadow-sm rounded-xl" title="Inventory & Variants">
                        <template #extra>
                            <DatabaseOutlined class="text-primary text-lg" />
                        </template>
                        
                        <Table 
                            :dataSource="product.variants" 
                            :columns="columns" 
                            :pagination="false"
                            rowKey="id"
                        >
                            <template #bodyCell="{ column, record }">
                                <template v-if="column.key === 'variant_name'">
                                    <span class="font-medium text-slate-700">
                                        {{ getVariantDisplay(record) }}
                                    </span>
                                </template>
                                <template v-else-if="column.key === 'stock'">
                                    <Tag :color="record.stock > 5 ? 'blue' : 'red'">
                                        {{ record.stock }}
                                    </Tag>
                                </template>
                                <template v-else-if="column.key === 'price'">
                                    <span class="font-semibold text-slate-900">${{ record.price }}</span>
                                </template>
                                <template v-else-if="column.key === 'action'">
                                    <a-button type="primary" ghost size="small" @click="showStockModal(record)">
                                        <template #icon><PlusOutlined /></template>
                                        Add Stock
                                    </a-button>
                                </template>
                            </template>
                        </Table>
                    </Card>
                </div>
            </div>


        </div>

        <!-- Stock Management Modal -->
        <Modal 
            v-model:visible="isModalVisible" 
            title="Add Inventory Stock" 
            @ok="handleAddStock"
            :confirmLoading="stockForm.processing"
            centered
        >
            <div v-if="selectedVariant" class="mb-4 p-4 bg-slate-50 rounded-lg">
                <div class="text-xs text-secondary uppercase font-bold tracking-wider mb-1">Target Variant</div>
                <div class="text-base font-bold text-slate-800">
                    {{ selectedVariant.sku }} - {{ getVariantDisplay(selectedVariant) }}
                </div>
                <div class="text-sm text-secondary mt-1">Current Stock: {{ selectedVariant.stock }}</div>
            </div>

            <Form layout="vertical">
                <Form.Item label="Addition Quantity" required>
                    <InputNumber 
                        v-model:value="stockForm.quantity" 
                        :min="1" 
                        class="w-full" 
                        size="large"
                    />
                </Form.Item>
                <Form.Item label="Reason / Notes">
                    <Input.TextArea 
                        v-model:value="stockForm.reason" 
                        placeholder="e.g. Weekly Restock, Inventory Correction..." 
                        :rows="3"
                    />
                </Form.Item>
            </Form>
        </Modal>
    </AuthenticatedLayout>
</template>

<style scoped>
:deep(.ant-card-head) {
    border-bottom: 1px solid #f0f2f5;
    font-weight: 700;
}
:deep(.ant-table-thead > tr > th) {
    background: #fafafa;
    font-weight: 600;
}
</style>
