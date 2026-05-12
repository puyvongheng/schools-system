<template>
    <section class="relative z-10 py-24 px-6">
        <div class="max-w-7xl mx-auto">

            <!-- Section Header -->
            <div class="flex flex-col md:flex-row justify-between items-end gap-6 mb-16" data-aos="fade-up">
                <div class="max-w-2xl">
                    <div class="flex items-center gap-3 text-[11px] mb-4" :style="{ color: token.colorPrimary }">
                        <span class="w-2 h-2 animate-pulse" :style="{ background: token.colorPrimary, borderRadius: token.borderRadius + 'px' }"></span>
                        <a-typography-text class="!text-primary" :style="{ color: token.colorPrimary }">{{ t('welcome.news_events') }}</a-typography-text>
                    </div>
                    <a-typography-title :level="2" class="!text-4xl md:!text-5xl !leading-tight !mb-4 dark:!text-white">
                        {{ t('welcome.latest_news') }}<br class="hidden sm:block" />
                        <em class="italic font-normal" :style="{ color: token.colorPrimary }">{{ t('welcome.updates_news') }}</em>
                    </a-typography-title>
                    <a-typography-paragraph class="text-slate-500 dark:text-slate-400 leading-relaxed text-sm md:text-base" v-html="t('welcome.news_desc')"></a-typography-paragraph>
                </div>

                <Btn
                    href="/news"
                    size="large"
                    shape="round"
                    gradient="primary"
                    :iconName="ArrowRightOutlined"
                    :text="t('view_all')"
                    class="w-full md:w-auto !px-8 !py-4"
                />
            </div>

            <!-- Cards Grid -->
            <div v-if="safePosts.length" class="grid grid-cols-1 lg:grid-cols-2 gap-8" data-aos="fade-up">
                <!-- Featured (first card) -->
                <div class="h-full">
                    <NewsCard
                        v-if="safePosts[0]"
                        :post="safePosts[0]"
                        :featured="true"
                    />
                </div>

                <!-- Side cards -->
                <div v-if="safePosts.length > 1" class="flex flex-col gap-6">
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
                class="py-24 border-2 border-dashed border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-white/5 flex flex-col items-center justify-center"
                :style="{ borderRadius: token.borderRadiusLG * 5 + 'px' }"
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
import Btn from '@/Pages/components/buttons/Btn.vue'

const { t } = useI18n()

const { useToken } = theme
const { token } = useToken()

const props = defineProps({
    posts: {
        type: Array,
        default: () => []
    }
})

const safePosts = computed(() => Array.isArray(props.posts) ? props.posts : [])
</script>

<style scoped>
/* Scoped styles migrated to Tailwind */
</style>







