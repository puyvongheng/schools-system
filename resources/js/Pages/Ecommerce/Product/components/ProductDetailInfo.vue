<template>

        <a-layout-content class="content-container">
            <a-card :bordered="false" class="main-card" :bodyStyle="{ padding: screens.xs ? '16px' : '32px' }">


                <!-- 🌟 1. FEATURE HIGHLIGHTS -->
                <!-- Uses CSS Grid with Token colors for responsive layout -->
                <div class="feature-grid">
                    <div v-for="(feat, i) in features" :key="i" class="feature-item"
                        :style="{ background: token.colorFillAlter, borderRadius: token.borderRadiusLG + 'px' }">
                        <div class="feat-icon" :style="{ color: token.colorPrimary }">
                            <component :is="feat.icon" />
                        </div>
                        <a-typography-text strong>{{ feat.label }}</a-typography-text>
                    </div>
                </div>

                <a-divider />

                <!-- 🧩 2. SPECIFICATIONS (Using a-descriptions) -->
                <div v-if="displaySpecs.length > 0" class="section-box">
                    <a-typography-title :level="4">
                        <AppstoreOutlined :style="{ color: token.colorPrimary }" /> Specifications
                    </a-typography-title>

                    <a-descriptions bordered size="middle" :column="{ xs: 1, sm: 1, md: 2 }">
                        <a-descriptions-item v-for="(item, index) in displaySpecs" :key="index" :label="item.label">
                            {{ item.value }}
                        </a-descriptions-item>
                    </a-descriptions>
                </div>

                <a-divider v-if="displaySpecs.length > 0" />

                <!-- 📦 3. WHAT'S IN THE BOX -->
                <div v-if="boxContents.length > 0" class="section-box">
                    <a-typography-title :level="4">
                        <InboxOutlined :style="{ color: token.colorPrimary }" /> What's in the Box
                    </a-typography-title>

                    <a-space wrap>
                        <a-tag v-for="item in boxContents" :key="item" color="blue" class="custom-tag">
                            <template #icon>
                                <CheckCircleOutlined />
                            </template>
                            {{ item }}
                        </a-tag>
                    </a-space>
                </div>

                <a-divider v-if="boxContents.length > 0" />

                <!-- 🌿 Ingredients Section -->
                <div v-if="product.ingredients && product.ingredients.length > 0" class="section-box mb-8">
                    <a-typography-title :level="4">
                        <ExperimentOutlined :style="{ color: token.colorPrimary }" /> Ingredients
                    </a-typography-title>
                    
                    <a-row :gutter="[16, 16]">
                        <a-col v-for="ing in product.ingredients" :key="ing.id" :xs="24" :sm="12" :md="8">
                            <div class="ingredient-display flex items-center gap-3 p-3 rounded-lg border shadow-sm transition-all hover:shadow-md" 
                                 :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary }">
                                <a-avatar 
                                    :src="ing.image ? `/storage/${ing.image}` : null" 
                                    :size="54" 
                                    class="shadow-sm border-2 border-white"
                                >
                                    <template v-if="!ing.image" #icon><ExperimentOutlined /></template>
                                </a-avatar>
                                <div class="flex-column">
                                    <div class="font-bold text-lg" :style="{ color: token.colorText }">{{ ing.name }}</div>
                                    <div class="text-gray-500 font-medium small" v-if="ing.pivot?.quantity">{{ ing.pivot.quantity }}</div>
                                </div>
                            </div>
                        </a-col>
                    </a-row>
                </div>

                <a-divider v-if="product.ingredients && product.ingredients.length > 0" />

                <!-- 📄 4. PRODUCT DESCRIPTION -->
                <div class="section-box">
                    <a-typography-title :level="4">
                        <FileTextOutlined :style="{ color: token.colorPrimary }" /> Description
                    </a-typography-title>

                    <div class="description-container" :class="{ 'collapsed': !isExpanded }"
                        :style="{ borderColor: token.colorBorderSecondary }">

                        <!-- HTML Content -->
                        <div class="html-content" v-html="displayDescription" :style="{ color: token.colorText }"></div>

                        <!-- Marketing Images -->
                        <div class="marketing-images">
                            <img v-for="(img, idx) in displayImages" :key="idx" :src="img" loading="lazy" />
                        </div>

                        <!-- Gradient Fade Overlay (Dynamic based on theme color) -->
                        <div v-if="!isExpanded" class="fade-overlay"
                            :style="{ background: `linear-gradient(to bottom, transparent, ${token.colorBgContainer})` }">
                        </div>
                    </div>

                    <!-- Toggle Button -->
                    <div class="toggle-wrapper">
                        <a-button type="primary" shape="round" ghost @click="toggleExpand">
                            {{ isExpanded ? 'Show Less' : 'View Full Description' }}
                            <UpOutlined v-if="isExpanded" />
                            <DownOutlined v-else />
                        </a-button>
                    </div>
                </div>

            </a-card>

        </a-layout-content>
