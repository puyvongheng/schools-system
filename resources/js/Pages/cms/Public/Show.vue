<template>
    <Head>
        <title>{{ seo?.title || post.title }} | NMU</title>
        <meta name="description" :content="seo?.description || plainContent.substring(0, 160)" />
        <meta name="keywords" :content="post.tags?.map(t => t.name).join(', ') || 'NMU News, National Meanchey University'" />
        <link rel="canonical" :href="currentUrl" />
        
        <!-- Open Graph / Facebook -->
        <meta property="og:type" content="article" />
        <meta property="og:title" :content="seo?.title || post.title" />
        <meta property="og:description" :content="seo?.description || plainContent.substring(0, 160)" />
        <meta property="og:image" :content="seo?.image || (post.featured_image ? '/storage/' + post.featured_image : '/img/logo/logo.png')" />
        <meta property="og:url" :content="currentUrl" />

        <!-- Twitter -->
        <meta name="twitter:card" content="summary_large_image" />
        <meta name="twitter:title" :content="seo?.title || post.title" />
        <meta name="twitter:description" :content="seo?.description || plainContent.substring(0, 160)" />
        <meta name="twitter:image" :content="seo?.image || (post.featured_image ? '/storage/' + post.featured_image : '/img/logo/logo.png')" />
    </Head>
    <Master>
        <div class="relative min-h-screen bg-white dark:bg-antdark transition-colors duration-300 pb-24 overflow-hidden">
            
            <!-- ░░ Read progress bar ░░ -->
            <div class="fixed top-0 left-0 right-0 h-1 z-[2100] bg-slate-100 dark:bg-white/5">
                <div class="h-full transition-all duration-100 ease-linear"
                    :style="{ width: readProgress + '%', background: token.colorPrimary }" />
            </div>

            <!-- ░░ Ambient background ░░ -->
            <div class="absolute inset-0 pointer-events-none">
                <div class="absolute top-[-100px] -right-32 w-[700px] h-[700px] rounded-full bg-[#2d9bd9]/10 blur-[120px] dark:bg-[#2d9bd9]/5"></div>
                <div class="absolute bottom-[15%] -left-24 w-[500px] h-[500px] rounded-full bg-[#253982]/5 blur-[120px] dark:bg-[#253982]/3"></div>
            </div>

            <!-- CONTENT LAYOUT -->
            <div class="relative z-10 max-w-7xl mx-auto px-6 pt-32">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-16">
                    
                    <!-- Main Content -->
                    <div class="lg:col-span-8">
                        <!-- Breadcrumb -->
                        <div class="flex items-center gap-2 mb-8 text-xs text-slate-400">
                            <Link href="/news" class="hover:text-primary transition-colors">
                                <a-typography-text class="!text-slate-400">{{ t('news.bc_news') }}</a-typography-text>
                            </Link>
                            <span class="opacity-30">/</span>
                            <a-typography-text class="!text-primary" :style="{ color: token.colorPrimary }">
                                {{ post.categories?.[0]?.name || t('news.cat_general') }}
                            </a-typography-text>
                        </div>

                        <!-- Category pills -->
                        <div class="flex flex-wrap gap-2 mb-6">
                            <span v-for="cat in (post.categories ?? [])" :key="cat.id"
                                class="px-4 py-1 text-[10px]"
                                :style="{ background: token.colorPrimary + '15', color: token.colorPrimary, borderRadius: token.borderRadiusLG + 'px' }">
                                <a-typography-text class="!text-[10px]" :style="{ color: token.colorPrimary }">{{ cat.name }}</a-typography-text>
                            </span>
                        </div>

                        <!-- Title -->
                        <a-typography-title :level="1" class=" !text-slate-900 dark:!text-white !leading-tight !mb-10">
                            {{ post.title }}
                        </a-typography-title>

                        <!-- Meta row -->
                        <div class="flex flex-wrap items-center justify-between gap-6 pb-8 mb-12 border-b dark:border-slate-800">
                            <div class="flex flex-wrap items-center gap-3">
                                <div class="flex items-center gap-2 px-5 py-2 bg-slate-50 dark:bg-white/5 border dark:border-slate-800 text-xs font-bold text-slate-500 dark:text-slate-400" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
                                    <CalendarOutlined /> {{ formatDate(post.created_at) }}
                                </div>
                                <Btn @click="handleLike"
                                    shape="round"
                                    :color="liked ? '#ef4444' : ''"
                                    :iconName="liked ? HeartFilled : HeartOutlined"
                                    :text="currentLikes"
                                    class="!px-5 !py-2 !h-auto !text-xs shadow-lg"
                                    :class="!liked ? 'bg-slate-50 dark:bg-white/5 border dark:border-slate-800 !text-slate-500 dark:!text-slate-400' : '!text-white'"
                                />
                                
                                <Btn @click="copyLink"
                                    shape="round"
                                    :iconName="ShareAltOutlined"
                                    :text="t('news.share_btn')"
                                    class="!px-5 !py-2 !h-auto !text-xs bg-slate-50 dark:bg-white/5 border dark:border-slate-800 !text-slate-500 dark:!text-slate-400"
                                />
                            </div>
                        </div>

                        <!-- Featured Image (Mobile Only) -->
                        <div v-if="post.featured_image" class="lg:hidden mb-12">
                            <div class="overflow-hidden shadow-2xl border-8 border-white dark:border-slate-900 ring-1 ring-slate-100 dark:ring-slate-800 group" :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }">
                                <a-image :src="'/storage/' + post.featured_image" :alt="post.title"
                                    class="w-full h-auto object-cover" :preview="true" />
                            </div>
                        </div>

                        <article class="prose prose-lg dark:prose-invert max-w-none leading-relaxed text-slate-700 dark:text-slate-300
                            prose-headings:text-slate-900 dark:prose-headings:text-white
                            prose-a:text-primary prose-img:shadow-xl prose-blockquote:border-primary prose-blockquote:bg-slate-50 dark:prose-blockquote:bg-white/5 prose-blockquote:p-8"
                            :style="{ '--tw-prose-img-radius': token.borderRadiusLG * 3 + 'px', '--tw-prose-blockquote-radius': token.borderRadiusLG * 3 + 'px' }"
                            v-html="post.content">
                        </article>

                        <!-- Gallery -->
                        <div v-if="post.images?.length" class="mt-16 space-y-10">
                            <div class="flex items-center gap-6">
                                <div class="h-px flex-1 bg-slate-200 dark:bg-slate-800"></div>
                                <a-typography-title :level="3" class="!text-xs !text-slate-400 !m-0">{{ t('news.gallery_title') }}</a-typography-title>
                                <div class="h-px flex-1 bg-slate-200 dark:bg-slate-800"></div>
                            </div>
                            <div class="grid grid-cols-2 md:grid-cols-3 gap-6">
                                <div v-for="img in post.images" :key="img.id" 
                                    class="overflow-hidden shadow-lg border-4 border-white dark:border-slate-900 hover:scale-105 transition-transform duration-500" :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }">
                                    <a-image :src="'/storage/' + img.image_path" class="w-full h-full object-cover aspect-square" />
                                </div>
                            </div>
                        </div>

                        <!-- Tags -->
                        <div v-if="post.tags?.length" class="mt-12 flex flex-wrap gap-2">
                            <span v-for="tag in post.tags" :key="tag.id"
                                class="px-4 py-1.5 bg-slate-100 dark:bg-white/5 text-slate-500 dark:text-slate-400 text-xs font-bold transition-colors hover:bg-primary/10 hover:text-primary cursor-default" :style="{ borderRadius: token.borderRadius + 'px' }">
                                #{{ tag.name }}
                            </span>
                        </div>

                        <!-- Post Actions Bar -->
                        <div class="mt-16 p-8 bg-slate-50 dark:bg-white/5 border dark:border-slate-800 flex flex-col md:flex-row items-center justify-between gap-6" :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }">
                            <a-typography-text class="!text-sm !text-slate-500 dark:!text-slate-400">
                                {{ t('news.helpful_q') }}
                            </a-typography-text>
                            <div class="flex items-center gap-4 w-full md:w-auto">
                                <Btn @click="handleLike"
                                    shape="round"
                                    :color="liked ? '#ef4444' : token.colorPrimary"
                                    :iconName="liked ? HeartFilled : HeartOutlined"
                                    :text="(liked ? t('news.liked') : t('news.like')) + ` (${currentLikes})`"
                                    class="flex-1 md:flex-none !px-8 !py-3.5 !text-white !text-sm shadow-xl shadow-primary/30" :style="{ borderRadius: token.borderRadiusLG + 'px' }"
                                />
                                <Btn @click="copyLink"
                                    shape="round"
                                    :iconName="ShareAltOutlined"
                                    :text="t('news.share_btn')"
                                    class="flex-1 md:flex-none !px-8 !py-3.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-white/5 !text-slate-700 dark:!text-slate-200 !text-sm" :style="{ borderRadius: token.borderRadiusLG + 'px' }"
                                />
                            </div>
                        </div>

                    </div>

                    <!-- Sidebar -->
                    <aside class="lg:col-span-4 space-y-8">
                        <!-- Featured Image (Desktop Only) -->
                        <div v-if="post.featured_image" class="hidden lg:block">
                            <div class="overflow-hidden shadow-2xl border-8 border-white dark:border-slate-900 ring-1 ring-slate-100 dark:ring-slate-800 group" :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }">
                                <a-image :src="'/storage/' + post.featured_image" :alt="post.title"
                                    class="w-full h-auto object-cover transition-transform duration-1000 group-hover:scale-105" :preview="true" />
                            </div>
                        </div>

                        <!-- Article Info Card -->
                        <div class="p-8 bg-white dark:bg-antdark border dark:border-slate-800 shadow-xl space-y-6" :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }">
                            <a-typography-title :level="4" class="!text-[10px] !text-slate-400 !mb-4">{{ t('news.info_title') }}</a-typography-title>
                            
                            <div class="space-y-4">
                                <div class="flex items-center justify-between py-3 border-b dark:border-slate-800 last:border-0">
                                    <span class="text-xs text-slate-400 flex items-center gap-2"><CalendarOutlined /> {{ t('news.info_published') }}</span>
                                    <a-typography-text class="!text-sm !text-slate-900 dark:!text-white">{{ formatDateShort(post.created_at) }}</a-typography-text>
                                </div>
                                <div class="flex items-center justify-between py-3 border-b dark:border-slate-800 last:border-0">
                                    <span class="text-xs text-slate-400 flex items-center gap-2"><HeartOutlined /> {{ t('news.like') }}</span>
                                    <a-typography-text class="!text-sm !text-primary" :style="{ color: token.colorPrimary }">{{ currentLikes }}</a-typography-text>
                                </div>
                                <div class="flex items-center justify-between py-3 border-b dark:border-slate-800 last:border-0">
                                    <span class="text-xs text-slate-400 flex items-center gap-2"><ClockCircleOutlined /> {{ t('news.info_read_time') }}</span>
                                    <a-typography-text class="!text-sm !text-slate-900 dark:!text-white">{{ readTime }} {{ t('news.info_minutes') }}</a-typography-text>
                                </div>
                            </div>
                        </div>

                        <!-- Categories Card -->
                        <div class="p-8 bg-white dark:bg-antdark border dark:border-slate-800 shadow-xl" :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }">
                            <a-typography-title :level="4" class="!text-[10px] !text-slate-400 !mb-6">{{ t('news.sidebar_cats') }}</a-typography-title>
                            <div class="flex flex-wrap gap-2">
                                <span v-for="cat in (post.categories ?? [])" :key="cat.id"
                                    class="px-4 py-1.5 bg-primary/10 text-primary text-xs transition-all hover:scale-105"
                                    :style="{ color: token.colorPrimary, borderRadius: token.borderRadius + 'px' }">
                                    <a-typography-text class="!text-xs !text-primary" :style="{ color: token.colorPrimary }">{{ cat.name }}</a-typography-text>
                                </span>
                            </div>
                        </div>

                     <Btn @click="copyLink"
                                block
                                shape="round"
                                gradient="primary"
                                :iconName="LinkOutlined"
                                :text="t('news.copy_link')"
                                class="!py-4 !text-white !text-sm shadow-xl shadow-primary/30" :style="{ borderRadius: token.borderRadiusLG + 'px' }"
                            />
                    </aside>
                </div>
            </div>

            <!-- RELATED POSTS -->
            <section v-if="relatedPosts?.length" class="mt-24 pt-24 border-t dark:border-slate-800 relative z-10 px-6">
                <div class="max-w-7xl mx-auto">
                    <div class="flex items-center justify-between mb-12">
                        <div>
                            <a-typography-text class="!mb-3" :style="{ color: token.colorPrimary }">
                                {{ t('news.related_eyebrow') }}
                            </a-typography-text>
                            <a-typography-title :level="2" class="dark:!text-white !m-0">
                                {{ t('news.related_title') }}
                            </a-typography-title>
                        </div>
                        <Link href="/news" class="hidden md:flex items-center gap-3 px-6 py-3 border dark:border-slate-800 text-sm text-primary transition-all hover:gap-5"
                            :style="{ color: token.colorPrimary, borderRadius: token.borderRadiusLG + 'px' }">
                            <a-typography-text class="!text-primary">{{ t('news.view_all') }}</a-typography-text> <ArrowRightOutlined />
                        </Link>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                        <div v-for="(rel, ri) in relatedPosts" :key="rel.id"
                            class="group bg-white dark:bg-antdark overflow-hidden border dark:border-slate-800 shadow-lg hover:shadow-2xl transition-all duration-500 hover:-translate-y-2 cursor-pointer flex flex-col"
                            :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }"
                            @click="router.get(`/news/${rel.slug}`)">
                            
                            <div class="relative h-48 overflow-hidden">
                                <img v-if="rel.featured_image" :src="'/storage/' + rel.featured_image" :alt="rel.title"
                                    class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" />
                                <div v-else class="w-full h-full bg-slate-100 dark:bg-white/5 flex items-center justify-center text-4xl text-slate-300">
                                    <ReadOutlined />
                                </div>
                                <div class="absolute inset-0 bg-gradient-to-t from-black/40 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                            </div>

                            <div class="p-6 flex flex-col flex-1 gap-4">
                                <div class="flex items-center gap-2 text-[10px] text-primary" :style="{ color: token.colorPrimary }">
                                    <CalendarOutlined /> <a-typography-text class="!text-[10px] !text-primary" :style="{ color: token.colorPrimary }">{{ formatDateShort(rel.created_at) }}</a-typography-text>
                                </div>

                                <a-typography-title :level="3" class="!text-base !text-slate-900 dark:!text-white  transition-colors">
                                    {{ rel.title }}
                                </a-typography-title>

                                <div class="pt-4 border-t dark:border-slate-800 flex items-center justify-end">
                                    <span class="flex items-center gap-2 text-xs transition-all group-hover:gap-3" :style="{ color: token.colorPrimary }">
                                        <a-typography-text class="!text-xs !text-primary" :style="{ color: token.colorPrimary }">{{ t('news.read_more_arrow') }}</a-typography-text>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            
            <a-back-top />
            <Footer class="mt-24" />
        </div>
    </Master>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { Head, router, useForm, usePage, Link } from '@inertiajs/vue3'
