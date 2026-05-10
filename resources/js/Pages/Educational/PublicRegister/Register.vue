<script setup>
import Master from '@/Layouts/Public/Master.vue'
import { ref, reactive, onMounted, computed, watch } from 'vue'
import {
    UserOutlined, SolutionOutlined,
    LoadingOutlined, CheckOutlined,
    RocketOutlined
} from '@ant-design/icons-vue'
import axios from 'axios'
import { message, theme } from 'ant-design-vue'
import dayjs from 'dayjs'
import Step2FamilyAndDoc from './components/Step2FamilyAndDoc.vue'
import Step3Curriculum   from './components/Step3Curriculum.vue'
import Step0Account      from './components/Step0Account.vue'
import Step1Personal     from './components/Step1Personal.vue'
import AiChat        from './AiChat.vue'
import AiRecommend   from './AiRecommend.vue'
import AiIdPhoto     from './AiIdPhoto.vue'
import { isDarkMode } from '@/theme/store/theme'

const { useToken } = theme
const { token }    = useToken()

// ── Captcha ──────────────────────────────────
const isCaptchaVerified = ref(false)
const onCaptchaVerified = () => { isCaptchaVerified.value = true  }
const onCaptchaFailed   = () => { isCaptchaVerified.value = false }

// ── AI Modal ─────────────────────────────────
const aiModalVisible = ref(false)
const aiActiveTab    = ref('recommend')
const openAiModal = (tab) => {
    if (!aiModalVisible.value) aiActiveTab.value = tab
    aiModalVisible.value = true
}
const closeAiModal = () => { aiModalVisible.value = false }

// ── Props ─────────────────────────────────────
const props = defineProps({
    existingData: Object,
    initialStep:  Number,
    dropdowns:    Object,
    filters:      Object,
})

// ── State ─────────────────────────────────────
const current        = ref(0)
const loading        = ref(false)
const avatarPreview  = ref(null)
const previewIdentityCard      = ref(null)
const previewHighSchoolDiploma = ref(null)

const dropdowns         = props.dropdowns || {}
const selectedDegreeId  = ref(null)

const groupedCurriculums = computed(() => {
    if (!dropdowns.curriculums) return []
    const groups = {}
    props.dropdowns.curriculums.forEach(curr => {
        const mdl = curr.major_degree_level || curr.majorDegreeLevel
        const dl = mdl?.degree_level || mdl?.degreeLevel
        const dlId   = dl?.id
        const dlName = dl?.name || 'Unknown'
        if (dlId) {
            if (!groups[dlId]) groups[dlId] = { id: dlId, name: dlName, items: [] }
            groups[dlId].items.push(curr)
        }
    })
    const result = Object.values(groups)
    if (result.length > 0 && !selectedDegreeId.value) selectedDegreeId.value = result[0].id
    return result
})

const form = reactive({
    user_id: null, applicant_id: null,
    telegram_id: null, telegram_username: '', telegram_first_name: '', telegram_last_name: '',
    email: '', password: '',
    photo: null, first_name: '', last_name: '',
    latin_first_name: '', latin_last_name: '',
    job: '', dob: '', gender: 'male',
    year_level: 1,
    major_degree_level_id: null, shift_id: null, major_pricing_id: null,
    father_first_name: '', father_last_name: '', father_job: '', father_phone: '',
    mother_first_name: '', mother_last_name: '', mother_job: '', mother_phone: '',
    high_school_name: '', high_school_diploma_image: null,
    high_school_year: null, id_card_image: null,
    pob_province: '', pob_district: '', pob_village: '', pob_address_detail: '',
    current_province: '', current_district: '', current_village: '', current_address_detail: '',
    phone: ''
})

const telegramUser = ref(null)
const isTelegramMiniApp = ref(false)

const autoFillFromTelegram = () => {
    if (!telegramUser.value) return;
    let filled = false;
    if (!form.first_name && telegramUser.value.first_name) { form.first_name = telegramUser.value.first_name; filled = true; }
    if (!form.last_name && telegramUser.value.last_name) { form.last_name = telegramUser.value.last_name; filled = true; }
    
    if (filled && current.value === 1) {
        message.success('ព័ត៌មានពី Telegram ត្រូវបានបំពេញដោយស្វ័យប្រវត្តិ!');
    }
}

