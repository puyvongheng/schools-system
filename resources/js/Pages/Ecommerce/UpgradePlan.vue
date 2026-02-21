<script setup>
    import { ref, computed } from 'vue'
    import { Head } from '@inertiajs/vue3'
    import {
        Card, Button, Modal, Radio, Table, Divider, message,
        Row, Col, Typography, BadgeRibbon, Space,
        Switch, Tag, Tooltip, theme
    } from 'ant-design-vue'
    import {
        CheckCircleFilled,
        CloseCircleOutlined,
        RocketOutlined,
        CrownFilled,
        ThunderboltFilled,
        WalletOutlined,
        CreditCardOutlined,
        QrcodeOutlined,
        GlobalOutlined,
        InfoCircleOutlined,
        StarFilled,
        SafetyCertificateFilled,
        FireFilled
    } from '@ant-design/icons-vue'

    const { Title, Text, Paragraph } = Typography
    const { useToken } = theme
    const { token } = useToken()

    // State
    const billingCycle = ref('monthly') // 'monthly' or 'yearly'
    const selectedPlan = ref(null)
    const showPayment = ref(false)
    const paymentMethod = ref('card')

    // Pricing Logic
    const isYearly = computed(() => billingCycle.value === 'yearly')

    // --- 1. DYNAMIC DATA: Plans (You can add as many as you want here) ---
    const plans = computed(() => [
        {
            key: 'free',
            name: 'Starter',
            price: 0,
            priceYearly: 0,
            popular: false,
            icon: RocketOutlined,
            iconColor: '#52c41a',
            description: 'For hobbyists.',
            buttonText: 'Start Free',
            features: ['1 Store', '100 Products', 'Basic Support']
        },
        {
            key: 'pro',
            name: 'Professional',
            price: 29,
            priceYearly: 24,
            popular: true, // This one will be highlighted by default
            icon: ThunderboltFilled,
            iconColor: '#1890ff',
            description: 'For growing businesses.',
            buttonText: 'Get Pro',
            features: ['5 Stores', 'Unlimited Products', 'Priority Support', 'Custom Domain']
        },
        {
            key: 'business',
            name: 'Enterprise',
            price: 99,
            priceYearly: 79,
            popular: false,
            icon: CrownFilled,
            iconColor: '#722ed1',
            description: 'For large teams.',
            buttonText: 'Contact Sales',
            features: ['Unlimited Stores', '24/7 Support', 'Real-time Analytics', 'API Access']
        },
        {
            key: 'ultimate', // Added a 4th plan to show dynamic capability
            name: 'Ultimate',
            price: 199,
            priceYearly: 159,
            popular: false,
            icon: FireFilled,
            iconColor: '#f5222d',
            description: 'Global scale.',
            buttonText: 'Go Ultimate',
            features: ['Dedicated Server', 'Account Manager', 'Whitelabel', 'On-premise']
        }
    ])

    // --- 2. DYNAMIC ACTIVE STATE (Highlights the card) ---
    // Default to the popular plan, or the second one if none are popular
    const defaultActive = plans.value.find(p => p.popular)?.key || plans.value[1].key
    const activePlanKey = ref(defaultActive)

    const setActive = (key) => {
        activePlanKey.value = key
    }

    // Reset to default when mouse leaves the grid area
    const resetActive = () => {
        activePlanKey.value = defaultActive
    }

    // --- 3. DYNAMIC COMPARISON TABLE DATA ---
    const rawFeatureData = [
        { feature: 'Monthly Users', free: '1k', pro: '50k', business: 'Unlim.', ultimate: 'Unlim.' },
        { feature: 'Storage', free: '500MB', pro: '50GB', business: '1TB', ultimate: '10TB' },
        { feature: 'Team Members', free: '1', pro: '5', business: '20', ultimate: 'Unlimited' },
        { feature: 'Transaction Fee', free: '5%', pro: '1%', business: '0%', ultimate: '0%' },
        { feature: 'Audit Logs', free: false, pro: true, business: true, ultimate: true },
        { feature: 'SSO', free: false, pro: false, business: true, ultimate: true },
    ]

    // Dynamically generate columns based on the 'plans' array
    const tableColumns = computed(() => {
        const cols = [
            { title: 'Feature', dataIndex: 'feature', fixed: 'left', width: 150 }
        ]
        // Loop through plans to create columns
        plans.value.forEach(plan => {
            cols.push({
                title: plan.name,
                dataIndex: plan.key,
                align: 'center',
                width: 120,
                // Highlight column header if active
                customHeaderCell: () => ({
                    style: {
                        color: activePlanKey.value === plan.key ? plan.iconColor : 'inherit',
                        fontWeight: activePlanKey.value === plan.key ? 'bold' : 'normal'
                    }
                })
            })
        })
        return cols
    })

    // Methods
    const upgrade = (plan) => {
        selectedPlan.value = plan
        if (plan.buttonText.includes('Contact')) {
            message.info('Redirecting to sales team...')
            return
        }
        showPayment.value = true
    }

    const confirmPayment = () => {
        const finalPrice = isYearly.value ? selectedPlan.value.priceYearly * 12 : selectedPlan.value.price
        message.loading('Processing payment...', 1)
            .then(() => message.success(`Subscribed to ${selectedPlan.value.name}!`))
        showPayment.value = false
    }
