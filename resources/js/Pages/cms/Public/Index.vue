<template>
    <Head :title="t('news.page_title')" />
    <Master>

            <!-- ░░ Ambient background ░░ -->
            <div class="bg-orb orb-a" :class="{ dark: isDarkMode }"></div>
            <div class="bg-orb orb-b" :class="{ dark: isDarkMode }"></div>
            <div class="bg-grid" :class="{ dark: isDarkMode }"></div>

            <!-- ════════════════════════════
                 HERO
            ════════════════════════════ -->
            <section class="hero-section">
                <div class="content-limit">
                    <div class="hero-inner">

                        <!-- Label -->
                        <div class="hero-label" :style="{ color: token.colorPrimary }">
                            <span class="label-icon">📰</span>
                            <span>{{ t('news.hero_label') }}</span>
                        </div>

                        <!-- Title -->
                        <h1 class="hero-title" :style="{ color: token.colorTextHeading }">
                            {{ t('news.hero_title') }}
                            <span class="title-highlight" :style="{ color: token.colorPrimary }">
                                {{ t('news.hero_title_em') }}
                            </span>
                        </h1>

                        <p class="hero-sub" :style="{ color: token.colorTextDescription }">
                            {{ t('news.hero_sub') }}
                        </p>

                        <!-- Stats row -->
                        <div class="hero-stats">
                            <div class="stat-pill"
                                :style="{ background: token.colorFillSecondary, color: token.colorTextHeading }">
                                <span class="stat-num" :style="{ color: token.colorPrimary }">
                                    {{ posts.total }}
                                </span>
                                <span>{{ t('news.stat_articles') }}</span>
                            </div>
                            <div class="stat-pill"
                                :style="{ background: token.colorFillSecondary, color: token.colorTextHeading }">
                                <span class="stat-num" :style="{ color: token.colorPrimary }">
                                    {{ categories.length }}
                                </span>
                                <span>{{ t('news.stat_categories') }}</span>
                            </div>
                        </div>

                        <!-- Search bar -->
                        <div class="search-shell"
                            :style="{
                                background: isDarkMode ? 'rgba(30,41,59,0.7)' : 'rgba(255,255,255,0.9)',
                                borderColor: token.colorBorderSecondary,
                                boxShadow: isDarkMode
                                    ? '0 20px 48px rgba(0,0,0,0.35)'
                                    : '0 20px 48px rgba(0,0,0,0.08)'
                            }">
                            <!-- Search input -->
                            <div class="search-field">
                                <SearchOutlined class="search-icon" :style="{ color: token.colorTextDescription }" />
                                <input
                                    v-model="filters.search"
                                    class="search-input"
                                    :placeholder="t('news.search_placeholder')"
                                    :style="{ color: token.colorTextHeading }"
                                    @keyup.enter="handleSearch"
                                />
                            </div>

                            <!-- Divider -->
                            <div class="search-sep" :style="{ background: token.colorBorderSecondary }"></div>

                            <!-- Category select -->
                            <div class="select-wrap">
                                <AppstoreOutlined class="select-icon" :style="{ color: token.colorTextDescription }" />
                                <a-select
                                    v-model:value="filters.category"
                                    :placeholder="t('news.all_categories')"
                                    :bordered="false"
                                    allow-clear
                                    @change="handleSearch"
                                    class="cat-select"
                                    :style="{ color: token.colorTextHeading }"
                                >
                                    <a-select-option
                                        v-for="cat in categories"
                                        :key="cat.slug"
                                        :value="cat.slug"
                                    >{{ cat.name }}</a-select-option>
                                </a-select>
                            </div>

                            <!-- Search button -->
                            <button
                                class="search-btn"
                                :style="{ background: token.colorPrimary }"
                                @click="handleSearch"
                            >
                                <SearchOutlined />
                                <span>{{ t('news.search_btn') }}</span>
                            </button>
                        </div>

                        <!-- Active category chips -->
                        <div v-if="categories.length" class="cat-chips">
                            <span
                                class="chip chip-all"
                                :class="{ 'chip-active': !filters.category }"
                                :style="!filters.category
                                    ? { background: token.colorPrimary, color: '#fff' }
                                    : { background: token.colorFillSecondary, color: token.colorTextSecondary }"
                                @click="clearCategory"
                            >{{ t('news.chip_all') }}</span>
                            <span
                                v-for="cat in categories"
                                :key="cat.slug"
                                class="chip"
                                :class="{ 'chip-active': filters.category === cat.slug }"
                                :style="filters.category === cat.slug
                                    ? { background: token.colorPrimary, color: '#fff' }
                                    : { background: token.colorFillSecondary, color: token.colorTextSecondary }"
                                @click="selectCategory(cat.slug)"
                            >{{ cat.name }}</span>
                        </div>

                    </div>
                </div>
            </section>

            <!-- ════════════════════════════
                 POSTS GRID
            ════════════════════════════ -->
            <section class="grid-section">
                <div class="content-limit">

                    <!-- Results info -->
                    <div v-if="posts.data.length" class="results-bar">
                        <span class="results-count" :style="{ color: token.colorTextDescription }">
                            {{ t('news.results_show') }}
                            <strong :style="{ color: token.colorTextHeading }">{{ posts.data.length }}</strong>
                            /
                            <strong :style="{ color: token.colorPrimary }">{{ posts.total }}</strong>
                            {{ t('news.results_articles') }}
                        </span>
                        <button
                            v-if="filters.search || filters.category"
                            class="reset-btn"
                            :style="{ color: token.colorPrimary, borderColor: token.colorPrimary + '40' }"
                            @click="resetFilters"
                        >
                            <CloseCircleOutlined /> {{ t('news.reset_filters') }}
                        </button>
                    </div>

                    <!-- ── Featured first post ── -->
                    <div
                        v-if="posts.data.length"
                        class="featured-row"
                        @click="router.get(`/news/${posts.data[0].slug}`)"
                    >
                        <div class="featured-media">
                            <img
                                v-if="posts.data[0].featured_image"
                                :src="'/storage/' + posts.data[0].featured_image"
                                :alt="posts.data[0].title"
                            />
                            <div v-else class="feat-placeholder"
                                :style="{ background: token.colorFillSecondary }">
                                <ReadOutlined />
                            </div>
                            <div class="feat-overlay"></div>

                            <!-- Date badge -->
                            <div class="feat-date" :style="{ background: token.colorBgContainer }">
                                <span class="fd-day"   :style="{ color: token.colorTextHeading }">
                                    {{ fmtDay(posts.data[0].created_at) }}
                                </span>
                                <span class="fd-month" :style="{ color: token.colorPrimary }">
                                    {{ fmtMonth(posts.data[0].created_at) }}
                                </span>
                            </div>

                            <!-- Featured badge -->
                            <div class="feat-badge" :style="{ background: token.colorPrimary }">
                                {{ t('news.featured_badge') }}
                            </div>
                        </div>

                        <div class="featured-body"
                            :style="{
                                background: isDarkMode ? 'rgba(15,23,42,0.7)' : 'rgba(255,255,255,0.95)',
                                borderColor: token.colorBorderSecondary
                            }">
                            <!-- Category tags -->
                            <div class="feat-cats">
                                <span
                                    v-for="cat in (posts.data[0].categories ?? [])"
                                    :key="cat.id"
                                    class="feat-cat"
                                    :style="{ background: token.colorInfoBg, color: token.colorInfoText }"
                                >{{ cat.name }}</span>
                            </div>

                            <h2 class="feat-title" :style="{ color: token.colorTextHeading }">
                                {{ posts.data[0].title }}
                            </h2>

                            <p class="feat-excerpt" :style="{ color: token.colorTextDescription }">
                                {{ plainText(posts.data[0].content, 220) }}
                            </p>

                            <div class="feat-footer">
                                <div class="feat-author">
                                    <div class="author-av" :style="{ background: token.colorPrimary }">
                                        {{ posts.data[0].user?.name?.charAt(0) ?? 'N' }}
                                    </div>
                                    <div>
                                        <div class="author-name" :style="{ color: token.colorTextHeading }">
                                            {{ posts.data[0].user?.name ?? 'NMU' }}
                                        </div>
                                        <div class="author-role" :style="{ color: token.colorTextDescription }">
                                            {{ t('news.author_role') }}
                                        </div>
                                    </div>
                                </div>
                                <span class="feat-cta" :style="{ color: token.colorPrimary }">
                                    {{ t('news.read_more') }} <ArrowRightOutlined class="cta-arrow" />
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- ── Remaining posts grid ── -->
                    <div v-if="posts.data.length > 1" class="posts-grid">
                        <div
                            v-for="(post, i) in posts.data.slice(1)"
                            :key="post.id"
                            class="post-card"
                            :style="{
                                background: isDarkMode ? 'rgba(15,23,42,0.55)' : 'rgba(255,255,255,0.9)',
                                borderColor: token.colorBorderSecondary,
                                animationDelay: `${i * 70}ms`
                            }"
                            @click="router.get(`/news/${post.slug}`)"
                        >
                            <!-- Thumbnail -->
                            <div class="card-thumb">
                                <img
                                    v-if="post.featured_image"
                                    :src="'/storage/' + post.featured_image"
                                    :alt="post.title"
                                />
                                <div v-else class="thumb-ph" :style="{ background: token.colorFillSecondary }">
                                    <ReadOutlined />
                                </div>
                                <!-- Date pill -->
                                <div class="thumb-date" :style="{ background: token.colorBgContainer }">
                                    <span :style="{ color: token.colorTextHeading }">{{ fmtDay(post.created_at) }}</span>
                                    <span :style="{ color: token.colorPrimary }">{{ fmtMonth(post.created_at) }}</span>
                                </div>
                            </div>

                            <!-- Body -->
                            <div class="card-body">
                                <!-- Cats -->
                                <div class="card-cats">
                                    <span
                                        v-for="cat in (post.categories ?? [])"
                                        :key="cat.id"
                                        class="card-cat"
                                        :style="{ background: token.colorInfoBg, color: token.colorInfoText }"
                                    >{{ cat.name }}</span>
                                </div>

                                <h3 class="card-title" :style="{ color: token.colorTextHeading }">
                                    {{ post.title }}
                                </h3>

                                <p class="card-excerpt" :style="{ color: token.colorTextDescription }">
                                    {{ plainText(post.content, 100) }}
                                </p>

                                <!-- Footer -->
                                <div class="card-foot"
                                    :style="{ borderTopColor: token.colorBorderSecondary }">
                                    <div class="card-author">
                                        <div class="c-av" :style="{ background: token.colorPrimary }">
                                            {{ post.user?.name?.charAt(0) ?? 'N' }}
                                        </div>
                                        <span class="c-name" :style="{ color: token.colorTextDescription }">
                                            {{ post.user?.name ?? 'NMU' }}
                                        </span>
                                    </div>
                                    <span class="card-cta" :style="{ color: token.colorPrimary }">
                                        {{ t('news.read_more') }} <ArrowRightOutlined />
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ── Empty state ── -->
                    <div
                        v-if="!posts.data.length"
                        class="empty-box"
                        :style="{
                            background: isDarkMode ? 'rgba(15,23,42,0.4)' : 'rgba(255,255,255,0.7)',
                            borderColor: token.colorBorderSecondary
                        }"
                    >
                        <div class="empty-icon">🔍</div>
                        <h3 :style="{ color: token.colorTextHeading }">{{ t('news.empty_title') }}</h3>
                        <p :style="{ color: token.colorTextDescription }">
                            {{ t('news.empty_desc') }}
                        </p>
                        <button
                            class="reset-full-btn"
                            :style="{ background: token.colorPrimary }"
                            @click="resetFilters"
                        >
                            {{ t('news.empty_btn') }}
                        </button>
                    </div>

                    <!-- ── Pagination ── -->
                    <div
                        v-if="posts.total > posts.per_page"
                        class="pagination-row"
                    >
                        <a-pagination
                            v-model:current="posts.current_page"
                            :total="posts.total"
                            :page-size="posts.per_page"
                            @change="handlePageChange"
                            show-less-items
                        />
                    </div>

                </div>
            </section>

        <a-back-top />
        <Footer />
    </Master>
