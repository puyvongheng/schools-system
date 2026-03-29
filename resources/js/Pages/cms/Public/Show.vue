<template>
    <Head :title="post.title" />
    <Master>
        <div class="article-root" :style="{ background: token.colorBgLayout }">

            <!-- ░░ Read progress bar ░░ -->
            <div class="read-progress-track">
                <div class="read-progress-fill"
                    :style="{ width: readProgress + '%', background: token.colorPrimary }" />
            </div>

            <!-- ░░ Ambient background ░░ -->
            <div class="bg-orb orb-a" :class="{ dark: isDarkMode }"></div>
            <div class="bg-orb orb-b" :class="{ dark: isDarkMode }"></div>

            <!-- ════════════════════════════
                 HERO HEADER
            ════════════════════════════ -->
            <header class="article-hero">
                <div class="hero-limit">

                    <!-- Breadcrumb -->
                    <div class="breadcrumb-row">
                        <Link href="/news" class="bc-link" :style="{ color: token.colorTextDescription }">
                            {{ t('news.bc_news') }}
                        </Link>
                        <span class="bc-sep" :style="{ color: token.colorBorderSecondary }">›</span>
                        <span class="bc-current" :style="{ color: token.colorPrimary }">
                            {{ post.categories?.[0]?.name || t('news.cat_general') }}
                        </span>
                    </div>

                    <!-- Category pills -->
                    <div class="hero-cats">
                        <span
                            v-for="cat in (post.categories ?? [])"
                            :key="cat.id"
                            class="hero-cat"
                            :style="{ background: token.colorPrimary + '18', color: token.colorPrimary }"
                        >{{ cat.name }}</span>
                    </div>

                    <!-- Title -->
                    <h1 class="article-title" :style="{ color: token.colorTextHeading }">
                        {{ post.title }}
                    </h1>

                    <!-- Meta row -->
                    <div class="meta-row">
                        <!-- Author -->
                        <div class="author-chip"
                            :style="{
                                background: token.colorFillSecondary,
                                borderColor: token.colorBorderSecondary
                            }">
                            <div class="author-av" :style="{ background: token.colorPrimary }">
                                {{ post.user?.name?.charAt(0) ?? 'N' }}
                            </div>
                            <div>
                                <div class="author-name" :style="{ color: token.colorTextHeading }">
                                    {{ post.user?.name ?? 'NMU' }}
                                </div>
                                <div class="author-role" :style="{ color: token.colorTextDescription }">
                                    {{ t('news.article_author') }}
                                </div>
                            </div>
                        </div>

                        <div class="meta-actions">
                            <!-- Date -->
                            <div class="meta-pill"
                                :style="{ background: token.colorFillSecondary, color: token.colorTextDescription }">
                                <CalendarOutlined />
                                <span>{{ formatDate(post.created_at) }}</span>
                            </div>

                            <!-- Like -->
                            <button
                                class="action-pill"
                                :class="{ liked }"
                                :style="{
                                    background: liked ? '#fef2f2' : token.colorFillSecondary,
                                    color: liked ? '#ef4444' : token.colorTextDescription,
                                    borderColor: liked ? '#fecaca' : token.colorBorderSecondary
                                }"
                                @click="handleLike"
                            >
                                <HeartFilled v-if="liked" />
                                <HeartOutlined v-else />
                                <span>{{ currentLikes }}</span>
                            </button>

                            <!-- Share -->
                            <button
                                class="action-pill"
                                :style="{
                                    background: token.colorFillSecondary,
                                    color: token.colorTextDescription,
                                    borderColor: token.colorBorderSecondary
                                }"
                                @click="copyLink"
                            >
                                <ShareAltOutlined />
                                <span>{{ t('news.share_btn') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <!-- ════════════════════════════
                 FEATURED IMAGE
            ════════════════════════════ -->
            <div v-if="post.featured_image" class="featured-wrap">
                <div class="featured-limit">
                    <div class="featured-frame">
                        <a-image
                            :src="'/storage/' + post.featured_image"
                            :alt="post.title"
                            class="featured-img"
                            :preview="true"
                        />
                        <div class="featured-shine"></div>
                    </div>
                </div>
            </div>

            <!-- ════════════════════════════
                 ARTICLE BODY + SIDEBAR
            ════════════════════════════ -->
            <div class="body-layout">
                <div class="body-limit">
                    <div class="body-grid">

                        <!-- ── Main content ── -->
                        <article class="article-content">

                            <!-- Content -->
                            <div
                                class="prose"
                                :style="{ color: token.colorText }"
                                v-html="post.content"
                            ></div>

                            <!-- Gallery -->
                            <div v-if="post.images?.length" class="gallery-block">
                                <div class="block-label" :style="{ color: token.colorTextDescription }">
                                    <span class="label-line" :style="{ background: token.colorBorderSecondary }"></span>
                                    <span>{{ t('news.gallery_title') }}</span>
                                    <span class="label-line" :style="{ background: token.colorBorderSecondary }"></span>
                                </div>
                                <div class="gallery-grid">
                                    <div
                                        v-for="img in post.images"
                                        :key="img.id"
                                        class="gallery-item"
                                    >
                                        <a-image
                                            :src="'/storage/' + img.image_path"
                                            class="gallery-img"
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- Tags -->
                            <div v-if="post.tags?.length" class="tags-row">
                                <span
                                    v-for="tag in post.tags"
                                    :key="tag.id"
                                    class="tag-pill"
                                    :style="{
                                        background: token.colorFillSecondary,
                                        color: token.colorTextSecondary,
                                        borderColor: token.colorBorderSecondary
                                    }"
                                >#{{ tag.name }}</span>
                            </div>

                            <!-- Article footer actions -->
                            <div class="article-actions-bar"
                                :style="{
                                    background: isDarkMode ? 'rgba(30,41,59,0.6)' : 'rgba(248,250,252,0.9)',
                                    borderColor: token.colorBorderSecondary
                                }">
                                <span class="action-label" :style="{ color: token.colorTextDescription }">
                                    {{ t('news.helpful_q') }}
                                </span>
                                <div class="bar-actions">
                                    <button
                                        class="bar-btn like-bar-btn"
                                        :class="{ liked }"
                                        :style="{
                                            background: liked ? '#ef4444' : token.colorPrimary,
                                        }"
                                        @click="handleLike"
                                    >
                                        <HeartFilled v-if="liked" />
                                        <HeartOutlined v-else />
                                        {{ liked ? t('news.liked') : t('news.like') }} ({{ currentLikes }})
                                    </button>
                                    <button
                                        class="bar-btn share-bar-btn"
                                        :style="{
                                            borderColor: token.colorBorderSecondary,
                                            color: token.colorTextSecondary
                                        }"
                                        @click="copyLink"
                                    >
                                        <ShareAltOutlined /> {{ t('news.share_btn') }}
                                    </button>
                                </div>
                            </div>

                            <!-- Divider -->
                            <div class="section-divider" :style="{ background: token.colorBorderSecondary }"></div>

                            <!-- ── Comments ── -->
                            <section id="comments" class="comments-section">
                                <div class="comments-header">
                                    <h2 class="comments-title" :style="{ color: token.colorTextHeading }">
                                        <MessageOutlined />
                                        {{ t('news.comments_title') }}
                                        <span class="comment-count"
                                            :style="{ background: token.colorPrimary + '18', color: token.colorPrimary }">
                                            {{ post.comments?.length ?? 0 }}
                                        </span>
                                    </h2>
                                    <button
                                        class="scroll-to-form-btn"
                                        :style="{ background: token.colorPrimary }"
                                        @click="scrollToForm"
                                    >
                                        <EditOutlined /> {{ t('news.comment_btn') }}
                                    </button>
                                </div>

                                <!-- Comment list -->
                                <div
                                    v-if="post.comments?.length"
                                    class="comment-list"
                                >
                                    <div
                                        v-for="(c, ci) in post.comments"
                                        :key="c.id"
                                        class="comment-item"
                                        :style="{
                                            background: isDarkMode ? 'rgba(30,41,59,0.5)' : 'rgba(248,250,252,0.8)',
                                            borderColor: token.colorBorderSecondary,
                                            animationDelay: `${ci * 60}ms`
                                        }"
                                    >
                                        <div class="comment-av"
                                            :style="{ background: commentColor(c.name) }">
                                            {{ c.name?.charAt(0)?.toUpperCase() ?? '?' }}
                                        </div>
                                        <div class="comment-body">
                                            <div class="comment-top">
                                                <span class="comment-name"
                                                    :style="{ color: token.colorTextHeading }">
                                                    {{ c.name }}
                                                </span>
                                                <span class="comment-time"
                                                    :style="{ color: token.colorTextDescription }">
                                                    {{ formatDateShort(c.created_at) }}
                                                </span>
                                            </div>
                                            <p class="comment-msg"
                                                :style="{ color: token.colorText }">
                                                {{ c.message }}
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div v-else class="no-comments"
                                    :style="{ borderColor: token.colorBorderSecondary, color: token.colorTextDescription }">
                                    <span style="font-size:32px">💬</span>
                                    <p>{{ t('news.no_comments') }}</p>
                                </div>

                                <!-- Comment form -->
                                <div
                                    id="comment-form"
                                    class="comment-form-card"
                                    :style="{
                                        background: isDarkMode ? 'rgba(15,23,42,0.7)' : 'rgba(255,255,255,0.95)',
                                        borderColor: token.colorBorderSecondary
                                    }"
                                >
                                    <h3 class="form-title" :style="{ color: token.colorTextHeading }">
                                        {{ t('news.form_title') }}
                                    </h3>

                                    <div class="form-group">
                                        <label class="form-label"
                                            :style="{ color: token.colorTextDescription }">
                                            {{ t('news.form_name') }}
                                        </label>
                                        <input
                                            v-model="commentForm.name"
                                            class="form-input"
                                            :placeholder="t('news.form_name_ph')"
                                            :style="{
                                                background: token.colorBgContainer,
                                                borderColor: token.colorBorderSecondary,
                                                color: token.colorTextHeading
                                            }"
                                        />
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label"
                                            :style="{ color: token.colorTextDescription }">
                                            {{ t('news.form_msg') }}
                                        </label>
                                        <textarea
                                            v-model="commentForm.message"
                                            class="form-textarea"
                                            :placeholder="t('news.form_msg_ph')"
                                            rows="4"
                                            :style="{
                                                background: token.colorBgContainer,
                                                borderColor: token.colorBorderSecondary,
                                                color: token.colorTextHeading
                                            }"
                                        ></textarea>
                                    </div>

                                    <button
                                        class="submit-btn"
                                        :style="{ background: token.colorPrimary }"
                                        :disabled="commentForm.processing"
                                        @click="submitComment"
                                    >
                                        <template v-if="commentForm.processing">
                                            <LoadingOutlined /> {{ t('news.sending') }}
                                        </template>
                                        <template v-else>
                                            <SendOutlined /> {{ t('news.send_comment') }}
                                        </template>
                                    </button>
                                </div>
                            </section>
                        </article>

                        <!-- ── Sidebar ── -->
                        <aside class="article-sidebar">

                            <!-- Table of contents stub / article info -->
                            <div class="sidebar-card"
                                :style="{
                                    background: isDarkMode ? 'rgba(15,23,42,0.6)' : 'rgba(255,255,255,0.9)',
                                    borderColor: token.colorBorderSecondary
                                }">
                                <div class="sidebar-card-title"
                                    :style="{ color: token.colorTextDescription }">
                                    {{ t('news.info_title') }}
                                </div>

                                <div class="info-row" :style="{ borderBottomColor: token.colorBorderSecondary }">
                                    <span :style="{ color: token.colorTextDescription }">
                                        <CalendarOutlined /> {{ t('news.info_published') }}
                                    </span>
                                    <span :style="{ color: token.colorTextHeading }">
                                        {{ formatDateShort(post.created_at) }}
                                    </span>
                                </div>

                                <div class="info-row" :style="{ borderBottomColor: token.colorBorderSecondary }">
                                    <span :style="{ color: token.colorTextDescription }">
                                        <HeartOutlined /> {{ t('news.like') }}
                                    </span>
                                    <span :style="{ color: token.colorPrimary, fontWeight: 800 }">
                                        {{ currentLikes }}
                                    </span>
                                </div>

                                <div class="info-row" :style="{ borderBottomColor: token.colorBorderSecondary }">
                                    <span :style="{ color: token.colorTextDescription }">
                                        <MessageOutlined /> {{ t('news.comments_title') }}
                                    </span>
                                    <span :style="{ color: token.colorTextHeading }">
                                        {{ post.comments?.length ?? 0 }}
                                    </span>
                                </div>

                                <div class="info-row no-border">
                                    <span :style="{ color: token.colorTextDescription }">
                                        <ClockCircleOutlined /> {{ t('news.info_read_time') }}
                                    </span>
                                    <span :style="{ color: token.colorTextHeading }">
                                        {{ readTime }} {{ t('news.info_minutes') }}
                                    </span>
                                </div>
                            </div>

                            <!-- Categories -->
                            <div class="sidebar-card"
                                :style="{
                                    background: isDarkMode ? 'rgba(15,23,42,0.6)' : 'rgba(255,255,255,0.9)',
                                    borderColor: token.colorBorderSecondary
                                }">
                                <div class="sidebar-card-title"
                                    :style="{ color: token.colorTextDescription }">
                                    {{ t('news.sidebar_cats') }}
                                </div>
                                <div class="sidebar-cats">
                                    <span
                                        v-for="cat in (post.categories ?? [])"
                                        :key="cat.id"
                                        class="sidebar-cat"
                                        :style="{
                                            background: token.colorPrimary + '14',
                                            color: token.colorPrimary
                                        }"
                                    >{{ cat.name }}</span>
                                </div>
                            </div>

                            <!-- Share panel -->
                            <div class="sidebar-card share-card"
                                :style="{
                                    background: `linear-gradient(135deg, ${token.colorPrimary}18, ${token.colorPrimary}08)`,
                                    borderColor: token.colorPrimary + '30'
                                }">
                                <div class="sidebar-card-title"
                                    :style="{ color: token.colorTextDescription }">
                                    {{ t('news.share_title') }}
                                </div>
                                <button
                                    class="share-full-btn"
                                    :style="{ background: token.colorPrimary }"
                                    @click="copyLink"
                                >
                                    <LinkOutlined /> {{ t('news.copy_link') }}
                                </button>
                            </div>

                        </aside>
                    </div>
                </div>
            </div>

            <!-- ════════════════════════════
                 RELATED POSTS
            ════════════════════════════ -->
            <section v-if="relatedPosts?.length" class="related-section"
                :style="{ borderTopColor: token.colorBorderSecondary }">
                <div class="related-limit">

                    <div class="related-header">
                        <div>
                            <div class="related-eyebrow"
                                :style="{ color: token.colorPrimary }">
                                {{ t('news.related_eyebrow') }}
                            </div>
                            <h2 class="related-title"
                                :style="{ color: token.colorTextHeading }">
                                {{ t('news.related_title') }}
                            </h2>
                        </div>
                        <Link href="/news" class="related-all"
                            :style="{ color: token.colorPrimary, borderColor: token.colorPrimary + '40' }">
                            {{ t('news.view_all') }} <ArrowRightOutlined />
                        </Link>
                    </div>

                    <div class="related-grid">
                        <div
                            v-for="(rel, ri) in relatedPosts"
                            :key="rel.id"
                            class="related-card"
                            :style="{
                                background: isDarkMode ? 'rgba(15,23,42,0.6)' : 'rgba(255,255,255,0.9)',
                                borderColor: token.colorBorderSecondary,
                                animationDelay: `${ri * 80}ms`
                            }"
                            @click="router.get(`/news/${rel.slug}`)"
                        >
                            <div class="related-thumb">
                                <img
                                    v-if="rel.featured_image"
                                    :src="'/storage/' + rel.featured_image"
                                    :alt="rel.title"
                                />
                                <div v-else class="related-ph"
                                    :style="{ background: token.colorFillSecondary }">
                                    <ReadOutlined />
                                </div>
                                <div class="related-overlay"></div>
                            </div>
                            <div class="related-body">
                                <div class="related-date"
                                    :style="{ color: token.colorPrimary }">
                                    <CalendarOutlined />
                                    {{ formatDateShort(rel.created_at) }}
                                </div>
                                <h4 class="related-post-title"
                                    :style="{ color: token.colorTextHeading }">
                                    {{ rel.title }}
                                </h4>
                                <span class="related-cta"
                                    :style="{ color: token.colorPrimary }">
                                    {{ t('news.read_more_arrow') }}
                                </span>
                            </div>
                        </div>
                    </div>

                </div>
            </section>

        </div>
        <a-back-top />
        <Footer />
    </Master>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { Head, router, useForm, usePage, Link } from '@inertiajs/vue3'
