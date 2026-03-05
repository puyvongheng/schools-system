<script setup>
    import { ref } from 'vue'
    import { Head, router } from '@inertiajs/vue3'
    import {
        Card, Table, Tag, Button, Modal, Timeline, Typography,
        Row, Col, Divider, Space, Statistic, Empty, Descriptions,
        message, PageHeader, Select, CardMeta, Avatar, Badge
    } from 'ant-design-vue'
    import {
        HistoryOutlined, 
        CrownFilled, 
        UserOutlined,
        CalendarOutlined,
        CloseCircleOutlined,
        CheckCircleFilled,
        ArrowLeftOutlined,
        ClockCircleOutlined,
        UndoOutlined,
        SaveOutlined
    } from '@ant-design/icons-vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    const { Title, Text, Paragraph } = Typography

    const props = defineProps({
        subscription: Object
    })

    const statusValue = ref(props.subscription.status)
    const updateLoading = ref(false)

    const handleUpdateStatus = () => {
        updateLoading.value = true
        router.patch(route('admin.subscriptions.update', props.subscription.id), {
            status: statusValue.value
        }, {
            onSuccess: () => {
                updateLoading.value = false
                message.success('Status updated successfully')
            },
            onError: () => {
                updateLoading.value = false
                message.error('Failed to update status')
            }
        })
    }

    const getStatusColor = (status) => {
        const colors = {
            active: 'success',
            expired: 'error',
            cancelled: 'warning',
            suspended: 'error'
        }
        return colors[status] || 'default'
    }

</script>