</template>

<script setup>
import { reactive } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import Master from '@/Layouts/Pub/Master.vue'
import Footer from '@/Layouts/Footer.vue'
import {
    SearchOutlined,
    ReadOutlined,
    ArrowRightOutlined,
    AppstoreOutlined,
    CloseCircleOutlined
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

// ── Helpers ─────────────────────────────────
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

// ── Search ───────────────────────────────────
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
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,700;0,800;1,700&display=swap');

/* ════════════════════════════════════
   ROOT
════════════════════════════════════ */
.news-root {
    min-height: 100vh;
    position: relative;
    overflow: hidden;
    font-family: 'Kantumruy Pro', sans-serif;
    padding-top: 90px;
}

.content-limit {
    max-width: 1300px;
    margin: 0 auto;
    padding: 0 32px;
}

/* ── Background ── */
.bg-orb {
    position: absolute;
    border-radius: 50%;
    filter: blur(110px);
    pointer-events: none;
    z-index: 0;
}
.orb-a {
    width: 700px; height: 700px;
    top: -200px; right: -150px;
    background: rgba(59, 130, 246, 0.12);
}
.orb-a.dark { background: rgba(59, 130, 246, 0.06); }
.orb-b {
    width: 500px; height: 500px;
    bottom: 5%; left: -120px;
    background: rgba(124, 58, 237, 0.09);
}
.orb-b.dark { background: rgba(124, 58, 237, 0.05); }

.bg-grid {
    position: absolute;
    inset: 0;
    background-image:
        linear-gradient(rgba(99, 102, 241, 0.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(99, 102, 241, 0.04) 1px, transparent 1px);
    background-size: 48px 48px;
    pointer-events: none;
    z-index: 0;
}

.bg-grid.dark {
    background-image:
        linear-gradient(rgba(99, 101, 241, 0.252) 1px, transparent 1px),
        linear-gradient(90deg, rgba(99, 101, 241, 0.224) 1px, transparent 1px);
}

/* ════════════════════════════════════
   HERO
════════════════════════════════════ */
.hero-section {
    position: relative;
    z-index: 1;
    padding: 80px 0 64px;
}

.hero-inner {
    max-width: 860px;
    margin: 0 auto;
    text-align: center;
}

/* Label */
.hero-label {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 3px;
    margin-bottom: 24px;
}
.label-icon { font-size: 16px; }

/* Title */
.hero-title {
    font-family: 'Playfair Display', 'Kantumruy Pro', serif;
    font-size: clamp(36px, 5vw, 64px);
    font-weight: 800;
    line-height: 1.2;
    margin: 0 0 20px;
}
.title-highlight {
    display: block;
    font-style: italic;
}

/* Sub */
.hero-sub {
    font-size: 17px;
    line-height: 1.9;
    margin: 0 0 32px;
}

/* Stats */
.hero-stats {
    display: flex;
    justify-content: center;
    gap: 14px;
    margin-bottom: 36px;
}
.stat-pill {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 20px;
    border-radius: 30px;
    font-size: 14px;
    font-weight: 600;
    backdrop-filter: blur(8px);
}
.stat-num { font-size: 20px; font-weight: 900; }

/* ── Search shell ── */
.search-shell {
    display: flex;
    align-items: center;
    border: 1px solid;
    border-radius: 20px;
    overflow: hidden;
    backdrop-filter: blur(20px);
    margin-bottom: 24px;
    transition: box-shadow 0.3s ease;
}
.search-shell:focus-within {
    box-shadow: 0 0 0 3px v-bind('token.colorPrimary + "30"') !important;
}

.search-field {
    flex: 2;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 20px;
    min-width: 0;
}
.search-icon { font-size: 16px; flex-shrink: 0; }
.search-input {
    flex: 1;
    border: none;
    outline: none;
    background: transparent;
    font-size: 15px;
    font-family: 'Kantumruy Pro', sans-serif;
    font-weight: 500;
    padding: 18px 0;
    width: 100%;
}
.search-input::placeholder { opacity: 0.5; }

.search-sep {
    width: 1px;
    height: 28px;
    flex-shrink: 0;
}

.select-wrap {
    flex: 1;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 0 16px;
    min-width: 160px;
}
.select-icon { font-size: 15px; flex-shrink: 0; }
.cat-select { flex: 1; }
.cat-select :deep(.ant-select-selector) {
    border: none !important;
    box-shadow: none !important;
    background: transparent !important;
    padding: 0 !important;
    font-family: 'Kantumruy Pro', sans-serif;
    font-size: 14px;
}

.search-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 32px;
    height: 60px;
    border: none;
    color: #fff;
    font-size: 15px;
    font-weight: 700;
    font-family: 'Kantumruy Pro', sans-serif;
    cursor: pointer;
    transition: opacity 0.2s ease, transform 0.2s ease;
    flex-shrink: 0;
    letter-spacing: 0.3px;
}
.search-btn:hover  { opacity: 0.88; }
.search-btn:active { transform: scale(0.97); }

/* Category chips */
.cat-chips {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 10px;
}
.chip {
    padding: 7px 18px;
    border-radius: 30px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.22s ease;
    user-select: none;
}
.chip:hover { opacity: 0.8; transform: translateY(-1px); }

/* ════════════════════════════════════
   GRID SECTION
════════════════════════════════════ */
.grid-section {
    position: relative;
    z-index: 1;
    padding: 0 0 100px;
}

/* Results bar */
.results-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 32px;
}
.results-count { font-size: 14px; }

