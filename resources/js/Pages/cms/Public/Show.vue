<template>
  <Head>
    <title>{{ seo?.title || post.title }} | NMU</title>
    <meta name="description" :content="seo?.description || plainContent.substring(0, 160)" />
    <meta name="keywords" content="NMU News, National Meanchey University" />
    <link rel="canonical" :href="currentUrl" />
    <meta property="og:type" content="article" />
    <meta property="og:title" :content="seo?.title || post.title" />
    <meta property="og:description" :content="seo?.description || plainContent.substring(0, 160)" />
    <meta property="og:image" :content="seo?.image || (post.featured_image ? '/storage/' + post.featured_image : '/img/logo/logo.png')" />
    <meta property="og:url" :content="currentUrl" />
  </Head>

  <Master>
    <div class="public-post-view" :class="{ 'is-fullscreen-mode': isFullscreen }" :style="{ background: token.colorBgLayout }">
      <div class="progress-bar" :style="{ width: readProgress + '%', background: token.colorPrimary }" />

      <!-- Ambient Effects -->
      <div class="ambient-glow" :style="{ background: `radial-gradient(circle at top right, ${token.colorPrimary}10, transparent 400px)` }" />

      <div class="main-layout-wrapper">
        <a-row :gutter="[48, 48]">
          <a-col :xs="24" :lg="16">
            <a-space direction="vertical" size="large" style="width: 100%">
              <a-space direction="vertical" size="small">
                <a-breadcrumb :separator="null">
                  <a-breadcrumb-item><Link href="/news"><a-typography-link>{{ t('news.bc_news') }}</a-typography-link></Link></a-breadcrumb-item>
                  <a-breadcrumb-separator>/</a-breadcrumb-separator>
                  <a-breadcrumb-item>
                    <a-typography-text type="primary">
                      {{ post.category?.name || post.categories?.[0]?.name }}
                    </a-typography-text>
                  </a-breadcrumb-item>
                </a-breadcrumb>
                <a-space wrap>
                  <a-tag v-if="post.category" color="cyan" variant="filled">{{ post.category.name }}</a-tag>
                  <a-tag v-for="cat in post.categories" :key="cat.id" :color="token.colorPrimary" variant="subtle">{{ cat.name }}</a-tag>
                </a-space>
              </a-space>

              <a-typography-title :level="1" class="article-title">{{ post.title }}</a-typography-title>
              
              <a-card :bordered="false" class="meta-card glass-effect">
                <a-space split="|" wrap>
                  <a-typography-text type="secondary">
                    <CalendarOutlined /> {{ formatDate(post.created_at) }}
                  </a-typography-text>
                  <a-space>
                    <a-button type="text" @click="copyLink">
                      <template #icon><ShareAltOutlined /></template>
                      {{ t('news.share_btn') }}
                    </a-button>
                    <a-tooltip :title="isFullscreen ? 'Exit Fullscreen' : 'Reading Mode'">
                      <a-button type="text" @click="isFullscreen = !isFullscreen">
                        <template #icon><FullscreenExitOutlined v-if="isFullscreen" /><FullscreenOutlined v-else /></template>
                      </a-button>
                    </a-tooltip>
                  </a-space>
                </a-space>
              </a-card>

              <!-- Content -->
              <article class="article-body prose dark:prose-invert" v-html="post.content" />

              <!-- Gallery -->
              <div v-if="post.images?.length" class="gallery-section">
                <a-divider>{{ t('news.gallery_title') }}</a-divider>
                <a-row :gutter="[16, 16]">
                  <a-col v-for="img in post.images" :key="img.id" :xs="12" :md="8">
                    <div class="gallery-img-wrapper">
                      <a-image :src="'/storage/' + img.image_path" fallback="/img/Load_failed.webp" :style="{ borderRadius: token.borderRadiusLG + 'px' }" />
                    </div>
                  </a-col>
                </a-row>
              </div>


            </a-space>
          </a-col>

          <!-- Sidebar -->
          <a-col :xs="24" :lg="8">
            <a-space direction="vertical" size="large" style="width: 100%" class="sidebar">
              <div v-if="post.featured_image" class="featured-image-container">
                <a-image :src="'/storage/' + post.featured_image" fallback="/img/Load_failed.webp" :style="{ borderRadius: token.borderRadiusLG * 2 + 'px' }" />
              </div>

              <a-card size="small" :title="t('news.info_title')" class="glass-card">
                <a-space direction="vertical" style="width: 100%">
                  <div class="info-row">
                    <a-typography-text type="secondary"><CalendarOutlined /> {{ t('news.info_published') }}</a-typography-text>
                    <a-typography-text strong>{{ formatDateShort(post.created_at) }}</a-typography-text>
                  </div>
                  <div class="info-row">
                    <a-typography-text type="secondary"><ClockCircleOutlined /> {{ t('news.info_read_time') }}</a-typography-text>
                    <a-typography-text strong>{{ readTime }} {{ t('news.info_minutes') }}</a-typography-text>
                  </div>
                  <a-button type="primary" block shape="round" @click="copyLink">
                    <template #icon><LinkOutlined /></template>
                    {{ t('news.copy_link') }}
                  </a-button>
                </a-space>
              </a-card>
            </a-space>
          </a-col>
        </a-row>

        <!-- Related Posts -->
        <Deferred data="relatedPosts">
          <template #fallback>
            <div class="related-section">
              <a-divider orientation="left">
                <a-skeleton active :title="false" :paragraph="{ rows: 1, width: 200 }" />
              </a-divider>
              <a-row :gutter="[24, 24]">
                <a-col :xs="24" :md="12" :lg="8" v-for="i in 3" :key="i">
                  <a-card class="related-card"><a-skeleton active /></a-card>
                </a-col>
              </a-row>
            </div>
          </template>
          <div v-if="relatedPosts?.length" class="related-section">
            <a-divider orientation="left">
              <a-typography-title :level="2">{{ t('news.related_title') }}</a-typography-title>
            </a-divider>
            <a-row :gutter="[24, 24]">
              <a-col v-for="rel in relatedPosts" :key="rel.id" :xs="24" :md="12" :lg="8">
                <a-card hoverable @click="router.get(postUrl(rel))" class="related-card">
                  <template #cover>
                    <img v-if="rel.featured_image" :src="'/storage/' + rel.featured_image" class="cover-img" @error="(e) => e.target.src = '/img/Load_failed.webp'" />
                    <div v-else class="img-placeholder"><ReadOutlined /></div>
                  </template>
                  <a-card-meta :title="rel.title" :description="formatDateShort(rel.created_at)" />
                </a-card>
              </a-col>
            </a-row>
          </div>
        </Deferred>
      </div>
      
      <a-back-top />
      <Footer />
    </div>
  </Master>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { Head, router, usePage, Link, Deferred } from '@inertiajs/vue3'