</script>

<template>

    <Head title="Pricing Plans" />

    <a-layout >
    <div class="page-wrapper">
        <div class="container">

            <!-- Header -->
            <div class="header-section fade-in-up">
                <Title :level="1" class="main-title">Choose your perfect plan</Title>

                <!-- Billing Toggle -->
                <div class="billing-toggle">
                    <span :class="{ 'active-cycle': !isYearly }">Monthly</span>
                    <Switch v-model:checked="billingCycle" checkedValue="yearly" unCheckedValue="monthly" />
                    <span :class="{ 'active-cycle': isYearly }">Yearly</span>
                    <Tag color="success" v-if="isYearly" class="save-tag">SAVE 20%</Tag>
                </div>
            </div>

            <!-- 
               DYNAMIC PLANS GRID 
               @mouseleave="resetActive" -> Returns highlight to the 'Popular' plan when user moves mouse away
            -->
            <div class="plans-grid-container" @mouseleave="resetActive">
                <Row :gutter="[24, 24]" justify="center" align="middle" class="pricing-row">

                    <Col v-for="(plan, i) in plans" :key="plan.key" :xs="24" :sm="12" :md="12" :lg="6" :xl="6"
                        class="pricing-col fade-in-up" :style="{ animationDelay: `${i * 0.1}s` }">

                        <!-- 
                            Wrapper handles the "Pop" effect.
                            @mouseenter -> Sets this card as the active one
                        -->
                        <div class="card-wrapper" :class="{
                            'is-active': activePlanKey === plan.key,
                            'is-inactive': activePlanKey !== plan.key
                        }" @mouseenter="setActive(plan.key)">

                            <!-- Popular Label (Only shows if popular OR currently hovered/active) -->
                            <div v-if="plan.popular" class="popular-tag">
                                <StarFilled /> Most Popular
                            </div>

                            <Card hoverable class="pricing-card" :bordered="false">

                                <div class="card-header">
                                    <div class="icon-box"
                                        :style="{ color: plan.iconColor, background: `${plan.iconColor}15` }">
                                        <component :is="plan.icon" style="font-size: 24px;" />
                                    </div>
                                    <Title :level="4" style="margin: 0;">{{ plan.name }}</Title>
                                    <Text type="secondary" class="desc-text">{{ plan.description }}</Text>
                                </div>

                                <div class="price-section">
                                    <div class="price-row">
                                        <sup class="currency">$</sup>
                                        <span class="amount">{{ isYearly ? plan.priceYearly : plan.price }}</span>
                                        <sub class="period">/mo</sub>
                                    </div>
                                </div>

                                <Button block size="large" :type="activePlanKey === plan.key ? 'primary' : 'default'"
                                    :class="activePlanKey === plan.key ? 'active-btn' : ''" @click="upgrade(plan)">
                                    {{ plan.buttonText }}
                                </Button>

                                <Divider style="margin: 20px 0;" />

                                <ul class="features-list">
                                    <li v-for="(f, idx) in plan.features" :key="idx">
                                        <CheckCircleFilled style="color: #52c41a; margin-right: 8px;" />
                                        {{ f }}
                                    </li>
                                </ul>
                            </Card>
                        </div>
                    </Col>
                </Row>
            </div>

            <!-- Dynamic Comparison Table -->
            <div class="comparison-section fade-in-up" style="animation-delay: 0.4s">
                <Title :level="3" style="text-align: center; margin-bottom: 30px;">Compare Features</Title>

                <Card :bordered="false" class="comparison-card">
                    <Table :dataSource="rawFeatureData" :columns="tableColumns" :pagination="false" rowKey="feature"
                        size="middle" :scroll="{ x: 800 }">
                        <template #bodyCell="{ column, text }">
                            <!-- Feature Name Column -->
                            <if v-if="column.dataIndex === 'feature'">
                                <Text strong>{{ text }}</Text>
                            </if>

                            <!-- Dynamic Plan Columns -->
                            <template v-else>
                                <!-- Highlight the cell if it belongs to the Active Plan -->
                                <div :class="{ 'active-cell': activePlanKey === column.dataIndex }">
                                    <div v-if="text === true">
                                        <CheckCircleFilled style="color: #52c41a; font-size: 18px;" />
                                    </div>
                                    <div v-else-if="text === false">
                                        <CloseCircleOutlined style="color: #d9d9d9;" />
                                    </div>
                                    <div v-else>
                                        <Text>{{ text }}</Text>
                                    </div>
                                </div>
                            </template>
                        </template>
                    </Table>
                </Card>
            </div>

        </div>

        <!-- Reuse existing Payment Modal (Simplified for brevity) -->
        <Modal v-model:open="showPayment" title="Payment" centered :footer="null">
            <div style="padding: 20px; text-align: center;">
                <Title :level="4">Total: ${{ isYearly ? selectedPlan?.priceYearly * 12 : selectedPlan?.price }}</Title>
                <Button type="primary" block size="large" @click="confirmPayment">Pay Now</Button>
            </div>
        </Modal>
    </div>
    </a-layout>
