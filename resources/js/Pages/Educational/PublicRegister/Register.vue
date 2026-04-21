<script setup>
import Master from '@/Layouts/Public/Master.vue'
import { ref, reactive, onMounted, computed, watch, h } from 'vue'
import {
    UserOutlined, SolutionOutlined,
    LoadingOutlined, CheckOutlined,
    RocketOutlined
} from '@ant-design/icons-vue'
import axios from 'axios'
import { message, theme } from 'ant-design-vue'
import LocationSelector from '@/Pages/components/LocationSelector.vue'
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
        style="max-width:800px; width:100%"
    >
        <template #title>
            <a-tabs v-model:activeKey="aiActiveTab" size="large" centered>
                <a-tab-pane key="recommend" tab="AI ផ្តល់អនុសាសន៍ជំនាញ" />
                <a-tab-pane key="chat"      tab="AI Chat" />
                <a-tab-pane key="idphoto"   tab="AI ពិនិត្យរូបថត" />
            </a-tabs>
        </template>
        <AiRecommend v-if="aiActiveTab === 'recommend'" />
        <AiChat      v-else-if="aiActiveTab === 'chat'" />
        <AiIdPhoto   v-else-if="aiActiveTab === 'idphoto'" />
    </a-modal>

    <!-- ── Floating AI buttons ── -->
    <!-- <div class="ai-float-stack">
        <button class="ai-btn ai-btn-chart" title="AI ផ្តល់អនុសាសន៍ជំនាញ" @click="openAiModal('recommend')">
            <svg width="24" height="24" viewBox="0 0 54 54" fill="none">
                <defs>
                    <linearGradient id="g1" x1="0" y1="0" x2="54" y2="54">
                        <stop stop-color="#4f8cff"/><stop offset="1" stop-color="#1ebaef"/>
                    </linearGradient>
                </defs>
                <rect width="54" height="54" rx="14" fill="url(#g1)"/>
                <path d="M15 39L23 31L32.5 40L40 25" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                <circle cx="15" cy="39" r="2" fill="#fff"/>
                <circle cx="23" cy="31" r="2" fill="#fff"/>
                <circle cx="32.5" cy="40" r="2" fill="#fff"/>
                <circle cx="40" cy="25" r="2" fill="#fff"/>
            </svg>
        </button>
        <button class="ai-btn ai-btn-chat" title="AI Chat" @click="openAiModal('chat')">
            <img src="https://cdn-icons-png.flaticon.com/512/4712/4712027.png" width="32" height="32" style="border-radius:50%" />
        </button>
        <button class="ai-btn ai-btn-cam" title="AI ពិនិត្យរូបថត" @click="openAiModal('idphoto')">
            <svg width="24" height="24" viewBox="0 0 54 54" fill="none">
                <defs>
                    <linearGradient id="g3" x1="0" y1="0" x2="54" y2="54">
                        <stop stop-color="#fdbe52"/><stop offset="1" stop-color="#fff08e"/>
                    </linearGradient>
                </defs>
                <rect width="54" height="54" rx="14" fill="url(#g3)"/>
                <rect x="15" y="20" width="24" height="14" rx="4" stroke="#fff" stroke-width="2.7" fill="none"/>
                <circle cx="27" cy="27" r="5" stroke="#fff" stroke-width="2.7" fill="none"/>
                <rect x="25" y="17" width="4" height="6" rx="2" fill="#fff"/>
            </svg>
        </button>
    </div> -->

    <Master>
        <div class="register-root">

            <!-- ░░ Ambient ░░ -->
            <div class="bg-orb orb-a" :class="{ dark: isDarkMode }"></div>
            <div class="bg-orb orb-b" :class="{ dark: isDarkMode }"></div>
            <div class="bg-grid" :class="{ dark: isDarkMode }"></div>

            <!-- ════ HERO ════ -->
            <section class="reg-hero">
                <div class="hero-limit">
                    <div class="hero-badge"
                        :style="{ background: token.colorPrimary + '18', borderColor: token.colorPrimary + '35', color: token.colorPrimary }">
                        <span class="badge-dot" :style="{ background: token.colorPrimary }"></span>
                        Admissions 2026
                    </div>
                    <div v-if="isTelegramMiniApp" class="hero-badge"
                        style="background: rgba(36, 161, 222, 0.1); border-color: rgba(36, 161, 222, 0.3); color: #24a1de; margin-left: 10px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 00-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.21-1.12-.33-1.08-.7.02-.19.27-.39.75-.59 2.95-1.28 4.92-2.13 5.9-2.54 2.81-1.18 3.39-1.38 3.77-1.39.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06-.01.22-.03.32z"/>
                        </svg>
                        &nbsp;Telegram Sync
                    </div>
                    <h1 class="hero-title">
                        ការដាក់ពាក្យ
                        <em class="title-em" :style="{ color: token.colorPrimary }">ចុះឈ្មោះសិក្សា</em>
                    </h1>
                    <p class="hero-sub" :style="{ color: token.colorTextDescription }">
                        ចាប់ផ្តើមដំណើរការអប់រំរបស់អ្នកជាមួយសាកលវិទ្យាល័យជាតិមានជ័យ
                        <br />សូមបំពេញព័ត៌មានតាមដំណាក់កាលខាងក្រោម
                    </p>

                    <!-- Step indicators in hero -->
                    <div class="hero-steps-preview">
                        <div
                            v-for="(s, i) in steps"
                            :key="i"
                            class="hs-item"
                            :class="{ done: current > i, active: current === i }"
                            :style="{
                                background: current > i
                                    ? '#16a34a'
                                    : current === i
                                    ? token.colorPrimary
                                    : 'rgba(255,255,255,0.12)',
                                color: '#fff'
                            }"
                        >
                            <CheckOutlined v-if="current > i" />
                            <component :is="s.icon" v-else />
                            <span>{{ s.title }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ════ FORM CARD ════ -->
            <div class="card-wrap">
                <div class="form-shell"
                    :style="{
                        background: isDarkMode ? 'rgba(10,15,28,0.85)' : 'rgba(255,255,255,0.97)',
                        borderColor: token.colorBorderSecondary
                    }">

                    <!-- Progress line -->
                    <div class="progress-track"
                        :style="{ background: token.colorFillSecondary }">
                        <div class="progress-fill"
                            :style="{
                                width: `${(current / 3) * 100}%`,
                                background: current === 3 ? '#16a34a' : token.colorPrimary
                            }"></div>
                    </div>

                    <!-- Step header inside card -->
                    <div class="step-header">
                        <div
                            v-for="(s, i) in steps"
                            :key="i"
                            class="step-node"
                            :class="{ done: current > i, active: current === i }"
                        >
                            <div class="node-circle"
                                :style="{
                                    background: current > i ? '#16a34a' : current === i ? token.colorPrimary : token.colorFillSecondary,
                                    borderColor: current > i ? '#16a34a' : current === i ? token.colorPrimary : token.colorBorderSecondary,
                                    color: current >= i ? '#fff' : token.colorTextDescription
                                }">
                                <CheckOutlined v-if="current > i" />
                                <component :is="s.icon" v-else />
                            </div>
                            <span class="node-label"
                                :style="{
                                    color: current === i ? token.colorPrimary : current > i ? '#16a34a' : token.colorTextDescription,
                                    fontWeight: current === i ? '800' : '600'
                                }">
                                {{ s.title }}
                            </span>
                        </div>
                    </div>

                    <!-- ── Form body ── -->
                    <div class="form-body">
                        <a-form layout="vertical" :model="form" @finish="handleNext">

                            <!-- Step 0: Account -->
                            <transition name="step-slide" mode="out-in">
                                <div v-if="current === 0" key="s0">
                                        <Step0Account
                                            :form="form"
                                            :isTelegramMiniApp="isTelegramMiniApp"
                                            @captcha-verified="onCaptchaVerified"
                                            @captcha-failed="onCaptchaFailed"
                                        />
                                </div>
                            </transition>

                            <!-- Step 1: Personal -->
                            <transition name="step-slide" mode="out-in">
                                <div v-if="current === 1" key="s1">
                                    <Step1Personal
                                        :form="form"
                                        :avatar-preview="avatarPreview"
                                    />
                                </div>
                            </transition>

                            <!-- Step 2: Family + Curriculum -->
                            <transition name="step-slide" mode="out-in">
                                <div v-if="current === 2" key="s2">
                                    <a-row :gutter="[24,24]">
                                        <Step2FamilyAndDoc
                                            :form="form"
                                            :existingData="props.existingData"
                                            :previewIdentityCard="previewIdentityCard"
                                            :previewHighSchoolDiploma="previewHighSchoolDiploma"
                                        />
                                        <Step3Curriculum
                                            :form="form"
                                            :dropdowns="dropdowns"
                                            v-model:selectedDegreeId="selectedDegreeId"
                                            :groupedCurriculums="groupedCurriculums"
                                        />
                                    </a-row>
                                </div>
                            </transition>

                            <!-- Step 3: Success -->
                            <transition name="step-slide" mode="out-in">
                                <div v-if="current === 3" key="s3">
                                    <div class="success-block">
                                        <div class="success-icon">
                                            <CheckOutlined />
                                        </div>
                                        <h2 class="success-title"
                                            :style="{ color: token.colorTextHeading }">
                                            ការចុះឈ្មោះបានជោគជ័យ! 🎉
                                        </h2>
                                        <p class="success-sub"
                                            :style="{ color: token.colorTextDescription }">
                                            ព័ត៌មានរបស់អ្នកត្រូវបានបញ្ជូនដោយជោគជ័យ។
                                            សូមរង់ចាំការពិនិត្យ និងបញ្ជាក់ពីប្រព័ន្ធ។
                                        </p>

                                        
                                       <a     :href="route('applicants.registration.pdf', existingData?.applicant_id)"
                                            target="_blank"
                                            class="dl-btn"
                                            :style="{ background: token.colorPrimary }"
                                        >
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                                                <path d="M12 16l-5-5h3V4h4v7h3l-5 5z" fill="#fff"/>
                                                <path d="M4 18h16v2H4v-2z" fill="#fff"/>
                                            </svg>
                                            ទាញយកពាក្យចុះឈ្មោះ
                                        </a>

                                        <div class="pending-info"
                                            :style="{ background: token.colorPrimary + '10', borderColor: token.colorPrimary + '30' }">
                                            <LoadingOutlined :style="{ color: token.colorPrimary }" />
                                            <span :style="{ color: token.colorTextDescription }">
                                                ប្រព័ន្ធកំពុងពិនិត្យ និងបញ្ជាក់ព័ត៌មានរបស់អ្នក...
                                            </span>
                                        </div>

                                        <div v-if="existingData?.note" class="note-alert"
                                            :style="{ background: '#fef9c3', borderColor: '#fde047' }">
                                            <div class="note-title">⚠️ សូមពិនិត្យម្តងទៀត</div>
                                            <p>{{ existingData.note }}</p>
                                        </div>
                                    </div>
                                </div>
                            </transition>

                            <!-- ── Footer actions ── -->
                            <div class="form-actions"
                                :style="{ borderTopColor: token.colorBorderSecondary }">
                                <button
                                    v-if="current > 0 && current < 3"
                                    type="button"
                                    class="act-btn act-back"
                                    :style="{ borderColor: token.colorBorderSecondary, color: token.colorTextSecondary }"
                                    @click="current--"
                                >
                                    &#8592; ថយក្រោយ
                                </button>
                                <div v-else></div>

                                <div class="act-right">
                                    <button
                                        v-if="form.user_id && current === 1"
                                        type="button"
                                        class="act-btn act-sync"
                                        :style="{ borderColor: token.colorPrimary + '60', color: token.colorPrimary }"
                                        :disabled="loading"
                                        @click="saveData(false)"
                                    >
                                        <LoadingOutlined v-if="loading" />
                                        <span v-else>🔄</span>
                                        Sync
                                    </button>

                                    <button
                                        v-if="current < 3"
                                        type="submit"
                                        class="act-btn act-next"
                                        :style="{ background: token.colorPrimary }"
                                        :disabled="loading || (current === 0 && !isCaptchaVerified)"
                                    >
                                        <LoadingOutlined v-if="loading" />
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
@import url('https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,700;0,800;1,700&display=swap');