import Master from '@/Layouts/Public/Master.vue'
import Footer from '@/Layouts/Partials/Footer.vue'
import {
    HeartOutlined, HeartFilled,
    ShareAltOutlined, CalendarOutlined,
    ArrowRightOutlined, ReadOutlined,
    ClockCircleOutlined, LinkOutlined
} from '@ant-design/icons-vue'
import Btn from '@/Pages/components/buttons/Btn.vue'
import axios from 'axios'
import { message, theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'
import { useI18n } from 'vue-i18n'

const { useToken } = theme
const { token }    = useToken()
const { t } = useI18n()

const props = defineProps({
    post:         Object,
    seo:          Object,
    isLiked:      Boolean,
    likesCount:   Number,
    relatedPosts: Array
})

const liked        = ref(props.isLiked)
const currentLikes = ref(props.likesCount)
const readProgress = ref(0)
const page         = usePage()


const onScroll = () => {
    const el     = document.documentElement
    const winS   = el.scrollTop || document.body.scrollTop
    const height = el.scrollHeight - el.clientHeight
    readProgress.value = height > 0 ? (winS / height) * 100 : 0
}
onMounted(()  => window.addEventListener('scroll', onScroll, { passive: true }))
onUnmounted(() => window.removeEventListener('scroll', onScroll))

const plainContent = computed(() =>
    (props.post?.content ?? '').replace(/<[^>]*>?/gm, '').trim()
)
const readTime = computed(() =>
    Math.max(1, Math.round(plainContent.value.split(/\s+/).filter(Boolean).length / 200))
)

const currentUrl = computed(() => typeof window !== 'undefined' ? window.location.href : '')

const formatDate = (d) =>
    new Date(d).toLocaleDateString('km-KH', {
        year: 'numeric', month: 'long', day: 'numeric', weekday: 'long'
    })

const formatDateShort = (d) =>
    new Date(d).toLocaleDateString('km-KH', {
        year: 'numeric', month: 'short', day: 'numeric'
    })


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

</script>

<style scoped>
:deep(.prose img) {
    @apply mx-auto block;
}
</style>







