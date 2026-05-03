<script setup>
import { AppstoreOutlined, CoffeeOutlined } from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    categories: Array,
    selectedCategory: Number
})

const emit = defineEmits(['selectCategory'])

const getCategoryIcon = (name) => {
    const n = name.toLowerCase();
    if (n.includes('coffee') || n.includes('drink')) return CoffeeOutlined;
    return AppstoreOutlined;
};
</script>

<template>
    <aside :style="{ 
        width: '100px', 
        display: 'flex', 
        flexDirection: 'column', 
        gap: '16px', 
        padding: '12px',
        background: token.colorBgContainer,
        borderRight: `1px solid ${token.colorBorderSecondary}`
    }">
        <!-- All category button -->
        <div 
            @click="emit('selectCategory', null)"
            :style="{
                aspectRatio: '1/1',
                display: 'flex',
                flexDirection: 'column',
                alignItems: 'center',
                justifyContent: 'center',
                gap: '4px',
                padding: '12px',
                borderRadius: '16px',
                cursor: 'pointer',
                transition: 'all 0.3s ease',
                backgroundColor: !selectedCategory ? token.colorPrimary : token.colorBgLayout,
                color: !selectedCategory ? '#fff' : token.colorTextSecondary,
                boxShadow: !selectedCategory ? `0 8px 20px -5px ${token.colorPrimary}66` : 'none',
                border: `1px solid ${!selectedCategory ? 'transparent' : token.colorBorderSecondary}`
            }"
        >
            <AppstoreOutlined style="font-size: 24px" />
            <a-typography-text strong style="font-size: 10px; text-transform: uppercase; color: inherit;">All</a-typography-text>
        </div>

        <!-- Category buttons -->
        <div 
            v-for="cat in categories" :key="cat.id"
            @click="emit('selectCategory', cat.id)"
            :style="{
                aspectRatio: '1/1',
                display: 'flex',
                flexDirection: 'column',
                alignItems: 'center',
                justifyContent: 'center',
                gap: '4px',
                padding: '12px',
                borderRadius: '16px',
                cursor: 'pointer',
                transition: 'all 0.3s ease',
                backgroundColor: selectedCategory === cat.id ? token.colorPrimary : token.colorBgLayout,
                color: selectedCategory === cat.id ? '#fff' : token.colorTextSecondary,
                boxShadow: selectedCategory === cat.id ? `0 8px 20px -5px ${token.colorPrimary}66` : 'none',
                border: `1px solid ${selectedCategory === cat.id ? 'transparent' : token.colorBorderSecondary}`
            }"
        >
            <component :is="getCategoryIcon(cat.name)" style="font-size: 24px" />
            <a-typography-text strong style="font-size: 8px; text-transform: uppercase; text-align: center; color: inherit; overflow: hidden; text-overflow: ellipsis; width: 100%;">
                {{ cat.name }}
            </a-typography-text>
        </div>
    </aside>
</template>
