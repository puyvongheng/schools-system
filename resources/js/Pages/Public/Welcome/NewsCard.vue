<template>
    <!-- FEATURED LAYOUT -->
    <div
        v-if="featured"
        class="group relative flex flex-col h-full bg-white dark:bg-antdark border dark:border-slate-800 overflow-hidden cursor-pointer transition-all duration-500 hover:-translate-y-2 hover:shadow-2xl hover:shadow-slate-200 dark:hover:shadow-black hover:border-[#2d9bd9]/50"
        :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }"
        @click="go"
    >
        <!-- Media -->
        <div class="relative h-[340px] overflow-hidden shrink-0">
            <img v-if="imageSrc" :src="imageSrc" :alt="post?.title ?? ''"
                class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110"
                @error="(e) => e.target.src = '/img/Load_failed.webp'" />
            <div v-else class="h-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-7xl text-slate-300 dark:text-slate-600">
                <ReadOutlined />
            </div>
            
            <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-black/20 to-transparent pointer-events-none"></div>

            <!-- Date chip -->
            <div class="absolute top-5 left-5 px-4 py-3 bg-white/90 dark:bg-antdark/90 backdrop-blur-md shadow-xl flex flex-col items-center z-10" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
                <a-typography-text class="!text-2xl !leading-none !text-slate-900 dark:!text-white">{{ day }}</a-typography-text>
                <a-typography-text class="!text-[10px] !text-slate-500 !mt-1">{{ month }}</a-typography-text>
            </div>

            <!-- Featured badge -->
            <div v-if="post?.is_featured" class="absolute top-5 right-5 px-3 py-1 bg-gold text-white shadow-lg flex items-center gap-2 z-10"
                :style="{ background: 'linear-gradient(45deg, #FFD700, #FFA500)', borderRadius: token.borderRadius + 'px' }">
                <StarFilled />
                <a-typography-text class="!text-white !text-[10px] !font-bold">ពិសេស</a-typography-text>
            </div>

            <!-- Category pills -->
            <div class="absolute bottom-5 left-5 flex flex-wrap gap-2 z-10">
                <span v-if="post?.category"
                    class="px-4 py-1.5 backdrop-blur-md shadow-lg"
                    :style="{ background: 'rgba(45, 155, 217, 0.9)', borderRadius: token.borderRadius + 'px' }">
                    <a-typography-text class="!text-white !text-[10px] !font-bold">{{ post.category.name }}</a-typography-text>
                </span>
                <span v-for="cat in (post?.categories ?? [])" :key="cat.id"
                    class="px-4 py-1.5 backdrop-blur-md shadow-lg"
                    :style="{ background: token.colorPrimary, borderRadius: token.borderRadius + 'px' }">
                    <a-typography-text class="!text-white !text-[10px]">{{ cat.name }}</a-typography-text>
                </span>
            </div>
        </div>

        <!-- Body -->
        <div class="p-8 flex flex-col flex-1">
            <a-typography-title :level="3" class="!text-2xl !text-slate-900 dark:!text-white !mb-4 line-clamp-2 !leading-snug group-hover:!text-primary transition-colors">
                {{ post?.title ?? '' }}
            </a-typography-title>
            <a-typography-paragraph class="text-slate-500 dark:text-slate-400 leading-relaxed mb-8 flex-1 text-[15px]">
                {{ excerpt }}
            </a-typography-paragraph>
            
            <div class="pt-6 border-t dark:border-slate-800 flex items-center justify-between">
                <span class="flex items-center gap-2 text-sm transition-all group-hover:gap-4" :style="{ color: token.colorPrimary }">
                    <a-typography-text class="!text-sm !text-primary" :style="{ color: token.colorPrimary }">អានបន្ត</a-typography-text> <ArrowRightOutlined class="transition-transform group-hover:translate-x-1" />
                </span>
                <span class="text-xs text-slate-400 flex items-center gap-2">
                    <ClockCircleOutlined /> <a-typography-text class="!text-xs !text-slate-400">{{ readTime }} នាទី</a-typography-text>
                </span>
            </div>
        </div>
    </div>

    <!-- COMPACT / SIDE LAYOUT -->
    <div
        v-else
        class="group relative flex bg-white dark:bg-antdark border dark:border-slate-800 overflow-hidden cursor-pointer transition-all duration-300 hover:translate-x-2 hover:shadow-xl hover:border-[#2d9bd9]/30"
        :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }"
        @click="go"
    >
        <!-- Thumbnail -->
        <div class="w-32 sm:w-40 shrink-0 relative overflow-hidden">
            <img v-if="imageSrc" :src="imageSrc" :alt="post?.title ?? ''"
                class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110"
                @error="(e) => e.target.src = '/img/Load_failed.webp'" />
            <div v-else class="h-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-3xl text-slate-300 dark:text-slate-600">
                <ReadOutlined />
            </div>
            <div class="absolute inset-0 bg-gradient-to-r from-transparent to-black/5 pointer-events-none"></div>
        </div>

        <!-- Body -->
        <div class="flex-1 p-5 sm:p-6 flex flex-col min-w-0">
            <div class="flex items-center gap-3 mb-2 flex-wrap">
                <span v-if="post?.is_featured" 
                    class="px-2 py-0.5 bg-gold/10 text-gold"
                    :style="{ borderRadius: token.borderRadius + 'px', color: '#D4AF37' }">
                    <StarFilled class="text-[10px]" />
                </span>
                <span v-if="post?.category" 
                    class="px-2.5 py-1 bg-cyan-50 dark:bg-cyan-900/20"
                    :style="{ borderRadius: token.borderRadius + 'px' }">
                    <a-typography-text class="!text-[10px] !text-cyan-600">{{ post.category.name }}</a-typography-text>
                </span>
                <span v-if="post?.categories?.length" 
                    class="px-2.5 py-1 bg-blue-50 dark:bg-blue-900/20"
                    :style="{ borderRadius: token.borderRadius + 'px' }">
                    <a-typography-text class="!text-[10px] !text-primary" :style="{ color: token.colorPrimary }">{{ post.categories[0].name }}</a-typography-text>
                </span>
                <a-typography-text class="!text-[11px] !text-slate-400">
                    {{ dateFormatted }}
                </a-typography-text>
            </div>
            
            <a-typography-title :level="4" class="!text-[15px] sm:!text-base !text-slate-900 dark:!text-white !mb-2 line-clamp-2 !leading-tight group-hover:!text-primary transition-colors">
                {{ post?.title ?? '' }}
            </a-typography-title>
            
            <a-typography-paragraph class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed mb-4">
                {{ excerpt }}
            </a-typography-paragraph>
            
            <span class="mt-auto flex items-center gap-2 text-xs transition-all group-hover:gap-4" :style="{ color: token.colorPrimary }">
                <a-typography-text class="!text-xs !text-primary" :style="{ color: token.colorPrimary }">អានបន្ត</a-typography-text> <ArrowRightOutlined class="transition-transform group-hover:translate-x-1" />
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
    ClockCircleOutlined,
    StarFilled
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