/* ════ ROOT ════ */
.register-root {
    min-height: 100vh;
    font-family: 'Kantumruy Pro', sans-serif;
    position: relative;
    overflow-x: hidden;
    padding-bottom: 100px;
}

/* ── Ambient ── */
.bg-orb { position: absolute; border-radius: 50%; filter: blur(120px); pointer-events: none; z-index: 0; }
.orb-a  { width: 700px; height: 700px; top: -100px; right: -150px; background: rgba(59,130,246,0.1); }
.orb-b  { width: 500px; height: 500px; bottom: 15%; left: -120px;  background: rgba(124,58,237,0.07); }
.orb-a.dark { background: rgba(59,130,246,0.05); }
.orb-b.dark { background: rgba(124,58,237,0.04); }
.bg-grid {
    position: absolute; inset: 0; pointer-events: none; z-index: 0;
    background-image:
        linear-gradient(rgba(99,102,241,0.03) 1px, transparent 1px),
        linear-gradient(90deg, rgba(99,102,241,0.03) 1px, transparent 1px);
    background-size: 52px 52px;
}
.bg-grid.dark {
    background-image:
        linear-gradient(rgba(99,102,241,0.055) 1px, transparent 1px),
        linear-gradient(90deg, rgba(99,102,241,0.055) 1px, transparent 1px);
}

