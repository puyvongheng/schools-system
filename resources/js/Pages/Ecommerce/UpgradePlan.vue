<script setup>
    import { ref, computed } from 'vue'
    import { Head, router } from '@inertiajs/vue3'
    import {
        Card, Button, Modal, Radio, Table, Divider, message,
        Row, Col, Typography, Tag, Switch, Space, theme,
        Empty, Alert
    } from 'ant-design-vue'
    import {
        CheckCircleFilled,
        CloseCircleOutlined,
        RocketOutlined,
        CrownFilled,
        ThunderboltFilled,
        StarFilled,
        ShoppingCartOutlined,
        LoginOutlined
    } from '@ant-design/icons-vue'
    import Layout from '@/Pages/Ecommerce/layout/Index.vue'

    const { Title, Text } = Typography
    const { useToken } = theme
    const { token } = useToken()

    const props = defineProps({
        services: Array,
        mySubscriptions: Array,
        auth: Object
    })

    // State
    const billingCycle = ref('monthly') 
    const isYearly = computed(() => billingCycle.value === 'yearly')
    
    // Select first service by default
    const activeServiceId = ref(props.services?.[0]?.id)
    const activeService = computed(() => props.services.find(s => s.id === activeServiceId.value))

    // Pricing Logic
    const showPayment = ref(false)
    const selectedPlan = ref(null)
    const processing = ref(false)

    const upgrade = (plan) => {
        if (!props.auth.user) {
            message.warning('Please login to subscribe')
            router.get('/login')
            return
        }
        selectedPlan.value = plan
        showPayment.value = true
    }

    const confirmPayment = () => {
        processing.value = true
        router.post(route('subscription.subscribe'), {
            plan_id: selectedPlan.value.id,
            billing_cycle: billingCycle.value,
            payment_method: 'card'
        }, {
            onSuccess: () => {
                showPayment.value = false
                processing.value = false
                message.success('Subscribed successfully!')
            },
            onError: () => {
                processing.value = false
                message.error('Subscription failed. Please try again.')
            }
        })
    }

    const isSubscribed = (planId) => {
        return props.mySubscriptions?.some(s => s.plan_id === planId)
    }

    const tableColumns = computed(() => [
        { title: 'Feature', dataIndex: 'name', key: 'name', fixed: 'left' },
        ... (activeService.value?.plans || []).map(p => ({
            title: p.name,
            dataIndex: p.id,
            key: p.id,
            align: 'center'
        }))
    ])

    // Mock features for table if not set
    const comparisonData = computed(() => {
        const features = ['Users', 'Storage', 'Support', 'API Access', 'Custom Branding'];
        return features.map(f => {
            const row = { name: f };
            activeService.value?.plans.forEach(p => {
                // Just for UI demo if features array is empty
                row[p.id] = Math.random() > 0.5 ? true : (Math.random() > 0.5 ? 'Included' : false);
            });
            return row;
        });
    });

</script>

