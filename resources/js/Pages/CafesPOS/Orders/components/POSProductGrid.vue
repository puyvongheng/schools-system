<script setup>
import { CoffeeOutlined, PlusOutlined } from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    products: Array
})

const emit = defineEmits(['addToCart'])
</script>

<template>
    <section :style="{ flexGrow: 1, padding: '16px', overflow: 'auto', background: token.colorBgLayout }">
        <a-row :gutter="[24, 24]">
            <a-col v-for="p in products" :key="p.id" :xs="12" :sm="8" :lg="6" :xl="4">
                <a-card 
                    hoverable 
                    :bordered="false"
                    :body-style="{ padding: '12px' }"
                    :style="{ borderRadius: '20px', overflow: 'hidden', height: '100%', position: 'relative' }"
                    @click="emit('addToCart', p)"
                >
                    <!-- Product Image -->
                    <div :style="{ 
                        aspectRatio: '1/1', 
                        borderRadius: '16px', 
                        overflow: 'hidden', 
                        marginBottom: '12px',
                        background: token.colorFillQuaternary 
                    }">
                        <img 
                            v-if="p.image" 
                            :src="p.image.startsWith('/') ? '/storage' + p.image : p.image" 
                            style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s ease;" 
                        />
                        <div v-else style="height: 100%; display: flex; align-items: center; justify-content: center; opacity: 0.25;">
                            <CoffeeOutlined style="font-size: 40px" />
                        </div>
                    </div>

                    <!-- Product Info -->
                    <a-typography-text type="secondary" strong style="font-size: 9px; text-transform: uppercase; display: block;">
                        {{ p.category?.name }}
                    </a-typography-text>
                    <a-typography-text strong style="font-size: 14px; display: block; margin-bottom: 4px; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; height: 2.6em;">
                        {{ p.name }}
                    </a-typography-text>
                    
                    <a-row justify="space-between" align="bottom" style="margin-top: 8px;">
                        <a-col>
                            <a-typography-text strong :style="{ color: token.colorPrimary, fontSize: '18px' }">
                                ${{ p.price }}
                            </a-typography-text>
                        </a-col>
                        <a-col>
                            <a-tag :bordered="false" :style="{ borderRadius: '20px', margin: 0, fontSize: '10px', background: token.colorFillQuaternary }">
                                Stock: {{ p.stock?.qty || 0 }}
                            </a-tag>
                        </a-col>
                    </a-row>

                    <!-- Hover Add Button -->
                    <a-avatar 
                        :size="32" 
                        :style="{ 
                            position: 'absolute', 
                            top: '20px', 
                            right: '20px', 
                            background: token.colorPrimary, 
                            opacity: 0,
                            transition: 'opacity 0.3s ease'
                        }"
                        class="add-indicator"
                    >
                        <template #icon><PlusOutlined style="color: #fff;" /></template>
                    </a-avatar>
                </a-card>
            </a-col>
        </a-row>
    </section>
</template>

<style scoped>
:deep(.ant-card):hover .add-indicator {
    opacity: 1 !important;
}
:deep(.ant-card):hover img {
    transform: scale(1.08);
}
</style>
