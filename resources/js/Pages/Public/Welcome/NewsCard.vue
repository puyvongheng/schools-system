<template>
    <!-- FEATURED LAYOUT -->
    <div
        v-if="featured"
        class="group relative flex flex-col h-full bg-white dark:bg-antdark border dark:border-slate-800 rounded-[2.5rem] overflow-hidden cursor-pointer transition-all duration-500 hover:-translate-y-2 hover:shadow-2xl hover:shadow-slate-200 dark:hover:shadow-black hover:border-[#2d9bd9]/50"
        @click="go"
    >
        <!-- Media -->
        <div class="relative h-[340px] overflow-hidden shrink-0">
            <img v-if="imageSrc" :src="imageSrc" :alt="post?.title ?? ''"
                class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-110" />
            <div v-else class="h-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-7xl text-slate-300 dark:text-slate-600">
                <ReadOutlined />
            </div>
            
            <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-black/20 to-transparent pointer-events-none"></div>

            <!-- Date chip -->
            <div class="absolute top-5 left-5 px-4 py-3 rounded-2xl bg-white/90 dark:bg-antdark/90 backdrop-blur-md shadow-xl flex flex-col items-center z-10">
                <span class="text-2xl font-black leading-none text-slate-900 dark:text-white">{{ day }}</span>
                <span class="text-[10px] font-black uppercase tracking-wider text-slate-500 mt-1">{{ month }}</span>
            </div>

            <!-- Category pills -->
            <div class="absolute bottom-5 left-5 flex flex-wrap gap-2 z-10">
                <span v-for="cat in (post?.categories ?? [])" :key="cat.id"
                    class="px-4 py-1.5 rounded-full text-white text-[10px] font-black uppercase tracking-widest backdrop-blur-md shadow-lg"
                    :style="{ background: token.colorPrimary }">
                    {{ cat.name }}
                </span>
            </div>
        </div>

        <!-- Body -->
        <div class="p-8 flex flex-col flex-1">
            <h3 class="text-2xl font-black text-slate-900 dark:text-white mb-4 line-clamp-2 leading-snug group-hover:text-[#2d9bd9] transition-colors">
                {{ post?.title ?? '' }}
            </h3>
            <p class="text-slate-500 dark:text-slate-400 leading-relaxed mb-8 flex-1 text-[15px]">
                {{ excerpt }}
            </p>
            
            <div class="pt-6 border-t dark:border-slate-800 flex items-center justify-between">
                <span class="flex items-center gap-2 text-sm font-black transition-all group-hover:gap-4" :style="{ color: token.colorPrimary }">
                    អានបន្ត <ArrowRightOutlined class="transition-transform group-hover:translate-x-1" />
                </span>
                <span class="text-xs font-bold text-slate-400 flex items-center gap-2">
                    <ClockCircleOutlined /> {{ readTime }} នាទី
                </span>
            </div>
        </div>
    </div>

    <!-- COMPACT / SIDE LAYOUT -->
    <div
        v-else
        class="group relative flex bg-white dark:bg-antdark border dark:border-slate-800 rounded-[2rem] overflow-hidden cursor-pointer transition-all duration-300 hover:translate-x-2 hover:shadow-xl hover:border-[#2d9bd9]/30"
        @click="go"
    >
        <!-- Thumbnail -->
        <div class="w-32 sm:w-40 shrink-0 relative overflow-hidden">
            <img v-if="imageSrc" :src="imageSrc" :alt="post?.title ?? ''"
                class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110" />
            <div v-else class="h-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-3xl text-slate-300 dark:text-slate-600">
                <ReadOutlined />
            </div>
            <div class="absolute inset-0 bg-gradient-to-r from-transparent to-black/5 pointer-events-none"></div>
        </div>

        <!-- Body -->
        <div class="flex-1 p-5 sm:p-6 flex flex-col min-w-0">
            <div class="flex items-center gap-3 mb-2 flex-wrap">
                <span v-if="post?.categories?.length" 
                    class="px-2.5 py-1 rounded-lg bg-blue-50 dark:bg-blue-900/20 text-[#2d9bd9] dark:text-[#2d9bd9] text-[10px] font-black uppercase tracking-wider">
                    {{ post.categories[0].name }}
                </span>
                <span class="text-[11px] font-bold text-slate-400">
                    {{ dateFormatted }}
                </span>
            </div>
            
            <h4 class="text-[15px] sm:text-base font-black text-slate-900 dark:text-white mb-2 line-clamp-2 leading-tight group-hover:text-[#2d9bd9] transition-colors">
                {{ post?.title ?? '' }}
            </h4>
            
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed mb-4">
                {{ excerpt }}
            </p>
            
            <span class="mt-auto flex items-center gap-2 text-xs font-black transition-all group-hover:gap-4" :style="{ color: token.colorPrimary }">
                អានបន្ត <ArrowRightOutlined class="transition-transform group-hover:translate-x-1" />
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

const imageSrc = computed(() => {
    const raw = props.post?.featured_image
    if (!raw) return null
    if (raw.startsWith('http')) return raw
    return `/storage/${raw}`
})

const go = () => {
    if (props.post?.slug) {
        router.get(`/news/${props.post.slug}`)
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