/* ════ HERO ════ */
.reg-hero {
    position: relative; z-index: 1;
    padding: 130px 0 100px;
    text-align: center;
}
.hero-limit { max-width: 800px; margin: 0 auto; padding: 0 32px; }

.hero-badge {
    display: inline-flex; align-items: center; gap: 10px;
    font-size: 11px; font-weight: 800; text-transform: uppercase;
    letter-spacing: 2.5px; padding: 8px 20px; border-radius: 30px;
    border: 1px solid; margin-bottom: 22px;
}
.badge-dot {
    width: 7px; height: 7px; border-radius: 50%;
    animation: pulse 2s ease infinite;
}
@keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.4;transform:scale(.75)} }

.hero-title {
    font-family: 'Playfair Display', 'Kantumruy Pro', serif;
    font-size: clamp(36px, 5vw, 60px);
    font-weight: 800; line-height: 1.2; margin: 0 0 18px;
    color: v-bind('token.colorTextHeading');
}
.title-em { font-style: italic; display: block; }

.hero-sub { font-size: 16px; line-height: 1.9; margin: 0 0 40px; }

/* Hero steps preview */
.hero-steps-preview {
    display: flex; justify-content: center;
    flex-wrap: wrap; gap: 10px;
}
.hs-item {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 9px 18px; border-radius: 30px;
    font-size: 13px; font-weight: 700;
    transition: all 0.3s ease;
}

