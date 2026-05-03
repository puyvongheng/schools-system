<script setup>
import { 
    DeleteOutlined,
    MinusOutlined,
    PlusOutlined,
    SaveOutlined,
    DownOutlined,
    ClockCircleOutlined,
    SyncOutlined,
    CheckCircleOutlined,
    UserOutlined,
    DollarOutlined,
    ScanOutlined,
    CreditCardOutlined
} from '@ant-design/icons-vue'
import { useI18n } from 'vue-i18n'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    cart: Array,
    orderType: String,
    tableId: Number,
    tables: Array,
    subtotal: Number,
    total: Number,
    processing: Boolean,
    paymentMethod: String,
    activeOrderId: Number
})

const emit = defineEmits([
    'update:orderType', 
    'update:tableId', 
    'update:paymentMethod',
    'reset', 
    'updateQty', 
    'changeStatus', 
    'checkout'
])

const getStatusColor = (s) => ({
    pending: 'default',
    preparing: 'warning',
    ready: 'success',
    served: 'processing'
}[s] || 'default');

const getMethodIcon = (m) => ({ cash: DollarOutlined, aba: ScanOutlined, card: CreditCardOutlined }[m]);
</script>

<template>
    <aside :style="{ 
        width: '420px', 
        display: 'flex', 
        flexDirection: 'column',
        background: token.colorBgContainer,
        borderLeft: `1px solid ${token.colorBorderSecondary}`
    }">
        <!-- Cart Header -->
        <div :style="{ padding: '16px', borderBottom: `1px solid ${token.colorBorderSecondary}` }">
            <a-row justify="space-between" align="middle" style="margin-bottom: 24px;">
                <a-col>
                    <a-typography-title :level="4" style="margin: 0; font-weight: 900; text-transform: uppercase; letter-spacing: -1px;">
                        Checkout
                    </a-typography-title>
                </a-col>
                <a-col>
                    <a-button type="text" shape="circle" danger @click="emit('reset')">
                        <template #icon><DeleteOutlined /></template>
                    </a-button>
                </a-col>
            </a-row>
            
            <!-- Order Type Tabs -->
            <a-row :gutter="[8, 8]" style="margin-bottom: 12px;">
                <a-col :span="8" v-for="type in [{key:'dine_in', label:'Dine-In'},{key:'take_away', label:'T/A'},{key:'delivery', label:'Deliv'}]" :key="type.key">
                    <div 
                        @click="emit('update:orderType', type.key)"
                        :style="{
                            padding: '8px',
                            textAlign: 'center',
                            borderRadius: '20px',
                            cursor: 'pointer',
                            transition: 'all 0.3s ease',
                            fontWeight: 900,
                            fontSize: '10px',
                            textTransform: 'uppercase',
                            backgroundColor: orderType === type.key ? token.colorPrimary : token.colorBgLayout,
                            color: orderType === type.key ? '#fff' : token.colorText,
                            border: `1px solid ${orderType === type.key ? 'transparent' : token.colorBorderSecondary}`,
                            boxShadow: orderType === type.key ? `0 4px 12px ${token.colorPrimary}4D` : 'none'
                        }"
                    >
                        {{ type.label }}
                    </div>
                </a-col>
            </a-row>

            <!-- Table Select -->
            <a-select 
                v-if="orderType === 'dine_in'"
                :value="tableId" 
                @change="val => emit('update:tableId', val)"
                style="width: 100%;" 
                size="large" 
                :placeholder="t('cafe.available')"
            >
                <a-select-option v-for="t in tables" :key="t.id" :value="t.id">
                    Table {{ t.table_number }} {{ t.status === 'occupied' ? '(In Use)' : '' }}
                </a-select-option>
            </a-select>
        </div>

        <!-- Cart Items -->
        <div :style="{ flexGrow: 1, overflow: 'auto', padding: '12px', background: token.colorBgLayout }">
            <div v-for="item in cart" :key="item.id || item.db_id" 
                :style="{
                    padding: '12px',
                    borderRadius: '16px',
                    marginBottom: '8px',
                    background: token.colorBgContainer,
                    borderLeft: item.is_existing ? `4px solid ${token.colorPrimary}` : `4px solid ${token.colorSuccess}`,
                    opacity: item.is_existing ? 0.9 : 1,
                    transition: 'all 0.3s ease'
                }">
                
                <a-space align="center" :size="12" style="width: 100%;">
                    <!-- Item Image -->
                    <a-avatar 
                        :size="50" 
                        shape="square" 
                        :style="{ borderRadius: '12px', background: token.colorFillQuaternary }"
                        :src="item.image ? (item.image.startsWith('/') ? '/storage' + item.image : item.image) : undefined"
                    >
                        <template v-if="!item.image" #icon><CoffeeOutlined /></template>
                    </a-avatar>

                    <div style="flex: 1; min-width: 0;">
                        <a-row justify="space-between" :gutter="8">
                            <a-col>
                                <a-typography-text strong style="max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: block;">
                                    {{ item.name }}
                                </a-typography-text>
                            </a-col>
                            <a-col>
                                <a-typography-text strong :style="{ color: token.colorPrimary }">
                                    ${{ (item.price * item.qty).toFixed(2) }}
                                </a-typography-text>
                            </a-col>
                        </a-row>
                        <a-row justify="space-between" align="middle" style="margin-top: 4px;">
                            <a-col>
                                <a-typography-text type="secondary" strong style="font-size: 10px; text-transform: uppercase;">
                                    ${{ item.price }} x {{ item.qty }}
                                </a-typography-text>
                            </a-col>
                            <a-col>
                                <!-- Item Status -->
                                <a-dropdown v-if="item.db_id" :trigger="['click']">
                                    <a-tag :color="getStatusColor(item.status)" style="border-radius: 20px; border: none; font-weight: 900; font-size: 9px; cursor: pointer; text-transform: uppercase;">
                                        {{ item.status }} <DownOutlined />
                                    </a-tag>
                                    <template #overlay>
                                        <a-menu @click="e => emit('changeStatus', { item, status: e.key })">
                                            <a-menu-item key="pending"><ClockCircleOutlined /> PENDING</a-menu-item>
                                            <a-menu-item key="preparing"><SyncOutlined spin /> PREPARING</a-menu-item>
                                            <a-menu-item key="ready"><CheckCircleOutlined /> READY</a-menu-item>
                                            <a-menu-item key="served"><UserOutlined /> SERVED</a-menu-item>
                                        </a-menu>
                                    </template>
                                </a-dropdown>
                                <a-tag v-else color="success" style="border-radius: 20px; border: none; font-weight: 900; font-size: 9px; text-transform: uppercase;">
                                    NEW
                                </a-tag>
                            </a-col>
                        </a-row>
                    </div>
                </a-space>

                <!-- Qty controls for NEW items -->
                <div v-if="!item.is_existing" :style="{ marginTop: '12px', paddingTop: '12px', borderTop: `1px solid ${token.colorBorderSecondary}`, display: 'flex', justifyContent: 'flex-end' }">
                    <a-space :size="4" :style="{ padding: '4px 8px', borderRadius: '20px', background: token.colorBgLayout, border: `1px solid ${token.colorBorderSecondary}` }">
                        <a-button type="text" size="small" shape="circle" @click="emit('updateQty', { item, delta: -1 })">
                            <template #icon><MinusOutlined /></template>
                        </a-button>
                        <a-typography-text strong style="min-width: 25px; text-align: center; font-size: 13px;">{{ item.qty }}</a-typography-text>
                        <a-button type="text" size="small" shape="circle" @click="emit('updateQty', { item, delta: 1 })">
                            <template #icon><PlusOutlined /></template>
                        </a-button>
                    </a-space>
                </div>
            </div>
        </div>

        <!-- Cart Summary -->
        <div :style="{ padding: '16px', borderTop: `1px solid ${token.colorBorderSecondary}`, background: token.colorBgContainer }">
            <a-row justify="space-between" style="margin-bottom: 12px;">
                <a-col><a-typography-text type="secondary" strong style="text-transform: uppercase; font-size: 12px;">Subtotal</a-typography-text></a-col>
                <a-col><a-typography-text strong style="font-size: 18px;">${{ subtotal.toFixed(2) }}</a-typography-text></a-col>
            </a-row>
            
            <!-- Total Box -->
            <div :style="{ 
                borderRadius: '20px', 
                padding: '16px', 
                display: 'flex', 
                justifyContent: 'space-between', 
                alignItems: 'center',
                marginBottom: '12px',
                background: token.colorPrimary,
                boxShadow: `0 8px 25px -5px ${token.colorPrimary}66`
            }">
                <a-typography-text strong style="color: #fff; text-transform: uppercase; font-size: 14px;">Total Due</a-typography-text>
                <a-typography-text strong style="color: #fff; font-size: 28px; font-weight: 900;">${{ total.toFixed(2) }}</a-typography-text>
            </div>
            
            <!-- Checkout Button -->
            <a-button 
                type="primary" 
                block 
                size="large" 
                :loading="processing" 
                @click="emit('checkout', false)" 
                :disabled="!cart.length"
                :style="{ height: '56px', borderRadius: '20px', fontWeight: 900, fontSize: '14px', textTransform: 'uppercase' }"
            >
                <SaveOutlined />
                {{ activeOrderId ? 'Update Bill' : 'Confirm Order' }}
            </a-button>
            
            <a-divider style="margin: 12px 0;">
                <a-typography-text type="secondary" style="font-size: 11px;">OR PAY NOW</a-typography-text>
            </a-divider>

            <!-- Payment Methods -->
            <a-row :gutter="[8, 8]">
                <a-col :span="8" v-for="m in ['cash', 'aba', 'card']" :key="m">
                    <div 
                        @click="emit('update:paymentMethod', m); emit('checkout', true)"
                        :style="{
                            padding: '8px',
                            textAlign: 'center',
                            borderRadius: '16px',
                            cursor: 'pointer',
                            transition: 'all 0.3s ease',
                            backgroundColor: paymentMethod === m ? token.colorPrimary : token.colorBgLayout,
                            color: paymentMethod === m ? '#fff' : token.colorText,
                            border: `1px solid ${paymentMethod === m ? 'transparent' : token.colorBorderSecondary}`,
                            boxShadow: paymentMethod === m ? `0 8px 25px -5px ${token.colorPrimary}66` : 'none'
                        }"
                    >
                        <component :is="getMethodIcon(m)" style="font-size: 16px" />
                        <div style="font-weight: 900; font-size: 8px; text-transform: uppercase; margin-top: 4px;">{{ m }}</div>
                    </div>
                </a-col>
            </a-row>
        </div>
    </aside>
</template>
