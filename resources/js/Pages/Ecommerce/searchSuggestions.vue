<template>
    <div class="search-container" ref="containerRef">
        
        <!-- 🔍 SEARCH INPUT -->
        <a-input
            v-model:value="searchText"
            placeholder="Search products, brands, or shops..."
            size="large"
            allow-clear
            class="custom-search-input"
            @change="onSearchInput"
            @focus="openPanel"
            @keydown.down.prevent="navigate(1)"
            @keydown.up.prevent="navigate(-1)"
            @keydown.enter="onEnter"
        >
            <template #prefix>
                <search-outlined :style="{ color: token.colorTextDescription }" />
            </template>
        </a-input>

        <!-- 📂 DROPDOWN PANEL -->
        <transition name="slide-fade">
            <div 
                v-if="showPanel && (suggestionsVisible || history.length > 0)" 
                class="suggestion-panel"
                :style="{ 
                    backgroundColor: token.colorBgContainer, 
                    boxShadow: token.boxShadowSecondary 
                }"
            >
                
                <!-- 🔄 LOADING STATE -->
                <div v-if="loading" class="loading-state">
                    <a-spin />
                    <span class="ml-2">Searching...</span>
                </div>

                <div v-else class="results-scroll">

                    <!-- 🕒 SEARCH HISTORY (Only if empty input) -->
                    <div v-if="!searchText && history.length" class="section-group">
                        <div class="section-header">
                            <span>Recent Searches</span>
                            <span class="clear-btn" @mousedown.prevent="clearHistory">Clear</span>
                        </div>
                        <div 
                            v-for="(h, idx) in history" 
                            :key="h" 
                            class="result-row history-row"
                            @mousedown.prevent="selectHistory(h)"
                        >
                            <history-outlined />
                            <span>{{ h }}</span>
                        </div>
                    </div>

                    <!-- 🏪 SHOPS -->
                    <div v-if="results.shops.length" class="section-group">
                        <div class="section-header">
                            <span>Shops</span>
                            <span class="more-link" @mousedown.prevent="goToMore('shops')">View all</span>
                        </div>
                        <div 
                            v-for="(s, i) in results.shops" 
                            :key="'s-'+s.id"
                            class="result-row"
                            :class="{ active: selectedIndex === i }"
                            @mousedown.prevent="visitShop(s.id)"
                        >
                            <a-avatar :src="getIcon(s.logo)" :size="32" shape="square">
                                {{ s.name.charAt(0) }}
                            </a-avatar>
                            <div class="row-info">
                                <div class="row-title">{{ s.name }}</div>
                                <div class="row-sub">Official Store</div>
                            </div>
                        </div>
                    </div>

                    <!-- 📂 CATEGORIES -->
                    <div v-if="results.categories.length" class="section-group">
                        <div class="section-header">Categories</div>
                        <div class="tags-cloud">
                            <a-tag 
                                v-for="c in results.categories" 
                                :key="'c-'+c.id"
                                class="cat-tag"
                                @mousedown.prevent="visitCategory(c.id)"
                            >
                                {{ c.name }}
                            </a-tag>
                        </div>
                    </div>

                    <!-- 📦 PRODUCTS -->
                    <div v-if="results.products.length" class="section-group">
                        <div class="section-header">Products</div>
                        <div 
                            v-for="(p, i) in results.products" 
                            :key="'p-'+p.id"
                            class="result-row product-row"
                            :class="{ active: selectedIndex === (i + results.shops.length) }"
                            @mousedown.prevent="visitProduct(p.id)"
                        >
                            <img :src="getIcon(p.image)" class="prod-thumb" />
                            <div class="row-info">
                                <div class="row-title" v-html="highlight(p.name)"></div>
                                <div class="row-price">${{ p.price }}</div>
                            </div>
                            <right-outlined class="arrow-icon" />
                        </div>
                    </div>

                    <!-- 🚫 NO RESULTS -->
                    <div v-if="noResults" class="empty-state" @mousedown.prevent="goToFullSearch">
                        <search-outlined style="font-size: 24px; margin-bottom: 8px; color: #999;" />
                        <div>No results found for "{{ searchText }}"</div>
                        <div class="sub-text">Press Enter to see all results</div>
                    </div>

                </div>

                <!-- FOOTER -->
                <div v-if="searchText && !noResults" class="panel-footer" @mousedown.prevent="goToFullSearch">
                    See all results for "<b>{{ searchText }}</b>"
                </div>

            </div>
        </transition>

    </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from "vue";
import axios from "axios";
import { theme } from "ant-design-vue";
import { SearchOutlined, HistoryOutlined, RightOutlined } from '@ant-design/icons-vue';

// Theme Token for Colors
const { useToken } = theme;
const { token } = useToken();

// State
const containerRef = ref(null);
const searchText = ref("");
const showPanel = ref(false);
const loading = ref(false);
const suggestionsVisible = ref(false);
const selectedIndex = ref(-1); // Keyboard navigation index

const results = ref({ categories: [], products: [], shops: [] });
const history = ref([]);

// Lifecycle
onMounted(() => {
    loadHistory();
    document.addEventListener("click", handleClickOutside);
});
onUnmounted(() => {
    document.removeEventListener("click", handleClickOutside);
});

// Click Outside to Close
const handleClickOutside = (event) => {
    if (containerRef.value && !containerRef.value.contains(event.target)) {
        showPanel.value = false;
    }
};

// History Logic
const loadHistory = () => {
    history.value = JSON.parse(localStorage.getItem("search_history") || "[]");
};
const saveHistory = (text) => {
    if (!text) return;
    let arr = history.value.filter(h => h !== text);
    arr.unshift(text);
    arr = arr.slice(0, 5); // Keep top 5
    history.value = arr;
    localStorage.setItem("search_history", JSON.stringify(arr));
};
const clearHistory = () => {
    history.value = [];
    localStorage.removeItem("search_history");
};
const selectHistory = (text) => {
    searchText.value = text;
    fetchSuggestions();
};

