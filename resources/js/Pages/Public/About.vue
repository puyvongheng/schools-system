<template>
    <Head>
        <title>{{ t('about.page_title') }}</title>
        <meta name="description" :content="t('about.hero_desc')" />
        <meta name="keywords" content="NMU About, National Meanchey University History, University Vision, University Mission, NMU Faculties" />
    </Head>
    <Master>
        <div class="relative min-h-screen font-['Kantumruy_Pro'] overflow-hidden bg-white dark:bg-antdark transition-colors duration-300">
            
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
                <div class="absolute inset-0 z-0">
                    <img
                        src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQEan2MdKi7N57D2ZeaZ7Y3iUauNq99Tdopcw&s"
                        alt="Campus"
                        class="w-full h-full object-cover scale-105 animate-[hero-zoom_20s_infinite_alternate]"
                    />
                    <div class="absolute inset-0 bg-gradient-to-tr from-slate-950 via-slate-900/80 to-slate-900/40"></div>
                </div>

                <div class="relative z-10 w-full max-w-7xl mx-auto px-6 sm:px-10 py-24">
                    <div class="max-w-4xl">
                        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-white/90 text-xs font-bold uppercase tracking-widest mb-8">
                            <span class="w-2 h-2 rounded-full bg-[#2d9bd9] animate-pulse"></span>
                            {{ t('about.hero_badge') }}
                        </div>
                        
                        <h1 class="font-['Playfair_Display'] text-5xl sm:text-7xl lg:text-8xl font-extrabold leading-[1.1] text-white mb-8">
                            <span v-html="t('about.hero_title')"></span>
                            <em class="italic bg-gradient-to-r from-[#2d9bd9] to-[#253982] bg-clip-text text-transparent not-italic">{{ t('about.hero_title_em') }}</em><br />
                            <span class="text-white/70">{{ t('about.hero_title_sub') }}</span>
                        </h1>
                        
                        <p class="text-lg sm:text-xl text-white/75 leading-relaxed max-w-2xl mb-10">
                            {{ t('about.hero_desc') }}
                        </p>
                        
                        <div class="flex flex-col sm:flex-row gap-4">
                            <Btn 
                                href="#about-story"
                                size="large"
                                shape="round"
                                gradient="primary"
                                :iconName="ArrowDownOutlined"
                                :text="t('about.learn_more')"
                                class="!px-8 !py-4"
                            />
                            <Btn 
                                href="/contact"
                                size="large"
                                shape="round"
                                ghost
                                :text="t('about.contact_us')"
                                class="!px-8 !py-4 !text-white !border-white/30 hover:!bg-white/20"
                            />
                        </div>
                    </div>
                </div>

                <!-- Scroll Indicator -->
                <div class="absolute bottom-10 left-1/2 -translate-x-1/2 z-20 hidden md:block">
                    <div class="w-7 h-11 rounded-full border-2 border-white/30 flex justify-center p-1">
                        <div class="w-1.5 h-1.5 rounded-full bg-white animate-[scroll-bounce_1.6s_infinite]"></div>
                    </div>
                </div>
            </section>

            <!-- STATS BAR -->
            <div class="relative z-20 max-w-7xl mx-auto px-6 sm:px-10 -mt-14">
                <div class="grid grid-cols-2 md:grid-cols-4 rounded-[2rem] border backdrop-blur-xl shadow-2xl overflow-hidden bg-white/90 dark:bg-antdark/90 dark:border-slate-800">
                    <div v-for="(stat, i) in stats" :key="i" 
                        class="p-8 text-center transition-colors hover:bg-slate-50 dark:hover:bg-white/5 border-r last:border-r-0 dark:border-slate-800"
                        :class="{'md:border-r': i < 3, 'border-b md:border-b-0': i < 2}">
                        <div class="text-2xl mb-2 flex justify-center" :style="{ color: stat.color }">
                            <component :is="stat.icon" />
                        </div>
                        <div class="text-3xl font-black mb-1" :style="{ color: token.colorPrimary }">
                            {{ stat.num }}
                        </div>
                        <div class="text-[11px] font-bold uppercase tracking-widest text-slate-500 dark:text-slate-400">
                            {{ stat.label }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- STORY SECTION -->
            <section id="about-story" class="py-24 relative z-10">
                <div class="max-w-7xl mx-auto px-6 sm:px-10">
                    <div class="grid lg:grid-cols-2 gap-20 items-center">
                        
                        <!-- Visual Stack -->
                        <div class="relative">
                            <div class="rounded-3xl overflow-hidden border dark:border-slate-800 shadow-2xl relative z-10 group">
                                <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQEan2MdKi7N57D2ZeaZ7Y3iUauNq99Tdopcw&s" alt="Story" class="w-full transition-transform duration-700 group-hover:scale-110" />
                                <div class="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent"></div>
                            </div>
                            
                            <!-- Year Badge -->
                            <div class="absolute -bottom-8 -right-6 p-6 rounded-3xl text-center text-white shadow-2xl z-20"
                                :style="{ background: token.colorPrimary }">
                                <div class="text-3xl font-black leading-none">2007</div>
                                <div class="text-[10px] font-bold uppercase tracking-widest mt-1 opacity-90">{{ t('about.est_year_label') }}</div>
                            </div>

                            <!-- Decorative elements -->
                            <div class="absolute -bottom-10 -left-10 w-48 h-48 rounded-3xl bg-primary/10 -z-0"></div>
                            <div class="absolute -top-6 -left-6 w-32 h-32 opacity-20 dark:opacity-40" 
                                style="background-image: radial-gradient(circle, #2d9bd9 1.5px, transparent 1.5px); background-size: 16px 16px;">
                            </div>
                        </div>

                        <!-- Text Block -->
                        <div>
                            <div class="flex items-center gap-3 mb-4">
                                <span class="w-10 h-0.5 rounded-full" :style="{ background: token.colorPrimary }"></span>
                                <span class="text-xs font-black uppercase tracking-[0.2em]" :style="{ color: token.colorPrimary }">
                                    {{ t('about.story_eyebrow') }}
                                </span>
                            </div>
                            <h2 class="font-['Playfair_Display'] text-4xl sm:text-5xl font-extrabold leading-tight mb-8 dark:text-white">
                                {{ t('about.story_title') }} 
                                <em class="italic font-normal" :style="{ color: token.colorPrimary }">{{ t('about.story_title_em') }}</em>
                            </h2>

                            <div class="space-y-6 mb-12">
                                <p class="text-lg leading-relaxed text-slate-600 dark:text-slate-400">
                                    {{ t('about.story_p1') }}
                                </p>
                                <p class="text-lg leading-relaxed text-slate-600 dark:text-slate-400">
                                    {{ t('about.story_p2') }}
                                </p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div v-for="v in values" :key="v.label"
                                    class="flex items-center gap-4 p-4 rounded-2xl border transition-all hover:-translate-y-1 hover:shadow-lg bg-white dark:bg-antdark dark:border-slate-800">
                                    <div class="w-10 h-10 rounded-xl flex items-center justify-center text-xl"
                                        :style="{ background: v.color + '15', color: v.color }">
                                        <component :is="v.icon" />
                                    </div>
                                    <span class="font-bold text-slate-900 dark:text-slate-100">{{ v.label }}</span>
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
                            <span class="w-10 h-0.5 rounded-full" :style="{ background: token.colorPrimary }"></span>
                            <span class="text-xs font-black uppercase tracking-[0.2em]" :style="{ color: token.colorPrimary }">
                                {{ t('about.mv_eyebrow') }}
                            </span>
                            <span class="w-10 h-0.5 rounded-full" :style="{ background: token.colorPrimary }"></span>
                        </div>
                        <h2 class="font-['Playfair_Display'] text-4xl sm:text-5xl font-extrabold dark:text-white mb-6">
                            {{ t('about.mv_title') }} <em class="italic font-normal" :style="{ color: token.colorPrimary }">{{ t('about.mv_title_em') }}</em>
                        </h2>
                    </div>

                    <div class="grid lg:grid-cols-[1fr,auto,1fr] items-start gap-10">
                        <!-- Vision -->
                        <div class="group p-10 rounded-[2.5rem] bg-white dark:bg-antdark border dark:border-slate-800 shadow-xl transition-all hover:-translate-y-2 hover:shadow-2xl relative overflow-hidden">
                            <div class="absolute top-0 left-0 w-full h-1" :style="{ background: token.colorPrimary }"></div>
                            <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-3xl mb-8 group-hover:scale-110 transition-transform" 
                                :style="{ background: token.colorPrimary + '15', color: token.colorPrimary }">
                                <EyeOutlined />
                            </div>
                            <h3 class="text-2xl font-black mb-4 dark:text-white">{{ t('about.vision_title') }}</h3>
                            <p class="text-slate-600 dark:text-slate-400 leading-relaxed mb-8">{{ t('about.vision_desc') }}</p>
                            <ul class="space-y-4">
                                <li v-for="pt in visionPoints" :key="pt" class="flex items-center gap-3 text-sm font-bold text-slate-700 dark:text-slate-300">
                                    <span class="w-2 h-2 rounded-full flex-shrink-0" :style="{ background: token.colorPrimary }"></span>
                                    {{ pt }}
                                </li>
                            </ul>
                        </div>

                        <!-- Divider -->
                        <div class="hidden lg:flex flex-col items-center justify-center h-full pt-20">
                            <div class="w-12 h-12 rounded-full flex items-center justify-center shadow-lg relative z-10 text-white"
                                :style="{ background: token.colorPrimary, boxShadow: `0 0 0 12px ${token.colorPrimary}20` }">
                                <StarOutlined class="text-xl" />
                            </div>
                            <div class="w-0.5 grow bg-slate-200 dark:bg-slate-800 mt-4"></div>
                        </div>

                        <!-- Mission -->
                        <div class="group p-10 rounded-[2.5rem] bg-white dark:bg-antdark border dark:border-slate-800 shadow-xl transition-all hover:-translate-y-2 hover:shadow-2xl relative overflow-hidden">
                            <div class="absolute top-0 left-0 w-full h-1 bg-[#253982]"></div>
                            <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-3xl mb-8 group-hover:scale-110 transition-transform bg-purple-100 text-[#253982] dark:bg-purple-900/20">
                                <AimOutlined />
                            </div>
                            <h3 class="text-2xl font-black mb-4 dark:text-white">{{ t('about.mission_title') }}</h3>
                            <p class="text-slate-600 dark:text-slate-400 leading-relaxed mb-8">{{ t('about.mission_desc') }}</p>
                            <ul class="space-y-4">
                                <li v-for="pt in missionPoints" :key="pt" class="flex items-center gap-3 text-sm font-bold text-slate-700 dark:text-slate-300">
                                    <span class="w-2 h-2 rounded-full flex-shrink-0 bg-[#253982]"></span>
                                    {{ pt }}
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
                            <span class="w-10 h-0.5 rounded-full" :style="{ background: token.colorPrimary }"></span>
                            <span class="text-xs font-black uppercase tracking-[0.2em]" :style="{ color: token.colorPrimary }">
                                {{ t('about.fac_eyebrow') }}
                            </span>
                            <span class="w-10 h-0.5 rounded-full" :style="{ background: token.colorPrimary }"></span>
                        </div>
                        <h2 class="font-['Playfair_Display'] text-4xl sm:text-5xl font-extrabold dark:text-white">
                            {{ t('about.fac_title') }} <em class="italic font-normal" :style="{ color: token.colorPrimary }">{{ t('about.fac_title_em') }}</em>
                        </h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6">
                        <div v-for="(fac, i) in faculties" :key="i"
                            class="group p-8 rounded-3xl border bg-white dark:bg-antdark dark:border-slate-800 text-center transition-all hover:-translate-y-2 hover:shadow-2xl hover:border-transparent relative overflow-hidden"
                            :style="{ animationDelay: `${i * 100}ms` }">
                            <div class="absolute top-0 left-0 w-full h-1" :style="{ background: fac.color }"></div>
                            <div class="w-16 h-16 rounded-2xl mx-auto flex items-center justify-center text-3xl mb-6 transition-transform group-hover:scale-110 group-hover:-rotate-6"
                                :style="{ background: fac.color + '15', color: fac.color }">
                                <component :is="fac.icon" />
                            </div>
                            <h4 class="font-black text-[15px] leading-snug mb-3 dark:text-white">{{ fac.name }}</h4>
                            <div class="text-xs font-bold uppercase tracking-widest" :style="{ color: fac.color }">
                                {{ fac.majors }} {{ t('about.fac_majors') }}
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ACCREDITATION STRIP -->
            <section class="py-20 bg-gradient-to-br from-blue-50 to-purple-50 dark:from-blue-900/10 dark:to-purple-900/10">
                <div class="max-w-7xl mx-auto px-6 sm:px-10">
                    <div class="grid lg:grid-cols-2 gap-16 items-center">
                        <div>
                            <h2 class="font-['Playfair_Display'] text-4xl font-extrabold mb-6 dark:text-white">
                                <span v-html="t('about.acc_title')"></span>
                                <em class="italic font-normal ml-2" :style="{ color: token.colorPrimary }">{{ t('about.acc_title_em') }}</em>
                            </h2>
                            <p class="text-lg leading-relaxed text-slate-600 dark:text-slate-400">
                                {{ t('about.acc_desc') }}
                            </p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div v-for="b in badges" :key="b.text"
                                class="flex items-center gap-4 p-5 rounded-2xl bg-white/70 dark:bg-antdark/70 backdrop-blur-md border border-white dark:border-slate-800 transition-transform hover:-translate-y-1">
                                <div class="w-12 h-12 rounded-xl flex items-center justify-center text-2xl shrink-0"
                                    :style="{ background: b.color + '15', color: b.color }">
                                    <component :is="b.icon" />
                                </div>
                                <span class="text-xs font-bold uppercase tracking-wide dark:text-slate-100">{{ b.text }}</span>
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







