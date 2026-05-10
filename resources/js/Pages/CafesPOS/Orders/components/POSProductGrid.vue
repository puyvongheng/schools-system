<script setup>
import { CoffeeOutlined, PlusOutlined, ShoppingCartOutlined } from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    products: Array
})

const emit = defineEmits(['addToCart'])

const formatPrice = (p) => parseFloat(p).toFixed(2)
</script>

<template>
    <section class="h-full overflow-y-auto p-6 transition-all duration-300 custom-scrollbar"
        :style="{ background: token.colorBgLayout }">
        
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6 gap-6">
            <div v-for="p in products" :key="p.id" 
                @click="emit('addToCart', p)"
                class="group relative bg-white dark:bg-antdark rounded-[32px] p-3 shadow-sm hover:shadow-xl hover:-translate-y-2 transition-all duration-500 cursor-pointer overflow-hidden border border-slate-100 dark:border-slate-800"
            >
                <!-- PRODUCT IMAGE AREA -->
                <div class="aspect-square rounded-[24px] overflow-hidden bg-slate-50 dark:bg-slate-800/50 mb-4 relative">
                    <img 
                        v-if="p.image" 
                        :src="p.image.startsWith('/') ? '/storage' + p.image : p.image" 
                        class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" 
                    />
                    <div v-else class="w-full h-full flex items-center justify-center opacity-20">
                        <CoffeeOutlined class="text-4xl" />
                    </div>

                    <!-- OVERLAY ON HOVER -->
                    <div class="absolute inset-0 bg-primary/20 backdrop-blur-[2px] opacity-0 group-hover:opacity-100 transition-opacity duration-500 flex items-center justify-center">
                        <div class="w-12 h-12 rounded-full bg-white dark:bg-antdark shadow-xl flex items-center justify-center scale-75 group-hover:scale-100 transition-transform duration-500">
                            <PlusOutlined class="text-xl" :style="{ color: token.colorPrimary }" />
                        </div>
                    </div>

                    <!-- STOCK BADGE -->
                    <div class="absolute top-2 left-2">
                        <div class="bg-black/40 backdrop-blur-md px-2 py-1 rounded-full border border-white/20">
                            <span class="text-[9px] font-black text-white uppercase tracking-widest">S: {{ p.stock?.qty || 0 }}</span>
                        </div>
                    </div>
                </div>

                <!-- PRODUCT INFO -->
                <div class="px-1 pb-1">
                    <span class="block text-[10px] font-black text-slate-400 dark:text-slate-500 uppercase tracking-widest mb-1 truncate">
                        {{ p.category?.name }}
                    </span>
                    <h3 class="text-sm font-black text-slate-900 dark:text-white leading-tight mb-3 line-clamp-2 min-h-[2.5rem]">
                        {{ p.name }}
                    </h3>
                    
                    <div class="flex items-center justify-between">
                        <div class="flex flex-col">
                            <span class="text-[9px] font-black text-slate-400 uppercase tracking-tighter leading-none">Price</span>
                            <span class="text-lg font-black leading-none mt-1" :style="{ color: token.colorPrimary }">
                                ${{ formatPrice(p.price) }}
                            </span>
                        </div>
                        
                        <div class="w-10 h-10 rounded-2xl bg-slate-50 dark:bg-slate-800 flex items-center justify-center transition-all duration-300 group-hover:bg-primary group-hover:text-white group-hover:shadow-lg group-hover:shadow-primary/30"
                            :style="{ color: token.colorPrimary }">
                            <ShoppingCartOutlined class="text-lg" />
                        </div>
                    </div>
                </div>

                <!-- ACTIVE GLOW EFFECT -->
                <div class="absolute -bottom-1 -left-1 -right-1 h-1 bg-primary opacity-0 group-hover:opacity-100 transition-opacity blur-md"></div>
            </div>
        </div>
    </section>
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
</style>