</template>

<style scoped>

    /* Page & Layout */
    .page-wrapper {
        min-height: 100vh;
        padding: 40px 0;
        font-family: 'Inter', sans-serif;
    }

    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
    }

    /* Header */
    .header-section {
        text-align: center;
        margin-bottom: 50px;
    }

    .pill-tag {
        border-radius: 20px;
        padding: 4px 12px;
        font-weight: 600;
        margin-bottom: 16px;
    }

    .billing-toggle {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 10px;
        font-size: 16px;
        margin-top: 20px;
    }

    .active-cycle {
        font-weight: bold;
    }

    .save-tag {
        border-radius: 12px;
        font-size: 11px;
        font-weight: bold;
    }

    /* --- DYNAMIC CARD STYLES --- */
    .plans-grid-container {
        padding: 20px 0;
    }

    .card-wrapper {
        position: relative;
        transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
        height: 100%;
        /* Default state */
        transform: scale(1);
        opacity: 1;
        z-index: 1;
    }

    /* 
   LOGIC: The "Active" card gets bigger (scale 1.05) 
   and stands out (opacity 1, higher z-index).
   Others get slightly smaller or fade.
*/
    .card-wrapper.is-active {
        transform: scale(1.08);
        /* ធំជាងគេតិច (Bigger) */
        z-index: 10;
    }

    .card-wrapper.is-inactive {
        transform: scale(0.95);
        opacity: 0.7;
        /* Blur out others slightly */
        filter: blur(0.5px);
    }

    .pricing-card {
        border-radius: 24px;
        height: 100%;
        border: 1px solid rgba(0, 0, 0, 0.06);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
        transition: all 0.3s ease;
        overflow: hidden;
    }

    /* Active Card Styling (ច្បាស់ជាង) */
    .card-wrapper.is-active .pricing-card {
        border-color: #1890ff;
        box-shadow: 0 25px 50px rgba(24, 144, 255, 0.15);
        /* Strong shadow */
    }

    /* Popular Tag */
    .popular-tag {
        position: absolute;
        top: -12px;
        left: 50%;
        transform: translateX(-50%);
        background: #1890ff;
        color: white;
        padding: 4px 12px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: bold;
        z-index: 20;
        white-space: nowrap;
        box-shadow: 0 4px 10px rgba(24, 144, 255, 0.4);
    }

    .icon-box {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px;
    }

    .price-row {
        display: flex;
        align-items: baseline;
        margin: 16px 0;
    }

    .amount {
        font-size: 42px;
        font-weight: 800;
        color: #1f2937;
        line-height: 1;
    }

    .currency {
        font-size: 20px;
        font-weight: 600;
        top: -10px;
    }

    .period {
        font-size: 14px;
        margin-left: 4px;
    }

    .features-list {
        list-style: none;
        padding: 0;
        margin: 0;
        text-align: left;
    }

    .features-list li {
        display: flex;
        align-items: center;
        margin-bottom: 10px;
        font-size: 14px;
    }

    /* Button Styles */
    .active-btn {
        background: #1890ff;
        box-shadow: 0 4px 14px rgba(24, 144, 255, 0.4);
        border: none;
        font-weight: 600;
    }

    .active-btn:hover {
        background: #40a9ff;
        transform: translateY(-2px);
    }

    /* Comparison Table */
    .comparison-section {
        margin-top: 60px;
    }

    .comparison-card {
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
    }

    /* Highlight cell in table if active */
    .active-cell {
        background-color: rgba(24, 144, 255, 0.04);
        margin: -16px;
        /* Expand to fill cell */
        padding: 16px;
        height: 100%;
        border-radius: 0;
        font-weight: 500;
    }

    /* --- ANIMATION --- */
    .fade-in-up {
        animation: fadeInUp 0.8s cubic-bezier(0.2, 0.8, 0.2, 1) forwards;
        opacity: 0;
        transform: translateY(20px);
    }

    @keyframes fadeInUp {
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* --- MOBILE RESPONSIVE --- */
    @media (max-width: 768px) {
        .pricing-row {
            /* Horizontal Scroll on Mobile */
            display: flex !important;
            flex-wrap: nowrap !important;
            overflow-x: auto;
            justify-content: flex-start !important;
            /* Fix hidden items */
            padding: 40px 20px;
            /* Extra padding for scale effect */
            margin: 0 -20px;
            scroll-snap-type: x mandatory;
        }

        .pricing-col {
            flex: 0 0 80%;
            /* Show 80% of card to encourage scroll */
            max-width: 80% !important;
            scroll-snap-align: center;
        }

        /* Disable the hover scaling on mobile to prevent layout jumps, 
       just keep active one highlighted statically if needed */
        .card-wrapper.is-inactive {
            transform: scale(0.95);
            opacity: 0.8;
            filter: none;
        }

        .card-wrapper.is-active {
            transform: scale(1);
            z-index: 2;
        }
    }
</style>
