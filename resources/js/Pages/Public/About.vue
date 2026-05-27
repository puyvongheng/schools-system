<template>
    <Head>
        <title>{{ t('about.page_title') }} | National Meanchey University</title>
        <meta name="description" :content="t('about.hero_desc')" />
        
        <meta name="keywords" content="NMU About, NMU, National Meanchey University History, University Vision, University Mission, NMU Faculties, អំពីសាកលវិទ្យាល័យជាតិមានជ័យ, ប្រវត្តិសាលាជាតិមានជ័យ, ទស្សនវិស័យជាតិមានជ័យ, មហាវិទ្យាល័យ NMU, សាកលវិទ្យាល័យខេត្តបន្ទាយមានជ័យ, គ្រឹះស្ថានឧត្តមសិក្សា عام, សាលាជាតិមានជ័យ" />

        <meta property="og:type" content="website" />
        <meta property="og:title" :content="t('about.page_title') + ' | National Meanchey University'" />
        <meta property="og:description" :content="t('about.hero_desc')" />
        <meta property="og:url" content="https://nmu.edu.kh/about" /> <meta property="og:image" content="https://nmu.edu.kh/images/about-preview.jpg" /> <component is="script" type="application/ld+json">
        {
          "@context": "https://schema.org",
          "@type": "EducationalOrganization",
          "name": "សាកលវិទ្យាល័យជាតិមានជ័យ",
          "alternateName": "National Meanchey University",
          "url": "https://nmu.edu.kh",
          "logo": "https://nmu.edu.kh/images/logo.png",
          "description": "គ្រឹះស្ថានឧត្តមសិក្សាសាធារណៈឈានមុខគេនៅខេត្តបន្ទាយមានជ័យ ដែលផ្តោតលើការបណ្តុះបណ្តាលប្រកបដោយគុណភាព និងគុណធម៌។",
          "foundingDate": "2007", 
          "address": {
            "@type": "PostalAddress",
            "addressLocality": "ក្រុងសិរីសោភ័ណ",
            "addressRegion": "ខេត្តបន្ទាយមានជ័យ",
            "addressCountry": "KH"
          }
        }
        </component>
    </Head>
    
    <Master>
        <div class="relative min-h-screen overflow-hidden bg-white dark:bg-antdark transition-colors duration-300">
            
            <!-- Ambient Background Effects -->
            <div class="absolute inset-0 pointer-events-none overflow-hidden z-0">
                <div class="absolute top-[30%] -right-48 w-[700px] h-[700px] rounded-full bg-[#2d9bd9]/10 blur-[120px] dark:bg-[#2d9bd9]/5"></div>
                <div class="absolute top-[60%] -left-36 w-[500px] h-[500px] rounded-full bg-[#253982]/5 blur-[120px] dark:bg-[#253982]/3"></div>
                <div class="absolute bottom-10 right-[10%] w-[400px] h-[400px] rounded-full bg-[#519B06]/5 blur-[120px] dark:bg-[#519B06]/3"></div>
                
                <div class="absolute inset-0 opacity-[0.03] dark:opacity-[0.06]" 
                    style="background-image: radial-gradient(#2d9bd9 1px, transparent 1px); background-size: 56px 56px;">
                </div>
            </div>

            <!-- HERO SECTION -->
            <section class="relative min-h-screen flex items-center overflow-hidden">
                <!-- Background Media -->
            

                <div class="relative z-10 w-full max-w-7xl mx-auto px-6 sm:px-10 py-24">
                    <div class="max-w-4xl">
                  
                        
                        <a-typography-title :level="1" class="!text-5xl sm:!text-7xl lg:!text-8xl !leading-[1.1] !mb-8">
                            <span v-html="t('about.hero_title')"></span>
                            <em class="italic bg-gradient-to-r from-[#2d9bd9] to-[#253982] bg-clip-text text-transparent not-italic">
                              <div class="p-3"> </div>
                                {{ t('about.hero_title_em') }}</em><br />
                            <a-typography-text class=" !text-3xl sm:!text-4xl lg:!text-5xl">{{ t('about.hero_title_sub') }}</a-typography-text>
                        </a-typography-title>
                        
                        <a-typography-paragraph class="text-lg sm:text-xl leading-relaxed max-w-2xl mb-10">
                            {{ t('about.hero_desc') }}
                        </a-typography-paragraph>
                        
                        <div class="flex flex-col sm:flex-row gap-4">
                            <Btn 
                                href="#about-story"
                                size="large"
                                :iconName="ArrowDownOutlined"
                                :text="t('about.learn_more')"
                                class="!px-8 !py-4"
                            />
                            <Btn 
                                href="/contact"
                                size="large"
                                ghost
                                :text="t('about.contact_us')"
                                class="!px-8 !py-4 !text-white !border-white/30 hover:!bg-white/20"
                            />
                        </div>
                    </div>
                </div>

                <!-- Scroll Indicator -->
                <div class="absolute bottom-10 left-1/2 -translate-x-1/2 z-20 hidden md:block">
                    <div class="w-7 h-11 border-2 border-white/30 flex justify-center p-1" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
                        <div class="w-1.5 h-1.5 bg-white animate-[scroll-bounce_1.6s_infinite]" :style="{ borderRadius: token.borderRadius + 'px' }"></div>
                    </div>
                </div>
            </section>

            <!-- STATS BAR -->
            <div class="relative z-20 max-w-7xl mx-auto px-6 sm:px-10 -mt-14">
                <div class="grid grid-cols-2 md:grid-cols-4 border backdrop-blur-xl shadow-2xl overflow-hidden bg-white/90 dark:bg-antdark/90 dark:border-slate-800" :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }">
                    <div v-for="(stat, i) in stats" :key="i" 
                        class="p-8 text-center transition-colors hover:bg-slate-50 dark:hover:bg-white/5 border-r last:border-r-0 dark:border-slate-800"
                        :class="{'md:border-r': i < 3, 'border-b md:border-b-0': i < 2}">
                        <div class="text-2xl mb-2 flex justify-center" :style="{ color: stat.color }">
                            <component :is="stat.icon" />
                        </div>
                        <div class="text-3xl mb-1" :style="{ color: token.colorPrimary }">
                            {{ stat.num }}
                        </div>
                        <a-typography-text class="!text-[11px] !text-slate-500 dark:!text-slate-400">
                            {{ stat.label }}
                        </a-typography-text>
                    </div>
                </div>
            </div>

            <!-- STORY SECTION -->
            <section id="about-story" class="py-24 relative z-10">
                <div class="max-w-7xl mx-auto px-6 sm:px-10">
                    <div class="grid lg:grid-cols-2 gap-20 items-center">
                        
                        <!-- Visual Stack -->
                        <div class="relative">
                            <div class="overflow-hidden border dark:border-slate-800 shadow-2xl relative z-10 group" :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }">
                                <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQEan2MdKi7N57D2ZeaZ7Y3iUauNq99Tdopcw&s" alt="Story" class="w-full transition-transform duration-700 group-hover:scale-110" />
                                <div class="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent"></div>
                            </div>
                            
                            <!-- Year Badge -->
                            <div class="absolute -bottom-8 -right-6 p-6 text-center text-white shadow-2xl z-20"
                                :style="{ background: token.colorPrimary, borderRadius: token.borderRadiusLG * 3 + 'px' }">
                                <div class="text-3xl leading-none">2007</div>
                                <a-typography-text class="!text-[10px] !text-white !opacity-90 mt-1">{{ t('about.est_year_label') }}</a-typography-text>
                            </div>

                            <!-- Decorative elements -->
                            <div class="absolute -bottom-10 -left-10 w-48 h-48 bg-primary/10 -z-0" :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }"></div>
                            <div class="absolute -top-6 -left-6 w-32 h-32 opacity-20 dark:opacity-40" 
                                style="background-image: radial-gradient(circle, #2d9bd9 1.5px, transparent 1.5px); background-size: 16px 16px;">
                            </div>
                        </div>

                        <!-- Text Block -->
                        <div>
                            <div class="flex items-center gap-3 mb-4">
                                <span class="w-10 h-0.5" :style="{ background: token.colorPrimary, borderRadius: token.borderRadius + 'px' }"></span>
                                <a-typography-text class="!text-xs" :style="{ color: token.colorPrimary }">
                                    {{ t('about.story_eyebrow') }}
                                </a-typography-text>
                            </div>
                            <a-typography-title :level="2" class="!text-4xl sm:!text-5xl !leading-tight !mb-8 dark:!text-white">
                                {{ t('about.story_title') }} 
                                <em class="italic font-normal" :style="{ color: token.colorPrimary }">{{ t('about.story_title_em') }}</em>
                            </a-typography-title>

                            <div class="space-y-6 mb-12">
                                <a-typography-paragraph class="text-lg leading-relaxed text-slate-600 dark:text-slate-400">
                                    {{ t('about.story_p1') }}
                                </a-typography-paragraph>
                                <a-typography-paragraph class="text-lg leading-relaxed text-slate-600 dark:text-slate-400">
                                    {{ t('about.story_p2') }}
                                </a-typography-paragraph>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div v-for="v in values" :key="v.label"
                                    class="flex items-center gap-4 p-4 border transition-all hover:-translate-y-1 hover:shadow-lg bg-white dark:bg-antdark dark:border-slate-800" :style="{ borderRadius: token.borderRadiusLG * 2 + 'px' }">
                                    <div class="w-10 h-10 flex items-center justify-center text-xl"
                                        :style="{ background: v.color + '15', color: v.color, borderRadius: token.borderRadiusLG + 'px' }">
                                        <component :is="v.icon" />
                                    </div>
                                    <a-typography-text class="!text-slate-900 dark:!text-slate-100">{{ v.label }}</a-typography-text>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- MISSION / VISION -->
            <section class="py-24 bg-slate-50/50 dark:bg-white/5">
                <div class="max-w-7xl mx-auto px-6 sm:px-10">
                    <div class="text-center max-w-3xl mx-auto mb-16">
                        <div class="flex items-center justify-center gap-3 mb-4">
                            <span class="w-10 h-0.5" :style="{ background: token.colorPrimary, borderRadius: token.borderRadius + 'px' }"></span>
                            <a-typography-text class="!text-xs" :style="{ color: token.colorPrimary }">
                                {{ t('about.mv_eyebrow') }}
                            </a-typography-text>
                            <span class="w-10 h-0.5" :style="{ background: token.colorPrimary, borderRadius: token.borderRadius + 'px' }"></span>
                        </div>
                        <a-typography-title :level="2" class="!text-4xl sm:!text-5xl dark:!text-white !mb-6">
                            {{ t('about.mv_title') }} <em class="italic font-normal" :style="{ color: token.colorPrimary }">{{ t('about.mv_title_em') }}</em>
                        </a-typography-title>
                    </div>

                    <div class="grid lg:grid-cols-[1fr,auto,1fr] items-start gap-10">
                        <!-- Vision -->
                        <div class="group p-10 bg-white dark:bg-antdark border dark:border-slate-800 shadow-xl transition-all hover:-translate-y-2 hover:shadow-2xl relative overflow-hidden" :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }">
                            <div class="absolute top-0 left-0 w-full h-1" :style="{ background: token.colorPrimary }"></div>
                            <div class="w-16 h-16 flex items-center justify-center text-3xl mb-8 group-hover:scale-110 transition-transform" 
                                :style="{ background: token.colorPrimary + '15', color: token.colorPrimary, borderRadius: token.borderRadiusLG + 'px' }">
                                <EyeOutlined />
                            </div>
                            <a-typography-title :level="3" class="!text-2xl !mb-4 dark:!text-white">{{ t('about.vision_title') }}</a-typography-title>
                            <a-typography-paragraph class="text-slate-600 dark:text-slate-400 leading-relaxed mb-8">{{ t('about.vision_desc') }}</a-typography-paragraph>
                            <ul class="space-y-4">
                                <li v-for="pt in visionPoints" :key="pt" class="flex items-center gap-3 text-sm text-slate-700 dark:text-slate-300">
                                    <span class="w-2 h-2 flex-shrink-0" :style="{ background: token.colorPrimary, borderRadius: token.borderRadius + 'px' }"></span>
                                    <a-typography-text class="!text-slate-700 dark:!text-slate-300">{{ pt }}</a-typography-text>
                                </li>
                            </ul>
                        </div>

                        <!-- Divider -->
                        <div class="hidden lg:flex flex-col items-center justify-center h-full pt-20">
                            <div class="w-12 h-12 flex items-center justify-center shadow-lg relative z-10 text-white"
                                :style="{ background: token.colorPrimary, boxShadow: `0 0 0 12px ${token.colorPrimary}20`, borderRadius: token.borderRadius + 'px' }">
                                <StarOutlined class="text-xl" />
                            </div>
                            <div class="w-0.5 grow bg-slate-200 dark:bg-slate-800 mt-4"></div>
                        </div>

                        <!-- Mission -->
                        <div class="group p-10 bg-white dark:bg-antdark border dark:border-slate-800 shadow-xl transition-all hover:-translate-y-2 hover:shadow-2xl relative overflow-hidden" :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }">
                            <div class="absolute top-0 left-0 w-full h-1 bg-[#253982]"></div>
                            <div class="w-16 h-16 flex items-center justify-center text-3xl mb-8 group-hover:scale-110 transition-transform bg-purple-100 text-[#253982] dark:bg-purple-900/20" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
                                <AimOutlined />
                            </div>
                            <a-typography-title :level="3" class="!text-2xl !mb-4 dark:!text-white">{{ t('about.mission_title') }}</a-typography-title>
                            <a-typography-paragraph class="text-slate-600 dark:text-slate-400 leading-relaxed mb-8">{{ t('about.mission_desc') }}</a-typography-paragraph>
                            <ul class="space-y-4">
                                <li v-for="pt in missionPoints" :key="pt" class="flex items-center gap-3 text-sm text-slate-700 dark:text-slate-300">
                                    <span class="w-2 h-2 flex-shrink-0 bg-[#253982]" :style="{ borderRadius: token.borderRadius + 'px' }"></span>
                                    <a-typography-text class="!text-slate-700 dark:!text-slate-300">{{ pt }}</a-typography-text>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </section>

            <!-- FACULTIES -->
            <section class="py-24">
                <div class="max-w-7xl mx-auto px-6 sm:px-10">
                    <div class="text-center max-w-3xl mx-auto mb-16">
                        <div class="flex items-center justify-center gap-3 mb-4">
                            <span class="w-10 h-0.5" :style="{ background: token.colorPrimary, borderRadius: token.borderRadius + 'px' }"></span>
                            <a-typography-text class="!text-xs" :style="{ color: token.colorPrimary }">
                                {{ t('about.fac_eyebrow') }}
                            </a-typography-text>
                            <span class="w-10 h-0.5" :style="{ background: token.colorPrimary, borderRadius: token.borderRadius + 'px' }"></span>
                        </div>
                        <a-typography-title :level="2" class="!text-4xl sm:!text-5xl dark:!text-white">
                            {{ t('about.fac_title') }} <em class="italic font-normal" :style="{ color: token.colorPrimary }">{{ t('about.fac_title_em') }}</em>
                        </a-typography-title>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6">
                        <div v-for="(fac, i) in faculties" :key="i"
                            class="group p-8 border bg-white dark:bg-antdark dark:border-slate-800 text-center transition-all hover:-translate-y-2 hover:shadow-2xl hover:border-transparent relative overflow-hidden"
                            :style="{ animationDelay: `${i * 100}ms`, borderRadius: token.borderRadiusLG * 3 + 'px' }">
                            <div class="absolute top-0 left-0 w-full h-1" :style="{ background: fac.color }"></div>
                            <div class="w-16 h-16 mx-auto flex items-center justify-center text-3xl mb-6 transition-transform group-hover:scale-110 group-hover:-rotate-6"
                                :style="{ background: fac.color + '15', color: fac.color, borderRadius: token.borderRadiusLG + 'px' }">
                                <component :is="fac.icon" />
                            </div>
                            <a-typography-title :level="4" class="!text-[15px] !leading-snug !mb-3 dark:!text-white">{{ fac.name }}</a-typography-title>
                            <a-typography-text class="!text-xs" :style="{ color: fac.color }">
                                {{ fac.majors }} {{ t('about.fac_majors') }}
                            </a-typography-text>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ACCREDITATION STRIP -->
            <section class="py-20 bg-gradient-to-br from-blue-50 to-purple-50 dark:from-blue-900/10 dark:to-purple-900/10">
                <div class="max-w-7xl mx-auto px-6 sm:px-10">
                    <div class="grid lg:grid-cols-2 gap-16 items-center">
                        <div>
                            <a-typography-title :level="2" class="!text-4xl !mb-6 dark:!text-white">
                                <span v-html="t('about.acc_title')"></span>
                                <em class="italic font-normal ml-2" :style="{ color: token.colorPrimary }">{{ t('about.acc_title_em') }}</em>
                            </a-typography-title>
                            <a-typography-paragraph class="text-lg leading-relaxed text-slate-600 dark:text-slate-400">
                                {{ t('about.acc_desc') }}
                            </a-typography-paragraph>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div v-for="b in badges" :key="b.text"
                                class="flex items-center gap-4 p-5 bg-white/70 dark:bg-antdark/70 backdrop-blur-md border border-white dark:border-slate-800 transition-transform hover:-translate-y-1" :style="{ borderRadius: token.borderRadiusLG * 2 + 'px' }">
                                <div class="w-12 h-12 flex items-center justify-center text-2xl shrink-0"
                                    :style="{ background: b.color + '15', color: b.color, borderRadius: token.borderRadiusLG + 'px' }">
                                    <component :is="b.icon" />
                                </div>
                                <a-typography-text class="!text-xs dark:!text-slate-100">{{ b.text }}</a-typography-text>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

        </div>
        <Footer />
    </Master>