</template>

<script setup>
    import { ref, computed } from 'vue';
    import { theme, Grid } from 'ant-design-vue';
    import {
        SafetyCertificateOutlined,
        ThunderboltOutlined,
        GlobalOutlined,
        TrophyOutlined,
        CheckCircleOutlined,
        AppstoreOutlined,
        InboxOutlined,
        FileTextOutlined,
        DownOutlined,
        UpOutlined,
        ExperimentOutlined
    } from '@ant-design/icons-vue';

    // --- Ant Design Hooks ---
    const { useToken } = theme;
    const { token } = useToken(); // Access design tokens (colors, border radius, etc.)
    const { useBreakpoint } = Grid;
    const screens = useBreakpoint(); // Responsive breakpoints (xs, sm, md...)

    const props = defineProps({
        product: { type: Object, required: true }
    });

    // --- Data & Computed ---
    const features = [
        { label: "100% Authentic", icon: SafetyCertificateOutlined },
        { label: "Fast Shipping", icon: ThunderboltOutlined },
        { label: "Intl Warranty", icon: GlobalOutlined },
        { label: "Top Rated", icon: TrophyOutlined },
    ];

    const displaySpecs = computed(() => {
        const p = props.product || {};
        const specs = [
            { label: "Category", value: p.category?.name || "Uncategorized" },
            { label: "SKU", value: p.sku || "N/A" },
        ];

        // Add metadata specs if they exist
        if (p.product_metadata) {
            Object.entries(p.product_metadata).forEach(([key, value]) => {
                if (value && typeof value !== 'object') {
                    const label = key.charAt(0).toUpperCase() + key.slice(1).replace(/_/g, ' ');
                    specs.push({ label, value });
                }
            });
        }

        if (p.weight) specs.push({ label: "Weight", value: `${p.weight}kg` });

        return specs;
    });

    const boxContents = computed(() => {
        if (props.product.product_metadata?.box_contents) {
            return props.product.product_metadata.box_contents.split(',').map(s => s.trim());
        }
        return [];
    });

    const displayDescription = computed(() => props.product.description || "No description available for this product.");
    const displayImages = computed(() => props.product.gallery?.length ? props.product.gallery.map(img => img.startsWith('http') ? img : `/storage/${img}`) : []);

    const isExpanded = ref(false);
    const toggleExpand = () => isExpanded.value = !isExpanded.value;
</script>

<style scoped>
    /* 
   NOTE: No hardcoded colors are used. 
   We rely on Vue :style bindings with 'token' or Ant components.
*/

    .layout-wrapper {
        min-height: 100%;
    }

    .content-container {
        max-width: 1000px;
        margin: 0 auto;
        width: 100%;
    }

    /* Feature Grid */
    .feature-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 24px;
    }

    .feature-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 16px;
        text-align: center;
        transition: transform 0.2s;
    }

    .feat-icon {
        font-size: 24px;
        margin-bottom: 8px;
    }

    /* Description Section */
    .description-container {
        position: relative;
        overflow: hidden;
        transition: max-height 0.4s ease;
    }

    .description-container.collapsed {
        max-height: 400px;
    }

    .marketing-images img {
        width: 100%;
        display: block;
        margin-bottom: 4px;
        border-radius: 8px;
    }

    .fade-overlay {
        position: absolute;
        bottom: 0;
        left: 0;
        width: 100%;
        height: 120px;
        z-index: 10;
    }

    .toggle-wrapper {
        margin-top: 24px;
        text-align: center;
        position: relative;
        z-index: 20;
    }

    .custom-tag {
        padding: 6px 12px;
        font-size: 14px;
    }

    /* --- Mobile Adjustments --- */
    @media (max-width: 768px) {
        .content-container {
            padding: 0;
        }

        .main-card {
            border-radius: 0;
            /* Full width on mobile looks better flat */
        }

        /* Horizontal Scroll for Features on Mobile */
        .feature-grid {
            display: flex;
            overflow-x: auto;
            padding-bottom: 8px;
            scroll-snap-type: x mandatory;
            gap: 12px;
        }

        .feature-item {
            min-width: 100px;
            scroll-snap-align: center;
            padding: 12px;
        }

        .feature-grid::-webkit-scrollbar {
            display: none;
        }
    }
</style>
