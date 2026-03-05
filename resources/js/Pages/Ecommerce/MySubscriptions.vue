<script setup>
    import { ref } from 'vue'
    import { Head, router } from '@inertiajs/vue3'
    import {
        Card, Table, Tag, Button, Modal, Timeline, Typography,
        Row, Col, Divider, Space, Statistic, Empty, Descriptions,
        message, Alert
    } from 'ant-design-vue'
    import {
        HistoryOutlined, 
        CrownFilled, 
        CalendarOutlined,
        CloseCircleOutlined,
        CheckCircleFilled,
        InfoCircleOutlined,
        ClockCircleOutlined,
        RocketOutlined
    } from '@ant-design/icons-vue'
    import Layout from '@/Pages/Ecommerce/layout/Index.vue'

    const { Title, Text, Paragraph } = Typography

    const props = defineProps({
        subscriptions: Array
    })

    const cancelLoading = ref(false)

    const handleCancel = (id) => {
        Modal.confirm({
            title: 'Cancel Subscription?',
            content: 'Your access will remain active until the end of your billing period. We hope to see you back soon!',
            okText: 'Yes, Cancel',
            okType: 'danger',
            cancelText: 'Keep it',
            onOk() {
                router.patch(route('subscription.cancel', id), {}, {
                    onSuccess: () => message.success('Subscription cancelled')
                })
            }
        })
    }

    const columns = [
        { title: 'Plan Name', dataIndex: 'plan_name', key: 'plan' },
        { title: 'Billing', dataIndex: 'billing_cycle', key: 'cycle' },
        { title: 'Status', dataIndex: 'status', key: 'status' },
        { title: 'Expires At', dataIndex: 'expires_at', key: 'expires' },
        { title: 'Action', key: 'action', align: 'right' }
    ]

    const getStatusColor = (status) => {
        const colors = {
            active: 'success',
            expired: 'error',
            cancelled: 'warning',
            suspended: 'error',
            trial: 'processing'
        }
        return colors[status] || 'default'
    }

</script>

