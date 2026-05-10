<template>
    <Head>
        <title>{{ t('contact.page_title') }}</title>
        <meta name="description" :content="t('contact.hero_sub_1') + ' ' + t('contact.hero_sub_2')" />
        <meta name="keywords" content="Contact NMU, National Meanchey University Contact, NMU Admission, NMU Support, NMU Location" />
    </Head>
    <Master>
        <div class="relative min-h-screen font-['Kantumruy_Pro'] overflow-hidden bg-white dark:bg-antdark transition-colors duration-300">
            
            <!-- Ambient Grid -->
            <div class="absolute inset-0 z-0 pointer-events-none opacity-[0.035] dark:opacity-[0.06]" 
                style="background-image: linear-gradient(#2d9bd9 1px, transparent 1px), linear-gradient(90deg, #2d9bd9 1px, transparent 1px); background-size: 52px 52px;">
            </div>

            <!-- HERO HEADER -->
            <section class="relative z-10 pt-32 pb-24 text-center">
                <div class="max-w-3xl mx-auto px-6">
                    <div class="inline-flex items-center gap-3 text-[11px] font-black uppercase tracking-[0.25em] mb-6"
                        :style="{ color: token.colorPrimary }">
                        <span class="w-1.5 h-1.5 rounded-full animate-pulse" :style="{ background: token.colorPrimary }"></span>
                        {{ t('contact.hero_label') }}
                        <span class="w-1.5 h-1.5 rounded-full animate-pulse" :style="{ background: token.colorPrimary }"></span>
                    </div>
                    <h1 class="font-['Playfair_Display'] text-5xl sm:text-7xl font-black leading-tight mb-6 dark:text-white">
                        {{ t('contact.hero_title') }}
                        <em class="italic bg-gradient-to-r from-[#2d9bd9] to-[#253982] bg-clip-text text-transparent not-italic ml-2">{{ t('contact.hero_title_em') }}</em>
                    </h1>
                    <p class="text-lg sm:text-xl text-slate-500 dark:text-slate-400 leading-relaxed mb-10">
                        {{ t('contact.hero_sub_1') }}<br class="hidden sm:block" />
                        {{ t('contact.hero_sub_2') }}
                    </p>

                    <!-- Quick stat pills -->
                    <div class="flex justify-center flex-wrap gap-3">
                        <div v-for="(pill, pi) in [
                            { icon: ClockCircleOutlined, text: t('contact.pill_1'), color: token.colorPrimary },
                            { icon: CheckCircleOutlined, text: t('contact.pill_2'), color: '#16a34a' },
                            { icon: TeamOutlined, text: t('contact.pill_3'), color: '#d97706' }
                        ]" :key="pi"
                            class="flex items-center gap-2 px-5 py-2.5 rounded-full bg-slate-100 dark:bg-white/5 backdrop-blur-md border border-transparent dark:border-white/5 text-sm font-bold transition-all hover:scale-105">
                            <component :is="pill.icon" :style="{ color: pill.color }" />
                            <span class="text-slate-900 dark:text-slate-100">{{ pill.text }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- BODY SECTION -->
            <section class="relative z-10 pb-24 px-6">
                <div class="max-w-7xl mx-auto">
                    <div class="grid lg:grid-cols-[380px,1fr] gap-10 items-start">

                        <!-- Info column -->
                        <div class="flex flex-col gap-4 lg:sticky lg:top-28">
                            
                            <!-- Contact Cards -->
                            <div v-for="(card, i) in infoCards" :key="i"
                                class="group relative flex items-start gap-5 p-6 rounded-3xl border bg-white/70 dark:bg-antdark/70 backdrop-blur-xl transition-all duration-300 hover:translate-x-2 hover:shadow-2xl hover:shadow-slate-200 dark:hover:shadow-black dark:border-slate-800 overflow-hidden"
                                :style="{ transitionDelay: `${i * 50}ms` }">
                                <div class="absolute inset-y-0 left-0 w-1 transition-transform duration-500 scale-y-0 group-hover:scale-y-100"
                                    :style="{ background: card.color }"></div>
                                
                                <div class="relative w-14 h-14 shrink-0 rounded-2xl flex items-center justify-center transition-transform group-hover:scale-110 group-hover:-rotate-6"
                                    :style="{ background: card.color + '15' }">
                                    <component :is="card.icon" class="text-2xl" :style="{ color: card.color }" />
                                    <div class="absolute inset-[-5px] rounded-2xl animate-ping opacity-30 pointer-events-none"
                                        :style="{ background: card.color + '30' }"></div>
                                </div>
                                
                                <div class="flex-1 min-w-0">
                                    <div class="text-[10px] font-black uppercase tracking-[0.15em] mb-1.5 opacity-50 dark:text-white">
                                        {{ card.label }}
                                    </div>
                                    <div v-for="(line, li) in card.lines" :key="li"
                                        class="text-[15px] font-bold leading-relaxed text-slate-900 dark:text-slate-100">
                                        {{ line }}
                                    </div>
                                    <div v-if="card.note" class="text-xs mt-1.5 text-slate-500 dark:text-slate-400">
                                        {{ card.note }}
                                    </div>
                                </div>
                            </div>

                            <!-- Social Block -->
                            <div class="p-6 rounded-3xl border bg-white/70 dark:bg-antdark/70 backdrop-blur-xl dark:border-slate-800">
                                <div class="text-[10px] font-black uppercase tracking-[0.15em] mb-4 opacity-50 dark:text-white">
                                    {{ t('contact.social_title') }}
                                </div>
                                <div class="flex flex-col gap-2.5">
                                    <a v-for="s in socials" :key="s.name" :href="s.href" target="_blank"
                                        class="flex items-center gap-3 p-3 rounded-2xl transition-all hover:translate-x-2 active:scale-95"
                                        :style="{ background: s.color + '15', color: s.color }">
                                        <component :is="s.icon" class="text-lg" />
                                        <span class="text-sm font-bold">{{ s.name }}</span>
                                    </a>
                                </div>
                            </div>

                            <!-- Hours Block -->
                            <div class="flex items-center gap-5 p-6 rounded-3xl border backdrop-blur-xl transition-all dark:border-slate-800"
                                :style="{ 
                                    background: `linear-gradient(135deg, ${token.colorPrimary}14, ${token.colorPrimary}06)`,
                                    borderColor: token.colorPrimary + '20'
                                }">
                                <div class="text-3xl" :style="{ color: token.colorPrimary }">
                                    <ClockCircleOutlined />
                                </div>
                                <div>
                                    <div class="font-black text-slate-900 dark:text-white">{{ t('contact.hours_title') }}</div>
                                    <div class="text-sm text-slate-500 dark:text-slate-400">{{ t('contact.hours_days') }}</div>
                                    <div class="font-black mt-1" :style="{ color: token.colorPrimary }">{{ t('contact.hours_time') }}</div>
                                </div>
                            </div>

                        </div>

                        <!-- Form Card -->
                        <div class="p-10 rounded-[2.5rem] border bg-white/80 dark:bg-antdark/80 backdrop-blur-2xl shadow-2xl dark:border-slate-800 transition-all">
                            <div class="flex items-center gap-6 mb-12 pb-8 border-b dark:border-slate-800">
                                <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-2xl text-white shadow-xl"
                                    :style="{ background: token.colorPrimary }">
                                    <SendOutlined />
                                </div>
                                <div>
                                    <h2 class="text-2xl font-black dark:text-white">{{ t('contact.form_title') }}</h2>
                                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ t('contact.form_sub') }}</p>
                                </div>
                            </div>

                            <div class="grid sm:grid-cols-2 gap-6 mb-6">
                                <div class="space-y-2">
                                    <label class="text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 ml-1">
                                        {{ t('contact.form_label_name') }} <span class="text-[#F90019]">*</span>
                                    </label>
                                    <div class="relative flex items-center group">
                                        <UserOutlined class="absolute left-4 text-slate-400 transition-colors group-focus-within:text-primary" 
                                            :style="{ color: focus.name ? token.colorPrimary : '' }" />
                                        <input v-model="form.name" @focus="focus.name = true" @blur="focus.name = false"
                                            class="w-full pl-11 pr-4 py-4 rounded-2xl border bg-slate-50/50 dark:bg-white/5 dark:border-slate-800 outline-none transition-all focus:bg-white dark:focus:bg-antdark dark:text-white"
                                            :style="{ borderColor: focus.name ? token.colorPrimary : '' }"
                                            :placeholder="t('contact.form_ph_name')" />
                                    </div>
                                </div>
                                <div class="space-y-2">
                                    <label class="text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 ml-1">
                                        {{ t('contact.form_label_phone') }}
                                    </label>
                                    <div class="relative flex items-center group">
                                        <PhoneOutlined class="absolute left-4 text-slate-400 transition-colors" 
                                            :style="{ color: focus.phone ? token.colorPrimary : '' }" />
                                        <input v-model="form.phone" @focus="focus.phone = true" @blur="focus.phone = false"
                                            class="w-full pl-11 pr-4 py-4 rounded-2xl border bg-slate-50/50 dark:bg-white/5 dark:border-slate-800 outline-none transition-all focus:bg-white dark:focus:bg-antdark dark:text-white"
                                            :style="{ borderColor: focus.phone ? token.colorPrimary : '' }"
                                            :placeholder="t('contact.form_ph_phone')" />
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-2 mb-6">
                                <label class="text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 ml-1">
                                    {{ t('contact.form_label_email') }}
                                </label>
                                <div class="relative flex items-center group">
                                    <MailOutlined class="absolute left-4 text-slate-400 transition-colors" 
                                        :style="{ color: focus.email ? token.colorPrimary : '' }" />
                                    <input v-model="form.email" type="email" @focus="focus.email = true" @blur="focus.email = false"
                                        class="w-full pl-11 pr-4 py-4 rounded-2xl border bg-slate-50/50 dark:bg-white/5 dark:border-slate-800 outline-none transition-all focus:bg-white dark:focus:bg-antdark dark:text-white"
                                        :style="{ borderColor: focus.email ? token.colorPrimary : '' }"
                                        :placeholder="t('contact.form_ph_email')" />
                                </div>
                            </div>

                            <div class="space-y-2 mb-6">
                                <label class="text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 ml-1">
                                    {{ t('contact.form_label_topic') }} <span class="text-[#F90019]">*</span>
                                </label>
                                <div class="relative flex items-center p-1.5 rounded-2xl border bg-slate-50/50 dark:bg-white/5 dark:border-slate-800 transition-all focus-within:bg-white dark:focus-within:bg-antdark">
                                    <AppstoreOutlined class="absolute left-4 text-slate-400 shrink-0" />
                                    <a-select v-model:value="form.topic" :placeholder="t('contact.form_ph_topic')" :bordered="false" size="large"
                                        class="w-full !pl-8 text-sm font-bold dark:!text-white">
                                        <a-select-option value="info">{{ t('contact.topic_info') }}</a-select-option>
                                        <a-select-option value="register">{{ t('contact.topic_register') }}</a-select-option>
                                        <a-select-option value="tech">{{ t('contact.topic_tech') }}</a-select-option>
                                        <a-select-option value="other">{{ t('contact.topic_other') }}</a-select-option>
                                    </a-select>
                                </div>
                            </div>

                            <div class="space-y-2 mb-8">
                                <div class="flex justify-between items-end">
                                    <label class="text-[11px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 ml-1">
                                        {{ t('contact.form_label_msg') }} <span class="text-[#F90019]">*</span>
                                    </label>
                                    <span class="text-[10px] font-bold text-slate-400">{{ form.message.length }} / 500</span>
                                </div>
                                <div class="relative flex group">
                                    <MessageOutlined class="absolute left-4 top-4 text-slate-400 transition-colors" 
                                        :style="{ color: focus.message ? token.colorPrimary : '' }" />
                                    <textarea v-model="form.message" rows="5" @focus="focus.message = true" @blur="focus.message = false"
                                        class="w-full pl-11 pr-4 py-4 rounded-2xl border bg-slate-50/50 dark:bg-white/5 dark:border-slate-800 outline-none transition-all focus:bg-white dark:focus:bg-antdark dark:text-white resize-none"
                                        :style="{ borderColor: focus.message ? token.colorPrimary : '' }"
                                        :placeholder="t('contact.form_ph_msg')"></textarea>
                                </div>
                            </div>

                            <Btn 
                                @click="handleSubmit"
                                :disabled="sending"
                                :loading="sending"
                                block
                                size="large"
                                shape="round"
                                gradient="primary"
                                :iconName="sending ? LoadingOutlined : SendOutlined"
                                :text="sending ? t('contact.btn_sending') : t('contact.btn_send')"
                                class="!py-5 !h-auto"
                            />

                            <transition enter-active-class="transition duration-500 ease-out" 
                                        enter-from-class="opacity-0 translate-y-4" 
                                        enter-to-class="opacity-100 translate-y-0"
                                        leave-active-class="transition duration-300 ease-in"
                                        leave-from-class="opacity-100"
                                        leave-to-class="opacity-0">
                                <div v-if="sent" class="mt-6 p-5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-100 dark:border-emerald-900/50 flex gap-4 items-start">
                                    <CheckCircleFilled class="text-[#519B06] text-xl shrink-0 mt-0.5" />
                                    <div>
                                        <div class="font-black text-emerald-800 dark:text-emerald-300">{{ t('contact.success_title') }}</div>
                                        <div class="text-sm text-[#519B06] dark:text-[#519B06] mt-1">{{ t('contact.success_sub') }}</div>
                                    </div>
                                </div>
                            </transition>
                        </div>

                    </div>
                </div>
            </section>

            <!-- MAP SECTION -->
            <section class="py-24 relative z-10 px-6">
                <div class="max-w-7xl mx-auto">
                    <div class="text-center max-w-2xl mx-auto mb-16">
                        <div class="flex items-center justify-center gap-2 text-[12px] font-black uppercase tracking-widest mb-3"
                            :style="{ color: token.colorPrimary }">
                            <EnvironmentOutlined /> {{ t('contact.map_eyebrow') }}
                        </div>
                        <h2 class="font-['Playfair_Display'] text-4xl sm:text-5xl font-black mb-4 dark:text-white">{{ t('contact.map_title') }}</h2>
                        <p class="text-slate-500 dark:text-slate-400">{{ t('contact.map_sub') }}</p>
                    </div>

                    <div class="relative h-[480px] rounded-[3rem] border bg-slate-100 dark:bg-antdark dark:border-slate-800 overflow-hidden shadow-2xl group transition-all">
                        <iframe
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d1263.3023596065823!2d102.92760612856866!3d13.579720295196866!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x311ae76384bcac2d%3A0x6ae37e3dcb70f17f!2z4Z6f4Z624Z6A4Z6b4Z6c4Z634Z6R4Z-S4Z6Z4Z624Z6b4Z-Q4Z6Z4Z6H4Z624Z6P4Z634Z6Y4Z624Z6T4Z6H4Z-Q4Z6Z!5e1!3m2!1skm!2skh!4v1773809192550!5m2!1skm!2skh"
                            class="w-full h-full border-none transition-all duration-700 group-hover:scale-105"
                            :class="isDarkMode ? 'invert-[0.9] hue-rotate-[180deg]' : ''"
                            allowfullscreen="" loading="lazy"></iframe>

                        <!-- Map overlay card -->
                        <div class="absolute bottom-8 left-8 p-6 rounded-3xl border bg-white/90 dark:bg-antdark/90 backdrop-blur-xl dark:border-slate-800 shadow-2xl max-w-[320px] hidden md:flex items-start gap-4">
                            <div class="w-12 h-12 rounded-2xl flex items-center justify-center text-xl text-white shadow-lg shrink-0"
                                :style="{ background: token.colorPrimary }">
                                <EnvironmentFilled />
                            </div>
                            <div>
                                <div class="font-black text-slate-900 dark:text-white mb-1">{{ t('contact.map_card_title') }}</div>
                                <div class="text-[12px] leading-relaxed text-slate-500 dark:text-slate-400 mb-3">{{ t('contact.map_sub') }}</div>
                                <a href="https://maps.app.goo.gl/BGvbynbx6nbxb6W79" target="_blank"
                                    class="text-xs font-black uppercase tracking-wider underline underline-offset-4 decoration-primary/50 hover:decoration-primary transition-all"
                                    :style="{ color: token.colorPrimary }">
                                    {{ t('contact.map_card_link') }}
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
    @apply !text-slate-400 !font-medium opacity-100;
}
:deep(.ant-select-selection-item) {
    @apply !text-slate-900 dark:!text-white !font-bold;
}
</style>