const imageSrc = computed(() => {
    const raw = props.post?.featured_image
    if (!raw) return null
    if (raw.startsWith('http')) return raw
    return `/storage/${raw}`
})

const go = () => {
    if (props.post?.slug) {
        const d = new Date(props.post.created_at || Date.now())
        const year = isNaN(d.getFullYear()) ? new Date().getFullYear() : d.getFullYear()
        const month = String(isNaN(d.getMonth()) ? new Date().getMonth() + 1 : d.getMonth() + 1).padStart(2, '0')
        const day = String(isNaN(d.getDate()) ? new Date().getDate() : d.getDate()).padStart(2, '0')
        router.get(`/${year}/${month}/${day}/${props.post.slug}`)
    }
}

const dateObj = computed(() => {
    const raw = props.post?.created_at
    if (!raw) return new Date()
    const d = new Date(raw)
    return isNaN(d.getTime()) ? new Date() : d
})

const day = computed(() => dateObj.value.getDate())
const month = computed(() => dateObj.value.toLocaleString('default', { month: 'short' }))

const dateFormatted = computed(() =>
    dateObj.value.toLocaleDateString('km-KH', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    })
)

const plain = computed(() => (props.post?.content ?? '').replace(/<[^>]*>?/gm, '').trim())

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
/* Scoped styles migrated to Tailwind */
</style>