<template>
    <Layout>
        <Head title="My Subscriptions" />

        <div class="subs-container">
            <div class="content-wrapper">
                
                <div class="header-box">
                    <Title :level="2">My Subscriptions & Billing</Title>
                    <Paragraph type="secondary">Manage your active plans, billing history and license keys.</Paragraph>
                    <Link :href="route('subscription.pricing')">
                        <Button type="primary" size="large" shape="round">
                            <template #icon><RocketOutlined /></template>
                                Upgrade Plan
                        </Button>
                    </Link>
                </div>

                <div v-if="subscriptions.length === 0" class="empty-box">
                    <Empty description="No active subscriptions found.">
                        <Link :href="route('subscription.pricing')">
                            <Button type="primary">View Pricing Plans</Button>
                        </Link>
                    </Empty>
                </div>

                <div v-else>
                    <Row :gutter="[24, 24]">
                        
                        <!-- ─── ACTIVE SUBS LIST ─── -->
                        <Col :xs="24" :lg="16">
                            <div v-for="sub in subscriptions" :key="sub.id" class="sub-card-wrap">
                                <Card :bordered="false" class="sub-card">
                                    <template #title>
                                        <div class="card-header-flex">
                                            <Space align="center" size="middle">
                                                <div class="service-icon-box" :style="{ background: sub.service_color + '15', color: sub.service_color }">
                                                    <CrownFilled style="font-size: 20px;" />
                                                </div>
                                                <div>
                                                    <div class="service-title">{{ sub.service_name }}</div>
                                                    <div class="plan-subtitle">{{ sub.plan_name }}</div>
                                                </div>
                                            </Space>
                                            <Tag :color="getStatusColor(sub.status)" class="status-tag">
                                                {{ sub.status.toUpperCase() }}
                                            </Tag>
                                        </div>
                                    </template>

                                    <Row :gutter="[24, 24]">
                                        <Col :xs="24" :md="8">
                                            <Statistic title="Days Left" :value="sub.days_left" suffix="days">
                                                <template #prefix><ClockCircleOutlined /></template>
                                            </Statistic>
                                        </Col>
                                        <Col :xs="24" :md="8">
                                            <Statistic title="Next Billing" :value="sub.expires_at || 'Lifetime'">
                                                <template #prefix><CalendarOutlined /></template>
                                            </Statistic>
                                        </Col>
                                        <Col :xs="24" :md="8">
                                            <Statistic title="Amount Paid" :value="sub.paid_amount" prefix="$">
                                                <template #prefix><HistoryOutlined /></template>
                                            </Statistic>
                                        </Col>
                                    </Row>

                                    <Divider style="margin: 20px 0;" />

                                    <div class="license-box">
                                        <div class="license-label">License Activation Key</div>
                                        <div class="license-key">
                                            <code>{{ sub.license_key || 'No Key Issued' }}</code>
                                            <Button type="link" size="small" @click="message.info('Key copied!')">Copy</Button>
                                        </div>
                                    </div>

                                    <template #actions>
                                        <Button v-if="sub.status === 'active'" type="link" danger @click="handleCancel(sub.id)">
                                            <CloseCircleOutlined /> Cancel Subscription
                                        </Button>
                                        <Button v-else type="primary" :href="route('subscription.pricing')" shape="round">
                                            <RocketOutlined /> Renew Now
                                        </Button>
                                        <Button type="link" @click="sub._showHistory = !sub._showHistory">
                                            <HistoryOutlined /> View Billing History
                                        </Button>
                                    </template>

                                    <!-- Hidden Billing History -->
                                    <div v-if="sub._showHistory" class="history-panel">
                                        <Divider orientation="left">Activity History</Divider>
                                        <Timeline mode="alternate" style="padding: 20px;">
                                            <Timeline.Item v-for="(h, i) in sub.history" :key="i" :color="i === 0 ? 'green' : 'blue'">
                                                <template #dot v-if="i === 0"><CheckCircleFilled style="font-size: 16px;" /></template>
                                                <div style="font-weight: 700;">{{ h.action.toUpperCase() }}</div>
                                                <p style="margin: 0;">{{ h.note }}</p>
                                                <Text type="secondary" style="font-size: 12px">{{ h.created_at }}</Text>
                                            </Timeline.Item>
                                        </Timeline>
                                    </div>
                                </Card>
                            </div>
                        </Col>

                        <!-- ─── SIDEBAR / TIPS ─── -->
                        <Col :xs="24" :lg="8">
                            <Card title="Subscription Info" :bordered="false" class="info-sidebar">
                                <Alert 
                                    message="About Auto-Renew" 
                                    description="Subscriptions billed yearly automatically renew unless cancelled 24 hours before."
                                    type="info" show-icon style="margin-bottom: 16px;"
                                />
                                <Descriptions title="Need Help?" :column="1">
                                    <Descriptions.Item label="Contact Support">support@example.com</Descriptions.Item>
                                    <Descriptions.Item label="Billing Period">Monthly / Yearly</Descriptions.Item>
                                </Descriptions>
                            </Card>
                        </Col>
                    </Row>
                </div>

            </div>
        </div>
    </Layout>
</template>

<style scoped>
.subs-container {
    padding: 40px 20px;
    background: #f1f5f9;
    min-height: 100vh;
}

.content-wrapper {
    max-width: 1100px;
    margin: 0 auto;
}

.header-box {
    margin-bottom: 40px;
    text-align: center;
}

.sub-card-wrap {
    margin-bottom: 24px;
}

.sub-card {
    border-radius: 20px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.03);
    overflow: hidden;
}

.card-header-flex {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.service-icon-box {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.service-title {
    font-size: 16px;
    font-weight: 800;
    line-height: 1.2;
}

.plan-subtitle {
    font-size: 13px;
    color: #64748b;
    font-weight: 500;
}

.status-tag {
    border-radius: 20px;
    font-weight: 800;
    font-size: 11px;
    padding: 2px 12px;
}

.license-box {
    background: #f8fafc;
    padding: 16px;
    border-radius: 12px;
    border: 1px dashed #cbd5e1;
}

.license-label {
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
    margin-bottom: 4px;
}

.license-key {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.license-key code {
    font-size: 16px;
    font-weight: 800;
    color: #1e293b;
    letter-spacing: 1px;
}

.history-panel {
    background: #fafafa;
    border-top: 1px solid #f0f0f0;
}

.empty-box {
    padding: 100px 0;
    text-align: center;
}

.info-sidebar {
    border-radius: 20px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.03);
}
</style>