.reset-btn {
    display: flex;
    align-items: center;
    gap: 6px;
    background: transparent;
    border: 1px solid;
    border-radius: 20px;
    padding: 6px 16px;
    font-size: 13px;
    font-weight: 700;
    font-family: 'Kantumruy Pro', sans-serif;
    cursor: pointer;
    transition: all 0.2s ease;
}
.reset-btn:hover { opacity: 0.8; }

/* ════════════════════════════════════
   FEATURED POST
════════════════════════════════════ */
.featured-row {
    display: grid;
    grid-template-columns: 1.1fr 1fr;
    border-radius: 28px;
    overflow: hidden;
    cursor: pointer;
    margin-bottom: 36px;
    transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275),
                box-shadow 0.4s ease;
    border: 1px solid transparent;
}
.featured-row:hover {
    transform: translateY(-6px);
    box-shadow: 0 36px 72px -20px rgba(0, 0, 0, 0.16);
}

/* Featured media */
.featured-media {
    position: relative;
    min-height: 480px;
    overflow: hidden;
}
.featured-media img {
    width: 100%; height: 100%;
    object-fit: cover;
    transition: transform 0.7s ease;
}
.featured-row:hover .featured-media img { transform: scale(1.06); }

.feat-placeholder {
    height: 100%;
    display: flex; align-items: center; justify-content: center;
    font-size: 80px; color: #cbd5e1;
}

