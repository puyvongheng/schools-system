<script setup>
import { Link } from '@inertiajs/vue3'
import { 
    CoffeeOutlined, 
    SearchOutlined, 
    HistoryOutlined,
    ClockCircleOutlined,
    EnvironmentOutlined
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
    <header class="relative px-6 py-3 flex items-center justify-between z-[100] border-b transition-all duration-300"
        :style="{ 
            borderColor: token.colorBorderSecondary, 
            background: token.colorBgContainer 
        }">
        
        <!-- LEFT: LOGO & TIME -->
        <div class="flex items-center gap-6">
            <Link :href="route('cafes-pos.dashboard')" class="group">
                <div class="w-12 h-12 rounded-2xl flex items-center justify-center transition-all duration-300 group-hover:rotate-6 group-hover:scale-110 shadow-lg shadow-primary/20"
                    :style="{ background: token.colorPrimary }">
                    <CoffeeOutlined class="text-white text-2xl" />
                </div>
            </Link>

            <div class="flex flex-col">
                <div class="flex items-center gap-3">
                    <h1 class="m-0 text-xl font-[900] uppercase tracking-tighter leading-none text-slate-900 dark:text-white">
                        {{ t('cafe.cafe') }} <span :style="{ color: token.colorPrimary }">POS</span>
                    </h1>
                    <a-tag v-if="activeOrderId" color="orange" class="!border-none !rounded-full !px-3 !font-black !text-[10px] !uppercase !tracking-wider animate-pulse">
                        ORDER #{{ activeOrderId }}
                    </a-tag>
                </div>
                <div class="flex items-center gap-2 mt-1 opacity-60">
                    <ClockCircleOutlined class="text-[10px]" />
                    <span class="text-[11px] font-black uppercase tracking-widest leading-none">{{ currentTime }}</span>
                </div>
            </div>
        </div>

        <!-- RIGHT: SEARCH & TOOLS -->
        <div class="flex items-center gap-4">
            <!-- SEARCH -->
            <div class="relative group">
                <a-input 
                    :value="searchQuery" 
                    @input="e => updateSearch(e.target.value)"
                    :placeholder="t('cafe.search')" 
                    allow-clear
                    class="!w-[320px] !h-11 !rounded-2xl !border-none !px-4 !shadow-inner !transition-all !duration-300 focus:!ring-2"
                    :style="{ background: token.colorBgLayout, '--tw-ring-color': token.colorPrimary + '40' }"
                >
                    <template #prefix><SearchOutlined class="mr-2 opacity-30 text-lg" /></template>
                </a-input>
            </div>

            <!-- OCCUPIED TABLES SCROLLER -->
            <div class="flex items-center gap-2 max-w-[300px] overflow-x-auto no-scrollbar py-1">
                <div 
                    v-for="t in occupiedTables" :key="t.id" 
                    @click="emit('selectTable', t)"
                    class="flex-shrink-0 h-9 px-4 rounded-xl flex items-center gap-2 cursor-pointer transition-all duration-300 border hover:scale-105 active:scale-95"
                    :class="tableId === t.id ? 'shadow-lg shadow-error/20 translate-y-[-2px]' : 'opacity-70 hover:opacity-100'"
                    :style="{ 
                        background: tableId === t.id ? token.colorError : token.colorErrorBg,
                        borderColor: tableId === t.id ? 'transparent' : token.colorErrorBorder,
                        color: tableId === t.id ? '#fff' : token.colorError
                    }"
                >
                    <EnvironmentOutlined class="text-xs" />
                    <span class="font-black text-[10px] uppercase tracking-wider">T{{ t.table_number }}</span>
                </div>
            </div>

            <!-- ACTIONS -->
            <div class="flex items-center gap-3 border-l pl-4 ml-2" :style="{ borderColor: token.colorBorderSecondary }">
                <a-button 
                    @click="emit('showPending')" 
                    class="!h-11 !px-6 !rounded-2xl !font-black !uppercase !text-[11px] !tracking-widest !border-none !shadow-lg hover:!scale-105 transition-all"
                    :style="{ background: token.colorBgLayout, color: token.colorText }"
                >
                    <template #icon><HistoryOutlined class="mr-1" /></template>
                    {{ t('cafe.orders') }}
                </a-button>

                <div class="relative">
                    <a-avatar src="/img/avatars/user.png" :size="44" class="!shadow-md !border-2 !border-white dark:!border-slate-800" />
                    <div class="absolute bottom-0 right-0 w-3 h-3 rounded-full border-2 border-white dark:border-slate-800" :style="{ background: token.colorSuccess }"></div>
                </div>
            </div>
        </div>
    </header>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar {
    display: none;
}
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>






