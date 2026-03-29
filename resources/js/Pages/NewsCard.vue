<template>
    <!-- ════════════════════════════════
         FEATURED LAYOUT
    ════════════════════════════════ -->
    <div
        v-if="featured"
        class="news-card news-card--featured"
        :style="{ background: token.colorBgContainer, borderColor: token.colorBorderSecondary }"
        @click="go"
    >
        <!-- Media -->
        <div class="featured-media">
            <img
                v-if="imageSrc"
                :src="imageSrc"
                :alt="post?.title ?? ''"
                class="featured-img"
            />
            <div v-else class="media-placeholder" :style="{ background: token.colorFillSecondary }">
                <ReadOutlined />
            </div>
            <div class="media-overlay"></div>

            <!-- Date chip -->
            <div class="date-chip" :style="{ background: token.colorBgContainer }">
                <span class="chip-day"   :style="{ color: token.colorTextHeading }">{{ day }}</span>
                <span class="chip-month" :style="{ color: token.colorTextDescription }">{{ month }}</span>
            </div>

            <!-- Category pills over image -->
            <div class="floating-cats">
                <span
                    v-for="cat in (post?.categories ?? [])"
                    :key="cat.id"
                    class="cat-pill"
                    :style="{ background: token.colorPrimary }"
                >{{ cat.name }}</span>
            </div>
        </div>

        <!-- Body -->
        <div class="featured-body">
            <h3 class="featured-title" :style="{ color: token.colorTextHeading }">
                {{ post?.title ?? '' }}
            </h3>
            <p class="featured-excerpt" :style="{ color: token.colorTextDescription }">
                {{ excerpt }}
            </p>
            <div class="featured-footer">
                <span class="read-cta" :style="{ color: token.colorPrimary }">
                    អានបន្ត <ArrowRightOutlined class="cta-icon" />
                </span>
                <span class="read-time" :style="{ color: token.colorTextDescription }">
                    <ClockCircleOutlined /> {{ readTime }} នាទី
                </span>
            </div>
        </div>
    </div>

    <!-- ════════════════════════════════
         COMPACT / SIDE LAYOUT
    ════════════════════════════════ -->
    <div
        v-else
        class="news-card news-card--compact"
        :style="{
            background: token.colorBgContainer,
            borderColor: token.colorBorderSecondary,
            animationDelay: `${(index ?? 0) * 80}ms`
        }"
        @click="go"
    >
        <!-- Thumbnail -->
        <div class="compact-thumb">
            <img
                v-if="imageSrc"
                :src="imageSrc"
                :alt="post?.title ?? ''"
            />
            <div v-else class="thumb-placeholder" :style="{ background: token.colorFillSecondary }">
                <ReadOutlined />
            </div>
            <div class="thumb-overlay"></div>
        </div>

        <!-- Body -->
        <div class="compact-body">
            <div class="compact-meta">
                <span
                    v-if="post?.categories?.length"
                    class="compact-cat"
                    :style="{ background: token.colorInfoBg, color: token.colorInfoText }"
                >{{ post.categories[0].name }}</span>
                <span class="compact-date" :style="{ color: token.colorTextDescription }">
                    {{ dateFormatted }}
                </span>
            </div>
            <h4 class="compact-title" :style="{ color: token.colorTextHeading }">
                {{ post?.title ?? '' }}
            </h4>
            <p class="compact-excerpt" :style="{ color: token.colorTextDescription }">
                {{ excerpt }}
            </p>
            <span class="compact-cta" :style="{ color: token.colorPrimary }">
                អានបន្ត <ArrowRightOutlined />
            </span>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'
import {
    ArrowRightOutlined,
    ReadOutlined,
    ClockCircleOutlined
} from '@ant-design/icons-vue'
import { theme } from 'ant-design-vue'

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    post: {
        type: Object,
        default: () => ({})
    },
    featured: {
        type: Boolean,
        default: false
    },
    index: {
        type: Number,
        default: 0
    }
})

// ── Image Handling ──────────────────────────
const imageSrc = computed(() => {
    const raw = props.post?.featured_image
    if (!raw) return null
    if (raw.startsWith('http')) return raw
    return `/storage/${raw}`
})

// ── Navigation ──────────────────────────────
const go = () => {
    if (props.post?.slug) {
        router.get(`/news/${props.post.slug}`)
    }
}

// ── Date helpers ────────────────────────────
const dateObj = computed(() => {
    const raw = props.post?.created_at
    if (!raw) return new Date()
    const d = new Date(raw)
    return isNaN(d.getTime()) ? new Date() : d
})

const day = computed(() => dateObj.value.getDate())

const month = computed(() =>
    dateObj.value.toLocaleString('default', { month: 'short' })
)

const dateFormatted = computed(() =>
    dateObj.value.toLocaleDateString('km-KH', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    })
)

