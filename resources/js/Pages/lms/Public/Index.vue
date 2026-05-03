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
    <AuthenticatedLayout :header-title="t('library_browser') || 'Library Browser'">
        <!-- PREMIUM HERO SECTION -->
        <div class="library-hero mb-8 overflow-hidden relative">
            <div class="absolute inset-0 bg-gradient-to-br from-[#1e293b] to-[#0f172a] opacity-95"></div>
            <div class="absolute top-[-50%] left-[-10%] w-[600px] h-[600px] bg-amber-500/10 rounded-full blur-[120px]"></div>
            
            <div class="relative z-10 hero-content text-center px-6">
                <div class="inline-flex items-center gap-2 px-3 py-1 bg-amber-500/20 text-amber-400 rounded-full border border-amber-500/30 text-[10px] font-black uppercase tracking-widest mb-6">
                    <BookOutlined /> {{ t('university_library') || 'University Digital Library' }}
                </div>
                <h1 class="text-4xl md:text-5xl font-black text-white mb-4 tracking-tight">
                    {{ t('discover_knowledge') || 'ស្វែងរកសៀវភៅចំណេះដឹង' }}
                </h1>
                <p class="text-gray-400 text-lg mb-10 font-medium max-w-2xl mx-auto">
                    {{ t('library_hero_subtitle') || 'Browse our extensive collection of digital and physical books available for loan and research.' }}
                </p>
                
                <div class="max-w-xl mx-auto search-container">
                    <a-input-search
                        v-model:value="filters.search"
                        :placeholder="t('search_books_placeholder') || 'ស្វែងរកតាមចំណងជើង ឬអ្នកនិពន្ធ...'"
                        size="large"
                        @search="handleSearch"
                        class="premium-search"
                    >
                        <template #prefix><SearchOutlined class="text-gray-400" /></template>
                        <template #enterButton>
                            <a-button type="primary" class="h-[46px] px-8 rounded-r-xl font-bold">
                                {{ t('search') }}
                            </a-button>
                        </template>
                    </a-input-search>
                </div>
            </div>
        </div>

        <div class="max-w-[1600px] mx-auto">
            <a-row :gutter="32">
                <!-- SIDEBAR FILTERS -->
                <a-col :xs="24" :lg="6">
                    <div class="sticky top-4 space-y-6">
                        <div class="flex items-center gap-2 px-1 mb-2">
                            <FilterOutlined class="text-amber-500" />
                            <span class="text-[10px] text-gray-400 font-black uppercase tracking-widest">{{ t('refine_search') || 'Refine Search' }}</span>
                        </div>
                        
                        <a-card :title="t('categories')" class="filter-card border-0 shadow-sm rounded-4">
                            <a-radio-group v-model:value="filters.category_id" class="w-full" @change="handleSearch">
                                <div class="flex flex-col gap-3">
                                    <a-radio :value="undefined" class="category-radio">
                                        <span class="text-sm font-bold text-gray-600">{{ t('all_categories') || 'All Categories' }}</span>
                                    </a-radio>
                                    <div class="h-px bg-gray-50 my-1"></div>
                                    <a-radio v-for="cat in categories" :key="cat.id" :value="cat.id" class="category-radio">
                                        <div class="flex items-center gap-2">
                                            <TagsOutlined class="text-[10px] text-gray-300" />
                                            <span class="text-sm font-medium text-gray-500">{{ cat.name }}</span>
                                        </div>
                                    </a-radio>
                                </div>
                            </a-radio-group>
                        </a-card>
                        
                        <a-card class="border-0 shadow-sm rounded-4 bg-amber-50/50">
                            <div class="flex flex-col items-center text-center p-2">
                                <div class="w-12 h-12 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-xl mb-4 shadow-sm border border-amber-200">
                                    <InfoCircleOutlined />
                                </div>
                                <div class="text-sm font-bold text-amber-800 mb-1">{{ t('loan_policy') || 'Loan Policy' }}</div>
                                <div class="text-[11px] text-amber-600 leading-relaxed">
                                    {{ t('loan_policy_desc') || 'Standard students can borrow up to 3 books for 14 days. Ensure you return on time to avoid fines.' }}
                                </div>
                            </div>
                        </a-card>
                    </div>
                </a-col>

                <!-- BOOK GRID -->
                <a-col :xs="24" :lg="18">
                    <div class="flex items-center justify-between mb-8 px-1">
                        <div class="flex flex-col">
                            <span class="text-[10px] text-gray-400 font-black uppercase tracking-widest mb-1">{{ t('results') }}</span>
                            <span class="text-sm font-bold text-gray-800">{{ books.total }} {{ t('books_found') || 'Books Found' }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs text-gray-400">
                            {{ t('sort_by') }}: <span class="text-gray-800 font-bold uppercase tracking-tight">{{ t('newest_first') }}</span>
                        </div>
                    </div>

                    <div v-if="books.data.length" class="book-grid">
                        <div v-for="book in books.data" :key="book.id" class="book-item group" @click="viewBook(book.id)">
                            <div class="book-cover-container relative mb-4">
                                <div class="aspect-[2/3] rounded-xl overflow-hidden shadow-xl border border-gray-100 transition-all duration-500 group-hover:shadow-2xl group-hover:border-amber-200 group-hover:scale-[1.02]">
                                    <img 
                                        :src="book.cover_image ? '/storage/' + book.cover_image : null" 
                                        class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" 
                                    />
                                    <div v-if="!book.cover_image" class="w-full h-full bg-gray-50 flex items-center justify-center text-gray-200">
                                        <BookOutlined class="text-6xl" />
                                    </div>
                                    
                                    <!-- OVERLAY ON HOVER -->
                                    <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-center justify-center">
                                        <div class="w-12 h-12 rounded-full bg-white text-gray-900 flex items-center justify-center shadow-lg transform translate-y-4 group-hover:translate-y-0 transition-transform duration-300">
                                            <ArrowRightOutlined />
                                        </div>
                                    </div>
                                </div>
                                
                                <div 
                                    class="absolute top-4 right-4 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-tighter shadow-lg backdrop-blur-md"
                                    :class="getAvailableCount(book) > 0 ? 'bg-green-500/90 text-white' : 'bg-red-500/90 text-white'"
                                >
                                    <div class="flex items-center gap-1">
                                        <CheckCircleOutlined v-if="getAvailableCount(book) > 0" class="text-[9px]" />
                                        <ExclamationCircleOutlined v-else class="text-[9px]" />
                                        {{ getAvailableCount(book) > 0 ? t('available') : t('out_of_stock') }}
                                    </div>
                                </div>
                            </div>

                            <div class="px-1">
                                <div class="text-[10px] text-amber-600 font-black uppercase tracking-widest mb-1">{{ book.category?.name }}</div>
                                <h3 class="text-sm font-bold text-gray-800 line-clamp-1 group-hover:text-amber-600 transition-colors mb-1">{{ book.title }}</h3>
                                <p class="text-[11px] text-gray-400 font-medium mb-2">{{ book.author || t('unknown_author') }}</p>
                                
                                <div class="flex items-center justify-between mt-3 pt-3 border-t border-gray-50 opacity-0 group-hover:opacity-100 transition-opacity">
                                    <span class="text-[10px] font-black text-gray-400 uppercase">{{ t('view_details') }}</span>
                                    <div class="w-1.5 h-1.5 rounded-full bg-amber-500"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="py-32 flex flex-col items-center justify-center bg-white rounded-4 shadow-sm border border-dashed border-gray-200">
                        <BookOutlined class="text-6xl text-gray-100 mb-4" />
                        <span class="text-gray-400 font-bold uppercase tracking-widest text-xs">{{ t('no_books_found') }}</span>
                        <a-button @click="filters.search = ''; handleSearch()" type="link" class="mt-2">{{ t('clear_all_filters') }}</a-button>
                    </div>

                    <div class="flex justify-center mt-16 mb-24">
                        <a-pagination 
                            v-model:current="books.current_page" 
                            :total="books.total" 
                            :pageSize="books.per_page"
                            @change="handlePageChange"
                            show-less-items
                            class="premium-pagination"
                        />
                    </div>
                </a-col>
            </a-row>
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
