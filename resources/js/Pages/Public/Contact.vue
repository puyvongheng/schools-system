<template>
<Head>
        <title>ទំនាក់ទំនងយើង | សាកលវិទ្យាល័យជាតិមានជ័យ (NMU)</title>
        <meta name="description" content="ព័ត៌មានទំនាក់ទំនងផ្លូវការរបស់សាកលវិទ្យាល័យជាតិមានជ័យ (NMU)។ ស្វែងរកអាសយដ្ឋាន លេខទូរស័ព្ទ អ៊ីមែល ម៉ោងធ្វើការ និងទីតាំងនៅលើផែនទី Google Maps នៅទីនេះ។" />
        <meta name="keywords" content="NMU Contact, ទំនាក់ទំនងជាតិមានជ័យ, អាសយដ្ឋាន NMU, លេខទូរស័ព្ទ NMU, សាកលវិទ្យាល័យជាតិមានជ័យ ទីតាំង, សាកលវិទ្យាល័យខេត្តបន្ទាយមានជ័យ, ទាក់ទង NMU, National Meanchey University Contact, NMU Map, សាលាជាតិមានជ័យ" />

        <meta property="og:type" content="website" />
        <meta property="og:title" content="ទំនាក់ទំនងយើង | សាកលវិទ្យាល័យជាតិមានជ័យ (NMU)" />
        <meta property="og:description" content="ព័ត៌មានទំនាក់ទំនងផ្លូវការរបស់សាកលវិទ្យាល័យជាតិមានជ័យ (NMU)។ ស្វែងរកអាសយដ្ឋាន លេខទូរស័ព្ទ អ៊ីមែល និងម៉ោងធ្វើការ។" />
        <meta property="og:url" content="https://nmu.edu.kh/contact" /> <meta property="og:image" content="https://nmu.edu.kh/images/contact-preview.jpg" /> <component is="script" type="application/ld+json">
        {
          "@context": "https://schema.org",
          "@type": "EducationalOrganization",
          "name": "សាកលវិទ្យាល័យជាតិមានជ័យ",
          "alternateName": "National Meanchey University",
          "url": "https://nmu.edu.kh",
          "logo": "https://nmu.edu.kh/images/logo.png",
          "contactPoint": {
            "@type": "ContactPoint",
            "telephone": "+855-XXXX-XXXX", 
            "contactType": "customer service",
            "email": "info@nmu.edu.kh",
            "availableLanguage": ["Khmer", "English"]
          },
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
            
            <!-- Ambient Grid -->
            <div class="absolute inset-0 z-0 pointer-events-none opacity-[0.035] dark:opacity-[0.06]" 
                style="background-image: linear-gradient(#2d9bd9 1px, transparent 1px), linear-gradient(90deg, #2d9bd9 1px, transparent 1px); background-size: 52px 52px;">
            </div>

            <!-- HERO HEADER -->
            <section class="relative z-10 pt-32 pb-24 text-center">
                <div class="max-w-3xl mx-auto px-6">
               
                    <a-typography-title :level="1" class="!text-5xl sm:!text-7xl !leading-tight !mb-6 dark:!text-white">
                        {{ t('contact.hero_title') }}
                        <em class="italic bg-gradient-to-r from-[#2d9bd9] to-[#253982] bg-clip-text text-transparent not-italic ml-2">{{ t('contact.hero_title_em') }}</em>
                    </a-typography-title>
                    <a-typography-paragraph class="text-lg sm:text-xl text-slate-500 dark:text-slate-400 leading-relaxed mb-10">
                        {{ t('contact.hero_sub_1') }}<br class="hidden sm:block" />
                        {{ t('contact.hero_sub_2') }}
                    </a-typography-paragraph>

                    <!-- Quick stat pills -->
                    <div class="flex justify-center flex-wrap gap-3">
                        <div v-for="(pill, pi) in [
                            { icon: ClockCircleOutlined, text: t('contact.pill_1'), color: token.colorPrimary },
                            { icon: CheckCircleOutlined, text: t('contact.pill_2'), color: '#16a34a' },
                            { icon: TeamOutlined, text: t('contact.pill_3'), color: '#d97706' }
                        ]" :key="pi"
                            class="flex items-center gap-2 px-5 py-2.5 bg-slate-100 dark:bg-white/5 backdrop-blur-md border border-transparent dark:border-white/5 text-sm transition-all hover:scale-105" :style="{ borderRadius: token.borderRadiusLG + 'px' }">
                            <component :is="pill.icon" :style="{ color: pill.color }" />
                            <a-typography-text class="!text-slate-900 dark:!text-slate-100">{{ pill.text }}</a-typography-text>
                        </div>
                    </div>
                </div>
            </section>

            <!-- BODY SECTION -->
            <section class="relative z-10 pb-24 px-6">
                <div class="max-w-7xl mx-auto flex justify-center">
                    <div class="w-full max-w-xl">

                        <!-- Info column -->
                        <div class="flex flex-col gap-4">
                            
                            <!-- Contact Cards -->
                            <div v-for="(card, i) in infoCards" :key="i"
                                class="group relative flex items-start gap-5 p-6 border bg-white/70 dark:bg-antdark/70 backdrop-blur-xl transition-all duration-300 hover:translate-x-2 hover:shadow-2xl hover:shadow-slate-200 dark:hover:shadow-black dark:border-slate-800 overflow-hidden"
                                :style="{ transitionDelay: `${i * 50}ms`, borderRadius: token.borderRadiusLG * 3 + 'px' }">
                                <div class="absolute inset-y-0 left-0 w-1 transition-transform duration-500 scale-y-0 group-hover:scale-y-100"
                                    :style="{ background: card.color }"></div>
                                
                                <div class="relative w-14 h-14 shrink-0 flex items-center justify-center transition-transform group-hover:scale-110 group-hover:-rotate-6"
                                    :style="{ background: card.color + '15', borderRadius: token.borderRadiusLG + 'px' }">
                                    <component :is="card.icon" class="text-2xl" :style="{ color: card.color }" />
                                    <div class="absolute inset-[-5px] animate-ping opacity-30 pointer-events-none"
                                        :style="{ background: card.color + '30', borderRadius: token.borderRadiusLG + 'px' }"></div>
                                </div>
                                
                                <div class="flex-1 min-w-0">
                                    <a-typography-text class="!text-[10px] !mb-1.5 !opacity-50 dark:!text-white block">
                                        {{ card.label }}
                                    </a-typography-text>
                                    <div v-for="(line, li) in card.lines" :key="li"
                                        class="text-[15px] leading-relaxed text-slate-900 dark:text-slate-100">
                                        <a-typography-text class="!text-[15px] !text-slate-900 dark:!text-slate-100">{{ line }}</a-typography-text>
                                    </div>
                                    <div v-if="card.note" class="text-xs mt-1.5 text-slate-500 dark:text-slate-400">
                                        <a-typography-text class="!text-xs !text-slate-500 dark:!text-slate-400">{{ card.note }}</a-typography-text>
                                    </div>
                                </div>
                            </div>

                            <!-- Social Block -->
                            <div class="p-6 border bg-white/70 dark:bg-antdark/70 backdrop-blur-xl dark:border-slate-800" :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }">
                                <a-typography-text class="!text-[10px] !mb-4 !opacity-50 dark:!text-white block">
                                    {{ t('contact.social_title') }}
                                </a-typography-text>
                                <div class="flex flex-col gap-2.5">
                                    <a v-for="s in socials" :key="s.name" :href="s.href" target="_blank"
                                        class="flex items-center gap-3 p-3 transition-all hover:translate-x-2 active:scale-95"
                                        :style="{ background: s.color + '15', color: s.color, borderRadius: token.borderRadiusLG + 'px' }">
                                        <component :is="s.icon" class="text-lg" />
                                        <a-typography-text class="!text-sm" :style="{ color: s.color }">{{ s.name }}</a-typography-text>
                                    </a>
                                </div>
                            </div>

                            <!-- Hours Block -->
                            <div class="flex items-center gap-5 p-6 border backdrop-blur-xl transition-all dark:border-slate-800"
                                :style="{ 
                                    background: `linear-gradient(135deg, ${token.colorPrimary}14, ${token.colorPrimary}06)`,
                                    borderColor: token.colorPrimary + '20',
                                    borderRadius: token.borderRadiusLG * 3 + 'px'
                                }">
                                <div class="text-3xl" :style="{ color: token.colorPrimary }">
                                    <ClockCircleOutlined />
                                </div>
                                <div>
                                    <a-typography-text class="!text-slate-900 dark:!text-white block">{{ t('contact.hours_title') }}</a-typography-text>
                                    <a-typography-text class="!text-sm !text-slate-500 dark:!text-slate-400 block">{{ t('contact.hours_days') }}</a-typography-text>
                                    <a-typography-text class="!mt-1 block" :style="{ color: token.colorPrimary }">{{ t('contact.hours_time') }}</a-typography-text>
                                </div>
                            </div>

                        </div>

                    </div>
                </div>
            </section>

            <!-- MAP SECTION -->
            <section class="py-24 relative z-10 px-6">
                <div class="max-w-7xl mx-auto">
                    <div class="text-center max-w-2xl mx-auto mb-16">
                        <div class="flex items-center justify-center gap-2 text-[12px] mb-3"
                            :style="{ color: token.colorPrimary }">
                            <EnvironmentOutlined /> <a-typography-text :style="{ color: token.colorPrimary }">{{ t('contact.map_eyebrow') }}</a-typography-text>
                        </div>
                        <a-typography-title :level="2" class="!text-4xl sm:!text-5xl !mb-4 dark:!text-white">{{ t('contact.map_title') }}</a-typography-title>
                        <a-typography-paragraph class="text-slate-500 dark:text-slate-400">{{ t('contact.map_sub') }}</a-typography-paragraph>
                    </div>

                    <div class="relative h-[480px] border bg-slate-100 dark:bg-antdark dark:border-slate-800 overflow-hidden shadow-2xl group transition-all" :style="{ borderRadius: token.borderRadiusLG * 4 + 'px' }">
                        <iframe
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d1263.3023596065823!2d102.92760612856866!3d13.579720295196866!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x311ae76384bcac2d%3A0x6ae37e3dcb70f17f!2z4Z6f4Z624Z6A4Z6b4Z6c4Z634Z6R4Z-S4Z6Z4Z624Z6b4Z-Q4Z6Z4Z6H4Z624Z6P4Z634Z6Y4Z624Z6T4Z6H4Z-Q4Z6Z!5e1!3m2!1skm!2skh!4v1773809192550!5m2!1skm!2skh"
                            class="w-full h-full border-none transition-all duration-700 group-hover:scale-105"
                            :class="isDarkMode ? 'invert-[0.9] hue-rotate-[180deg]' : ''"
                            allowfullscreen="" loading="lazy"></iframe>

                        <!-- Map overlay card -->
                        <div class="absolute bottom-8 left-8 p-6 border bg-white/90 dark:bg-antdark/90 backdrop-blur-xl dark:border-slate-800 shadow-2xl max-w-[320px] hidden md:flex items-start gap-4" :style="{ borderRadius: token.borderRadiusLG * 3 + 'px' }">
                            <div class="w-12 h-12 flex items-center justify-center text-xl text-white shadow-lg shrink-0"
                                :style="{ background: token.colorPrimary, borderRadius: token.borderRadiusLG + 'px' }">
                                <EnvironmentFilled />
                            </div>
                            <div>
                                <a-typography-text class="!text-slate-900 dark:!text-white !mb-1 block">{{ t('contact.map_card_title') }}</a-typography-text>
                                <a-typography-text class="!text-[12px] !leading-relaxed !text-slate-500 dark:!text-slate-400 !mb-3 block">{{ t('contact.map_sub') }}</a-typography-text>
                                <a href="https://maps.app.goo.gl/BGvbynbx6nbxb6W79" target="_blank"
                                    class="text-xs underline underline-offset-4 decoration-primary/50 hover:decoration-primary transition-all"
                                    :style="{ color: token.colorPrimary }">
                                    <a-typography-text class="!text-xs" :style="{ color: token.colorPrimary }">{{ t('contact.map_card_link') }}</a-typography-text>
                                </a>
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
import { ref, reactive } from 'vue'
import { Head } from '@inertiajs/vue3'
import Master from '@/Layouts/Public/Master.vue'
import Footer from '@/Layouts/Partials/Footer.vue'
import {
    PhoneOutlined, MailOutlined, EnvironmentOutlined,
    EnvironmentFilled, FacebookFilled, SendOutlined,
    YoutubeFilled, UserOutlined, AppstoreOutlined,
    MessageOutlined, LoadingOutlined, CheckCircleFilled,
    CheckCircleOutlined, ClockCircleOutlined, TeamOutlined
} from '@ant-design/icons-vue'
import Btn from '@/Pages/components/buttons/Btn.vue'
import { theme, message } from 'ant-design-vue'
import { isDarkMode } from '@/theme/store/theme'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