import Master from '@/Layouts/Pub/Master.vue'
import Footer from '@/Layouts/Footer.vue'
import {
    HeartOutlined, HeartFilled,
    ShareAltOutlined, CalendarOutlined,
    ArrowRightOutlined, ReadOutlined,
    MessageOutlined, EditOutlined,
    SendOutlined, LoadingOutlined,
    ClockCircleOutlined, LinkOutlined
} from '@ant-design/icons-vue'
import axios from 'axios'
import { message, theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'
import { useI18n } from 'vue-i18n'

const { useToken } = theme
const { token }    = useToken()
const { t } = useI18n()

const props = defineProps({
    post:         Object,
    isLiked:      Boolean,
    likesCount:   Number,
    relatedPosts: Array
})

const liked        = ref(props.isLiked)
const currentLikes = ref(props.likesCount)
const readProgress = ref(0)
const page         = usePage()

const commentForm = useForm({
    message: '',
    name: page.props.auth?.user?.name || ''
})

// ── Read progress ───────────────────────────
const onScroll = () => {
    const el     = document.documentElement
    const winS   = el.scrollTop || document.body.scrollTop
    const height = el.scrollHeight - el.clientHeight
    readProgress.value = height > 0 ? (winS / height) * 100 : 0
}
onMounted(()  => window.addEventListener('scroll', onScroll, { passive: true }))
onUnmounted(() => window.removeEventListener('scroll', onScroll))

// ── Helpers ─────────────────────────────────
const plainContent = computed(() =>
    (props.post?.content ?? '').replace(/<[^>]*>?/gm, '').trim()
)
const readTime = computed(() =>
    Math.max(1, Math.round(plainContent.value.split(/\s+/).filter(Boolean).length / 200))
)

const formatDate = (d) =>
    new Date(d).toLocaleDateString('km-KH', {
        year: 'numeric', month: 'long', day: 'numeric', weekday: 'long'
    })

const formatDateShort = (d) =>
    new Date(d).toLocaleDateString('km-KH', {
        year: 'numeric', month: 'short', day: 'numeric'
    })

const commentColor = (name) => {
    const palette = ['#3b82f6','#8b5cf6','#10b981','#f59e0b','#ef4444','#0891b2']
    let h = 0
    for (const c of (name ?? 'N')) h = c.charCodeAt(0) + ((h << 5) - h)
    return palette[Math.abs(h) % palette.length]
}

// ── Actions ─────────────────────────────────
const handleLike = async () => {
    if (!page.props.auth?.user) {
        message.warning(t('news.warn_login'))
        return
    }
    try {
        const res = await axios.post(`/api/cms/posts/${props.post.id}/like`)
        liked.value        = res.data.liked
        currentLikes.value = res.data.likesCount
    } catch (e) { console.error(e) }
}

const copyLink = () => {
    navigator.clipboard.writeText(window.location.href)
    message.success(t('news.success_copy'))
}

const submitComment = () => {
    if (!commentForm.message || !commentForm.name) {
        message.error(t('news.err_req'))
        return
    }
    commentForm.post(`/api/cms/posts/${props.post.id}/comment`, {
        preserveScroll: true,
        onSuccess: () => {
            commentForm.message = ''
            message.success(t('news.success_comment'))
        }
    })
}

const scrollToForm = () =>
    document.getElementById('comment-form')?.scrollIntoView({ behavior: 'smooth' })
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,700;0,800;1,700;1,800&display=swap');

/* ════════════════════════════════════
   ROOT
════════════════════════════════════ */
.article-root {
    min-height: 100vh;
    font-family: 'Kantumruy Pro', sans-serif;
    padding-top: 90px;
    position: relative;
    overflow-x: hidden;
}

/* ── Read progress ── */
.read-progress-track {
    position: fixed;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: rgba(128,128,128,0.15);
    z-index: 2100;
}
.read-progress-fill {
    height: 100%;
    border-radius: 0 3px 3px 0;
    transition: width 0.1s linear;
}

/* ── Orbs ── */
.bg-orb {
    position: absolute;
    border-radius: 50%;
    filter: blur(110px);
    pointer-events: none;
    z-index: 0;
    transition: background 0.4s ease;
}
.orb-a {
    width: 600px; height: 600px;
    top: -150px; right: -100px;
    background: rgba(59,130,246,0.1);
}
.orb-a.dark { background: rgba(59,130,246,0.05); }
.orb-b {
    width: 400px; height: 400px;
    top: 300px; left: -80px;
    background: rgba(124,58,237,0.08);
}
.orb-b.dark { background: rgba(124,58,237,0.04); }

/* ════════════════════════════════════
   HERO
════════════════════════════════════ */
.article-hero {
    position: relative;
    z-index: 1;
    padding: 56px 0 40px;
}
.hero-limit {
    max-width: 860px;
    margin: 0 auto;
    padding: 0 32px;
}

/* Breadcrumb */
.breadcrumb-row {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 24px;
    font-size: 13px;
    font-weight: 600;
}
.bc-link { text-decoration: none; transition: opacity 0.2s; }
.bc-link:hover { opacity: 0.7; }
.bc-sep { opacity: 0.4; }
.bc-current { font-weight: 700; }

/* Hero cats */
.hero-cats { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 20px; }
.hero-cat {
    font-size: 11px; font-weight: 800;
    padding: 5px 14px; border-radius: 20px;
    text-transform: uppercase; letter-spacing: 0.5px;
}

/* Article title */
.article-title {
    font-family: 'Playfair Display', 'Kantumruy Pro', serif;
    font-size: clamp(30px, 4.5vw, 52px);
    font-weight: 800;
    line-height: 1.25;
    margin: 0 0 36px;
}

/* Meta row */
.meta-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    padding-bottom: 32px;
    border-bottom: 1px solid rgba(128,128,128,0.12);
}

