<template>
    <Head>
        <title>{{ t('news.page_title') }}</title>
        <meta name="description" :content="t('news.hero_sub')" />
        <meta name="keywords" content="NMU News, National Meanchey University Updates, University Events, NMU Announcements" />
    </Head>

    <Master>
        <div class="relative min-h-screen font-['Kantumruy_Pro'] bg-white dark:bg-antdark transition-colors duration-300 pb-24 overflow-hidden">

            <!-- Ambient Background -->
            <div class="absolute inset-0 pointer-events-none">
                <div class="absolute top-[-100px] -right-32 w-[700px] h-[700px] rounded-full bg-[#2d9bd9]/10 blur-[120px] dark:bg-[#2d9bd9]/5"></div>
                <div class="absolute bottom-[15%] -left-24 w-[500px] h-[500px] rounded-full bg-[#253982]/5 blur-[120px] dark:bg-[#253982]/3"></div>
                <div class="absolute inset-0 opacity-[0.03] dark:opacity-[0.55]" 
                    style="background-image: linear-gradient(#2d9bd9 1px, transparent 1px), linear-gradient(90deg, #2d9bd9 1px, transparent 1px); background-size: 52px 52px;">
                </div>
            </div>




            <!-- HERO SECTION -->
            <section class="relative z-10 pt-32 pb-16 text-center px-6">
                <div class="max-w-4xl mx-auto">
                
                    
                    <a-typography-title :level="1" class="!text-4xl p-5 md:!text-6xl ">
                        {{ t('news.hero_title') }}
                       

                        <p class=" bg-gradient-to-r from-[#2d9bd9] to-[#253982] p-5 bg-clip-text text-transparent">
                            {{ t('news.hero_title_em') }}
                        </p>
                        
                    </a-typography-title>
                    
                    <a-typography-paragraph >
                        {{ t('news.hero_sub') }}
                    </a-typography-paragraph>

                    <!-- Async: Posts & Categories load after shell renders -->
                    <Deferred :data="['posts', 'categories']">
                        <template #fallback>
                            <div class="p-8 space-y-4 w-full">
                                <a-skeleton active :paragraph="{ rows: 2 }" />
                            </div>
                        </template>
                        <div class="w-full">
                    <!-- Stats row -->
                    <div class="flex justify-center flex-wrap gap-4 mb-12">
                        <div class="flex items-center gap-3 px-6 py-2.5 bg-white/50 dark:bg-white/5 backdrop-blur-md border border-slate-200 dark:border-slate-800 text-sm font-bold text-slate-700 dark:text-slate-300" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
                            <span class="text-lg" :style="{ color: token.colorPrimary }">{{ posts?.total || 0 }}</span>
                            <a-typography-text>{{ t('news.stat_articles') }}</a-typography-text>
                        </div>
                        <div class="flex items-center gap-3 px-6 py-2.5 bg-white/50 dark:bg-white/5 backdrop-blur-md border border-slate-200 dark:border-slate-800 text-sm font-bold text-slate-700 dark:text-slate-300" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
                            <span class="text-lg" :style="{ color: token.colorPrimary }">{{ categories?.length || 0 }}</span>
                            <a-typography-text>{{ t('news.stat_categories') }}</a-typography-text>
                        </div>
                    </div>


                    <!-- Search Bar -->
                    <div class="max-w-3xl mx-auto group">
                        <div class="flex flex-col md:flex-row items-center bg-white/95 dark:bg-antdark/90 backdrop-blur-2xl border dark:border-slate-800 overflow-hidden shadow-2xl transition-all duration-500 group-focus-within:ring-4"
                            :style="{ '--tw-ring-color': token.colorPrimary + '20', borderRadius: token.borderRadiusLG * 3 + 'px' }">
                            
                            <!-- Search input -->
                            <div class="flex-1 w-full flex items-center gap-4 px-6 py-4 md:py-0">
                                <SearchOutlined class="text-slate-400 text-lg" />
                                <input v-model="filters.search"
                                    class="w-full bg-transparent border-none outline-none text-slate-900 dark:text-white font-bold text-sm h-14"
                                    :placeholder="t('news.search_placeholder')"
                                    @keyup.enter="handleSearch" />
                            </div>

                            <div class="hidden md:block w-px h-8 bg-slate-200 dark:bg-slate-800"></div>

                            <!-- Category select -->
                            <div class="w-full md:w-56 flex items-center gap-2 px-6 py-4 md:py-0 border-t md:border-t-0 dark:border-slate-800">
                                <AppstoreOutlined class="text-slate-400 text-lg shrink-0" />
                                <a-select v-model:value="filters.category"
                                    :placeholder="t('news.all_categories')"
                                    :bordered="false" allow-clear
                                    @change="handleSearch"
                                    class="w-full !font-bold text-sm">
                                    <a-select-option v-for="cat in (categories || [])" :key="cat.slug" :value="cat.slug">
                                        {{ cat.name }}
                                    </a-select-option>
                                </a-select>
                            </div>

                            <!-- Search button -->
                            <button @click="handleSearch"
                                class="w-full md:w-auto px-10 py-5 text-white font-black text-sm flex items-center justify-center gap-3 transition-all hover:brightness-110 active:scale-95 shrink-0"
                                :style="{ background: token.colorPrimary }">
                                <SearchOutlined />
                                <a-typography-text class="!text-white !text-sm">{{ t('news.search_btn') }}</a-typography-text>
                            </button>
                        </div>
                    </div>


                    <!-- Active category chips -->
                    <div v-if="categories?.length" class="flex flex-wrap justify-center gap-2.5 mt-10">
                        <button class="px-5 py-2 text-xs font-black transition-all hover:scale-105 active:scale-95"
                            :class="!filters.category ? 'text-white shadow-lg shadow-primary/20' : 'bg-slate-100 dark:bg-white/5 text-slate-500 dark:text-slate-400'"
                            :style="!filters.category ? { background: token.colorPrimary, borderRadius: token.borderRadiusLG + 'px' } : { borderRadius: token.borderRadiusLG + 'px' }"
                            @click="clearCategory">
                            {{ t('news.chip_all') }}
                        </button>
                        <button v-for="cat in (categories || [])" :key="cat.slug"
                            class="px-5 py-2 text-xs font-black transition-all hover:scale-105 active:scale-95"
                            :class="filters.category === cat.slug ? 'text-white shadow-lg shadow-primary/20' : 'bg-slate-100 dark:bg-white/5 text-slate-500 dark:text-slate-400'"
                            :style="filters.category === cat.slug ? { background: token.colorPrimary, borderRadius: token.borderRadiusLG + 'px' } : { borderRadius: token.borderRadiusLG + 'px' }"
                            @click="selectCategory(cat.slug)">
                            {{ cat.name }}
                        </button>
                    </div>
                    </div>
                    </Deferred>
                </div>
            </section>

            <!-- POSTS GRID -->
            <div class="max-w-7xl mx-auto px-6 relative z-20">
                <Deferred :data="['posts', 'categories']">
                    <template #fallback>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 py-12">
                            <a-card v-for="i in 6" :key="i" class="w-full h-64"><a-skeleton active /></a-card>
                        </div>
                    </template>
                    <div class="w-full">
                
                <!-- Results info -->
                <div v-if="posts?.data?.length" class="flex items-center justify-between mb-10 pb-6 border-b dark:border-slate-800">
                    <div class="text-sm font-bold text-slate-500 dark:text-slate-400">
                        {{ t('news.results_show') }}
                        <span class="text-slate-900 dark:text-white mx-1">{{ posts?.data?.length }}</span> / 
                        <span class="font-black" :style="{ color: token.colorPrimary }">{{ posts?.total }}</span>
                        {{ t('news.results_articles') }}
                    </div>
                    <button v-if="filters.search || filters.category"
                        :style="{ borderRadius: token.borderRadius + 'px' }"
                        @click="resetFilters">
                        <CloseCircleOutlined /> <a-typography-text class="!text-[#F90019] !text-xs">{{ t('news.reset_filters') }}</a-typography-text>
                    </button>
                </div>

                <!-- Featured Post -->
                <div v-if="posts?.data?.length" 
                    class="group relative grid grid-cols-1 lg:grid-cols-2 bg-white dark:bg-antdark overflow-hidden shadow-2xl border dark:border-slate-800 cursor-pointer mb-12 transition-all duration-500 hover:-translate-y-2"
                    :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }"
                    @click="router.get(postUrl(posts.data[0]))">
                    
                    <div class="relative h-[300px] lg:h-auto overflow-hidden">
                        <img v-if="posts?.data?.[0]?.featured_image"
                            :src="'/storage/' + posts.data[0].featured_image"
                            :alt="posts.data[0].title"
                            class="w-full h-full object-cover transition-transform duration-1000 group-hover:scale-110"
                            @error="(e) => e.target.src = '/img/Load_failed.webp'" />
                        <div v-else class="w-full h-full bg-slate-100 dark:bg-white/5 flex items-center justify-center text-6xl text-slate-300">
                            <ReadOutlined />
                        </div>
                        <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent opacity-60 group-hover:opacity-80 transition-opacity"></div>
                        
                        <!-- Date badge -->
                        <div class="absolute top-6 left-6 p-4 bg-white/90 dark:bg-antdark/90 backdrop-blur-md shadow-xl text-center min-w-[70px]" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
                            <div class="text-2xl text-slate-900 dark:text-white leading-none">{{ fmtDay(posts?.data?.[0]?.created_at) }}</div>
                            <a-typography-text class="text-[10px] mt-1" :style="{ color: token.colorPrimary }">
                                {{ fmtMonth(posts?.data?.[0]?.created_at) }}
                            </a-typography-text>
                        </div>

                        <!-- Featured badge -->
                        <div v-if="posts?.data?.[0]?.is_featured" class="absolute top-6 right-6 px-4 py-1.5 text-white shadow-lg flex items-center gap-2"
                            :style="{ background: 'linear-gradient(45deg, #FFD700, #FFA500)', borderRadius: token.borderRadiusLG * 2 + 'px', fontSize: '10px' }">
                            <StarFilled />
                            <a-typography-text class="!text-white !font-bold">{{ t('news.featured_badge') }}</a-typography-text>
                        </div>
                    </div>

                    <div class="p-8 lg:p-12 flex flex-col justify-center gap-6">
                        <div class="flex flex-wrap gap-2">
                            <a-tag v-if="posts?.data?.[0]?.category" color="cyan">{{ posts.data[0].category.name }}</a-tag>
                            <span v-for="cat in (posts?.data?.[0]?.categories ?? [])" :key="cat.id"
                                class="px-3 py-1 bg-[#2d9bd9]/10 text-[#2d9bd9] text-[10px]" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
                                <a-typography-text class="!text-[#2d9bd9] !text-[10px]">{{ cat.name }}</a-typography-text>
                            </span>
                        </div>

                        <a-typography-title :level="2" class=" !text-slate-900 dark:!text-white !leading-tight "
                            :style="{ '--tw-text-opacity': '1' }">
                            {{ posts?.data?.[0]?.title }}
                        </a-typography-title>

                        <a-typography-paragraph class="text-slate-500 dark:text-slate-400 text-base leading-relaxed line-clamp-3">
                            {{ plainText(posts?.data?.[0]?.content, 350) }}
                        </a-typography-paragraph>

                        <div class="pt-6 border-t dark:border-slate-800 flex items-center justify-between">
                            <span class="flex items-center gap-2 text-sm transition-all group-hover:gap-4" :style="{ color: token.colorPrimary }">
                                <a-typography-text class="!text-sm !text-primary" :style="{ color: token.colorPrimary }">{{ t('news.read_more') }}</a-typography-text> <ArrowRightOutlined />
                            </span>
                        </div>
                    </div>
                </div>



                <!-- Remaining Posts Grid -->
                <div v-if="posts?.data?.length > 1" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <div v-for="(post, i) in (posts?.data || []).slice(1)" :key="post.id"
                        class="group bg-white dark:bg-antdark overflow-hidden border dark:border-red-800 shadow-lg  cursor-pointer flex flex-col"
                        :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }"
                        @click="router.get(postUrl(post))">
                        
                        <div class="relative h-56 overflow-hidden">
                            <img v-if="post.featured_image"
                                :src="'/storage/' + post.featured_image"
                                :alt="post.title"
                                class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110"
                                @error="(e) => e.target.src = '/img/Load_failed.webp'" />
                            <div v-else class="w-full h-full bg-slate-100 dark:bg-white/5 flex items-center justify-center text-4xl text-slate-300">
                                <ReadOutlined />
                            </div>
                            <div class="absolute inset-0 bg-gradient-to-t from-black/40 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                            
                            <!-- Date badge -->
                            <div class="absolute bottom-4 left-4 flex items-center gap-2 px-3 py-1.5 bg-white/90 dark:bg-antdark/90 backdrop-blur-md shadow-lg text-[10px] font-black" :style="{ borderRadius: token.borderRadius + 'px' }">
                                <span class="text-slate-900 dark:text-white">{{ fmtDay(post.created_at) }}</span>
                                <span :style="{ color: token.colorPrimary }">{{ fmtMonth(post.created_at) }}</span>
                            </div>
                        </div>

                        <div class="p-6 flex flex-col flex-1 gap-4">

                            <div class="flex flex-wrap gap-2">
                                <a-tag v-if="post.category" color="cyan" size="small" style="font-size: 8px">{{ post.category.name }}</a-tag>
                                <span v-for="cat in (post.categories ?? [])" :key="cat.id"
                                    class="px-2.5 py-0.5 bg-[#2d9bd9]/10 text-[#2d9bd9] text-[9px]" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
                                    <a-typography-text class="!text-[#2d9bd9] !text-[9px]">{{ cat.name }}</a-typography-text>
                                </span>
                            </div>


                            <a-typography-title :level="3" class=" !text-slate-900 dark:!text-white !leading-tight ">
                                {{ post.title }}
                            </a-typography-title>

                            <a-typography-paragraph class="text-slate-500 dark:text-slate-400 text-xs leading-relaxed line-clamp-2 flex-1">
                                {{ plainText(post.content, 150) }}
                            </a-typography-paragraph>

                            <div class="pt-4 border-t dark:border-slate-800 flex items-center justify-end">
                                <span class="flex items-center gap-2 text-xs font-black transition-all group-hover:gap-3" :style="{ color: token.colorPrimary }">
                                    {{ t('news.read_more') }} <ArrowRightOutlined />
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="!posts?.data?.length" 
                    class="py-24 text-center bg-white/50 dark:bg-white/5 backdrop-blur-xl border-2 border-dashed dark:border-slate-800" :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }">
                    <div class="text-6xl mb-6">🔍</div>
                    <a-typography-title :level="3" class="!text-3xl !text-slate-900 dark:!text-white !mb-3">
                        {{ t('news.empty_title') }}
                    </a-typography-title>
                    <a-typography-paragraph class="text-slate-500 dark:text-slate-400 text-lg mb-8 max-w-md mx-auto">
                        {{ t('news.empty_desc') }}
                    </a-typography-paragraph>
                    <button @click="resetFilters"
                        class="px-10 py-4 text-white text-sm transition-all hover:scale-105 active:scale-95 shadow-xl shadow-primary/30"
                        :style="{ background: token.colorPrimary, borderRadius: token.borderRadiusLG + 'px' }">
                        <a-typography-text class="!text-white !text-sm">{{ t('news.empty_btn') }}</a-typography-text>
                    </button>
                </div>

                <!-- Pagination -->
                <div v-if="posts?.total > posts?.per_page" class="mt-20 flex justify-center">
                    <a-pagination v-model:current="posts.current_page"
                        :total="posts.total"
                        :page-size="posts.per_page"
                        @change="handlePageChange"
                        show-less-items />
                </div>
                    </div>
                </Deferred>
            </div>
            
            <a-back-top />
            <Footer class="mt-24" />
        </div>
    </Master>
