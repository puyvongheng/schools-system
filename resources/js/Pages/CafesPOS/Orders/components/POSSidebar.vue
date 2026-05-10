<script setup>
import { AppstoreOutlined, CoffeeOutlined, FireOutlined, ExperimentOutlined } from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    categories: Array,
    selectedCategory: Number
})

const emit = defineEmits(['selectCategory'])

const icons = [
    { name: 'coffee', icon: CoffeeOutlined },
    { name: 'drink', icon: CoffeeOutlined },
    { name: 'food', icon: FireOutlined },
    { name: 'bakery', icon: ExperimentOutlined }
]

const getCategoryIcon = (name) => {
    const n = name.toLowerCase();
    const match = icons.find(i => n.includes(i.name));
    return match ? match.icon : AppstoreOutlined;
};
</script>

<template>
    <aside class="w-full h-full flex flex-col gap-4 p-3 overflow-y-auto no-scrollbar border-r transition-all duration-300"
        :style="{ 
            background: token.colorBgContainer,
            borderColor: token.colorBorderSecondary
        }">
        
        <!-- HEADER LABEL -->
        <div class="px-1 mb-2">
            <span class="text-[9px] font-black uppercase tracking-[0.2em] text-slate-400 dark:text-slate-500">Menu</span>
        </div>

        <!-- ALL CATEGORY -->
        <div 
            @click="emit('selectCategory', null)"
            class="aspect-square flex flex-col items-center justify-center gap-2 p-3 rounded-[24px] cursor-pointer transition-all duration-500 group relative overflow-hidden"
            :class="!selectedCategory ? 'shadow-xl shadow-primary/30 -translate-y-1' : 'hover:bg-slate-100 dark:hover:bg-white/5 opacity-60 hover:opacity-100 hover:scale-105'"
            :style="{
                backgroundColor: !selectedCategory ? token.colorPrimary : 'transparent',
                color: !selectedCategory ? '#fff' : token.colorTextSecondary
            }"
        >
            <div class="z-10 flex flex-col items-center gap-1">
                <AppstoreOutlined class="text-2xl transition-transform duration-500 group-hover:scale-110" />
                <span class="text-[9px] font-black uppercase tracking-wider">All</span>
            </div>
            <!-- Animated background for active state -->
            <div v-if="!selectedCategory" class="absolute inset-0 bg-white/10 animate-pulse"></div>
        </div>

        <!-- DIVIDER -->
        <div class="h-px w-8 mx-auto bg-slate-100 dark:bg-slate-800 opacity-50 my-1"></div>

        <!-- DYNAMIC CATEGORIES -->
        <div 
            v-for="cat in categories" :key="cat.id"
            @click="emit('selectCategory', cat.id)"
            class="aspect-square flex flex-col items-center justify-center gap-2 p-3 rounded-[24px] cursor-pointer transition-all duration-500 group relative overflow-hidden"
            :class="selectedCategory === cat.id ? 'shadow-xl shadow-primary/30 -translate-y-1' : 'hover:bg-slate-100 dark:hover:bg-white/5 opacity-60 hover:opacity-100 hover:scale-105'"
            :style="{
                backgroundColor: selectedCategory === cat.id ? token.colorPrimary : 'transparent',
                color: selectedCategory === cat.id ? '#fff' : token.colorTextSecondary
            }"
        >
            <div class="z-10 flex flex-col items-center gap-1 w-full text-center">
                <component :is="getCategoryIcon(cat.name)" class="text-2xl transition-transform duration-500 group-hover:scale-110" />
                <span class="text-[8px] font-black uppercase tracking-tight leading-tight truncate w-full px-1">
                    {{ cat.name }}
                </span>
            </div>
            <div v-if="selectedCategory === cat.id" class="absolute inset-0 bg-white/10 animate-pulse"></div>
        </div>
    </aside>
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