.author-chip {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 18px 10px 10px;
    border-radius: 50px;
    border: 1px solid;
}
.author-av {
    width: 40px; height: 40px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-weight: 800; font-size: 18px;
}
.author-name { font-size: 14px; font-weight: 700; line-height: 1.2; }
.author-role { font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }

.meta-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }

.meta-pill {
    display: flex; align-items: center; gap: 7px;
    padding: 8px 16px; border-radius: 30px;
    font-size: 13px; font-weight: 600;
}

.action-pill {
    display: flex; align-items: center; gap: 7px;
    padding: 8px 16px; border-radius: 30px;
    font-size: 13px; font-weight: 700;
    border: 1px solid; cursor: pointer;
    font-family: 'Kantumruy Pro', sans-serif;
    transition: transform 0.2s ease, opacity 0.2s ease;
}
.action-pill:hover { transform: translateY(-2px); opacity: 0.85; }
.action-pill.liked { animation: heartPop 0.35s ease; }

@keyframes heartPop {
    0%   { transform: scale(1); }
    50%  { transform: scale(1.25); }
    100% { transform: scale(1); }
}

/* ════════════════════════════════════
   FEATURED IMAGE
════════════════════════════════════ */
.featured-wrap { position: relative; z-index: 1; padding: 0 0 56px; }
.featured-limit {
    max-width: 1100px;
    margin: 0 auto;
    padding: 0 32px;
}
.featured-frame {
    border-radius: 28px;
    overflow: hidden;
    position: relative;
    box-shadow: 0 30px 80px -20px rgba(0,0,0,0.2);
}
:deep(.featured-img) { width: 100%; height: auto; display: block; }
.featured-shine {
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 40%;
    background: linear-gradient(to bottom, rgba(255,255,255,0.07), transparent);
    pointer-events: none;
}