import Master from '@/Layouts/Public/Master.vue'
import Footer from '@/Layouts/Partials/Footer.vue'
import {
  ShareAltOutlined, CalendarOutlined,
  ReadOutlined, ClockCircleOutlined, LinkOutlined,
  FullscreenOutlined, FullscreenExitOutlined
} from '@ant-design/icons-vue'
import axios from 'axios'
import { message, theme } from 'ant-design-vue'
import { useI18n } from 'vue-i18n'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const props = defineProps({
  post: Object, seo: Object, relatedPosts: Array
})

const isFullscreen = ref(false)
const readProgress = ref(0)
const page = usePage()

const onScroll = () => {
  const el = document.documentElement
  const winS = el.scrollTop || document.body.scrollTop
  const height = el.scrollHeight - el.clientHeight
  readProgress.value = height > 0 ? (winS / height) * 100 : 0
}
onMounted(() => window.addEventListener('scroll', onScroll, { passive: true }))
onUnmounted(() => window.removeEventListener('scroll', onScroll))

const plainContent = computed(() => (props.post?.content ?? '').replace(/<[^>]*>?/gm, '').trim())
const readTime = computed(() => Math.max(1, Math.round(plainContent.value.split(/\s+/).filter(Boolean).length / 200)))
const currentUrl = computed(() => typeof window !== 'undefined' ? window.location.href : '')

const formatDate = (d) => new Date(d).toLocaleDateString('km-KH', { year: 'numeric', month: 'long', day: 'numeric', weekday: 'long' })
const formatDateShort = (d) => new Date(d).toLocaleDateString('km-KH', { year: 'numeric', month: 'short', day: 'numeric' })


const copyLink = () => {
  navigator.clipboard.writeText(window.location.href)
  message.success(t('news.success_copy'))
}

