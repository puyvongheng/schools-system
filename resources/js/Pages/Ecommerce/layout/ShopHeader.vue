<template>
    <header
        class="shop-header"
        :style="{
            background: isDarkMode ? 'rgba(15, 23, 42, 0.85)' : 'rgba(255, 255, 255, 0.92)',
            backdropFilter: 'blur(20px)',
        }"
    >
        <div class="header-content px-3 pt-3">
            <a-row align="middle" :gutter="[16, 12]">

                <a-col :xs="4" :sm="2" class="text-center">
                    <Link href="/ecommerce/profile">
                        <a-avatar
                            :style="{ background: 'linear-gradient(135deg, #FF3E3E 0%, #B70000 100%)' }"
                            size="large"
                            class="shadow-sm cursor-pointer hover-scale"
                        >
                            K
                        </a-avatar>
                    </Link>
                </a-col>

                <!-- Search Bar -->
                <a-col :xs="14" :sm="18">
                    <a-input-search
                        v-model:value="localSearch"
                        :placeholder="t('search_premium_products')"
                        @search="onSearch"
                        @click="onSearch"
                        readonly
                    >
                        <template #prefix>
                            <SearchOutlined :style="{ color: token.colorTextDescription }" />
                        </template>
                    </a-input-search>
                </a-col>

                <!-- Action Icons -->
                <a-col :xs="6" :sm="4" class="text-end d-flex align-items-center justify-content-end gap-3">
                    <Theme />

                    <!-- Wishlist -->
                    <a-badge :count="0" size="small">
                        <Link href="/favorites">
                            <a-button type="text" shape="circle" size="large" :style="{ color: token.colorText }">
                                <template #icon><HeartOutlined style="font-size: 20px;" /></template>
                            </a-button>
                        </Link>
                    </a-badge>

                    <!-- Cart -->
                    <a-badge :count="5" size="small">
                        <Link href="/myCart">
                            <a-button type="text" shape="circle" size="large" :style="{ color: token.colorText }">
                                <template #icon><ShoppingCartOutlined style="font-size: 20px;" /></template>
                            </a-button>
                        </Link>
                    </a-badge>
                </a-col>
            </a-row>

            <!-- Category Tabs -->
            <div class="category-navigation mt-3" >
                <div class="scrollable-tabs ">
                    <div
                        v-for="cat in categories"
                        :key="cat.id"
                        class="tab-item"
                        :class="{ active: activeId === cat.id }"
                        @click="$emit('tab-change', cat)"
                    >
                        <span
                            class="tab-text"
                            :style="{ color: activeId === cat.id ? token.colorPrimary : token.colorTextSecondary }"
                        >
                            {{ cat.name }}
                        </span>
                        <div
                            v-if="activeId === cat.id"
                            class="active-indicator"
                            :style="{ background: token.colorPrimary }"
                        />
                    </div>
                </div>
            </div>
        </div>
    </header>
</template>

<script setup>
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { router } from '@inertiajs/vue3'
import Theme from '@/Layouts/Theme.vue'
import { theme } from 'ant-design-vue'
import { useI18n } from 'vue-i18n'
import { SearchOutlined, HeartOutlined, ShoppingCartOutlined } from '@ant-design/icons-vue'
import { isDarkMode } from '@/theme/store/theme'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
    /** Array of root categories to show as tabs */
    categories: {
        type: Array,
        default: () => []
    },
    /** Currently active root category ID */
    activeId: {
        type: [Number, String, null],
        default: null
    },
})

defineEmits(['tab-change', 'search'])

const localSearch = ref('')

const onSearch = () => {
    router.visit('/search')
}
</script>

<style scoped>
.shop-header {
    position: sticky;
    top: 0;
    z-index: 1000;
    width: 100%;
}

.premium-search {
    background: v-bind('token.colorFillQuaternary') !important;
    border-radius: 20px !important;
    padding: 4px 12px;
    width: 100%;
}

/* ── Category Tabs ── */
.scrollable-tabs {
    display: flex;
    overflow-x: auto;
    gap: 25px;
    scrollbar-width: none;
    padding: 5px 0;
}
.scrollable-tabs::-webkit-scrollbar { display: none; }

.tab-item {
    position: relative;
    cursor: pointer;
    white-space: nowrap;
    padding-bottom: 8px;
    transition: opacity 0.2s;
}
.tab-item:hover { opacity: 0.75; }

.tab-text {
    font-size: 14px;
    font-weight: 500;
    transition: color 0.3s;
}
.tab-item.active .tab-text { font-weight: 700; }



.cursor-pointer { cursor: pointer; }
.hover-scale { transition: transform 0.2s; }
.hover-scale:hover { transform: scale(1.08); }
</style>