/* ════ CARD WRAP ════ */
.card-wrap {
    position: relative; z-index: 10;
    max-width: 1000px; margin: -60px auto 0;
    padding: 0 24px;
}

.form-shell {
    border: 1px solid; border-radius: 28px;
    overflow: hidden;
    box-shadow: 0 32px 80px -20px rgba(0,0,0,0.16);
    backdrop-filter: blur(20px);
    animation: shellIn 0.6s ease both;
}
@keyframes shellIn {
    from { opacity:0; transform:translateY(28px); }
    to   { opacity:1; transform:translateY(0); }
}

/* Progress */
.progress-track {
    height: 4px; width: 100%;
}
.progress-fill {
    height: 100%;
    border-radius: 0 4px 4px 0;
    transition: width 0.5s cubic-bezier(0.4,0,0.2,1);
}

/* Step header */
.step-header {
    display: flex; align-items: flex-start;
    justify-content: space-between;
    padding: 32px 40px 0;
    position: relative;
    gap: 8px;
}
.step-header::before {
    content: '';
    position: absolute;
    top: 52px; left: calc(40px + 22px);
    right: calc(40px + 22px);
    height: 2px;
    background: rgba(128,128,128,0.12);
}
.step-node {
    display: flex; flex-direction: column;
    align-items: center; gap: 8px; flex: 1;
    position: relative; z-index: 1;
}
.node-circle {
    width: 44px; height: 44px; border-radius: 50%;
    border: 2px solid;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px; font-weight: 700;
    transition: all 0.3s ease;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}
.node-label {
    font-size: 12px; text-align: center;
    transition: color 0.3s ease;
}

/* Form body */
.form-body { padding: 36px 40px; }

/* ════ SUCCESS ════ */
.success-block {
    text-align: center; padding: 20px 0;
    display: flex; flex-direction: column;
    align-items: center; gap: 20px;
}
.success-icon {
    width: 80px; height: 80px; border-radius: 50%;
    background: #16a34a; color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-size: 36px;
    box-shadow: 0 0 0 12px rgba(22,163,74,0.15);
    animation: successPop .5s cubic-bezier(0.175,.885,.32,1.275) both;
}
@keyframes successPop {
    from { transform:scale(0); opacity:0; }
    to   { transform:scale(1); opacity:1; }
}
.success-title { font-size: 26px; font-weight: 800; margin: 0; }
.success-sub   { font-size: 15px; line-height: 1.8; margin: 0; max-width: 480px; }