// ── Content helpers ─────────────────────────
const plain = computed(() =>
    (props.post?.content ?? '').replace(/<[^>]*>?/gm, '').trim()
)

const excerpt = computed(() => {
    const limit = props.featured ? 160 : 90
    return plain.value.length > limit
        ? plain.value.substring(0, limit) + '...'
        : plain.value
})

const readTime = computed(() => {
    const words = plain.value.split(/\s+/).filter(Boolean).length
    return Math.max(1, Math.round(words / 200))
})
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&display=swap');

/* ════════════════════════════════
   SHARED BASE
════════════════════════════════ */
.news-card {
    border: 1px solid;
    border-radius: 24px;
    overflow: hidden;
    cursor: pointer;
    font-family: 'Kantumruy Pro', sans-serif;
    transition: transform 0.35s cubic-bezier(0.175, 0.885, 0.32, 1.275),
                box-shadow 0.35s ease;
}

.news-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 28px 56px -14px rgba(0, 0, 0, 0.13);
}

/* ════════════════════════════════
   FEATURED CARD
════════════════════════════════ */
.news-card--featured {
    display: flex;
    flex-direction: column;
    height: 100%;
}

/* ── Featured Media ── */
.featured-media {
    position: relative;
    height: 340px;
    overflow: hidden;
    flex-shrink: 0;
}

.featured-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.6s ease;
}

.news-card--featured:hover .featured-img {
    transform: scale(1.07);
}

.media-placeholder {
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 72px;
    color: #cbd5e1;
}

.media-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(
        to top,
        rgba(0, 0, 0, 0.4) 0%,
        rgba(0, 0, 0, 0.1) 40%,
        transparent 65%
    );
    pointer-events: none;
}

/* Date chip */
.date-chip {
    position: absolute;
    top: 20px;
    left: 20px;
    border-radius: 14px;
    padding: 10px 14px;
    display: flex;
    flex-direction: column;
    align-items: center;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
    backdrop-filter: blur(12px);
    z-index: 2;
}

.chip-day   { font-size: 22px; font-weight: 900; line-height: 1; }
.chip-month { font-size: 11px; font-weight: 700; text-transform: uppercase; margin-top: 2px; }

/* Floating category pills */
.floating-cats {
    position: absolute;
    bottom: 18px;
    left: 18px;
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    z-index: 2;
}

.cat-pill {
    font-size: 11px;
    font-weight: 700;
    padding: 5px 13px;
    border-radius: 20px;
    color: #fff;
    backdrop-filter: blur(6px);
}

/* Featured body */
.featured-body {
    padding: 32px;
    display: flex;
    flex-direction: column;
    flex: 1;
}

.featured-title {
    font-size: 22px;
    font-weight: 800;
    line-height: 1.45;
    margin: 0 0 14px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.featured-excerpt {
    font-size: 15px;
    line-height: 1.8;
    margin: 0 0 24px;
    flex: 1;
}

.featured-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-top: 20px;
    border-top: 1px solid rgba(128, 128, 128, 0.15);
}

.read-cta {
    font-size: 14px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 8px;
}

.cta-icon {
    transition: transform 0.2s ease;
}

.news-card:hover .cta-icon {
    transform: translateX(5px);
}

.read-time {
    font-size: 12px;
    display: flex;
    align-items: center;
    gap: 6px;
}

/* ════════════════════════════════
   COMPACT CARD
════════════════════════════════ */
.news-card--compact {
    display: flex;
    min-height: 130px;
    animation: cardIn 0.45s ease both;
}

@keyframes cardIn {
    from { opacity: 0; transform: translateX(20px); }
    to   { opacity: 1; transform: translateX(0); }
}

/* Thumbnail */
.compact-thumb {
    width: 130px;
    flex-shrink: 0;
    position: relative;
    overflow: hidden;
}

.compact-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.4s ease;
}

.news-card--compact:hover .compact-thumb img {
    transform: scale(1.1);
}

.thumb-placeholder {
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    color: #cbd5e1;
}

.thumb-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(to right, transparent 60%, rgba(0, 0, 0, 0.05));
    pointer-events: none;
}

/* Compact body */
.compact-body {
    flex: 1;
    padding: 18px 20px;
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 0;
}

.compact-meta {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.compact-cat {
    font-size: 10px;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 20px;
}

.compact-date {
    font-size: 11px;
}

.compact-title {
    font-size: 15px;
    font-weight: 800;
    line-height: 1.45;
    margin: 0;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.compact-excerpt {
    font-size: 13px;
    line-height: 1.7;
    margin: 0;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.compact-cta {
    font-size: 13px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 6px;
    margin-top: auto;
}

/* ── Responsive ── */
@media (max-width: 480px) {
    .compact-thumb { width: 100px; }
    .featured-media { height: 240px; }
    .featured-body  { padding: 22px; }
    .featured-title { font-size: 18px; }
}
</style>