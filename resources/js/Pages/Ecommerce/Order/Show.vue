<script setup>
import { ref } from "vue";
import {
    Card, Table, Button, Tag, Image, Timeline,
    Row, Col, Descriptions, Avatar, Select,
    Popconfirm, Divider, Space, Typography, Statistic
} from "ant-design-vue";
import {
    UserOutlined, PhoneOutlined, EnvironmentOutlined,
    CreditCardOutlined, CarOutlined, PrinterOutlined,
    CheckCircleOutlined, CloseCircleOutlined,
    HistoryOutlined, ShoppingCartOutlined,
    SafetyCertificateOutlined
} from '@ant-design/icons-vue';
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import axios from "axios";
import { message } from 'ant-design-vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();
const { Title, Text } = Typography;

const props = defineProps({
    order: Object,
    groupedItems: Object,
    statuses: Array,
    shippingStatuses: Array
});

// --- State ---
const newOrderStatus = ref(props.order.order_status_id);
const loading = ref(false);

// --- Options Mapping ---
const orderStatusOptions = props.statuses.map(s => ({
    label: s.label,
    value: s.id,
    color: s.color,
}));

// --- Actions ---
const confirmOrderStatusChange = () => {
    loading.value = true;
    axios.post(`/admin/orders/${props.order.id}/status`, { status_id: newOrderStatus.value })
        .then(() => {
            message.success(t('msg_order_status_updated'));
            setTimeout(() => location.reload(), 400);
        })
        .catch(() => message.error(t('msg_failed_update_status')))
        .finally(() => loading.value = false);
};

const printInvoice = () => {
    window.open(`/orders/${props.order.id}/invoice`, '_blank');
};

const contactCustomer = () => {
    message.info(t('msg_calling_customer', { phone: props.order.shippingAddress?.phone }));
};

const acceptOrder = () => {
    // Placeholder logic
    message.success(t('msg_order_accepted'));
};

const cancelOrder = () => {
    axios.post(`/orders/${props.order.id}/cancel`)
        .then(() => {
            message.success(t('msg_order_cancelled'));
            setTimeout(() => location.reload(), 500);
        })
        .catch(() => message.error(t('msg_failed_cancel_order')));
};

// --- Helpers ---
const getImageUrl = (path) => {
    if (!path) return "https://via.placeholder.com/60";
    if (path.startsWith("http")) return path;
    return `/storage/${path}`;
};

// --- Table Columns ---
const itemColumns = [
    { title: t('product_info_label'), dataIndex: "product", key: "product" },
    { title: t('price_label'), dataIndex: "price", key: "price", align: 'right' },
    { title: t('qty_label'), dataIndex: "qty", key: "qty", align: 'center' },
    { title: t('total_label'), dataIndex: "total", key: "total", align: 'right' },
];
</script>