/* ════════════════════════════════════
   BODY LAYOUT
════════════════════════════════════ */
.body-layout {
    position: relative;
    z-index: 1;
    padding-bottom: 80px;
}
.body-limit {
    max-width: 1240px;
    margin: 0 auto;
    padding: 0 32px;
}

.body-grid {
    display: grid;
    grid-template-columns: 1fr 320px;
    gap: 48px;
    align-items: start;
}

/* ════════════════════════════════════
   PROSE (Article body)
════════════════════════════════════ */
.prose {
    font-size: 18px;
    line-height: 1.9;
    margin-bottom: 48px;
}
:deep(.prose p)           { margin-bottom: 26px; }
:deep(.prose h2)          { font-family: 'Playfair Display', serif; font-size: 28px; font-weight: 800; margin: 52px 0 24px; }
:deep(.prose h3)          { font-size: 22px; font-weight: 700; margin: 40px 0 18px; }
:deep(.prose img)         { max-width: 100%; border-radius: 16px; margin: 28px 0; }
:deep(.prose blockquote)  {
    border-left: 4px solid v-bind('token.colorPrimary');
    padding: 16px 24px;
    margin: 40px 0;
    font-style: italic;
    font-size: 20px;
    border-radius: 0 12px 12px 0;
    background: v-bind('token.colorPrimary + "0c"');
}
:deep(.prose a)           { color: v-bind('token.colorPrimary'); text-decoration: underline; text-underline-offset: 3px; }
:deep(.prose ul)          { padding-left: 24px; margin-bottom: 24px; }
:deep(.prose li)          { margin-bottom: 10px; }