const { useToken } = theme
const { token }    = useToken()
const { t } = useI18n()

// ── Info cards data ──────────────────────────
const infoCards = computed(() => [
    {
        icon:  PhoneOutlined,
        color: '#2d9bd9',
        label: t('contact.info_phone'),
        lines: ['+៨៥៥ ៥៤ ៩៦៧ ១៦៨', '+៨៥៥ ១២ ៣៤៥ ៦៧៨'],
        note:  null,
    },
    {
        icon:  MailOutlined,
        color: '#7c3aed',
        label: t('contact.info_email'),
        lines: ['info@nmu.edu.kh', 'academic@nmu.edu.kh'],
        note:  t('contact.info_email_note'),
    },
    {
        icon:  EnvironmentOutlined,
        color: '#d97706',
        label: t('contact.info_location'),
        lines: [t('contact.info_loc_1')],
        note:  t('contact.info_loc_2'),
    },
])

const socials = [
    { name: 'Facebook', icon: FacebookFilled, color: '#1877f2', href: '#' },
    { name: 'Telegram', icon: SendOutlined,   color: '#0088cc', href: '#' },
    { name: 'YouTube',  icon: YoutubeFilled,  color: '#ef4444', href: '#' },
]

// ── Form ─────────────────────────────────────
const form = reactive({
    name: '', phone: '', email: '', topic: undefined, message: ''
})
const focus   = reactive({ name: false, phone: false, email: false, message: false })
const sending = ref(false)
const sent    = ref(false)

const handleSubmit = async () => {
    if (!form.name || !form.topic || !form.message) {
        message.error(t('contact.err_req'))
        return
    }
    sending.value = true
    await new Promise(r => setTimeout(r, 1500))
    sending.value = false
    sent.value    = true
    Object.assign(form, { name: '', phone: '', email: '', topic: undefined, message: '' })
    setTimeout(() => sent.value = false, 6000)
}
</script>

<style scoped>
/* Custom overrides for Ant Design components to match Tailwind design */
:deep(.ant-select-selection-placeholder) {
    @apply !text-slate-400 opacity-100;
}
:deep(.ant-select-selection-item) {
    @apply !text-slate-900 dark:!text-white;
}
</style>







