<template>
    <section class="news-section">
        <div class="content-limit">

            <!-- Section Header -->
            <div class="news-header">
                <div class="header-left">
                    <div class="pre-label" :style="{ color: token.colorPrimary }">
                        <span class="label-dot" :style="{ background: token.colorPrimary }"></span>
                        {{ t('welcome.news_events') }}
                    </div>
                    <h2 class="news-heading" :style="{ color: token.colorTextHeading }">
                        {{ t('welcome.latest_news') }}<br />
                        <em class="heading-em" :style="{ color: token.colorPrimary }">{{ t('welcome.updates_news') }}</em>
                    </h2>
                    <p class="news-sub" :style="{ color: token.colorTextDescription }" v-html="t('welcome.news_desc')"></p>
                </div>

                <a-button
                    type="primary"
                    size="large"
                    class="view-all-btn"
                    @click="() => router.visit('/news')"
                >
                    {{ t('view_all') }}
                    <ArrowRightOutlined />
                </a-button>
            </div>

            <!-- Cards Grid -->
            <div v-if="safePosts.length" class="news-grid">
                <!-- Featured (first card) -->
                <NewsCard
                    v-if="safePosts[0]"
                    :post="safePosts[0]"
                    :featured="true"
                    class="news-featured"
                />

                <!-- Side cards -->
                <div v-if="safePosts.length > 1" class="news-side">
                    <NewsCard
                        v-for="(post, i) in safePosts.slice(1, 4)"
                        :key="post.id"
                        :post="post"
                        :index="i + 1"
                    />
                </div>
            </div>

            <!-- Empty State -->
            <div
                v-else
                class="news-empty"
                :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary }"
            >
                <a-empty :description="t('welcome.no_news_yet')" />
            </div>

        </div>
    </section>
</template>

<script setup>
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import NewsCard from './NewsCard.vue'
import { ArrowRightOutlined } from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    posts: {
        type: Array,
        default: () => []
    }
})

// Always a safe array — never undefined/null
const safePosts = computed(() => Array.isArray(props.posts) ? props.posts : [])
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&family=Playfair+Display:wght@700;800&display=swap');

.news-section {
    position: relative;
    z-index: 1;
    padding: 80px 0 100px;
    font-family: 'Kantumruy Pro', sans-serif;
}

.content-limit {
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 32px;
}

/* ── Header ── */
.news-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-bottom: 60px;
    gap: 24px;
}

.pre-label {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 12px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 16px;
}

.label-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
    animation: pulse 2s ease infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50%       { opacity: 0.5; transform: scale(0.75); }
}

.news-heading {
    font-family: 'Playfair Display', 'Kantumruy Pro', serif;
    font-size: clamp(32px, 3.5vw, 48px);
    font-weight: 800;
    line-height: 1.2;
    margin: 0 0 16px;
}

.heading-em {
    font-style: italic;
}

.news-sub {
    font-size: 15px;
    line-height: 1.8;
    margin: 0;
}

.view-all-btn {
    height: 52px !important;
    padding: 0 32px !important;
    border-radius: 16px !important;
    font-weight: 700 !important;
    font-size: 15px !important;
    white-space: nowrap;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* ── Grid ── */
.news-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 28px;
    align-items: start;
}

.news-featured {
    height: 100%;
}

.news-side {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

/* ── Empty ── */
.news-empty {
    padding: 100px 0;
    border-radius: 32px;
    border: 2px dashed;
    text-align: center;
}

/* ── Responsive ── */
@media (max-width: 1024px) {
    .news-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .news-section { padding: 60px 0; }
    .content-limit { padding: 0 20px; }
    .news-header {
        flex-direction: column;
        align-items: flex-start;
    }
    .view-all-btn {
        width: 100% !important;
        justify-content: center;
    }
}
</style>