/* Gallery */
.gallery-block { margin: 56px 0; }
.block-label {
    display: flex; align-items: center; gap: 16px;
    font-size: 12px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 1.5px;
    margin-bottom: 24px;
}
.label-line { flex: 1; height: 1px; }

.gallery-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px;
}
.gallery-item { border-radius: 14px; overflow: hidden; aspect-ratio: 4/3; }
:deep(.gallery-img) { width: 100%; height: 100%; object-fit: cover; }

/* Tags */
.tags-row { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 48px; }
.tag-pill {
    padding: 6px 16px; border-radius: 30px;
    font-size: 13px; font-weight: 600;
    border: 1px solid; cursor: pointer;
    transition: all 0.2s ease;
}
.tag-pill:hover { transform: translateY(-2px); }

/* Article actions bar */
.article-actions-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    padding: 20px 28px;
    border-radius: 20px;
    border: 1px solid;
    backdrop-filter: blur(16px);
    margin-bottom: 48px;
}
.action-label { font-size: 14px; font-weight: 600; }
.bar-actions { display: flex; gap: 12px; }

.bar-btn {
    display: flex; align-items: center; gap: 8px;
    padding: 10px 22px; border-radius: 14px;
    font-size: 14px; font-weight: 700;
    font-family: 'Kantumruy Pro', sans-serif;
    cursor: pointer; transition: all 0.2s ease;
    border: none;
}
.like-bar-btn { color: #fff; }
.like-bar-btn:hover { opacity: 0.88; transform: translateY(-2px); }

.share-bar-btn {
    background: transparent;
    border: 1px solid;
}
.share-bar-btn:hover { opacity: 0.8; transform: translateY(-2px); }

/* Divider */
.section-divider { height: 1px; border-radius: 1px; margin: 0 0 56px; }

/* ════════════════════════════════════
   COMMENTS
════════════════════════════════════ */
.comments-header {
    display: flex; align-items: center;
    justify-content: space-between;
    margin-bottom: 32px; flex-wrap: wrap; gap: 16px;
}
.comments-title {
    display: flex; align-items: center; gap: 12px;
    font-size: 22px; font-weight: 800; margin: 0;
}
.comment-count {
    font-size: 13px; font-weight: 800;
    padding: 4px 12px; border-radius: 20px;
}

.scroll-to-form-btn {
    display: flex; align-items: center; gap: 8px;
    padding: 10px 22px; border-radius: 14px;
    border: none; color: #fff;
    font-size: 14px; font-weight: 700;
    font-family: 'Kantumruy Pro', sans-serif;
    cursor: pointer; transition: opacity 0.2s ease, transform 0.2s ease;
}
.scroll-to-form-btn:hover { opacity: 0.85; transform: translateY(-2px); }

/* Comment list */
.comment-list { display: flex; flex-direction: column; gap: 16px; margin-bottom: 40px; }

.comment-item {
    display: flex;
    gap: 14px;
    padding: 20px 22px;
    border-radius: 18px;
    border: 1px solid;
    backdrop-filter: blur(12px);
    animation: commentIn 0.4s ease both;
}
@keyframes commentIn {
    from { opacity: 0; transform: translateY(14px); }
    to   { opacity: 1; transform: translateY(0); }
}

.comment-av {
    width: 44px; height: 44px; flex-shrink: 0;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    color: #fff; font-weight: 800; font-size: 18px;
}
.comment-body { flex: 1; min-width: 0; }
.comment-top  {
    display: flex; align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
}
.comment-name { font-size: 14px; font-weight: 800; }
.comment-time { font-size: 11px; }
.comment-msg  { font-size: 14px; line-height: 1.75; margin: 0; }

.no-comments {
    padding: 48px 24px; border-radius: 18px;
    border: 2px dashed;
    text-align: center; margin-bottom: 32px;
    font-size: 15px;
}
.no-comments p { margin: 12px 0 0; }

/* Comment form */
.comment-form-card {
    padding: 36px;
    border-radius: 24px;
    border: 1px solid;
    backdrop-filter: blur(20px);
    margin-top: 16px;
}
.form-title {
    font-size: 20px; font-weight: 800;
    margin: 0 0 28px;
}
.form-group  { margin-bottom: 20px; }
.form-label  {
    display: block;
    font-size: 13px; font-weight: 700;
    text-transform: uppercase; letter-spacing: 0.5px;
    margin-bottom: 8px;
}

.form-input,
.form-textarea {
    width: 100%;
    border: 1px solid;
    border-radius: 14px;
    padding: 14px 18px;
    font-size: 15px;
    font-family: 'Kantumruy Pro', sans-serif;
    outline: none;
    transition: box-shadow 0.2s ease, border-color 0.2s ease;
    box-sizing: border-box;
    resize: vertical;
}
.form-input:focus,
.form-textarea:focus {
    box-shadow: 0 0 0 3px v-bind('token.colorPrimary + "28"');
    border-color: v-bind('token.colorPrimary') !important;
}

.submit-btn {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 14px 36px; border-radius: 16px;
    border: none; color: #fff;
    font-size: 15px; font-weight: 700;
    font-family: 'Kantumruy Pro', sans-serif;
    cursor: pointer;
    transition: opacity 0.2s ease, transform 0.2s ease;
}
.submit-btn:hover    { opacity: 0.88; transform: translateY(-2px); }
.submit-btn:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }

/* ════════════════════════════════════
   SIDEBAR
════════════════════════════════════ */
.article-sidebar {
    position: sticky;
    top: 110px;
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.sidebar-card {
    border: 1px solid;
    border-radius: 20px;
    padding: 24px;
    backdrop-filter: blur(16px);
}
.sidebar-card-title {
    font-size: 11px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 1.5px;
    margin-bottom: 18px;
}
.info-row {
    display: flex; justify-content: space-between; align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid;
    font-size: 13px;
}
.info-row.no-border { border-bottom: none; padding-bottom: 0; }
.info-row span:first-child {
    display: flex; align-items: center; gap: 7px;
    font-weight: 600;
}
.info-row span:last-child { font-weight: 700; }

.sidebar-cats { display: flex; flex-wrap: wrap; gap: 8px; }
.sidebar-cat {
    font-size: 12px; font-weight: 700;
    padding: 5px 14px; border-radius: 20px;
}

.share-full-btn {
    width: 100%; padding: 12px;
    border-radius: 14px; border: none;
    color: #fff; font-size: 14px; font-weight: 700;
    font-family: 'Kantumruy Pro', sans-serif;
    cursor: pointer; display: flex; align-items: center;
    justify-content: center; gap: 8px;
    transition: opacity 0.2s ease;
}
.share-full-btn:hover { opacity: 0.85; }

/* ════════════════════════════════════
   RELATED POSTS
════════════════════════════════════ */
.related-section {
    position: relative; z-index: 1;
    border-top: 1px solid;
    padding: 80px 0 100px;
}
.related-limit {
    max-width: 1240px;
    margin: 0 auto;
    padding: 0 32px;
}
.related-header {
    display: flex; justify-content: space-between;
    align-items: flex-end; margin-bottom: 48px;
    flex-wrap: wrap; gap: 20px;
}
.related-eyebrow {
    font-size: 11px; font-weight: 800;
    text-transform: uppercase; letter-spacing: 2px;
    margin-bottom: 8px;
}
.related-title {
    font-family: 'Playfair Display', serif;
    font-size: 36px; font-weight: 800; margin: 0;
}
.related-all {
    display: flex; align-items: center; gap: 8px;
    font-size: 14px; font-weight: 700;
    text-decoration: none;
    padding: 10px 22px; border-radius: 30px; border: 1px solid;
    transition: all 0.2s ease;
}
.related-all:hover { opacity: 0.8; transform: translateX(3px); }

.related-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 24px;
}