</template>

<script setup>
import { Head } from '@inertiajs/vue3'
import Master from '@/Layouts/Public/Master.vue'
import Footer from '@/Layouts/Partials/Footer.vue'
import {
    ThunderboltOutlined, BulbOutlined, GlobalOutlined,
    EyeOutlined, AimOutlined, ArrowDownOutlined,
    StarOutlined, BookOutlined, TeamOutlined,
    SafetyCertificateOutlined, ExperimentOutlined,
    LaptopOutlined, BankOutlined, TrophyOutlined,
    CheckCircleOutlined, HeartOutlined
} from '@ant-design/icons-vue'
import Btn from '@/Pages/components/buttons/Btn.vue'
import { theme } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

const { useToken } = theme
const { token }    = useToken()
const { t } = useI18n()

// ── Stats ────────────────────────────────────
const stats = computed(() => [
    { icon: BankOutlined,   color: '#2d9bd9', num: '២០០៧', label: t('about.stat_est')    },
    { icon: TeamOutlined,   color: '#16a34a', num: '៥០០០+', label: t('about.stat_students')   },
    { icon: BookOutlined,   color: '#d97706', num: '៥',     label: t('about.stat_faculties')  },
    { icon: TrophyOutlined, color: '#7c3aed', num: '២០+',   label: t('about.stat_majors')   },
])

