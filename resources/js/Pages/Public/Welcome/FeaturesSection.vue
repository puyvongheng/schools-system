<template>
    <div class="max-w-7xl mx-auto px-6 py-24 relative z-10">
        <!-- Section Header -->
        <div class="flex flex-col items-center text-center mb-16" data-aos="fade-up">
            <a-typography-text class="!text-sm !mb-4 block" :style="{ color: token.colorPrimary }">
                {{ t('welcome.discover_potential') }}
            </a-typography-text>
            <a-typography-title :level="2" class="!text-3xl md:!text-5xl dark:!text-white !mb-6">
                {{ t('welcome.why_choose_nmu') }}
            </a-typography-title>
            <div class="w-16 h-1.5" :style="{ background: token.colorPrimary, borderRadius: token.borderRadius + 'px' }"></div>
        </div>

        <!-- Features Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
            <div v-for="(feat, idx) in features" :key="idx" 
                class="group bg-white dark:bg-antdark p-10 border dark:border-slate-800 shadow-xl transition-all duration-300 hover:-translate-y-2 hover:shadow-2xl hover:border-[#2d9bd9]/30 overflow-hidden relative"
                :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }"
                data-aos="fade-up" :data-aos-delay="idx * 100">
                
                <!-- Top Accent Line -->
                <div class="absolute top-0 left-0 right-0 h-1 transition-transform duration-500 scale-x-0 group-hover:scale-x-100" 
                    :style="{ background: feat.color }"></div>
                
                <!-- Icon Box -->
                <div class="w-16 h-16 flex items-center justify-center text-3xl mb-8 transition-transform group-hover:scale-110 group-hover:-rotate-6" 
                    :style="{ background: `${feat.color}15`, color: feat.color, borderRadius: token.borderRadiusLG + 'px' }">
                    <component :is="feat.icon" />
                </div>

                <!-- Text Content -->
                <a-typography-title :level="3" class="!text-2xl !text-slate-900 dark:!text-white !mb-4 group-hover:!text-primary transition-colors">
                    {{ feat.title }}
                </a-typography-title>
                
                <a-typography-paragraph class="text-slate-600 dark:text-slate-400 leading-relaxed mb-8 flex-grow">
                    {{ feat.desc }}
                </a-typography-paragraph>

                <!-- Action Footer -->
                <div class="mt-auto">
                    <Btn 
                        type="link"
                        :color="feat.color"
                        :iconName="ArrowRightOutlined"
                        text="ស្វែងយល់បន្ថែម"
                        class="!p-0 !h-auto !text-xs"
                    />
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { 
    BookOutlined, 
    BulbOutlined, 
    TeamOutlined, 
    LaptopOutlined, 
    RocketOutlined, 
    RiseOutlined,
    ArrowRightOutlined
} from '@ant-design/icons-vue'
import Btn from '@/Pages/components/buttons/Btn.vue'
import { theme } from 'ant-design-vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

const { useToken } = theme
const { token } = useToken()
const { t } = useI18n()

const features = computed(() => [
    {
        title: t('welcome.programs_title'),
        desc: t('welcome.programs_desc'),
        icon: BookOutlined,
        color: '#2d9bd9'
    },
    {
        title: t('welcome.research_title'),
        desc: t('welcome.research_desc'),
        icon: BulbOutlined,
        color: '#F3CC57'
    },
    {
        title: t('welcome.student_life_title'),
        desc: t('welcome.student_life_desc'),
        icon: TeamOutlined,
        color: '#253982'
    },
    {
        title: t('welcome.digital_tech_title'),
        desc: t('welcome.digital_tech_desc'),
        icon: LaptopOutlined,
        color: '#519B06'
    },
    {
        title: t('welcome.scholarships_title'),
        desc: t('welcome.scholarships_desc'),
        icon: RocketOutlined,
        color: '#F90019'
    },
    {
        title: t('welcome.career_title'),
        desc: t('welcome.career_desc'),
        icon: RiseOutlined,
        color: '#253982'
    }
])
</script>

<style scoped>
/* Scoped styles migrated to Tailwind */
</style>







