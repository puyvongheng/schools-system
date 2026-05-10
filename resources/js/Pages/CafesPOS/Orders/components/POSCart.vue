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
    CreditCardOutlined,
    CoffeeOutlined,
    ThunderboltOutlined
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

const orderTypes = [
    { key: 'dine_in', label: 'Dine-In', icon: 'fa-chair' },
    { key: 'take_away', label: 'Take Away', icon: 'fa-bag-shopping' },
    { key: 'delivery', label: 'Delivery', icon: 'fa-truck' }
]
</script>

<template>
    <aside class="w-full h-full flex flex-col transition-all duration-300 border-l overflow-hidden"
        :style="{ 
            background: token.colorBgContainer,
            borderColor: token.colorBorderSecondary
        }">
        
        <!-- CART HEADER -->
        <div class="p-6 border-b" :style="{ borderColor: token.colorBorderSecondary }">
            <div class="flex items-center justify-between mb-6">
                <div class="flex flex-col">
                    <span class="text-[10px] font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-500 mb-1">Current Order</span>
                    <h2 class="m-0 text-2xl font-black uppercase tracking-tighter text-slate-900 dark:text-white">Checkout</h2>
                </div>
                <a-button type="text" shape="circle" danger class="!bg-red-50 dark:!bg-red-950/30 hover:!scale-110 transition-transform" @click="emit('reset')">
                    <template #icon><DeleteOutlined /></template>
                </a-button>
            </div>
            
            <!-- ORDER TYPE TABS -->
            <div class="grid grid-cols-3 gap-3 mb-4 p-1 bg-slate-50 dark:bg-antdark rounded-[24px]">
                <button 
                    v-for="type in orderTypes" :key="type.key"
                    @click="emit('update:orderType', type.key)"
                    class="py-2.5 rounded-[20px] font-black text-[10px] uppercase tracking-wider transition-all duration-500 outline-none flex items-center justify-center gap-2"
                    :class="orderType === type.key ? 'bg-white dark:bg-slate-800 shadow-lg text-slate-900 dark:text-white' : 'text-slate-400 hover:text-slate-600 dark:hover:text-slate-300'"
                >
                    <i :class="`fa-solid ${type.icon} text-[11px]`" :style="{ color: orderType === type.key ? token.colorPrimary : '' }"></i>
                    {{ type.label }}
                </button>
            </div>

            <!-- TABLE SELECT -->
            <transition name="fade">
                <a-select 
                    v-if="orderType === 'dine_in'"
                    :value="tableId" 
                    @change="val => emit('update:tableId', val)"
                    class="!w-full premium-select" 
                    size="large" 
                    :placeholder="t('cafe.available')"
                >
                    <a-select-option v-for="t in tables" :key="t.id" :value="t.id">
                        <div class="flex items-center justify-between">
                            <span class="font-bold">Table {{ t.table_number }}</span>
                            <a-tag v-if="t.status === 'occupied'" color="error" class="!m-0 !rounded-full !text-[9px] !font-black !uppercase">Occupied</a-tag>
                            <a-tag v-else color="success" class="!m-0 !rounded-full !text-[9px] !font-black !uppercase">Free</a-tag>
                        </div>
                    </a-select-option>
                </a-select>
            </transition>
        </div>

        <!-- CART ITEMS AREA -->
        <div class="flex-1 overflow-y-auto p-4 space-y-3 custom-scrollbar transition-all duration-300" :style="{ background: token.colorBgLayout }">
            <div v-if="!cart.length" class="h-full flex flex-col items-center justify-center opacity-20 pointer-events-none">
                <ShoppingCartOutlined class="text-6xl mb-4" />
                <span class="font-black uppercase tracking-widest text-xs">Your cart is empty</span>
            </div>

            <div v-for="item in cart" :key="item.id || item.db_id" 
                class="relative group bg-white dark:bg-antdark rounded-[28px] p-3 shadow-sm hover:shadow-md transition-all duration-300 border border-transparent hover:border-slate-100 dark:hover:border-slate-800"
                :class="item.is_existing ? 'border-l-4' : 'border-l-4'"
                :style="{ borderLeftColor: item.is_existing ? token.colorPrimary : token.colorSuccess }">
                
                <div class="flex items-center gap-4">
                    <!-- PRODUCT AVATAR -->
                    <div class="w-14 h-14 rounded-2xl overflow-hidden bg-slate-50 dark:bg-slate-800 flex-shrink-0 relative">
                        <img 
                            v-if="item.image" 
                            :src="item.image.startsWith('/') ? '/storage' + item.image : item.image" 
                            class="w-full h-full object-cover"
                        />
                        <div v-else class="w-full h-full flex items-center justify-center opacity-30">
                            <CoffeeOutlined class="text-xl" />
                        </div>
                        
                        <!-- QUANTITY BADGE -->
                        <div class="absolute -top-1 -right-1 bg-antdark text-white w-6 h-6 rounded-full flex items-center justify-center border-2 border-white dark:border-slate-900">
                            <span class="text-[10px] font-black leading-none">{{ item.qty }}</span>
                        </div>
                    </div>

                    <!-- PRODUCT INFO -->
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between mb-0.5">
                            <h4 class="m-0 font-black text-sm text-slate-900 dark:text-white truncate pr-2 uppercase tracking-tight">
                                {{ item.name }}
                            </h4>
                            <span class="font-black text-sm shrink-0" :style="{ color: token.colorPrimary }">
                                ${{ (item.price * item.qty).toFixed(2) }}
                            </span>
                        </div>
                        
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest italic">
                                ${{ item.price }} / unit
                            </span>
                            
                            <!-- ITEM STATUS (IF EXISTING) -->
                            <div v-if="item.db_id" class="relative">
                                <a-dropdown :trigger="['click']">
                                    <a-tag :color="getStatusColor(item.status)" class="!rounded-full !border-none !px-3 !py-0.5 !font-black !text-[8px] !uppercase !tracking-widest cursor-pointer hover:scale-105 transition-transform !m-0">
                                        {{ item.status }} <DownOutlined class="ml-1" />
                                    </a-tag>
                                    <template #overlay>
                                        <a-menu class="premium-dropdown" @click="e => emit('changeStatus', { item, status: e.key })">
                                            <a-menu-item key="pending"><ClockCircleOutlined class="mr-2" /> PENDING</a-menu-item>
                                            <a-menu-item key="preparing"><SyncOutlined spin class="mr-2" /> PREPARING</a-menu-item>
                                            <a-menu-item key="ready"><CheckCircleOutlined class="mr-2" /> READY</a-menu-item>
                                            <a-menu-item key="served"><UserOutlined class="mr-2" /> SERVED</a-menu-item>
                                        </a-menu>
                                    </template>
                                </a-dropdown>
                            </div>
                            <a-tag v-else color="success" class="!rounded-full !border-none !px-3 !py-0.5 !font-black !text-[8px] !uppercase !tracking-widest !m-0 animate-pulse">
                                NEW ITEM
                            </a-tag>
                        </div>
                    </div>
                </div>

                <!-- CONTROLS FOR NEW ITEMS -->
                <div v-if="!item.is_existing" class="mt-3 pt-3 border-t flex justify-end" :style="{ borderColor: token.colorBorderSecondary }">
                    <div class="flex items-center bg-slate-50 dark:bg-slate-800 rounded-full p-1 border" :style="{ borderColor: token.colorBorderSecondary }">
                        <button @click="emit('updateQty', { item, delta: -1 })" class="w-8 h-8 rounded-full flex items-center justify-center text-slate-400 hover:text-red-500 transition-colors hover:bg-white dark:hover:bg-slate-700 shadow-sm outline-none">
                            <MinusOutlined class="text-xs" />
                        </button>
                        <span class="mx-3 font-black text-sm text-slate-900 dark:text-white min-w-[20px] text-center">{{ item.qty }}</span>
                        <button @click="emit('updateQty', { item, delta: 1 })" class="w-8 h-8 rounded-full flex items-center justify-center text-slate-400 hover:text-primary transition-colors hover:bg-white dark:hover:bg-slate-700 shadow-sm outline-none">
                            <PlusOutlined class="text-xs" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- CART FOOTER AREA -->
        <div class="p-6 bg-white dark:bg-antdark border-t z-50 shadow-[0_-10px_30px_rgba(0,0,0,0.02)]" :style="{ borderColor: token.colorBorderSecondary }">
            <div class="space-y-4 mb-6">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-[0.2em]">Subtotal</span>
                    <span class="text-lg font-black text-slate-900 dark:text-white">${{ subtotal.toFixed(2) }}</span>
                </div>
                
                <!-- TOTAL BOX -->
                <div class="relative rounded-[32px] p-6 overflow-hidden shadow-2xl group transition-all duration-500 hover:scale-[1.02]"
                    :style="{ 
                        background: `linear-gradient(135deg, ${token.colorPrimary}, ${token.colorPrimary}EE)`,
                        boxShadow: `0 15px 40px -10px ${token.colorPrimary}88`
                    }">
                    <div class="relative z-10 flex items-center justify-between">
                        <div class="flex flex-col">
                            <span class="text-[10px] font-black text-white/60 uppercase tracking-[0.2em] mb-1">Grand Total</span>
                            <span class="text-4xl font-[900] text-white tracking-tighter leading-none">${{ total.toFixed(2) }}</span>
                        </div>
                        <ThunderboltOutlined class="text-white/20 text-5xl rotate-12 transition-transform duration-700 group-hover:rotate-45 group-hover:scale-125" />
                    </div>
                    <!-- Ambient light effect -->
                    <div class="absolute -top-1/2 -right-1/2 w-full h-full bg-white/10 rounded-full blur-3xl"></div>
                </div>
            </div>
            
            <!-- MAIN ACTION -->
            <a-button 
                type="primary" 
                block 
                :loading="processing" 
                @click="emit('checkout', false)" 
                :disabled="!cart.length"
                class="!h-16 !rounded-[24px] !font-black !text-[13px] !uppercase !tracking-[0.2em] !shadow-xl hover:!scale-[1.02] active:!scale-95 transition-all !flex !items-center !justify-center !gap-3"
            >
                <SaveOutlined class="text-lg" />
                {{ activeOrderId ? 'Update Order Bill' : 'Confirm & Print KOT' }}
            </a-button>
            
            <div class="flex items-center gap-4 my-6">
                <div class="h-px flex-1 bg-slate-100 dark:bg-slate-800"></div>
                <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest shrink-0">Express Pay</span>
                <div class="h-px flex-1 bg-slate-100 dark:bg-slate-800"></div>
            </div>

            <!-- PAYMENT METHODS -->
            <div class="grid grid-cols-3 gap-3">
                <button 
                    v-for="m in ['cash', 'aba', 'card']" :key="m"
                    @click="emit('update:paymentMethod', m); emit('checkout', true)"
                    class="py-3 rounded-[20px] flex flex-col items-center justify-center gap-2 border transition-all duration-500 outline-none"
                    :class="paymentMethod === m ? 'shadow-xl -translate-y-1' : 'opacity-60 hover:opacity-100 hover:bg-slate-50 dark:hover:bg-white/5'"
                    :style="{
                        backgroundColor: paymentMethod === m ? token.colorPrimary : 'transparent',
                        color: paymentMethod === m ? '#fff' : token.colorText,
                        borderColor: paymentMethod === m ? 'transparent' : token.colorBorderSecondary,
                        boxShadow: paymentMethod === m ? `0 10px 25px -5px ${token.colorPrimary}88` : ''
                    }"
                >
                    <component :is="getMethodIcon(m)" class="text-xl" />
                    <span class="font-black text-[8px] uppercase tracking-widest">{{ m }}</span>
                </button>
            </div>
        </div>
    </aside>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 6px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    @apply bg-transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    @apply bg-slate-200 dark:bg-slate-800 rounded-full hover:bg-slate-300 dark:hover:bg-slate-700;
}

:deep(.premium-select .ant-select-selector) {
    @apply !h-14 !rounded-[24px] !border-none !bg-slate-50 dark:!bg-antdark !px-6 !flex !items-center !shadow-inner;
}

:deep(.premium-select .ant-select-selection-placeholder) {
    @apply !text-slate-400 !font-bold !text-sm;
}

:deep(.premium-dropdown) {
    @apply !rounded-2xl !p-2 !shadow-2xl !border !border-slate-100 dark:!border-slate-800;
}

:deep(.premium-dropdown .ant-dropdown-menu-item) {
    @apply !rounded-xl !py-2 !font-black !text-[10px] !uppercase !tracking-wider;
}

.fade-enter-active, .fade-leave-active { transition: opacity 0.3s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>






