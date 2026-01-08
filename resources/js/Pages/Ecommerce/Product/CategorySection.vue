<template>
    <section class="category-section">
        <div class="container">
            <div class="scroll-wrapper">

                <!-- បង្ហាញ Card ជានិច្ច (ទោះ Loading ឬមាន Data) -->
                <div v-for="(cat, index) in displayCategories" :key="cat?.id || index" class="cat-item">

                    <!-- បើកំពុង Loading ឬមិនទាន់មាន Data ពិតប្រាកដ -->
                 

                    <!-- បើមាន Data ហើយ -->
                        <div class="cat-card" @click="goToCategory(cat.slug)">

                            <!-- បង្ហាញ Skeleton នៅលើរូបភាពរហូតដល់រូបភាព Load ជាប់ -->
                            <div v-if="!imageLoadStatus[cat.id]" class="skeleton-overlay">
                                <a-skeleton-image />
                            </div>

                            <img :src="getIcon(cat.icon)" :alt="cat.name" class="cat-bg-image"
                                :class="{ 'loaded': imageLoadStatus[cat.id] }" @load="handleImageLoad(cat.id)"
                                @error="handleImageError" loading="lazy" />

                            <div class="cat-overlay"></div>

                            <div class="cat-info">
                                <h4>{{ cat.name }}</h4>
                                <small>View Products</small>
                            </div>
                        </div>

                </div>

            </div>
        </div>
    </section>
</template>

<script setup>
    import { ref, onMounted, computed } from "vue";
    import axios from "axios";

    const categories = ref([]);
    const loading = ref(true);
    const imageLoadStatus = ref({});

    // រូបភាពសម្រាប់បង្ហាញពេល Category គ្មានរូប ឬរូបភាព Error
    const fallbackImage = "";

    // បង្កើត Fake Data ចំនួន ៦ ដើម្បីកុំឱ្យខូច Layout ពេលកំពុង Fetch
    const displayCategories = computed(() => {
        if (loading.value || categories.value.length === 0) {
            return Array(3).fill({}); // បង្កើត Array ទទេចំនួន ៦
        }
        return categories.value;
    });

    const loadCategories = async () => {
        try {
            const res = await axios.get("/categories?parent_only=1");
            categories.value = res.data;
        } catch (err) {
            console.error("Error loading categories:", err);
        } finally {
            // បន្ថែម Delay បន្តិចដើម្បីឱ្យ Transition មើលទៅរលោង (Optional)
            setTimeout(() => {
                loading.value = false;
            }, 500);
        }
    };

    onMounted(loadCategories);

    const getIcon = (icon) => (icon ? `/storage/${icon}` : fallbackImage);

    const handleImageLoad = (id) => {
        imageLoadStatus.value[id] = true;
    };

    // បើ Link រូបភាពពី API ខូច វានឹងដូរទៅរូប Fallback ស្វ័យប្រវត្តិ
    const handleImageError = (e) => {
        e.target.src = fallbackImage;
    };

    const goToCategory = (slug) => {
        if (slug) window.location.href = `/category/${slug}`;
    };
</script>

<style scoped>
    .category-section {
        padding: 20px 0;
    }

    .scroll-wrapper {
        display: flex;
        gap: 16px;
        overflow-x: auto;
        padding: 8px 4px;
        scroll-behavior: smooth;
        -webkit-overflow-scrolling: touch;
    }

    /* លាក់ Scrollbar */
    .scroll-wrapper::-webkit-scrollbar {
        display: none;
    }

    .cat-item {
        width: 170px;
        flex-shrink: 0;
    }

    .cat-card {
        width: 100%;
        height: 120px;
        border-radius: 16px;
        position: relative;
        cursor: pointer;
        overflow: hidden;
    
    }

    .skeleton-card {
        border: none;
        cursor: default;
    }


    .skeleton-overlay {
        position: absolute;
        inset: 0;
        z-index: 2;
        background: #f5f5f5;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .cat-bg-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        position: absolute;
        inset: 0;
        z-index: 1;
        opacity: 0;
        transition: opacity 0.4s ease-in;
    }

    .cat-bg-image.loaded {
        opacity: 1;
    }

    .cat-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(to bottom, transparent 30%, rgba(0, 0, 0, 0.75) 100%);
        z-index: 3;
    }

    .cat-info {
        position: absolute;
        bottom: 16px;
        left: 12px;
        right: 12px;
        z-index: 4;
        color: white;
    }

    .cat-info h4 {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        line-height: 1.2;
        text-shadow: 0 1px 3px rgba(0, 0, 0, 0.5);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .cat-info small {
        font-size: 11px;
        color: #e0e0e0;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    /* Responsive */
    @media (max-width: 576px) {
        .cat-item {
            width: 100px;
        }

        .cat-card {
            height: 50px;
        }
    }
</style>