.dl-btn {
    display: inline-flex; align-items: center; gap: 10px;
    padding: 14px 36px; border-radius: 16px;
    color: #fff; font-size: 15px; font-weight: 800;
    text-decoration: none;
    transition: opacity .2s, transform .25s ease;
}
.dl-btn:hover { opacity: .88; transform: translateY(-3px); }

.pending-info {
    display: flex; align-items: center; gap: 12px;
    padding: 14px 20px; border-radius: 14px;
    border: 1px solid; font-size: 14px;
}
.note-alert {
    padding: 18px 22px; border-radius: 14px;
    border: 1px solid; text-align: left;
    max-width: 540px;
}
.note-title { font-weight: 800; margin-bottom: 6px; color: #92400e; }
.note-alert p { font-size: 13px; color: #78350f; margin: 0; }

/* ════ FORM ACTIONS ════ */
.form-actions {
    display: flex; align-items: center;
    justify-content: space-between;
    padding-top: 24px; margin-top: 24px;
    border-top: 1px solid;
    flex-wrap: wrap; gap: 12px;
}
.act-right { display: flex; align-items: center; gap: 12px; }

.act-btn {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 12px 28px; border-radius: 14px;
    font-size: 14px; font-weight: 800;
    font-family: 'Kantumruy Pro', sans-serif;
    cursor: pointer; border: 1.5px solid;
    transition: opacity .2s, transform .25s ease;
}
.act-back {
    background: transparent;
}
.act-back:hover { opacity: .75; }

.act-sync {
    background: transparent;
}
.act-sync:hover { opacity: .8; }

.telegram-sync-btn {
    background: rgba(36, 161, 222, 0.1);
    color: #24a1de;
    border-color: rgba(36, 161, 222, 0.5);
}
.telegram-sync-btn:hover { background: rgba(36, 161, 222, 0.2); }

.act-next {
    color: #fff; border-color: transparent;
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
}
.act-next:hover:not(:disabled) { opacity: .88; transform: translateY(-2px); }
.act-next:disabled { opacity: .55; cursor: not-allowed; }

/* ── Step slide transition ── */
.step-slide-enter-active { transition: all .35s ease; }
.step-slide-leave-active { transition: all .25s ease; }
.step-slide-enter-from   { opacity:0; transform:translateX(24px); }
.step-slide-leave-to     { opacity:0; transform:translateX(-16px); }

/* ════ AI FLOAT ════ */
.ai-float-stack {
    position: fixed; right: 20px; top: 50%;
    transform: translateY(-50%);
    display: flex; flex-direction: column; gap: 10px;
    z-index: 1100;
}
.ai-btn {
    width: 52px; height: 52px; border-radius: 18px;
    border: none; cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    background: transparent;
    box-shadow: 0 4px 16px rgba(0,0,0,0.12);
    transition: transform 0.3s cubic-bezier(0.175,.885,.32,1.275);
}
.ai-btn:hover { transform: scale(1.12) translateX(-4px); }

/* ════ RESPONSIVE ════ */
@media (max-width: 768px) {
    .reg-hero { padding: 80px 0 60px; }
    .hero-title { font-size: clamp(28px, 6vw, 40px); margin-bottom: 12px; }
    .hero-sub { font-size: 14px; margin-bottom: 24px; padding: 0 10px; }
    .hero-limit, .form-body { padding: 0 16px; }
    .card-wrap { padding: 0 10px; margin-top: -30px; }
    .form-shell { border-radius: 20px; }
    .step-header { padding: 20px 10px 0; gap: 4px; }
    .step-header::before { top: 35px; left: 30px; right: 30px; }
    .node-circle { width: 32px; height: 32px; font-size: 14px; }
    .node-label { font-size: 10px; margin-top: 4px; }
    .form-body { padding: 20px 16px; }
    .form-actions { flex-direction: column-reverse; gap: 10px; }
    .act-btn { width: 100%; justify-content: center; padding: 10px 20px; }
    .hero-badge { font-size: 9px; padding: 6px 14px; margin-bottom: 16px; }
    .act-right { width: 100%; flex-direction: column; gap: 10px; }
}
</style>