</template>

<script setup>
import { reactive } from 'vue'
import { Head, router, Deferred } from '@inertiajs/vue3'
import Master from '@/Layouts/Public/Master.vue'
import Footer from '@/Layouts/Partials/Footer.vue'
import {
    SearchOutlined,
    ReadOutlined,
    ArrowRightOutlined,
    AppstoreOutlined,
    CloseCircleOutlined,
    StarFilled
} from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'
import { useI18n } from 'vue-i18n'

const { useToken } = theme
const { token }    = useToken()
const { t } = useI18n()

const props = defineProps({
    posts:      Object,
    categories: Array,
    filters:    Object
})

const filters = reactive({
    search:   props.filters?.search   || '',
    category: props.filters?.category || undefined
})

const plainText = (html, limit) => {
    const t = (html ?? '').replace(/<[^>]*>?/gm, '').trim()
    return t.length > limit ? t.substring(0, limit) + '...' : t
}

const fmtDay = (d) => {
    const dt = new Date(d)
    return isNaN(dt) ? '' : dt.getDate()
}

const fmtMonth = (d) => {
    const dt = new Date(d)
    return isNaN(dt) ? '' : dt.toLocaleString('default', { month: 'short' })
}

const postUrl = (post) => {
    if (!post?.slug) return '#'
    const d = new Date(post.created_at || Date.now())
    const year = isNaN(d.getFullYear()) ? new Date().getFullYear() : d.getFullYear()
    const month = String(isNaN(d.getMonth()) ? new Date().getMonth() + 1 : d.getMonth() + 1).padStart(2, '0')
    const day = String(isNaN(d.getDate()) ? new Date().getDate() : d.getDate()).padStart(2, '0')
    return `/${year}/${month}/${day}/${post.slug}`
}