.feat-overlay {
    position: absolute; inset: 0;
    background: linear-gradient(120deg, rgba(0,0,0,0.15), transparent);
    pointer-events: none;
}

.feat-date {
    position: absolute;
    top: 24px; left: 24px;
    border-radius: 16px;
    padding: 12px 16px;
    display: flex; flex-direction: column; align-items: center;
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    backdrop-filter: blur(16px);
    z-index: 2;
}
.fd-day   { font-size: 26px; font-weight: 900; line-height: 1; }
.fd-month { font-size: 12px; font-weight: 700; text-transform: uppercase; margin-top: 3px; }

.feat-badge {
    position: absolute;
    bottom: 24px; left: 24px;
    color: #fff;
    font-size: 12px; font-weight: 800;
    padding: 6px 16px;
    border-radius: 20px;
    z-index: 2;
    backdrop-filter: blur(8px);
}

/* Featured body */
.featured-body {
    padding: 48px 44px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    border: 1px solid;
    border-left: none;
    border-radius: 0 28px 28px 0;
    backdrop-filter: blur(20px);
}

.feat-cats {
    display: flex; gap: 8px; flex-wrap: wrap;
    margin-bottom: 20px;
}
.feat-cat {
    font-size: 11px; font-weight: 700;
    padding: 4px 12px; border-radius: 20px;
}