<template>
    <AuthenticatedLayout :headerTitle="`${t('order_id_label')} ${order.id}`">
        
        <!-- PAGE HEADER -->
        <div class="page-header">
            <div class="header-left">
                <Title :level="2" style="margin-bottom: 0;">
                    {{ t('order_id_label') }} {{ order.id }}
                </Title>
                <div class="status-wrapper">
                    <Text type="secondary">{{ t('placed_on', { date: new Date(order.created_at).toLocaleDateString() }) }}</Text>
                    <Divider type="vertical" />
                    <Tag :color="order.order_status?.color || 'blue'">
                        {{ order.order_status?.label || t('processing_label') }}
                    </Tag>
                </div>
            </div>
            
            <Space class="header-actions">
                <Button @click="contactCustomer">
                    <template #icon><PhoneOutlined /></template>
                    {{ t('contact_customer') }}
                </Button>
                <Button type="primary" ghost @click="printInvoice">
                    <template #icon><PrinterOutlined /></template>
                    {{ t('invoice_label') }}
                </Button>
            </Space>
        </div>

        <Row :gutter="[24, 24]">
            
            <!-- LEFT COLUMN: CONTENT -->
            <Col :xs="24" :lg="16">
                
                <!-- 1. ORDER ITEMS -->
                <Card class="modern-card" :bordered="false">
                    <template #title>
                        <Space>
                            <ShoppingCartOutlined class="icon-primary"/> 
                            <span>{{ t('order_items') }}</span>
                        </Space>
                    </template>
                    
                    <Table 
                        :columns="itemColumns" 
                        :dataSource="order.items" 
                        :pagination="false" 
                        rowKey="id"
                        class="items-table"
                    >
                        <template #bodyCell="{ column, record }">
                            
                            <!-- Product Column -->
                            <template v-if="column.dataIndex === 'product'">
                                <div class="product-cell">
                                    <div class="img-wrapper">
                                        <Image 
                                            :src="getImageUrl(record.product_variant?.images?.[0]?.image_path)" 
                                            :width="60"
                                            class="rounded-img"
                                        />
                                    </div>
                                    <div class="product-details">
                                        <Text strong>{{ record.product_variant?.product?.name }}</Text>
                                        <div v-if="record.product_variant?.variant_name">
                                            <Tag color="cyan">{{ record.product_variant?.variant_name }}</Tag>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <template v-else-if="column.dataIndex === 'price'">
                                ${{ parseFloat(record.price).toFixed(2) }}
                            </template>
                            
                            <template v-else-if="column.dataIndex === 'qty'">
                                <Text strong>x{{ record.quantity }}</Text>
                            </template>

                            <template v-else-if="column.dataIndex === 'total'">
                                <Text strong>${{ (record.price * record.quantity).toFixed(2) }}</Text>
                            </template>

                        </template>
                    </Table>
                </Card>

                <!-- 2. CUSTOMER & SHIPPING GRID -->
                <Row :gutter="[24, 24]" style="margin-top: 24px;">
                    <!-- Customer -->
                    <Col :xs="24" :md="12">
                        <Card class="modern-card full-height" :bordered="false">
                            <template #title>
                                <Space>
                                    <UserOutlined class="icon-primary"/> 
                                    <span>{{ t('customer_details_label') }}</span>
                                </Space>
                            </template>
                            
                            <div class="customer-info">
                                <Avatar :size="64" style="background-color: #87d068; margin-bottom: 15px;">
                                    {{ order.user?.name?.charAt(0).toUpperCase() }}
                                </Avatar>
                                <Title :level="4" style="margin-bottom: 0">{{ order.user?.name ?? t('unknown') }}</Title>
                                <Text type="secondary">{{ order.user?.email ?? t('no_email_provided') }}</Text>
                            </div>

                            <Divider style="margin: 15px 0;" />

                            <Descriptions :column="1" size="small">
                                <Descriptions.Item :label="t('phone_label')">
                                    {{ order.shippingAddress?.phone ?? '-' }}
                                </Descriptions.Item>
                                <Descriptions.Item :label="t('customer_id_label')">
                                    #{{ order.user_id }}
                                </Descriptions.Item>
                            </Descriptions>
                        </Card>
                    </Col>

                    <!-- Shipping Address -->
                    <Col :xs="24" :md="12">
                        <Card class="modern-card full-height" :bordered="false">
                            <template #title>
                                <Space>
                                    <EnvironmentOutlined class="icon-primary"/> 
                                    <span>{{ t('shipping_address_label') }}</span>
                                </Space>
                            </template>
                            
                            <div v-if="order.user?.default_shipping_address" class="address-block">
                                <Text strong style="display: block; font-size: 16px;">
                                    {{ order.user.default_shipping_address.address_line1 }}
                                </Text>
                                <Text type="secondary" style="display: block; margin-top: 5px;">
                                    {{ order.user.default_shipping_address.city }}, 
                                    {{ order.user.default_shipping_address.state }}
                                </Text>
                                <Text type="secondary" style="display: block;">
                                    {{ order.user.default_shipping_address.country }}
                                </Text>
                            </div>
                            <div v-else class="empty-state">
                                <Text type="secondary" italic>{{ t('no_shipping_address') }}</Text>
                            </div>
                        </Card>
                    </Col>
                </Row>

                <!-- 3. PAYMENT & METHOD -->
                <Row :gutter="[24, 24]" style="margin-top: 24px;">
                    <Col :xs="24" :md="12">
                        <Card class="modern-card" :bordered="false">
                            <template #title>
                                <Space>
                                    <CreditCardOutlined class="icon-primary"/> 
                                    <span>{{ t('payment_info_label') }}</span>
                                </Space>
                            </template>
                            <Descriptions :column="1" bordered size="small">
                                <Descriptions.Item :label="t('method_label')">
                                    {{ order.payment?.payment_method?.name ?? t('cod_label') }}
                                </Descriptions.Item>
                                <Descriptions.Item :label="t('status_label')">
                                    <Tag :color="order.payment?.status === 'paid' ? 'success' : 'error'">
                                        {{ order.payment?.status?.toUpperCase() ?? 'PENDING' }}
                                    </Tag>
                                </Descriptions.Item>
                            </Descriptions>
                        </Card>
                    </Col>
                    <Col :xs="24" :md="12">
                        <Card class="modern-card" :bordered="false">
                            <template #title>
                                <Space>
                                    <CarOutlined class="icon-primary"/> 
                                    <span>{{ t('shipping_method_label') }}</span>
                                </Space>
                            </template>
                            <div v-if="order.shipments?.[0]">
                                <Descriptions :column="1" bordered size="small">
                                    <Descriptions.Item :label="t('provider_label')">
                                        {{ order.shipments[0]?.shipping_method?.name ?? t('standard') }}
                                    </Descriptions.Item>
                                    <Descriptions.Item :label="t('tracking_label')">
                                        <Text copyable>{{ order.shipments[0]?.tracking_number ?? 'N/A' }}</Text>
                                    </Descriptions.Item>
                                </Descriptions>
                            </div>
                            <div v-else class="empty-state">
                                <Text type="secondary">{{ t('no_shipment_details') }}</Text>
                            </div>
                        </Card>
                    </Col>
                </Row>

            </Col>

            <!-- RIGHT COLUMN: ACTIONS & SUMMARY -->
            <Col :xs="24" :lg="8">
                
                <div class="sticky-sidebar">
                    <!-- 1. ACTIONS CARD -->
                    <Card class="modern-card action-card" :bordered="false">
                        <template #title>
                            <Space><SafetyCertificateOutlined /> {{ t('management_label') }}</Space>
                        </template>
                        
                        <div class="control-group">
                            <Text strong class="label">{{ t('update_status_label') }}</Text>
                            <div class="input-group">
                                <Select 
                                    v-model:value="newOrderStatus" 
                                    style="width: 100%;"
                                >
                                    <Select.Option v-for="s in orderStatusOptions" :key="s.value" :value="s.value">
                                        <Tag :color="s.color">{{ s.label }}</Tag>
                                    </Select.Option>
                                </Select>
                                <Button type="primary" :loading="loading" @click="confirmOrderStatusChange" style="margin-top: 8px;" block>
                                    {{ t('update_status_label') }}
                                </Button>
                            </div>
                        </div>

                        <Divider />

                        <Space direction="vertical" style="width: 100%">
                            <Popconfirm :title="t('confirm_accept_order')" @confirm="acceptOrder">
                                <Button block type="dashed" class="btn-success">
                                    <CheckCircleOutlined /> {{ t('accept_order_label') }}
                                </Button>
                            </Popconfirm>

                            <Popconfirm :title="t('confirm_cancel_order')" ok-type="danger" @confirm="cancelOrder">
                                <Button block danger>
                                    <CloseCircleOutlined /> {{ t('cancel_order_label') }}
                                </Button>
                            </Popconfirm>
                        </Space>
                    </Card>

                    <!-- 2. TOTAL SUMMARY -->
                    <Card class="modern-card summary-card" :bordered="false">
                        <Title :level="4" style="margin-bottom: 20px;">{{ t('order_summary_label') }}</Title>
                        
                        <div class="summary-row">
                            <Text>{{ t('subtotal_label') }}</Text>
                            <Text>${{ order.total }}</Text>
                        </div>
                        <div class="summary-row">
                            <Text>{{ t('shipping') }}</Text>
                            <Text>${{ order.shipments?.[0]?.shipping_method?.price ?? '0.00' }}</Text>
                        </div>
                        <div class="summary-row">
                            <Text>{{ t('tax_label') }}</Text>
                            <Text>$0.00</Text>
                        </div>
                        
                        <Divider style="margin: 12px 0;" />
                        
                        <div class="total-row">
                            <Text strong style="font-size: 16px;">{{ t('total_label') }}</Text>
                            <Text strong style="font-size: 20px; color: #52c41a;">
                                ${{ order.total }}
                            </Text>
                        </div>
                    </Card>

                    <!-- 3. TIMELINE -->
                    <Card v-if="order.shipments?.[0]?.logs?.length" class="modern-card" :bordered="false">
                        <template #title>
                            <Space><HistoryOutlined /> {{ t('timeline_label') }}</Space>
                        </template>
                        <Timeline>
                            <Timeline.Item 
                                v-for="log in order.shipments[0].logs" 
                                :key="log.id"
                                :color="log.shipping_status?.color ?? 'blue'"
                            >
                                <Text strong>{{ log.shipping_status?.label }}</Text>
                                <br>
                                <Text type="secondary" style="font-size: 12px;">{{ log.time_at }}</Text>
                                <div style="margin-top: 4px;">{{ log.message }}</div>
                            </Timeline.Item>
                        </Timeline>
                    </Card>
                </div>

            </Col>
        </Row>

    </AuthenticatedLayout>
