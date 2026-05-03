<script setup>
import { Link } from '@inertiajs/vue3'
import { 
    CoffeeOutlined, 
    SearchOutlined, 
    HistoryOutlined 
} from '@ant-design/icons-vue'
import { useI18n } from 'vue-i18n'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    activeOrderId: Number,
    currentTime: String,
    occupiedTables: Array,
    tableId: Number,
    searchQuery: String
})

const emit = defineEmits(['update:searchQuery', 'selectTable', 'showPending'])
const updateSearch = (val) => emit('update:searchQuery', val)
</script>

<template>
    <header :style="{ 
        borderBottom: `1px solid ${token.colorBorderSecondary}`, 
        padding: '8px 24px', 
        background: token.colorBgContainer,
        position: 'relative',
        zIndex: 100
    }">
        <a-row justify="space-between" align="middle">
            <a-col>
                <a-space align="center" :size="24">
                    <Link :href="route('cafes-pos.dashboard')">
                        <a-avatar 
                            :size="40" 
                            shape="square" 
                            :style="{ background: token.colorPrimaryBg, borderRadius: '12px', display: 'flex', alignItems: 'center', justifyContent: 'center' }"
                        >
                            <template #icon><CoffeeOutlined :style="{ color: token.colorPrimary, fontSize: '20px' }" /></template>
                        </a-avatar>
                    </Link>
                    <a-space direction="vertical" :size="0">
                        <a-space :size="8" align="center">
                            <a-typography-title :level="5" style="margin: 0; font-weight: 900; text-transform: uppercase; letter-spacing: -1px;">
                                {{ t('cafe.cafe') }} POS
                            </a-typography-title>
                            <a-tag v-if="activeOrderId" color="orange" style="font-weight: 700; border: none;">
                                UPDATING ORDER #{{ activeOrderId }}
                            </a-tag>
                        </a-space>
                        <a-typography-text type="secondary" style="font-size: 12px; font-weight: 700;">{{ currentTime }}</a-typography-text>
                    </a-space>
                </a-space>
            </a-col>

            <a-col>
                <a-space align="center" :size="16">
                    <a-input 
                        :value="searchQuery" 
                        @input="e => updateSearch(e.target.value)"
                        :placeholder="t('cafe.search')" 
                        allow-clear
                        style="width: 300px; border-radius: 20px;"
                        :style="{ background: token.colorBgLayout }"
                    >
                        <template #prefix><SearchOutlined style="opacity: 0.45" /></template>
                    </a-input>

                    <!-- Occupied Tables -->
                    <a-space :size="8" style="max-width: 400px; overflow-x: auto;">
                        <a-tag 
                            v-for="t in occupiedTables" :key="t.id" 
                            @click="emit('selectTable', t)"
                            :color="tableId === t.id ? 'error' : undefined"
                            :style="{ 
                                cursor: 'pointer', 
                                fontWeight: 900, 
                                fontSize: '11px', 
                                borderRadius: '20px',
                                background: tableId !== t.id ? token.colorErrorBg : undefined,
                                color: tableId !== t.id ? token.colorError : undefined,
                                borderColor: tableId !== t.id ? token.colorErrorBorder : undefined
                            }"
                        >
                            TABLE {{ t.table_number }}
                        </a-tag>
                    </a-space>

                    <a-button @click="emit('showPending')" style="border-radius: 20px; font-weight: 700;">
                        <template #icon><HistoryOutlined /></template>
                        {{ t('cafe.orders') }}
                    </a-button>

                    <a-avatar src="/img/avatars/user.png" :size="38" />
                </a-space>
            </a-col>
        </a-row>
    </header>
</template>