const handleAutoLogin = async () => {
    if (!props.existingData?.user_id && form.telegram_id) {
        try {
            const res = await axios.post('/public-register/telegram-login', { telegram_id: form.telegram_id });
            if (res.data.success) {
                message.loading({ content: 'ចូលគណនីដោយស្វ័យប្រវត្តិ...', key: 'tg_login' });
                setTimeout(() => window.location.reload(), 1000);
            }
        } catch (e) {
            console.error('Telegram auto-login failed', e);
        }
    }
}

onMounted(() => {
    // Check Telegram WebApp
    if (document.getElementById('telegram-web-app-js') === null) {
        const script = document.createElement('script');
        script.id = 'telegram-web-app-js';
        script.src = 'https://telegram.org/js/telegram-web-app.js';
        script.onload = () => {
            if (window.Telegram?.WebApp?.initDataUnsafe?.user) {
                isTelegramMiniApp.value = true;
                isCaptchaVerified.value = true;
                telegramUser.value = window.Telegram.WebApp.initDataUnsafe.user;
                form.telegram_id = telegramUser.value.id;
                form.telegram_username = telegramUser.value.username || '';
                form.telegram_first_name = telegramUser.value.first_name || '';
                form.telegram_last_name = telegramUser.value.last_name || '';
                handleAutoLogin();
                autoFillFromTelegram();
            }
        };
        document.head.appendChild(script);
    } else if (window.Telegram?.WebApp?.initDataUnsafe?.user) {
        isTelegramMiniApp.value = true;
        isCaptchaVerified.value = true;
        telegramUser.value = window.Telegram.WebApp.initDataUnsafe.user;
        form.telegram_id = telegramUser.value.id;
        form.telegram_username = telegramUser.value.username || '';
        form.telegram_first_name = telegramUser.value.first_name || '';
        form.telegram_last_name = telegramUser.value.last_name || '';
        handleAutoLogin();
        autoFillFromTelegram();
    }

    if (props.existingData) {
        Object.assign(form, props.existingData)
        form.password = ''
        if (props.existingData.photo)
            avatarPreview.value = '/storage/' + props.existingData.photo
        if (props.existingData.identity_card_photo)
            previewIdentityCard.value = '/storage/' + props.existingData.identity_card_photo
        if (props.existingData.high_school_diploma_image)
            previewHighSchoolDiploma.value = '/storage/' + props.existingData.high_school_diploma_image
    }
    if (props.initialStep) current.value = props.initialStep
})

watch(() => dropdowns.curriculums, (list) => {
    if (list?.length && form.major_pricing_id)
        form.major_pricing_id = Number(form.major_pricing_id)
}, { immediate: true })

// ── Save ──────────────────────────────────────
const saveData = async (isNextStep = false) => {
    loading.value = true
    try {
        const formData = new FormData()
        for (const key in form)
            if (form[key] !== null && form[key] !== undefined)
                formData.append(key, form[key])
        formData.append('current_step', current.value)
        const res = await axios.post('/public-register/save', formData)
        if (res.data.user_id)      form.user_id      = res.data.user_id
        if (res.data.applicant_id) form.applicant_id = res.data.applicant_id
        if (!isNextStep) message.success('Data synced successfully!')
        return true
    } catch (err) {
        message.error(err.response?.data?.message || 'Something went wrong.')
        return false
    } finally { loading.value = false }
}

const handleNext = async () => {
    const ok = await saveData(true)
    if (ok) {
        if (current.value < 2) current.value++
        else {
            current.value = 3
            message.success('Registration Completed! Status: Pending')
        }
    }
}

// Step labels + icons
const steps = [
    { title: 'គណនី',          icon: UserOutlined      },
    { title: 'ព័ត៌មានផ្ទាល់ខ្លួន', icon: SolutionOutlined  },
    { title: 'ចុះឈ្មោះជំនាញ',  icon: RocketOutlined    },
    { title: 'បញ្ជាក់',        icon: CheckOutlined     },
]
</script>