.related-card {
    border: 1px solid;
    border-radius: 22px;
    overflow: hidden;
    cursor: pointer;
    backdrop-filter: blur(12px);
    transition: transform 0.35s cubic-bezier(0.175, 0.885, 0.32, 1.275),
                box-shadow 0.35s ease;
    animation: cardUp 0.5s ease both;
}
@keyframes cardUp {
    from { opacity: 0; transform: translateY(20px); }
    to   { opacity: 1; transform: translateY(0); }
}
.related-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 24px 48px -12px rgba(0,0,0,0.14);
}

.related-thumb {
    height: 200px; position: relative; overflow: hidden;
}
.related-thumb img {
    width: 100%; height: 100%;
    object-fit: cover; transition: transform 0.5s ease;
}
.related-card:hover .related-thumb img { transform: scale(1.08); }
.related-ph {
    height: 100%; display: flex; align-items: center;
    justify-content: center; font-size: 48px; color: #cbd5e1;
}
.related-overlay {
    position: absolute; inset: 0;
    background: linear-gradient(to top, rgba(0,0,0,0.2), transparent 60%);
}

.related-body { padding: 22px 24px; }
.related-date {
    display: flex; align-items: center; gap: 6px;
    font-size: 12px; font-weight: 600;
    margin-bottom: 10px;
}
.related-post-title {
    font-size: 15px; font-weight: 800;
    line-height: 1.45; margin: 0 0 14px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.related-cta { font-size: 13px; font-weight: 700; }

/* ════════════════════════════════════
   RESPONSIVE
════════════════════════════════════ */
@media (max-width: 1024px) {
    .body-grid { grid-template-columns: 1fr; }
    .article-sidebar {
        position: static;
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
    }
    .related-grid { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 768px) {
    .article-root { padding-top: 74px; }
    .hero-limit, .featured-limit,
    .body-limit, .related-limit { padding: 0 20px; }
    .article-title { font-size: clamp(26px, 6vw, 38px); }
    .meta-row { flex-direction: column; align-items: flex-start; }
    .article-sidebar { grid-template-columns: 1fr; }
    .related-grid { grid-template-columns: 1fr; }
    .article-actions-bar { flex-direction: column; align-items: flex-start; }
    .gallery-grid { grid-template-columns: repeat(2, 1fr); }
    .comment-form-card { padding: 24px 20px; }
}
</style>