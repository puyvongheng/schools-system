<script setup>
import { reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import { theme } from 'ant-design-vue'
import { 
    SearchOutlined, 
    BookOutlined, 
    FilterOutlined,
    TagsOutlined,
    ArrowRightOutlined,
    CheckCircleOutlined,
    ExclamationCircleOutlined
} from '@ant-design/icons-vue'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    books: Object,
    categories: Array,
    filters: Object
})

const filters = reactive({
    search: props.filters.search || '',
    category_id: props.filters.category_id || undefined
})

const getAvailableCount = (book) => {
    return book.copies?.filter(c => c.status === 'available').length || 0
}

const handleSearch = () => {
    router.get(route('lms.public.index'), filters, {
        preserveState: true,
        preserveScroll: true
    })
}

const handlePageChange = (page) => {
    router.get(route('lms.public.index'), { ...filters, page }, {
        preserveState: true,
        preserveScroll: true
    })
}

const viewBook = (id) => {
    router.get(route('lms.public.show', id))
}
</script>

<template>
    <AuthenticatedLayout :header-title="t('library_browser')">
        <div class="container-fluid px-0">
            <!-- PREMIUM HERO SECTION -->
            <div class="library-hero mb-5 position-relative overflow-hidden shadow-lg" style="border-radius: 24px; min-height: 380px; background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);">
                <div class="position-absolute top-0 start-0 w-100 h-100 opacity-25" style="background-image: radial-gradient(circle at 20% 30%, rgba(245, 158, 11, 0.15) 0%, transparent 50%);"></div>
                
                <div class="position-relative z-1 d-flex flex-column align-items-center justify-content-center text-center p-4 h-100">
                    <div class="d-inline-flex align-items-center gap-2 px-3 py-1 bg-warning bg-opacity-10 text-warning rounded-pill border border-warning border-opacity-25 small fw-bold mb-4 tracking-wider">
                        <BookOutlined /> {{ t('university_library') }}
                    </div>
                    <h1 class="display-4 fw-black text-white mb-3 tracking-tight">
                        {{ t('discover_knowledge') }}
                    </h1>
                    <p class="text-white-50 fs-5 mb-5 mx-auto" style="max-width: 700px;">
                        {{ t('library_hero_subtitle') }}
                    </p>
                    
                    <div class="w-100 mx-auto" style="max-width: 600px;">
                        <a-input-search
                            v-model:value="filters.search"
                            :placeholder="t('search_books_placeholder')"
                            size="large"
                            @search="handleSearch"
                            class="premium-search-box shadow-lg"
                        >
                            <template #prefix><SearchOutlined class="text-muted" /></template>
                            <template #enterButton>
                                <a-button type="primary" class="h-100 px-4 fw-bold" style="border-radius: 0 12px 12px 0;">
                                    {{ t('search') }}
                                </a-button>
                            </template>
                        </a-input-search>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- SIDEBAR FILTERS -->
                <div class="col-12 col-lg-3">
                    <div class="sticky-top" style="top: 2rem;">
                        <div class="d-flex align-items-center gap-2 mb-3 px-1">
                            <FilterOutlined class="text-warning" />
                            <span class="text-uppercase tracking-widest fw-black text-muted small">{{ t('refine_search') }}</span>
                        </div>
                        
                        <a-card :title="t('categories')" class="border-0 shadow-sm mb-4" style="border-radius: 16px;">
                            <a-radio-group v-model:value="filters.category_id" class="w-100" @change="handleSearch">
                                <div class="d-flex flex-column gap-2">
                                    <a-radio :value="undefined" class="category-item-radio">
                                        <span class="fw-bold text-secondary">{{ t('all_categories') }}</span>
                                    </a-radio>
                                    <hr class="my-1 opacity-25">
                                    <a-radio v-for="cat in categories" :key="cat.id" :value="cat.id" class="category-item-radio">
                                        <div class="d-flex align-items-center gap-2">
                                            <TagsOutlined class="text-muted small" />
                                            <span class="fw-medium text-muted">{{ cat.name }}</span>
                                        </div>
                                    </a-radio>
                                </div>
                            </a-radio-group>
                        </a-card>
                        
                        <div class="p-4 rounded-4 bg-warning bg-opacity-10 border border-warning border-opacity-10 text-center">
                            <div class="d-inline-flex align-items-center justify-content-center bg-warning bg-opacity-25 text-warning rounded-circle mb-3 shadow-sm" style="width: 48px; height: 48px; font-size: 1.5rem;">
                                <InfoCircleOutlined />
                            </div>
                            <h6 class="fw-bold text-dark mb-2">{{ t('loan_policy') }}</h6>
                            <p class="small text-muted mb-0 lh-base">
                                {{ t('loan_policy_desc') }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- BOOK GRID -->
                <div class="col-12 col-lg-9">
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <div>
                            <span class="d-block text-uppercase tracking-widest fw-black text-muted small mb-1">{{ t('results') }}</span>
                            <span class="h5 fw-bold text-dark mb-0">{{ books.total }} {{ t('books_found') }}</span>
                        </div>
                        <div class="text-muted small">
                            {{ t('sort_by') }}: <span class="text-dark fw-bold text-uppercase">{{ t('newest_first') }}</span>
                        </div>
                    </div>

                    <div v-if="books.data.length" class="row g-4">
                        <div v-for="book in books.data" :key="book.id" class="col-6 col-md-4 col-xl-3">
                            <div class="book-card-item group h-100 cursor-pointer" @click="viewBook(book.id)">
                                <div class="position-relative mb-3">
                                    <div class="book-cover-wrapper shadow-lg overflow-hidden transition-all duration-300 rounded-4 border border-light" style="aspect-ratio: 2/3;">
                                        <img 
                                            :src="book.cover_image ? '/storage/' + book.cover_image : null" 
                                            class="w-100 h-100 object-cover transition-transform duration-500 hover-scale-110" 
                                        />
                                        <div v-if="!book.cover_image" class="w-100 h-100 bg-light d-flex align-items-center justify-content-center text-muted">
                                            <BookOutlined style="font-size: 3rem; opacity: 0.2;" />
                                        </div>
                                        
                                        <!-- OVERLAY ON HOVER -->
                                        <div class="position-absolute top-0 start-0 w-100 h-100 bg-dark bg-opacity-25 opacity-0 book-overlay d-flex align-items-center justify-content-center transition-opacity duration-300">
                                            <div class="bg-white text-dark rounded-circle d-flex align-items-center justify-content-center shadow-lg transition-transform duration-300 transform translate-y-2 overlay-btn" style="width: 40px; height: 40px;">
                                                <ArrowRightOutlined />
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div 
                                        class="position-absolute top-0 end-0 m-2 px-2 py-1 rounded-pill small fw-black text-uppercase shadow-sm"
                                        :class="getAvailableCount(book) > 0 ? 'bg-success text-white' : 'bg-danger text-white'"
                                        style="font-size: 9px; z-index: 5;"
                                    >
                                        <CheckCircleOutlined v-if="getAvailableCount(book) > 0" />
                                        <ExclamationCircleOutlined v-else />
                                        {{ getAvailableCount(book) > 0 ? t('available') : t('out_of_stock') }}
                                    </div>
                                </div>

                                <div class="ps-1">
                                    <div class="text-uppercase tracking-widest fw-black text-warning small mb-1" style="font-size: 10px;">{{ book.category?.name }}</div>
                                    <h6 class="fw-bold text-dark text-truncate mb-1 hover-text-warning transition-colors">{{ book.title }}</h6>
                                    <p class="small text-muted mb-0">{{ book.author || t('unknown_author') }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="py-5 text-center bg-white rounded-4 shadow-sm border border-dashed border-muted opacity-75">
                        <BookOutlined class="display-1 text-light mb-4" />
                        <h6 class="text-muted fw-bold text-uppercase tracking-widest mb-2">{{ t('no_books_found') }}</h6>
                        <a-button @click="filters.search = ''; handleSearch()" type="link">{{ t('clear_all_filters') }}</a-button>
                    </div>

                    <div class="d-flex justify-content-center mt-5 mb-5">
                        <a-pagination 
                            v-model:current="books.current_page" 
                            :total="books.total" 
                            :pageSize="books.per_page"
                            @change="handlePageChange"
                            show-less-items
                            class="modern-library-pagination"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.library-hero {
    min-height: 380px;
    border-radius: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.hero-content {
    max-width: 800px;
}
.premium-search :deep(.ant-input) {
    height: 48px;
    border-radius: 12px 0 0 12px !important;
    border: none !important;
    padding-left: 16px !important;
    font-size: 15px;
}
.premium-search :deep(.ant-input-search-button) {
    height: 48px !important;
    border-radius: 0 12px 12px 0 !important;
}

.book-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 40px;
}
.book-item {
    cursor: pointer;
}
.rounded-4 { border-radius: 16px; }

.category-radio :deep(.ant-radio) { display: none; }
.category-radio :deep(.ant-radio-wrapper) {
    padding: 8px 12px;
    border-radius: 8px;
    transition: all 0.2s;
    width: 100%;
    margin-right: 0;
}
.category-radio.ant-radio-wrapper-checked {
    background: #fffbeb;
    border-color: #f59e0b;
}

.premium-pagination :deep(.ant-pagination-item) { border-radius: 8px; border: none; background: #f8fafc; }
.premium-pagination :deep(.ant-pagination-item-active) { background: #f59e0b; }
.premium-pagination :deep(.ant-pagination-item-active a) { color: white !important; }
</style>