let _timer
const handleSearch = () => {
    clearTimeout(_timer)
    _timer = setTimeout(() => {
        router.get('/news', {
            search:   filters.search   || undefined,
            category: filters.category || undefined
        }, {
            preserveState: true,
            preserveScroll: true,
            only: ['posts', 'filters']
        })
    }, 400)
}

const selectCategory = (slug) => {
    filters.category = slug
    handleSearch()
}

const clearCategory = () => {
    filters.category = undefined
    handleSearch()
}

const resetFilters = () => {
    filters.search   = ''
    filters.category = undefined
    handleSearch()
}

const handlePageChange = (page) => {
    router.get('/news', {
        search:   filters.search   || undefined,
        category: filters.category || undefined,
        page
    }, { preserveScroll: true })
}
</script>

<style scoped>
:deep(.ant-select-selector) {
    @apply !bg-transparent !border-none !shadow-none !px-0 !h-auto !flex !items-center !font-bold dark:!text-white;
}
:deep(.ant-pagination-item), :deep(.ant-pagination-prev), :deep(.ant-pagination-next) {
    @apply !rounded-xl !border-slate-200 dark:!border-slate-800 dark:!bg-antdark dark:!text-slate-400;
}
:deep(.ant-pagination-item-active) {
    border-color: v-bind('token.colorPrimary') !important;
    background: v-bind('token.colorPrimary') !important;
}
:deep(.ant-pagination-item-active a) {
    @apply !text-white;
}
</style>