.feat-title {
    font-family: 'Playfair Display', 'Kantumruy Pro', serif;
    font-size: clamp(22px, 2.5vw, 30px);
    font-weight: 800;
    line-height: 1.4;
    margin: 0 0 18px;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.feat-excerpt {
    font-size: 15px;
    line-height: 1.85;
    margin: 0 0 32px;
    flex: 1;
}

.feat-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-top: 24px;
    border-top: 1px solid rgba(128,128,128,0.15);
}

.feat-author {
    display: flex; align-items: center; gap: 12px;
}
.author-av {
    width: 42px; height: 42px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-weight: 800; font-size: 18px;
}
.author-name { font-size: 14px; font-weight: 700; }
.author-role { font-size: 11px; margin-top: 1px; }

.feat-cta {
    font-size: 14px; font-weight: 700;
    display: flex; align-items: center; gap: 8px;
    cursor: pointer;
}
.cta-arrow { transition: transform 0.2s ease; }
.featured-row:hover .cta-arrow { transform: translateX(5px); }

/* ════════════════════════════════════
   POSTS GRID
════════════════════════════════════ */
.posts-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
}

.post-card {
    border: 1px solid;
    border-radius: 24px;
    overflow: hidden;
    cursor: pointer;
    backdrop-filter: blur(16px);
    transition: transform 0.35s cubic-bezier(0.175, 0.885, 0.32, 1.275),
                box-shadow 0.35s ease,
                border-color 0.3s ease;
    animation: cardUp 0.5s ease both;
}

@keyframes cardUp {
    from { opacity: 0; transform: translateY(24px); }
    to   { opacity: 1; transform: translateY(0); }
}

