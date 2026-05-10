<template>
    <Head>
        <title>{{ post.title }}</title>
        <meta name="description" :content="plainContent.substring(0, 160)" />
        <meta name="keywords" :content="post.tags?.map(t => t.name).join(', ') || 'NMU News'" />
        <meta property="og:image" :content="'/storage/' + post.featured_image" v-if="post.featured_image" />
    </Head>
    <Master>
        <div class="relative min-h-screen font-['Kantumruy_Pro'] bg-white dark:bg-antdark transition-colors duration-300 pb-24 overflow-hidden">
            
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

            <!-- HERO HEADER -->
            <header class="relative z-10 pt-32 pb-12 px-6">
                <div class="max-w-4xl mx-auto">
                    <!-- Breadcrumb -->
                    <div class="flex items-center gap-2 mb-8 text-xs font-black uppercase tracking-widest text-slate-400">
                        <Link href="/news" class="hover:text-primary transition-colors">{{ t('news.bc_news') }}</Link>
                        <span class="opacity-30">/</span>
                        <span class="text-primary" :style="{ color: token.colorPrimary }">
                            {{ post.categories?.[0]?.name || t('news.cat_general') }}
                        </span>
                    </div>

                    <!-- Category pills -->
                    <div class="flex flex-wrap gap-2 mb-6">
                        <span v-for="cat in (post.categories ?? [])" :key="cat.id"
                            class="px-4 py-1 rounded-full text-[10px] font-black uppercase tracking-widest"
                            :style="{ background: token.colorPrimary + '15', color: token.colorPrimary }">
                            {{ cat.name }}
                        </span>
                    </div>

                    <!-- Title -->
                    <h1 class="font-['Playfair_Display'] text-4xl md:text-6xl font-black text-slate-900 dark:text-white leading-tight mb-10">
                        {{ post.title }}
                    </h1>

                    <!-- Meta row -->
                    <div class="flex flex-wrap items-center justify-between gap-6 pb-8 border-b dark:border-slate-800">
                        <div class="flex flex-wrap items-center gap-3">
                            <div class="flex items-center gap-2 px-5 py-2 rounded-full bg-slate-50 dark:bg-white/5 border dark:border-slate-800 text-xs font-bold text-slate-500 dark:text-slate-400">
                                <CalendarOutlined /> {{ formatDate(post.created_at) }}
                            </div>
                                         <Btn @click="handleLike"
                                shape="round"
                                :color="liked ? '#ef4444' : ''"
                                :iconName="liked ? HeartFilled : HeartOutlined"
                                :text="currentLikes"
                                class="!px-5 !py-2 !h-auto !text-xs !font-black shadow-lg"
                                :class="!liked ? 'bg-slate-50 dark:bg-white/5 border dark:border-slate-800 !text-slate-500 dark:!text-slate-400' : '!text-white'"
                            />
                            
                            <Btn @click="copyLink"
                                shape="round"
                                :iconName="ShareAltOutlined"
                                :text="t('news.share_btn')"
                                class="!px-5 !py-2 !h-auto !text-xs !font-black bg-slate-50 dark:bg-white/5 border dark:border-slate-800 !text-slate-500 dark:!text-slate-400"
                            />
                        </div>
                    </div>
                </div>
            </header>

            <!-- FEATURED IMAGE -->
            <div v-if="post.featured_image" class="relative z-10 max-w-6xl mx-auto px-6 mb-16">
                <div class="rounded-[3rem] overflow-hidden shadow-2xl border-8 border-white dark:border-slate-900 ring-1 ring-slate-100 dark:ring-slate-800 group">
                    <a-image :src="'/storage/' + post.featured_image" :alt="post.title"
                        class="w-full h-auto object-cover transition-transform duration-1000 group-hover:scale-105" :preview="true" />
                </div>
            </div>

            <!-- CONTENT LAYOUT -->
            <div class="relative z-10 max-w-7xl mx-auto px-6">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-12">
                    
                    <!-- Main Content -->
                    <div class="lg:col-span-8">
                        <article class="prose prose-lg dark:prose-invert max-w-none font-['Kantumruy_Pro'] leading-relaxed text-slate-700 dark:text-slate-300
                            prose-headings:font-black prose-headings:text-slate-900 dark:prose-headings:text-white
                            prose-a:text-primary prose-img:rounded-[2rem] prose-img:shadow-xl prose-blockquote:border-primary prose-blockquote:bg-slate-50 dark:prose-blockquote:bg-white/5 prose-blockquote:p-8 prose-blockquote:rounded-3xl"
                            v-html="post.content">
                        </article>

                        <!-- Gallery -->
                        <div v-if="post.images?.length" class="mt-16 space-y-10">
                            <div class="flex items-center gap-6">
                                <div class="h-px flex-1 bg-slate-200 dark:bg-slate-800"></div>
                                <h3 class="text-xs font-black uppercase tracking-[0.2em] text-slate-400">{{ t('news.gallery_title') }}</h3>
                                <div class="h-px flex-1 bg-slate-200 dark:bg-slate-800"></div>
                            </div>
                            <div class="grid grid-cols-2 md:grid-cols-3 gap-6">
                                <div v-for="img in post.images" :key="img.id" 
                                    class="rounded-3xl overflow-hidden shadow-lg border-4 border-white dark:border-slate-900 hover:scale-105 transition-transform duration-500">
                                    <a-image :src="'/storage/' + img.image_path" class="w-full h-full object-cover aspect-square" />
                                </div>
                            </div>
                        </div>

                        <!-- Tags -->
                        <div v-if="post.tags?.length" class="mt-12 flex flex-wrap gap-2">
                            <span v-for="tag in post.tags" :key="tag.id"
                                class="px-4 py-1.5 rounded-xl bg-slate-100 dark:bg-white/5 text-slate-500 dark:text-slate-400 text-xs font-bold transition-colors hover:bg-primary/10 hover:text-primary cursor-default">
                                #{{ tag.name }}
                            </span>
                        </div>

                        <!-- Post Actions Bar -->
                        <div class="mt-16 p-8 rounded-[2.5rem] bg-slate-50 dark:bg-white/5 border dark:border-slate-800 flex flex-col md:flex-row items-center justify-between gap-6">
                            <span class="text-sm font-black text-slate-500 dark:text-slate-400">
                                {{ t('news.helpful_q') }}
                            </span>
                            <div class="flex items-center gap-4 w-full md:w-auto">
                                <Btn @click="handleLike"
                                    shape="round"
                                    :color="liked ? '#ef4444' : token.colorPrimary"
                                    :iconName="liked ? HeartFilled : HeartOutlined"
                                    :text="(liked ? t('news.liked') : t('news.like')) + ` (${currentLikes})`"
                                    class="flex-1 md:flex-none !px-8 !py-3.5 !rounded-2xl !text-white !text-sm !font-black shadow-xl shadow-primary/30"
                                />
                                <Btn @click="copyLink"
                                    shape="round"
                                    :iconName="ShareAltOutlined"
                                    :text="t('news.share_btn')"
                                    class="flex-1 md:flex-none !px-8 !py-3.5 !rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-white/5 !text-slate-700 dark:!text-slate-200 !text-sm !font-black"
                                />
                            </div>
                        </div>

                        <!-- COMMENTS SECTION -->
                        <section id="comments" class="mt-24 space-y-12">
                            <div class="flex items-center justify-between border-b dark:border-slate-800 pb-8">
                                <h2 class="text-2xl font-black text-slate-900 dark:text-white m-0 flex items-center gap-4">
                                    <MessageOutlined class="text-primary" :style="{ color: token.colorPrimary }" />
                                    {{ t('news.comments_title') }}
                                    <span class="px-3 py-1 rounded-full bg-primary/10 text-primary text-xs font-black" :style="{ color: token.colorPrimary }">
                                        {{ post.comments?.length ?? 0 }}
                                    </span>
                                </h2>
                                <Btn @click="scrollToForm"
                                    shape="round"
                                    gradient="primary"
                                    :iconName="EditOutlined"
                                    :text="t('news.comment_btn')"
                                    class="!px-6 !py-2.5 !rounded-xl !text-white !text-xs !font-black shadow-lg"
                                />
                            </div>

                            <!-- Comment List -->
                            <div v-if="post.comments?.length" class="space-y-6">
                                <div v-for="(c, ci) in post.comments" :key="c.id"
                                    class="flex gap-5 p-6 rounded-[2rem] bg-slate-50 dark:bg-white/5 border dark:border-slate-800 transition-all hover:shadow-xl">
                                    <div class="w-12 h-12 rounded-2xl flex items-center justify-center text-white font-black text-xl shrink-0 shadow-lg"
                                        :style="{ background: commentColor(c.name) }">
                                        {{ c.name?.charAt(0)?.toUpperCase() ?? '?' }}
                                    </div>
                                    <div class="flex-1 space-y-2">
                                        <div class="flex items-center justify-between">
                                            <span class="text-sm font-black text-slate-900 dark:text-white">{{ c.name }}</span>
                                            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ formatDateShort(c.created_at) }}</span>
                                        </div>
                                        <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed m-0">{{ c.message }}</p>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="py-20 text-center bg-slate-50 dark:bg-white/5 rounded-[2.5rem] border-2 border-dashed dark:border-slate-800 text-slate-400">
                                <span class="text-4xl block mb-4">💬</span>
                                <p class="font-bold">{{ t('news.no_comments') }}</p>
                            </div>

                            <!-- Comment Form -->
                            <div id="comment-form" class="p-8 lg:p-12 rounded-[3rem] bg-white dark:bg-antdark border dark:border-slate-800 shadow-2xl space-y-8">
                                <h3 class="text-xl font-black text-slate-900 dark:text-white m-0">
                                    {{ t('news.form_title') }}
                                </h3>

                                <div class="space-y-6">
                                    <div class="space-y-2">
                                        <label class="text-xs font-black text-slate-400 uppercase tracking-widest">{{ t('news.form_name') }}</label>
                                        <input v-model="commentForm.name"
                                            class="w-full bg-slate-50 dark:bg-white/5 border dark:border-slate-800 rounded-2xl px-6 py-4 text-sm font-bold text-slate-900 dark:text-white focus:ring-4 outline-none transition-all"
                                            :style="{ '--tw-ring-color': token.colorPrimary + '20' }"
                                            :placeholder="t('news.form_name_ph')" />
                                    </div>

                                    <div class="space-y-2">
                                        <label class="text-xs font-black text-slate-400 uppercase tracking-widest">{{ t('news.form_msg') }}</label>
                                        <textarea v-model="commentForm.message"
                                            class="w-full bg-slate-50 dark:bg-white/5 border dark:border-slate-800 rounded-3xl px-6 py-5 text-sm font-bold text-slate-900 dark:text-white focus:ring-4 outline-none transition-all min-h-[150px]"
                                            :style="{ '--tw-ring-color': token.colorPrimary + '20' }"
                                            :placeholder="t('news.form_msg_ph')"></textarea>
                                    </div>

                                    <Btn @click="submitComment"
                                        block
                                        size="large"
                                        shape="round"
                                        gradient="primary"
                                        :loading="commentForm.processing"
                                        :disabled="commentForm.processing"
                                        :iconName="commentForm.processing ? LoadingOutlined : SendOutlined"
                                        :text="commentForm.processing ? t('news.sending') : t('news.send_comment')"
                                        class="!py-5 !rounded-2xl !text-white !text-sm !font-black shadow-xl shadow-primary/30"
                                    />
                                </div>
                            </div>
                        </section>
                    </div>

                    <!-- Sidebar -->
                    <aside class="lg:col-span-4 space-y-8">
                        <!-- Article Info Card -->
                        <div class="p-8 rounded-[2.5rem] bg-white dark:bg-antdark border dark:border-slate-800 shadow-xl space-y-6">
                            <h4 class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] mb-4">{{ t('news.info_title') }}</h4>
                            
                            <div class="space-y-4">
                                <div class="flex items-center justify-between py-3 border-b dark:border-slate-800 last:border-0">
                                    <span class="text-xs font-bold text-slate-400 flex items-center gap-2"><CalendarOutlined /> {{ t('news.info_published') }}</span>
                                    <span class="text-sm font-black text-slate-900 dark:text-white">{{ formatDateShort(post.created_at) }}</span>
                                </div>
                                <div class="flex items-center justify-between py-3 border-b dark:border-slate-800 last:border-0">
                                    <span class="text-xs font-bold text-slate-400 flex items-center gap-2"><HeartOutlined /> {{ t('news.like') }}</span>
                                    <span class="text-sm font-black text-primary" :style="{ color: token.colorPrimary }">{{ currentLikes }}</span>
                                </div>
                                <div class="flex items-center justify-between py-3 border-b dark:border-slate-800 last:border-0">
                                    <span class="text-xs font-bold text-slate-400 flex items-center gap-2"><MessageOutlined /> {{ t('news.comments_title') }}</span>
                                    <span class="text-sm font-black text-slate-900 dark:text-white">{{ post.comments?.length ?? 0 }}</span>
                                </div>
                                <div class="flex items-center justify-between py-3 border-b dark:border-slate-800 last:border-0">
                                    <span class="text-xs font-bold text-slate-400 flex items-center gap-2"><ClockCircleOutlined /> {{ t('news.info_read_time') }}</span>
                                    <span class="text-sm font-black text-slate-900 dark:text-white">{{ readTime }} {{ t('news.info_minutes') }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Categories Card -->
                        <div class="p-8 rounded-[2.5rem] bg-white dark:bg-antdark border dark:border-slate-800 shadow-xl">
                            <h4 class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] mb-6">{{ t('news.sidebar_cats') }}</h4>
                            <div class="flex flex-wrap gap-2">
                                <span v-for="cat in (post.categories ?? [])" :key="cat.id"
                                    class="px-4 py-1.5 rounded-xl bg-primary/10 text-primary text-xs font-black transition-all hover:scale-105"
                                    :style="{ color: token.colorPrimary }">
                                    {{ cat.name }}
                                </span>
                            </div>
                        </div>

                        <!-- Share Card -->
                        <div class="p-8 rounded-[2.5rem] bg-primary/5 border dark:border-primary/20 space-y-6"
                            :style="{ background: `linear-gradient(135deg, ${token.colorPrimary}18, ${token.colorPrimary}08)` }">
                            <h4 class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]">{{ t('news.share_title') }}</h4>
                            <Btn @click="copyLink"
                                block
                                shape="round"
                                gradient="primary"
                                :iconName="LinkOutlined"
                                :text="t('news.copy_link')"
                                class="!py-4 !rounded-2xl !text-white !text-sm !font-black shadow-xl shadow-primary/30"
                            />
                        </div>
                    </aside>
                </div>
            </div>

            <!-- RELATED POSTS -->
            <section v-if="relatedPosts?.length" class="mt-24 pt-24 border-t dark:border-slate-800 relative z-10 px-6">
                <div class="max-w-7xl mx-auto">
                    <div class="flex items-center justify-between mb-12">
                        <div>
                            <div class="text-xs font-black uppercase tracking-[0.2em] text-primary mb-3" :style="{ color: token.colorPrimary }">
                                {{ t('news.related_eyebrow') }}
                            </div>
                            <h2 class="font-['Playfair_Display'] text-4xl font-black text-slate-900 dark:text-white m-0">
                                {{ t('news.related_title') }}
                            </h2>
                        </div>
                        <Link href="/news" class="hidden md:flex items-center gap-3 px-6 py-3 rounded-2xl border dark:border-slate-800 text-sm font-black text-primary transition-all hover:gap-5"
                            :style="{ color: token.colorPrimary }">
                            {{ t('news.view_all') }} <ArrowRightOutlined />
                        </Link>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                        <div v-for="(rel, ri) in relatedPosts" :key="rel.id"
                            class="group bg-white dark:bg-antdark rounded-[2rem] overflow-hidden border dark:border-slate-800 shadow-lg hover:shadow-2xl transition-all duration-500 hover:-translate-y-2 cursor-pointer flex flex-col"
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
                                <div class="flex items-center gap-2 text-[10px] font-black text-primary uppercase tracking-widest" :style="{ color: token.colorPrimary }">
                                    <CalendarOutlined /> {{ formatDateShort(rel.created_at) }}
                                </div>

                                <h3 class="text-base font-black text-slate-900 dark:text-white leading-snug line-clamp-2 min-h-[3rem] group-hover:text-primary transition-colors">
                                    {{ rel.title }}
                                </h3>

                                <div class="pt-4 border-t dark:border-slate-800 flex items-center justify-end">
                                    <span class="flex items-center gap-2 text-xs font-black transition-all group-hover:gap-3" :style="{ color: token.colorPrimary }">
                                        {{ t('news.read_more_arrow') }}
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
    MessageOutlined, EditOutlined,
    SendOutlined, LoadingOutlined,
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

const formatDate = (d) =>
    new Date(d).toLocaleDateString('km-KH', {
        year: 'numeric', month: 'long', day: 'numeric', weekday: 'long'
    })

const formatDateShort = (d) =>
    new Date(d).toLocaleDateString('km-KH', {
        year: 'numeric', month: 'short', day: 'numeric'
    })

const commentColor = (name) => {
    const palette = ['#2d9bd9','#253982','#519B06','#F3CC57','#ef4444','#0891b2']
    let h = 0
    for (const c of (name ?? 'N')) h = c.charCodeAt(0) + ((h << 5) - h)
    return palette[Math.abs(h) % palette.length]
}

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
:deep(.prose img) {
    @apply mx-auto block;
}
</style>