<template>
    <!-- ── AI Modal ── -->
    <a-modal
        v-model:open="aiModalVisible"
        :footer="null" centered
        :destroy-on-close="false"
        @cancel="closeAiModal"
        width="800px"
        class="rounded-3xl overflow-hidden"
    >
        <template #title>
            <div class="px-6 pt-6">
                <a-tabs v-model:activeKey="aiActiveTab" size="large" centered>
                    <a-tab-pane key="recommend" tab="AI ផ្តល់អនុសាសន៍ជំនាញ" />
                    <a-tab-pane key="chat"      tab="AI Chat" />
                    <a-tab-pane key="idphoto"   tab="AI ពិនិត្យរូបថត" />
                </a-tabs>
            </div>
        </template>
        <div class="p-6 pt-0">
            <AiRecommend v-if="aiActiveTab === 'recommend'" />
            <AiChat      v-else-if="aiActiveTab === 'chat'" />
            <AiIdPhoto   v-else-if="aiActiveTab === 'idphoto'" />
        </div>
    </a-modal>

    <Master>
        <div class="relative min-h-screen font-['Kantumruy_Pro'] bg-white dark:bg-antdark transition-colors duration-300 pb-24 overflow-hidden">
            
            <!-- Ambient Background -->
            <div class="absolute inset-0 pointer-events-none">
                <div class="absolute top-[-100px] -right-32 w-[700px] h-[700px] rounded-full bg-blue-500/10 blur-[120px] dark:bg-blue-500/5"></div>
                <div class="absolute bottom-[15%] -left-24 w-[500px] h-[500px] rounded-full bg-purple-500/5 blur-[120px] dark:bg-purple-500/3"></div>
                <div class="absolute inset-0 opacity-[0.03] dark:opacity-[0.055]" 
                    style="background-image: linear-gradient(#6366f1 1px, transparent 1px), linear-gradient(90deg, #6366f1 1px, transparent 1px); background-size: 52px 52px;">
                </div>
            </div>

            <!-- HERO SECTION -->
            <section class="relative z-10 pt-32 pb-16 text-center px-6">
                <div class="max-w-3xl mx-auto">
                    <div class="flex justify-center flex-wrap gap-3 mb-8">
                        <div class="inline-flex items-center gap-3 px-5 py-2 rounded-full border text-[11px] font-black uppercase tracking-widest transition-all"
                            :style="{ background: token.colorPrimary + '18', borderColor: token.colorPrimary + '35', color: token.colorPrimary }">
                            <span class="w-2 h-2 rounded-full animate-pulse" :style="{ background: token.colorPrimary }"></span>
                            Admissions 2026
                        </div>
                        <div v-if="isTelegramMiniApp" class="inline-flex items-center gap-2 px-5 py-2 rounded-full bg-blue-500/10 border border-blue-500/30 text-[#24a1de] text-[11px] font-black uppercase tracking-widest">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 00-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.21-1.12-.33-1.08-.7.02-.19.27-.39.75-.59 2.95-1.28 4.92-2.13 5.9-2.54 2.81-1.18 3.39-1.38 3.77-1.39.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06-.01.22-.03.32z"/>
                            </svg>
                            Telegram Sync
                        </div>
                    </div>

                    <h1 class="font-['Playfair_Display'] text-4xl md:text-6xl font-black text-slate-900 dark:text-white leading-tight mb-6">
                        ការដាក់ពាក្យ
                        <em class="italic font-normal block" :style="{ color: token.colorPrimary }">ចុះឈ្មោះសិក្សា</em>
                    </h1>
                    
                    <p class="text-slate-500 dark:text-slate-400 text-base md:text-lg leading-relaxed mb-12">
                        ចាប់ផ្តើមដំណើរការអប់រំរបស់អ្នកជាមួយសាកលវិទ្យាល័យជាតិមានជ័យ
                        <br class="hidden md:block" />សូមបំពេញព័ត៌មានតាមដំណាក់កាលខាងក្រោម
                    </p>

                    <!-- Step Indicators -->
                    <div class="flex justify-center flex-wrap gap-2.5">
                        <div v-for="(s, i) in steps" :key="i"
                            class="inline-flex items-center gap-3 px-5 py-2.5 rounded-full text-xs font-bold transition-all duration-300"
                            :class="current > i ? 'bg-emerald-500 text-white shadow-lg shadow-emerald-500/20' : current === i ? 'text-white shadow-lg shadow-primary/20' : 'bg-slate-100 dark:bg-white/5 text-slate-400'"
                            :style="current === i ? { background: token.colorPrimary } : {}">
                            <CheckOutlined v-if="current > i" />
                            <component :is="s.icon" v-else />
                            <span>{{ s.title }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- FORM CARD -->
            <div class="max-w-5xl mx-auto px-4 md:px-6 relative z-20">
                <div class="rounded-[2.5rem] border bg-white/95 dark:bg-antdark/90 backdrop-blur-2xl shadow-2xl dark:border-slate-800 overflow-hidden transition-all duration-500">
                    
                    <!-- Progress Line -->
                    <div class="h-1.5 w-full bg-slate-100 dark:bg-white/5 overflow-hidden">
                        <div class="h-full transition-all duration-700 ease-in-out"
                            :class="current === 3 ? 'bg-emerald-500' : ''"
                            :style="{ width: `${(current / 3) * 100}%`, backgroundColor: current === 3 ? '' : token.colorPrimary }">
                        </div>
                    </div>

                    <!-- Step Nodes -->
                    <div class="relative flex justify-between px-8 md:px-12 pt-10 pb-4 gap-4 before:absolute before:top-1/2 before:left-12 before:right-12 before:h-px before:bg-slate-100 dark:before:bg-slate-800">
                        <div v-for="(s, i) in steps" :key="i" class="relative z-10 flex flex-col items-center gap-3 flex-1">
                            <div class="w-11 h-11 rounded-full flex items-center justify-center text-lg font-black border-2 transition-all duration-300 shadow-xl"
                                :class="current > i ? 'bg-emerald-500 border-emerald-500 text-white' : current === i ? 'text-white shadow-primary/30' : 'bg-slate-50 dark:bg-slate-800 border-slate-100 dark:border-slate-700 text-slate-300 dark:text-slate-600'"
                                :style="current === i ? { background: token.colorPrimary, borderColor: token.colorPrimary } : {}">
                                <CheckOutlined v-if="current > i" />
                                <component :is="s.icon" v-else />
                            </div>
                            <span class="text-[10px] md:text-xs font-black transition-colors"
                                :class="current === i ? 'text-primary font-black' : current > i ? 'text-emerald-500' : 'text-slate-400'"
                                :style="current === i ? { color: token.colorPrimary } : {}">
                                {{ s.title }}
                            </span>
                        </div>
                    </div>

                    <!-- Form Body -->
                    <div class="p-8 md:p-12">
                        <a-form layout="vertical" :model="form" @finish="handleNext">
                            <transition name="step-slide" mode="out-in">
                                <!-- Step 0: Account -->
                                <div v-if="current === 0" key="s0">
                                    <Step0Account :form="form" :isTelegramMiniApp="isTelegramMiniApp"
                                        @captcha-verified="onCaptchaVerified" @captcha-failed="onCaptchaFailed" />
                                </div>

                                <!-- Step 1: Personal -->
                                <div v-else-if="current === 1" key="s1">
                                    <Step1Personal :form="form" :avatar-preview="avatarPreview" />
                                </div>

                                <!-- Step 2: Family + Curriculum -->
                                <div v-else-if="current === 2" key="s2">
                                    <a-row :gutter="[24,24]">
                                        <Step2FamilyAndDoc :form="form" :existingData="props.existingData"
                                            :previewIdentityCard="previewIdentityCard" :previewHighSchoolDiploma="previewHighSchoolDiploma" />
                                        <Step3Curriculum :form="form" :dropdowns="dropdowns" :filters="filters"
                                            v-model:selectedDegreeId="selectedDegreeId" :groupedCurriculums="groupedCurriculums" />
                                    </a-row>
                                </div>

                                <!-- Step 3: Success -->
                                <div v-else-if="current === 3" key="s3" class="flex flex-col items-center text-center py-10 gap-8">
                                    <div class="w-24 h-24 rounded-full bg-emerald-500 text-white flex items-center justify-center text-5xl shadow-2xl shadow-emerald-500/40 animate-[bounce_1s_infinite]">
                                        <CheckOutlined />
                                    </div>
                                    
                                    <div class="space-y-4 max-w-lg">
                                        <h2 class="text-3xl font-black dark:text-white">ការចុះឈ្មោះបានជោគជ័យ! 🎉</h2>
                                        <p class="text-slate-500 dark:text-slate-400 leading-relaxed">
                                            ព័ត៌មានរបស់អ្នកត្រូវបានបញ្ជូនដោយជោគជ័យ។ សូមរង់ចាំការពិនិត្យ និងបញ្ជាក់ពីប្រព័ន្ធ។
                                        </p>
                                    </div>

                                    <a :href="route('applicants.registration.pdf', existingData?.applicant_id)"
                                        target="_blank"
                                        class="inline-flex items-center gap-3 px-10 py-5 rounded-2xl text-white font-black text-base transition-all hover:scale-105 active:scale-95 shadow-xl shadow-primary/30"
                                        :style="{ background: token.colorPrimary }">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" class="stroke-white stroke-[2.5]"><path d="M12 16l-5-5h3V4h4v7h3l-5 5z"/><path d="M4 18h16v2H4v-2z"/></svg>
                                        ទាញយកពាក្យចុះឈ្មោះ (PDF)
                                    </a>

                                    <div class="w-full max-w-md p-5 rounded-2xl border flex items-center gap-4 text-sm font-bold"
                                        :style="{ background: token.colorPrimary + '08', borderColor: token.colorPrimary + '20' }">
                                        <LoadingOutlined class="text-xl" :style="{ color: token.colorPrimary }" />
                                        <span class="text-slate-500 dark:text-slate-400">ប្រព័ន្ធកំពុងពិនិត្យ និងបញ្ជាក់ព័ត៌មានរបស់អ្នក...</span>
                                    </div>

                                    <div v-if="existingData?.note" class="w-full max-w-xl p-6 rounded-2xl bg-amber-50 border border-amber-200 text-left">
                                        <div class="text-amber-800 font-black mb-2 flex items-center gap-2">
                                            <span class="text-xl">⚠️</span> សូមពិនិត្យម្តងទៀត
                                        </div>
                                        <p class="text-amber-700 text-sm leading-relaxed">{{ existingData.note }}</p>
                                    </div>
                                </div>
                            </transition>

                            <!-- Footer Actions -->
                            <div v-if="current < 3" class="mt-12 pt-10 border-t dark:border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-6">
                                <button v-if="current > 0" type="button"
                                    class="w-full sm:w-auto px-8 py-4 rounded-2xl border text-sm font-black transition-all hover:bg-slate-50 dark:hover:bg-white/5 active:scale-95"
                                    :class="loading ? 'opacity-50 pointer-events-none' : ''"
                                    @click="current--">
                                    &#8592; ថយក្រោយ
                                </button>
                                <div v-else></div>

                                <div class="flex flex-col sm:flex-row items-center gap-4 w-full sm:w-auto">
                                    <button v-if="form.user_id && current === 1" type="button"
                                        class="w-full sm:w-auto px-8 py-4 rounded-2xl border text-sm font-black flex items-center justify-center gap-2 transition-all hover:scale-105 active:scale-95"
                                        :style="{ borderColor: token.colorPrimary + '60', color: token.colorPrimary }"
                                        :disabled="loading"
                                        @click="saveData(false)">
                                        <LoadingOutlined v-if="loading" />
                                        <span v-else>🔄</span> Sync
                                    </button>

                                    <button type="submit"
                                        class="w-full sm:w-auto px-10 py-4 rounded-2xl text-white font-black text-sm transition-all hover:scale-105 active:scale-95 shadow-xl shadow-primary/20"
                                        :style="{ background: token.colorPrimary }"
                                        :disabled="loading || (current === 0 && !isCaptchaVerified)">
                                        <LoadingOutlined v-if="loading" class="mr-2" />
                                        {{ current === 2 ? '✅ បញ្ជាក់ចុះឈ្មោះ' : 'បន្ទាប់ &#8594;' }}
                                    </button>
                                </div>
                            </div>
                        </a-form>
                    </div>
                </div>
            </div>

        </div>
    </Master>
</template>

<style scoped>
.step-slide-enter-active { transition: all 0.4s ease-out; }
.step-slide-leave-active { transition: all 0.3s ease-in; }
.step-slide-enter-from   { opacity: 0; transform: translateX(30px); }
.step-slide-leave-to     { opacity: 0; transform: translateX(-30px); }
</style>