</template>

<style scoped>
/* GENERAL UTILS */
.full-height {
    height: 100%;
}

.icon-primary {
    color: #1890ff;
}

/* PAGE HEADER */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
    flex-wrap: wrap;
    gap: 16px;
}

.status-wrapper {
    margin-top: 8px;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* CARDS */
.modern-card {
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
    transition: all 0.3s;
    overflow: hidden;
}

.modern-card:hover {
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.06);
}

/* PRODUCT TABLE */
.product-cell {
    display: flex;
    align-items: center;
    gap: 12px;
}

.img-wrapper {
    flex-shrink: 0;
    border: 1px solid #f0f0f0;
    border-radius: 6px;
    padding: 2px;
}

.rounded-img {
    border-radius: 4px;
}

.product-details {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

/* CUSTOMER INFO */
.customer-info {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 10px 0;
}

.address-block {
    padding: 10px 0;
}

.empty-state {
    padding: 20px;
    text-align: center;
    color: #999;
}

/* SIDEBAR & ACTION CARDS */
.sticky-sidebar {
    position: sticky;
    top: 20px;
    display: flex;
    flex-direction: column;
    gap: 24px;
}

.action-card {
    border: 1px solid #e6f7ff;
}

.btn-success {
    border-color: #52c41a;
    color: #52c41a;
}
.btn-success:hover {
    color: #73d13d;
    border-color: #73d13d;
}

.control-group .label {
    display: block;
    margin-bottom: 8px;
    font-size: 12px;
    text-transform: uppercase;
    color: #8c8c8c;
}

/* SUMMARY */
.summary-card {
    border-top: 4px solid #52c41a;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
}

.total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

/* Ant Design Overrides (Deep selectors if needed, but keeping it simple) */
:deep(.ant-card-head) {
    border-bottom: 1px solid #f0f0f0;
    font-weight: 600;
}
</style>
