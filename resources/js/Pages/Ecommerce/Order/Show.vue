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
            message.success("Order status updated.");
            setTimeout(() => location.reload(), 400);
        })
        .catch(() => message.error("Failed to update status."))
        .finally(() => loading.value = false);
};

const printInvoice = () => {
    window.open(`/orders/${props.order.id}/invoice`, '_blank');
};

const contactCustomer = () => {
    message.info(`Calling customer: ${props.order.shippingAddress?.phone}`);
};

const acceptOrder = () => {
    // Placeholder logic
    message.success("Order accepted successfully");
};

const cancelOrder = () => {
    axios.post(`/orders/${props.order.id}/cancel`)
        .then(() => {
            message.success("Order cancelled successfully.");
            setTimeout(() => location.reload(), 500);
        })
        .catch(() => message.error("Failed to cancel order."));
};

// --- Helpers ---
const getImageUrl = (path) => {
    if (!path) return "https://via.placeholder.com/60";
    if (path.startsWith("http")) return path;
    return `/storage/${path}`;
};

// --- Table Columns ---
const itemColumns = [
    { title: "Product Info", dataIndex: "product", key: "product" },
    { title: "Price", dataIndex: "price", key: "price", align: 'right' },
    { title: "Qty", dataIndex: "qty", key: "qty", align: 'center' },
    { title: "Total", dataIndex: "total", key: "total", align: 'right' },
];
</script>

<template>
    <AuthenticatedLayout :headerTitle="`Order #${order.id}`">
        
        <!-- PAGE HEADER -->
        <div class="page-header">
            <div class="header-left">
                <Title :level="2" style="margin-bottom: 0;">
                    Order #{{ order.id }}
                </Title>
                <div class="status-wrapper">
                    <Text type="secondary">Placed on {{ new Date(order.created_at).toLocaleDateString() }}</Text>
                    <Divider type="vertical" />
                    <Tag :color="order.order_status?.color || 'blue'">
                        {{ order.order_status?.label || 'Processing' }}
                    </Tag>
                </div>
            </div>
            
            <Space class="header-actions">
                <Button @click="contactCustomer">
                    <template #icon><PhoneOutlined /></template>
                    Contact
                </Button>
                <Button type="primary" ghost @click="printInvoice">
                    <template #icon><PrinterOutlined /></template>
                    Invoice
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
                            <span>Order Items</span>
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
                                    <span>Customer Details</span>
                                </Space>
                            </template>
                            
                            <div class="customer-info">
                                <Avatar :size="64" style="background-color: #87d068; margin-bottom: 15px;">
                                    {{ order.user?.name?.charAt(0).toUpperCase() }}
                                </Avatar>
                                <Title :level="4" style="margin-bottom: 0">{{ order.user?.name ?? 'Guest' }}</Title>
                                <Text type="secondary">{{ order.user?.email ?? 'No email provided' }}</Text>
                            </div>

                            <Divider style="margin: 15px 0;" />

                            <Descriptions :column="1" size="small">
                                <Descriptions.Item label="Phone">
                                    {{ order.shippingAddress?.phone ?? '-' }}
                                </Descriptions.Item>
                                <Descriptions.Item label="Customer ID">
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
                                    <span>Shipping Address</span>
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
                                <Text type="secondary" italic>No shipping address available.</Text>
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
                                    <span>Payment Info</span>
                                </Space>
                            </template>
                            <Descriptions :column="1" bordered size="small">
                                <Descriptions.Item label="Method">
                                    {{ order.payment?.payment_method?.name ?? 'Cash on Delivery' }}
                                </Descriptions.Item>
                                <Descriptions.Item label="Status">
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
                                    <span>Shipping Method</span>
                                </Space>
                            </template>
                            <div v-if="order.shipments?.[0]">
                                <Descriptions :column="1" bordered size="small">
                                    <Descriptions.Item label="Provider">
                                        {{ order.shipments[0]?.shipping_method?.name ?? 'Standard' }}
                                    </Descriptions.Item>
                                    <Descriptions.Item label="Tracking">
                                        <Text copyable>{{ order.shipments[0]?.tracking_number ?? 'N/A' }}</Text>
                                    </Descriptions.Item>
                                </Descriptions>
                            </div>
                            <div v-else class="empty-state">
                                <Text type="secondary">No shipment details.</Text>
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
                            <Space><SafetyCertificateOutlined /> Management</Space>
                        </template>
                        
                        <div class="control-group">
                            <Text strong class="label">Update Status</Text>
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
                                    Update Status
                                </Button>
                            </div>
                        </div>

                        <Divider />

                        <Space direction="vertical" style="width: 100%">
                            <Popconfirm title="Accept this order?" @confirm="acceptOrder">
                                <Button block type="dashed" class="btn-success">
                                    <CheckCircleOutlined /> Accept Order
                                </Button>
                            </Popconfirm>

                            <Popconfirm title="Cancel this order?" ok-type="danger" @confirm="cancelOrder">
                                <Button block danger>
                                    <CloseCircleOutlined /> Cancel Order
                                </Button>
                            </Popconfirm>
                        </Space>
                    </Card>

                    <!-- 2. TOTAL SUMMARY -->
                    <Card class="modern-card summary-card" :bordered="false">
                        <Title :level="4" style="margin-bottom: 20px;">Order Summary</Title>
                        
                        <div class="summary-row">
                            <Text>Subtotal</Text>
                            <Text>${{ order.total }}</Text>
                        </div>
                        <div class="summary-row">
                            <Text>Shipping</Text>
                            <Text>${{ order.shipments?.[0]?.shipping_method?.price ?? '0.00' }}</Text>
                        </div>
                        <div class="summary-row">
                            <Text>Tax</Text>
                            <Text>$0.00</Text>
                        </div>
                        
                        <Divider style="margin: 12px 0;" />
                        
                        <div class="total-row">
                            <Text strong style="font-size: 16px;">Total</Text>
                            <Text strong style="font-size: 20px; color: #52c41a;">
                                ${{ order.total }}
                            </Text>
                        </div>
                    </Card>

                    <!-- 3. TIMELINE -->
                    <Card v-if="order.shipments?.[0]?.logs?.length" class="modern-card" :bordered="false">
                        <template #title>
                            <Space><HistoryOutlined /> Timeline</Space>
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