const postUrl = (post) => {
  if (!post?.slug) return '#'
  const d = new Date(post.created_at || Date.now())
  const year = isNaN(d.getFullYear()) ? new Date().getFullYear() : d.getFullYear()
  const month = String(isNaN(d.getMonth()) ? new Date().getMonth() + 1 : d.getMonth() + 1).padStart(2, '0')
  const day = String(isNaN(d.getDate()) ? new Date().getDate() : d.getDate()).padStart(2, '0')
  return `/${year}/${month}/${day}/${post.slug}`
}
</script>

<style scoped>
.public-post-view { min-height: 100vh; padding-top: 80px; position: relative; overflow-x: hidden; }
.progress-bar { position: fixed; top: 0; left: 0; height: 3px; z-index: 2000; transition: width 0.1s linear; }
.ambient-glow { position: absolute; inset: 0; pointer-events: none; z-index: 1; }
.main-layout-wrapper { max-width: 1200px; margin: 0 auto; padding: 48px 24px; position: relative; z-index: 10; }
.article-title { margin-bottom: 32px !important; line-height: 1.2 !important; font-weight: 800 !important; }
.meta-card { border-radius: v-bind('token.borderRadiusLG + "px"'); border: none; margin-bottom: 24px; }
.glass-effect { background: v-bind('token.colorFillAlter'); backdrop-filter: blur(10px); }
.article-body { font-size: 1.15rem; line-height: 1.8; margin-top: 48px; color: v-bind('token.colorText'); }
.article-body :deep(img) { border-radius: v-bind('token.borderRadiusLG * 2 + "px"'); box-shadow: v-bind('token.boxShadowTertiary'); margin: 32px auto; display: block; max-width: 100%; height: auto; }
.article-body :deep(blockquote) { border-left: 4px solid v-bind('token.colorPrimary'); padding: 16px 24px; background: v-bind('token.colorFillAlter'); border-radius: 0 v-bind('token.borderRadius + "px"') v-bind('token.borderRadius + "px"') 0; font-style: italic; margin: 32px 0; }
.article-body :deep(pre) { background: #1e1e1e; color: #d4d4d4; padding: 24px; border-radius: 12px; margin: 24px 0; overflow-x: auto; font-family: monospace; }
.article-body :deep(code) { background: v-bind('token.colorFillAlter'); padding: 2px 6px; border-radius: 4px; font-family: monospace; font-size: 0.9em; }
.article-body :deep(pre code) { background: transparent; padding: 0; }
.article-body :deep(a) { color: v-bind('token.colorPrimary'); text-decoration: underline; }
.glass-card { background: v-bind('token.colorBgContainer'); backdrop-filter: blur(8px); border-radius: v-bind('token.borderRadiusLG * 2 + "px"'); }
.info-row { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid v-bind('token.colorBorderSecondary'); }
.info-row:last-child { border-bottom: none; }
.sidebar { position: sticky; top: 120px; }
.related-section { margin-top: 80px; }
.related-card { overflow: hidden; border-radius: v-bind('token.borderRadiusLG * 2 + "px"'); transition: all 0.3s; }
.related-card:hover { transform: translateY(-8px); box-shadow: v-bind('token.boxShadowSecondary'); }
.cover-img { height: 200px; width: 100%; object-fit: cover; }
.img-placeholder { height: 200px; background: v-bind('token.colorFillTertiary'); display: flex; align-items: center; justify-content: center; font-size: 40px; color: v-bind('token.colorTextQuaternary'); }
.is-fullscreen-mode {
  position: fixed;
  inset: 0;
  z-index: 5000;
  padding-top: 40px;
  background: v-bind('token.colorBgContainer') !important;
  overflow-y: auto;
}
.is-fullscreen-mode .sidebar,
.is-fullscreen-mode .related-section,
.is-fullscreen-mode .gallery-section,
.is-fullscreen-mode .progress-bar {
  display: none !important;
}
.is-fullscreen-mode .main-layout-wrapper {
  max-width: 800px;
  padding: 40px 24px;
}
.is-fullscreen-mode .article-title {
  text-align: center;
  font-size: 3.5em !important;
}
.is-fullscreen-mode .meta-card {
  justify-content: center;
  background: transparent;
}
@media (max-width: 991px) {
  .sidebar { position: static; }
}
</style>
