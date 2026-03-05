<script setup>
    import { ref, reactive } from 'vue'
    import { Head, router, Link } from '@inertiajs/vue3'
    import {
        Layout, Table, Tag, Input, Select, Space, Button, Card, 
        Statistic, Row, Col, Typography, Avatar, PageHeader, Divider,
        Tooltip, theme
    } from 'ant-design-vue'
    import {
        SearchOutlined,
        FilterOutlined,
        EyeOutlined,
        ExportOutlined,
        CrownFilled,
        TeamOutlined,
        CheckCircleFilled,
        ClockCircleFilled,
        ExclamationCircleFilled,
        DollarCircleFilled
    } from '@ant-design/icons-vue'
    import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

    const { Title, Text } = Typography
    const { useToken } = theme
    const { token } = useToken()

    const props = defineProps({
        subscriptions: Object,
        stats: Object,
        services: Array,
        filters: Object
    })

    const filterForm = reactive({
        search: props.filters.search || '',
        status: props.filters.status || undefined,
        service_id: props.filters.service_id || undefined
    })

    const handleSearch = () => {
        router.get(route('admin.subscriptions.index'), filterForm, {
            preserveState: true,
            replace: true
        })
    }

    const columns = [
        { title: 'Customer', key: 'user' },
        { title: 'Plan & Service', key: 'plan' },
        { title: 'Status', dataIndex: 'status', key: 'status' },
        { title: 'Cycle', dataIndex: 'billing_cycle', key: 'cycle' },
        { title: 'Expiry', dataIndex: 'expires_at', key: 'expires' },
        { title: 'Revenue', dataIndex: 'paid_amount', key: 'amount', align: 'right' },
        { title: 'Action', key: 'action', align: 'center' }
    ]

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
    <AuthenticatedLayout header-title="Subscriptions Manager">
        <Head title="Subscriptions Manager" />

        <div class="admin-container p-6">
            
            <!-- ─── STATS CARDS ─── -->
            <Row :gutter="16" class="mb-6">
                <Col :xs="24" :sm="12" :lg="6">
                    <Card class="stat-card" :bordered="false">
                        <Statistic title="Total Subscribers" :value="stats.total">
                            <template #prefix><TeamOutlined /></template>
                        </Statistic>
                    </Card>
                </Col>
                <Col :xs="24" :sm="12" :lg="6">
                    <Card class="stat-card" :bordered="false">
                        <Statistic title="Active Plans" :value="stats.active" valueStyle="color: #52c41a">
                            <template #prefix><CheckCircleFilled /></template>
                        </Statistic>
                    </Card>
                </Col>
                <Col :xs="24" :sm="12" :lg="6">
                    <Card class="stat-card" :bordered="false">
                        <Statistic title="Expired / Cancelled" :value="stats.expired" valueStyle="color: #ff4d4f">
                            <template #prefix><ExclamationCircleFilled /></template>
                        </Statistic>
                    </Card>
                </Col>
                <Col :xs="24" :sm="12" :lg="6">
                    <Card class="stat-card" :bordered="false">
                        <Statistic title="Total Revenue" :value="stats.revenue" prefix="$" valueStyle="color: #1677ff">
                            <template #prefix><DollarCircleFilled /></template>
                        </Statistic>
                    </Card>
                </Col>
            </Row>

            <!-- ─── FILTERS ─── -->
            <Card :bordered="false" class="filter-card mb-6">
                <Space wrap align="center" size="middle">
                    <Input.Search 
                        v-model:value="filterForm.search" 
                        placeholder="Search customer email..." 
                        style="width: 280px" 
                        @search="handleSearch"
                        allow-clear
                    />
                    <Select 
                        v-model:value="filterForm.status" 
                        placeholder="Status" 
                        style="width: 140px" 
                        @change="handleSearch"
                        allow-clear
                    >
                        <Select.Option value="active">Active</Select.Option>
                        <Select.Option value="expired">Expired</Select.Option>
                        <Select.Option value="cancelled">Cancelled</Select.Option>
                        <Select.Option value="suspended">Suspended</Select.Option>
                    </Select>
                    <Select 
                        v-model:value="filterForm.service_id" 
                        placeholder="Service" 
                        style="width: 180px" 
                        @change="handleSearch"
                        allow-clear
                    >
                        <Select.Option v-for="s in services" :key="s.id" :value="s.id">
                            {{ s.service_name }}
                        </Select.Option>
                    </Select>
                    <Button type="primary" @click="handleSearch">
                        <FilterOutlined /> Filter
                    </Button>
                </Space>
            </Card>

            <!-- ─── DATA TABLE ─── -->
            <Card :bordered="false" class="data-card">
                <Table 
                    :columns="columns" 
                    :dataSource="subscriptions.data" 
                    rowKey="id"
                    :pagination="{
                        total: subscriptions.total,
                        current: subscriptions.current_page,
                        pageSize: subscriptions.per_page,
                        onChange: (page) => router.get(route('admin.subscriptions.index'), { ...filterForm, page }, { preserveState: true })
                    }"
                >
                    <!-- Customer -->
                    <template #bodyCell="{ column, record }">
                        <template v-if="column.key === 'user'">
                            <Space>
                                <Avatar shape="square">{{ record.user_name.charAt(0) }}</Avatar>
                                <div>
                                    <div style="font-weight: 700;">{{ record.user_name }}</div>
                                    <Text type="secondary" style="font-size: 12px">{{ record.user_email }}</Text>
                                </div>
                            </Space>
                        </template>

                        <!-- Plan & Service -->
                        <template v-else-if="column.key === 'plan'">
                            <Space>
                                <CrownFilled :style="{ color: record.status === 'active' ? '#1677ff' : '#94a3b8' }" />
                                <div>
                                    <Text strong>{{ record.plan_name }}</Text>
                                    <p style="margin: 0; font-size: 11px; color: #64748b;">{{ record.service_name }}</p>
                                </div>
                            </Space>
                        </template>

                        <template v-else-if="column.key === 'status'">
                            <Tag :color="getStatusColor(record.status)" class="rounded-pill">
                                {{ record.status.toUpperCase() }}
                            </Tag>
                        </template>

                        <template v-else-if="column.key === 'cycle'">
                             <Tag color="cyan">{{ record.billing_cycle }}</Tag>
                        </template>

                        <template v-else-if="column.key === 'expires'">
                            <div v-if="record.expires_at">
                                <ClockCircleFilled style="font-size: 11px; margin-right: 4px; color: #ff4d4f" />
                                <span style="font-size: 13px;">{{ record.expires_at }}</span>
                            </div>
                            <Tag v-else color="purple">Lifetime</Tag>
                        </template>

                        <template v-else-if="column.key === 'amount'">
                            <Text strong style="color: #1677ff">${{ record.paid_amount }}</Text>
                        </template>

                        <template v-else-if="column.key === 'action'">
                            <Link :href="route('admin.subscriptions.show', record.id)">
                                <Button type="primary" size="small" shape="round">
                                    <template #icon><EyeOutlined /></template>
                                    View Detail
                                </Button>
                            </Link>
                        </template>
                    </template>
                </Table>
            </Card>

        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.admin-container {
    background: #f0f2f5;
    min-height: calc(100vh - 64px);
}

.stat-card {
    border-radius: 16px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.03);
    transition: transform 0.2s ease;
}

.stat-card:hover { transform: translateY(-3px); }

.filter-card {
    border-radius: 16px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.03);
}

.data-card {
    border-radius: 16px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.03);
}

.rounded-pill {
    border-radius: 20px;
    font-weight: 700;
}
</style>