// ── Values ───────────────────────────────────
const values = computed(() => [
    { icon: ThunderboltOutlined, color: '#2d9bd9', bg: '#eff6ff', label: t('about.val_quality')        },
    { icon: BulbOutlined,        color: '#d97706', bg: '#fffbeb', label: t('about.val_innovation')  },
    { icon: GlobalOutlined,      color: '#16a34a', bg: '#f0fdf4', label: t('about.val_ethics')    },
    { icon: HeartOutlined,       color: '#dc2626', bg: '#fef2f2', label: t('about.val_care') },
])

// ── Vision / Mission points ──────────────────
const visionPoints = computed(() => [
    t('about.v_pt1'),
    t('about.v_pt2'),
    t('about.v_pt3'),
])
const missionPoints = computed(() => [
    t('about.m_pt1'),
    t('about.m_pt2'),
    t('about.m_pt3'),
])

// ── Faculties ────────────────────────────────
const faculties = computed(() => [
    { icon: BookOutlined,           color: '#2d9bd9', bg: '#eff6ff', name: t('about.fac_1'),        majors: 4 },
    { icon: LaptopOutlined,         color: '#0891b2', bg: '#ecfeff', name: t('about.fac_2'),          majors: 5 },
    { icon: ExperimentOutlined,     color: '#7c3aed', bg: '#f5f3ff', name: t('about.fac_3'),      majors: 4 },
    { icon: GlobalOutlined,         color: '#16a34a', bg: '#f0fdf4', name: t('about.fac_4'),        majors: 4 },
    { icon: BankOutlined,           color: '#d97706', bg: '#fffbeb', name: t('about.fac_5'), majors: 5 },
])

// ── Accreditation badges ─────────────────────
const badges = computed(() => [
    { icon: SafetyCertificateOutlined, color: '#2d9bd9', text: t('about.badge_1')     },
    { icon: CheckCircleOutlined,       color: '#16a34a', text: t('about.badge_2')      },
    { icon: TrophyOutlined,            color: '#d97706', text: t('about.badge_3')    },
    { icon: StarOutlined,              color: '#7c3aed', text: t('about.badge_4') },
])
</script>

<style scoped>
@keyframes hero-zoom {
    from { transform: scale(1.05); }
    to   { transform: scale(1.15); }
}
@keyframes scroll-bounce {
    0%, 100% { transform: translateY(0); opacity: 1; }
    50%      { transform: translateY(20px); opacity: 0.3; }
}
</style>