<template>
    <Layout>
        <Head title="Upgrade Plan" />
        
        <div class="pricing-container">
            <div class="content-wrapper">
                
                <!-- ─── HEADER ─── -->
                <div class="header-section">
                    <Title :level="1" class="main-title">Elevate Your Experience</Title>
                    <Paragraph class="subtitle">Choose the plan that fits your business scale.</Paragraph>

                    <!-- Billing Toggle -->
                    <div class="billing-toggle">
                        <span :class="{ 'active-cycle': !isYearly }">Monthly</span>
                        <Switch v-model:checked="billingCycle" checkedValue="yearly" unCheckedValue="monthly" />
                        <span :class="{ 'active-cycle': isYearly }">Yearly</span>
                        <Tag color="success" v-if="isYearly" class="save-tag">SAVE 20%</Tag>
                    </div>
                </div>

                <!-- ─── SERVICE TABS ─── -->
                <div class="service-tabs" v-if="services.length > 1">
                    <a-radio-group v-model:value="activeServiceId" button-style="solid" size="large">
                        <a-radio-button v-for="s in services" :key="s.id" :value="s.id">
                            {{ s.name }}
                        </a-radio-button>
                    </a-radio-group>
                </div>

                <!-- ─── PLANS GRID ─── -->
                <div v-if="activeService" class="plans-wrapper">
                    <Row :gutter="[24, 24]" justify="center">
                        <Col v-for="plan in activeService.plans" :key="plan.id" :xs="24" :sm="12" :lg="6">
                            <div class="plan-card-wrapper" :class="{ 'is-popular': plan.is_popular }">
                                <div v-if="plan.is_popular" class="popular-badge">
                                    <StarFilled /> POPULAR
                                </div>
                                
                                <Card class="plan-card" :bordered="false">
                                    <div class="plan-header">
                                        <div class="icon-wrap" :style="{ background: activeService.color + '20', color: activeService.color }">
                                            <component :is="plan.name === 'Enterprise' ? CrownFilled : ThunderboltFilled" />
                                        </div>
                                        <Title :level="4" style="margin: 8px 0 4px;">{{ plan.name }}</Title>
                                        <Text type="secondary" style="font-size: 13px;">Perfect for your needs</Text>
                                    </div>

                                    <div class="price-box">
                                        <div class="price-row">
                                            <span class="currency">$</span>
                                            <span class="amount">{{ isYearly ? plan.price_yearly : plan.price }}</span>
                                            <span class="period">/mo</span>
                                        </div>
                                        <Text v-if="isYearly" type="success" style="font-size: 12px;">Billed yearly</Text>
                                    </div>

                                    <Button 
                                        block 
                                        size="large" 
                                        :type="plan.is_popular || isSubscribed(plan.id) ? 'primary' : 'default'"
                                        class="action-btn"
                                        :disabled="isSubscribed(plan.id)"
                                        @click="upgrade(plan)"
                                    >
                                        <template #icon v-if="isSubscribed(plan.id)"><CheckCircleFilled /></template>
                                        {{ isSubscribed(plan.id) ? 'Current Plan' : 'Get Started' }}
                                    </Button>

                                    <Divider style="margin: 20px 0 16px;" />

                                    <ul class="feature-list">
                                        <li v-for="(feat, idx) in plan.features" :key="idx">
                                            <CheckCircleFilled class="check-icon" />
                                            <span>{{ feat }}</span>
                                        </li>
                                    </ul>
                                </Card>
                            </div>
                        </Col>
                    </Row>
                </div>

                <div v-else style="padding: 100px 0;">
                    <Empty description="No plans available at the moment." />
                </div>

                <!-- ─── COMPARISON ─── -->
                <div class="comparison-section" v-if="activeService?.plans.length > 1">
                    <Title :level="2" style="text-align: center; margin-bottom: 40px;">Compare Details</Title>
                    <Card :bordered="false" class="comparison-card">
                        <Table :dataSource="comparisonData" :columns="tableColumns" :pagination="false" :scroll="{ x: true }">
                            <template #bodyCell="{ column, text }">
                                <template v-if="column.dataIndex !== 'name'">
                                    <div v-if="text === true"><CheckCircleFilled style="color: #52c41a; font-size: 20px;" /></div>
                                    <div v-else-if="text === false"><CloseCircleOutlined style="color: #ff4d4f; font-size: 20px;" /></div>
                                    <div v-else><Text strong>{{ text }}</Text></div>
                                </template>
                            </template>
                        </Table>
                    </Card>
                </div>

            </div>
        </div>

        <!-- Payment Modal -->
        <Modal v-model:open="showPayment" title="Complete Subscription" centered :footer="null">
            <div class="payment-modal-content">
                <div class="summary-card">
                    <Text type="secondary">Plan Selected</Text>
                    <Title :level="4" style="margin: 0;">{{ selectedPlan?.name }} ({{ billingCycle }})</Title>
                    <Divider style="margin: 12px 0;" />
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <Text strong>Total Due</Text>
                        <Title :level="3" style="margin: 0; color: #1677ff;">
                            ${{ isYearly ? selectedPlan?.price_yearly * 12 : selectedPlan?.price }}
                        </Title>
                    </div>
                </div>

                <Alert 
                    message="Instant Activation" 
                    description="Your features will be available immediately after payment." 
                    type="info" 
                    show-icon 
                    style="margin-bottom: 24px"
                />

                <Button type="primary" block size="large" @click="confirmPayment" :loading="processing">
                    <template #icon><ShoppingCartOutlined /></template>
                    Pay & Subscribe Now
                </Button>
            </div>
        </Modal>

    </Layout>
</template>

<style scoped>
.pricing-container {
    min-height: 100vh;
    padding: 60px 20px;
    background: #f8fafc;
}

.content-wrapper {
    max-width: 1200px;
    margin: 0 auto;
}

.header-section {
    text-align: center;
    margin-bottom: 60px;
}

.main-title {
    font-size: 42px;
    font-weight: 800;
    margin-bottom: 12px;
}

.subtitle {
    font-size: 18px;
    color: #64748b;
}

.billing-toggle {
    margin-top: 30px;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 12px;
    font-weight: 600;
}

.save-tag {
    font-size: 12px;
    border-radius: 20px;
}

.service-tabs {
    text-align: center;
    margin-bottom: 40px;
}

/* Plan Cards */
.plan-card-wrapper {
    position: relative;
    height: 100%;
    transition: transform 0.3s ease;
}

.plan-card-wrapper:hover {
    transform: translateY(-8px);
}

.is-popular {
    transform: scale(1.05);
}

.popular-badge {
    position: absolute;
    top: -12px;
    left: 50%;
    transform: translateX(-50%);
    background: #1677ff;
    color: white;
    padding: 4px 16px;
    border-radius: 20px;
    font-weight: 800;
    font-size: 12px;
    z-index: 10;
    box-shadow: 0 4px 12px rgba(22, 119, 255, 0.4);
}

.plan-card {
    border-radius: 24px;
    height: 100%;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
}

.is-popular .plan-card {
    box-shadow: 0 20px 40px -10px rgba(22, 119, 255, 0.15);
    border: 2px solid #1677ff20;
}

.plan-header {
    text-align: center;
    margin-bottom: 24px;
}

.icon-wrap {
    width: 60px;
    height: 60px;
    border-radius: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 12px;
    font-size: 24px;
}

.price-box {
    text-align: center;
    margin-bottom: 24px;
}

.price-row {
    display: flex;
    justify-content: center;
    align-items: baseline;
    color: #0f172a;
}

.amount {
    font-size: 48px;
    font-weight: 800;
}

.currency {
    font-size: 24px;
    font-weight: 600;
    margin-right: 2px;
}

.period {
    color: #64748b;
    margin-left: 4px;
}

.action-btn {
    height: 52px;
    border-radius: 14px;
    font-weight: 700;
    font-size: 16px;
}

.feature-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.feature-list li {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 12px;
    font-size: 14px;
    color: #475569;
}

.check-icon {
    color: #10b981;
    margin-top: 3px;
}

.comparison-section {
    margin-top: 100px;
}

.comparison-card {
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(0,0,0,0.03);
}

.payment-modal-content {
    padding: 10px;
}

.summary-card {
    background: #f8fafc;
    padding: 24px;
    border-radius: 16px;
    margin-bottom: 24px;
    border: 1px solid #e2e8f0;
}
</style>