<template>
    <AuthenticatedLayout header-title="Subscription Details">
        <Head title="Subscription Detail" />

        <div class="admin-container p-6">
            
            <PageHeader
                title="Subscription Detail"
                :sub-title="`Order ID: #${subscription.id}`"
                style="padding: 0 0 24px 0;"
                @back="() => router.visit(route('admin.subscriptions.index'))"
            >
                <template #extra>
                    <Space>
                        <Select v-model:value="statusValue" style="width: 150px">
                            <Select.Option value="active">Active</Select.Option>
                            <Select.Option value="expired">Expired</Select.Option>
                            <Select.Option value="cancelled">Cancelled</Select.Option>
                            <Select.Option value="suspended">Suspended</Select.Option>
                        </Select>
                        <Button type="primary" @click="handleUpdateStatus" :loading="updateLoading">
                            <template #icon><SaveOutlined /></template>
                            Update Status
                        </Button>
                    </Space>
                </template>
            </PageHeader>

            <Row :gutter="[24, 24]">
                
                <!-- ─── CUSTOMER & PLAN INFO ─── -->
                <Col :xs="24" :lg="16">
                    <Row :gutter="[24, 24]">
                        
                        <!-- Customer Card -->
                        <Col :xs="24" :md="12">
                            <Card title="Customer Information" :bordered="false" class="info-card">
                                <Space align="center" size="large" style="margin-bottom: 20px;">
                                    <Avatar :size="64" shape="square">{{ subscription.user_name.charAt(0) }}</Avatar>
                                    <div>
                                        <Title :level="4" style="margin: 0;">{{ subscription.user_name }}</Title>
                                        <Text type="secondary">{{ subscription.user_email }}</Text>
                                    </div>
                                </Space>
                                <Divider style="margin: 12px 0;" />
                                <Descriptions :column="1">
                                    <Descriptions.Item label="Contact">No phone listed</Descriptions.Item>
                                    <Descriptions.Item label="Registered">User Account</Descriptions.Item>
                                </Descriptions>
                            </Card>
                        </Col>

                        <!-- Plan Card -->
                        <Col :xs="24" :md="12">
                            <Card title="Current Subscription Plan" :bordered="false" class="info-card">
                                <Space align="center" size="large" style="margin-bottom: 20px;">
                                    <div class="service-icon-box" :style="{ background: subscription.service_color + '15', color: subscription.service_color }">
                                        <CrownFilled style="font-size: 32px;" />
                                    </div>
                                    <div>
                                        <Title :level="4" style="margin: 0;">{{ subscription.plan_name }}</Title>
                                        <Text strong :style="{ color: subscription.service_color }">{{ subscription.service_name }}</Text>
                                    </div>
                                </Space>
                                <Divider style="margin: 12px 0;" />
                                <Descriptions :column="1">
                                    <Descriptions.Item label="Billing Period">{{ subscription.billing_cycle.toUpperCase() }}</Descriptions.Item>
                                    <Descriptions.Item label="Paid Amount">${{ subscription.paid_amount }}</Descriptions.Item>
                                </Descriptions>
                            </Card>
                        </Col>

                        <!-- Timeline History -->
                        <Col :xs="24">
                            <Card title="Lifecycle & Billing History" :bordered="false" class="info-card">
                                <Timeline mode="alternate" style="padding: 40px 0;">
                                    <Timeline.Item v-for="(h, i) in subscription.history" :key="i" :color="i === 0 ? 'green' : (h.action === 'expired' ? 'red' : 'blue')">
                                        <template #dot v-if="i === 0"><CheckCircleFilled style="font-size: 18px;" /></template>
                                        <div style="font-weight: 800; font-size: 15px;">{{ h.action.toUpperCase() }}</div>
                                        <p style="margin: 0; font-size: 14px;">{{ h.note }}</p>
                                        <Text type="secondary" style="font-size: 12px">{{ h.created_at }}</Text>
                                        <div v-if="h.amount" style="margin-top: 4px;">
                                            <Tag color="blue">${{ h.amount }} Received</Tag>
                                        </div>
                                        <div style="font-size: 11px; margin-top: 4px; color: #94a3b8;">Performed by: {{ h.by_name }}</div>
                                    </Timeline.Item>
                                </Timeline>
                            </Card>
                        </Col>
                    </Row>
                </Col>

                <!-- ─── STATUS & DATES SIDEBAR ─── -->
                <Col :xs="24" :lg="8">
                    <Card title="Status & Details" :bordered="false" class="info-card mb-6">
                        <div style="text-align: center; margin-bottom: 30px;">
                            <div style="margin-bottom: 8px;"><Text type="secondary">Current Status</Text></div>
                            <Tag :color="getStatusColor(subscription.status)" style="font-size: 18px; padding: 4px 20px; border-radius: 30px; font-weight: 800;">
                                {{ subscription.status.toUpperCase() }}
                            </Tag>
                        </div>

                        <Divider style="margin: 20px 0;" />
                        
                        <Statistic title="Starts At" :value="subscription.starts_at" style="margin-bottom: 24px;">
                            <template #prefix><CalendarOutlined style="color: #52c41a" /></template>
                        </Statistic>

                        <Statistic title="Expires At" :value="subscription.expires_at || 'Lifetime Access'" style="margin-bottom: 24px;">
                            <template #prefix><ClockCircleOutlined :style="{ color: subscription.expires_at ? '#ff4d4f' : '#722ed1' }" /></template>
                        </Statistic>

                        <div v-if="subscription.days_left > 0" class="days-remaining">
                            <Text strong>{{ subscription.days_left }} Days remaining</Text>
                        </div>

                        <Divider style="margin: 20px 0;" />

                        <div class="license-box">
                            <div class="license-label">LICENSE ACTIVATION KEY</div>
                            <div class="license-key">
                                <code>{{ subscription.license_key || 'No Key' }}</code>
                                <Button type="link" size="small" @click="message.info('Key copied!')">Copy</Button>
                            </div>
                        </div>
                    </Card>

                    <Card title="Plan Features" :bordered="false" class="info-card">
                        <ul style="padding-left: 18px; color: #64748b;">
                            <li v-for="(f, i) in subscription.features" :key="i" style="margin-bottom: 8px;">
                                {{ f }}
                            </li>
                        </ul>
                    </Card>
                </Col>

            </Row>

        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.admin-container {
    background: #f1f5f9;
    min-height: calc(100vh - 64px);
}

.info-card {
    border-radius: 20px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.03);
    height: 100%;
}

.service-icon-box {
    width: 64px;
    height: 64px;
    border-radius: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.days-remaining {
    padding: 12px;
    background: #f0fdf4;
    border-radius: 12px;
    text-align: center;
    border: 1px solid #bbf7d0;
    color: #15803d;
}

.license-box {
    background: #f8fafc;
    padding: 16px;
    border-radius: 12px;
    border: 1px dashed #cbd5e1;
}

.license-label {
    font-size: 11px;
    font-weight: 800;
    color: #64748b;
    margin-bottom: 8px;
    letter-spacing: 1px;
}

.license-key {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.license-key code {
    font-size: 15px;
    font-weight: 800;
    color: #1e293b;
    font-family: 'DM Mono', monospace;
}

.mb-6 { margin-bottom: 24px; }
</style>