// Search Logic
let timer = null;
const onSearchInput = () => {
    clearTimeout(timer);
    selectedIndex.value = -1; // Reset selection
    if (!searchText.value) {
        suggestionsVisible.value = false;
        results.value = { categories: [], products: [], shops: [] };
        return;
    }
    timer = setTimeout(fetchSuggestions, 300);
};

const fetchSuggestions = async () => {
    loading.value = true;
    showPanel.value = true;
    try {
        const r = await axios.get("/search/suggest", { params: { q: searchText.value } });
        results.value = r.data;
        suggestionsVisible.value = true;
    } catch (e) {
        console.error(e);
    } finally {
        loading.value = false;
    }
};

// Navigation Logic
const openPanel = () => showPanel.value = true;

const noResults = computed(() => 
    !results.value.categories.length && 
    !results.value.products.length && 
    !results.value.shops.length && 
    searchText.value.length > 0
);

const getIcon = (icon) => {
    if (!icon) return "https://via.placeholder.com/50";
    return icon.startsWith("http") ? icon : `/storage/${icon}`;
};

// Highlight Text
const highlight = (text) => {
    if (!searchText.value) return text;
    const reg = new RegExp(`(${searchText.value})`, "gi");
    return text.replace(reg, '<span class="highlight">$1</span>');
};

// Keyboard Nav
const navigate = (dir) => {
    // Implement standard up/down logic if needed
    // Simple mock for now
    selectedIndex.value += dir;
};

const onEnter = () => {
    if (selectedIndex.value >= 0) {
        // Handle selection logic based on combined array index
        // Or just go to search page
    }
    goToFullSearch();
};

// Routing
const visitShop = (id) => window.location.href = `/shops/${id}`;
const visitCategory = (id) => window.location.href = `/category/${id}`;
const visitProduct = (id) => {
    saveHistory(searchText.value);
    window.location.href = `/products_page/${id}`;
};
const goToMore = (tab) => window.location.href = `/search?q=${searchText.value}&tab=${tab}`;
const goToFullSearch = () => {
    saveHistory(searchText.value);
    window.location.href = `/search?q=${encodeURIComponent(searchText.value)}`;
};
</script>

<style scoped>
/* 🎨 CONTAINER */
.search-container {
    position: relative;
    width: 100%;
    z-index: 50; /* Ensure above banners */
}


/* 📂 PANEL */
.suggestion-panel {
    position: absolute;
    top: 48px;
    left: 0;
    width: 100%;
    border-radius: 12px;
    overflow: hidden;
    backdrop-filter: blur(10px); /* Glass effect */
}

.results-scroll {
    max-height: 400px;
    overflow-y: auto;
    padding: 12px 0;
}

/* Scrollbar styling */
.results-scroll::-webkit-scrollbar { width: 6px; }
.results-scroll::-webkit-scrollbar-thumb { border-radius: 3px; }

/* 🏷️ SECTIONS */
.section-group {
    padding: 0 12px;
    margin-bottom: 12px;
}
.section-header {
    display: flex;
    justify-content: space-between;
    font-size: 12px;
    font-weight: 600;
    color: #888;
    margin-bottom: 6px;
    padding: 0 4px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.clear-btn, .more-link {
    color: #1890ff;
    cursor: pointer;
    font-size: 11px;
}

/* 📄 ROW ITEMS */
.result-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px;
    border-radius: 8px;
    cursor: pointer;
    transition: background 0.1s;
}
.result-row:hover, .result-row.active {
    background-color: rgba(0,0,0,0.04);
}

/* History Row */
.history-row { color: #555; gap: 10px; font-size: 14px; }

/* Product Row */
.prod-thumb {
    width: 40px;
    height: 40px;
    border-radius: 6px;
    object-fit: cover;
    border: 1px solid #eee;
}
.row-info { flex: 1; overflow: hidden; }
.row-title { font-size: 14px; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.row-sub { font-size: 11px; color: #999; }
.row-price { color: #ff4d4f; font-weight: 600; font-size: 13px; margin-top: 2px; }
.arrow-icon { color: #ccc; font-size: 12px; }

/* ✨ CATEGORY TAGS */
.tags-cloud { display: flex; flex-wrap: wrap; gap: 8px; }
.cat-tag {
    cursor: pointer;
    border: 1px solid #eee;
    padding: 4px 10px;
    border-radius: 20px;
    transition: 0.2s;
}
.cat-tag:hover { border-color: #1890ff; color: #1890ff; }

/* 🌀 STATES */
.loading-state { padding: 20px; text-align: center; color: #999; }
.empty-state { padding: 30px; text-align: center; color: #666; cursor: pointer; }
.sub-text { font-size: 12px; color: #999; margin-top: 4px; }

/* FOOTER */
.panel-footer {
    border-top: 1px solid rgba(0,0,0,0.05);
    padding: 12px;
    text-align: center;
    background: rgba(0,0,0,0.02);
    color: #1890ff;
    cursor: pointer;
    font-weight: 500;
}
.panel-footer:hover { background: rgba(0,0,0,0.04); }

/* Highlight Class */
:deep(.highlight) {
    color: #1890ff;
    font-weight: bold;
    background: rgba(24, 144, 255, 0.1);
    padding: 0 2px;
    border-radius: 2px;
}

/* TRANSITIONS */
.slide-fade-enter-active, .slide-fade-leave-active { transition: all 0.2s ease; }
.slide-fade-enter-from, .slide-fade-leave-to { transform: translateY(-10px); opacity: 0; }
</style>