.post-card:hover {
    transform: translateY(-8px) scale(1.01);
    box-shadow: 0 24px 48px -12px rgba(0, 0, 0, 0.13);
    border-color: v-bind('token.colorPrimary + "60"') !important;
}

/* Thumbnail */
.card-thumb {
    height: 220px;
    position: relative;
    overflow: hidden;
}
.card-thumb img {
    width: 100%; height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}
.post-card:hover .card-thumb img { transform: scale(1.08); }

.thumb-ph {
    height: 100%;
    display: flex; align-items: center; justify-content: center;
    font-size: 48px; color: #cbd5e1;
}

.thumb-date {
    position: absolute;
    top: 14px; left: 14px;
    border-radius: 12px;
    padding: 8px 12px;
    display: flex; flex-direction: column; align-items: center;
    box-shadow: 0 3px 12px rgba(0,0,0,0.12);
    backdrop-filter: blur(12px);
    font-size: 13px; font-weight: 800;
    line-height: 1.2;
}

/* Card body */
.card-body {
    padding: 24px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.card-cats { display: flex; gap: 6px; flex-wrap: wrap; }
.card-cat  {
    font-size: 10px; font-weight: 700;
    padding: 3px 10px; border-radius: 20px;
}

.card-title {
    font-size: 16px; font-weight: 800;
    line-height: 1.45; margin: 0;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.card-excerpt {
    font-size: 13px; line-height: 1.75; margin: 0;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.card-foot {
    display: flex; align-items: center;
    justify-content: space-between;
    padding-top: 14px; border-top: 1px solid;
    margin-top: 4px;
}

.card-author { display: flex; align-items: center; gap: 8px; }
.c-av {
    width: 28px; height: 28px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-weight: 700; font-size: 13px;
}
.c-name { font-size: 12px; font-weight: 600; }

.card-cta {
    font-size: 12px; font-weight: 700;
    display: flex; align-items: center; gap: 5px;
}

/* ════════════════════════════════════
   EMPTY STATE
════════════════════════════════════ */
.empty-box {
    padding: 100px 40px;
    border-radius: 32px;
    border: 2px dashed;
    text-align: center;
    backdrop-filter: blur(20px);
}
.empty-icon { font-size: 64px; margin-bottom: 20px; }
.empty-box h3 { font-size: 24px; font-weight: 800; margin: 0 0 12px; }
.empty-box p  { font-size: 15px; margin: 0 0 28px; }

.reset-full-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border: none;
    color: #fff;
    padding: 14px 36px;
    border-radius: 16px;
    font-size: 15px;
    font-weight: 700;
    font-family: 'Kantumruy Pro', sans-serif;
    cursor: pointer;
    transition: opacity 0.2s ease, transform 0.2s ease;
}
.reset-full-btn:hover  { opacity: 0.85; }
.reset-full-btn:active { transform: scale(0.97); }

/* Pagination */
.pagination-row {
    display: flex;
    justify-content: center;
    margin-top: 64px;
}

/* ════════════════════════════════════
   RESPONSIVE
════════════════════════════════════ */
@media (max-width: 1100px) {
    .posts-grid { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 900px) {
    .featured-row { grid-template-columns: 1fr; }
    .featured-media { min-height: 300px; }
    .featured-body {
        border-left: 1px solid;
        border-top: none;
        border-radius: 0 0 28px 28px;
    }
}

@media (max-width: 768px) {
    .news-root { padding-top: 74px; }
    .content-limit { padding: 0 20px; }
    .hero-section { padding: 56px 0 44px; }
    .hero-sub { font-size: 15px; }

    .search-shell {
        flex-direction: column;
        border-radius: 16px;
        overflow: visible;
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
        gap: 12px;
    }
    .search-field {
        border: 1px solid v-bind('token.colorBorderSecondary');
        border-radius: 14px;
        background: v-bind('isDarkMode ? "rgba(30,41,59,0.7)" : "rgba(255,255,255,0.9)"');
        width: 100%;
    }
    .search-sep { display: none; }
    .select-wrap {
        border: 1px solid v-bind('token.colorBorderSecondary');
        border-radius: 14px;
        background: v-bind('isDarkMode ? "rgba(30,41,59,0.7)" : "rgba(255,255,255,0.9)"');
        width: 100%;
        padding: 4px 16px;
    }
    .search-btn { width: 100%; border-radius: 14px; justify-content: center; }

    .posts-grid { grid-template-columns: 1fr; }
    .results-bar { flex-direction: column; align-items: flex-start; gap: 12px; }
}
</style>